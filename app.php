<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = require __DIR__.'/config.php';
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['db']};charset=utf8mb4", $c['user'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($value): string { return '$'.number_format((float)$value, 2); }
function cents($value): int { return (int)round((float)$value * 100); }
function price_string(int $amount): string { return number_format($amount / 100, 2, '.', ''); }
function getv(string $key, string $default = ''): string { return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : $default; }
function postv(string $key): string { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
function path(string $page = 'shop', array $params = []): string {
    return 'index.php'.($page === 'shop' && !$params ? '' : '?'.http_build_query(array_merge(['page'=>$page], $params)));
}
function go(string $page = 'shop', array $params = []): void { header('Location: '.path($page,$params), true,303); exit; }
function notify(string $message, string $kind = 'success'): void { $_SESSION['flash'] = ['message'=>$message,'kind'=>$kind]; }
function take_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function check_csrf(): void {
    if (!hash_equals(csrf(), postv('csrf'))) { http_response_code(403); exit('Request expired. Return to the shop and try again.'); }
}
function logged_in(): bool { return isset($_SESSION['admin_id']); }
function require_admin(): void { if (!logged_in()) { notify('Sign in to manage the shop.','error'); go('login'); } }
function cart(): array { return $_SESSION['cart'] ?? []; }
function cart_count(): int { return array_sum(cart()); }
function set_cart(array $c): void { $_SESSION['cart'] = $c; }
function stock_item(int $id): ?array {
    $s = db()->prepare('SELECT * FROM items WHERE id=? AND active=1'); $s->execute([$id]); return $s->fetch() ?: null;
}
function cart_rows(): array {
    $rows = []; foreach (cart() as $id => $qty) {
        $p = stock_item((int)$id);
        if (!$p) { $rows[] = ['id'=>$id,'name'=>'Unavailable product','image_url'=>'','stock'=>0,'price'=>'0.00','quantity'=>$qty,'available'=>false]; continue; }
        $p['quantity'] = (int)$qty; $p['available'] = true; $rows[] = $p;
    } return $rows;
}
function cart_total(array $rows): int {
    $t = 0; foreach ($rows as $r) $t += cents($r['price'])*(int)$r['quantity']; return $t;
}
function cart_valid(array $rows): bool {
    if (!$rows) return false;
    foreach ($rows as $r) if (!$r['available'] || $r['quantity'] < 1 || $r['quantity'] > $r['stock']) return false;
    return true;
}
function image_options(): array {
    $out = []; foreach (glob(__DIR__.'/images/*') ?: [] as $f) {
        if (is_file($f) && basename($f)!=='catalog-sheet.png' && preg_match('/\.(png|jpe?g|webp|gif)$/i',$f)) $out[] = 'images/'.basename($f);
    } return $out;
}
function image_path($path): string { return in_array($path,image_options(),true) ? $path : 'images/product1.webp'; }
function catalog(string $search, string $category, string $sort, string $brand='', int $maxPrice=0, bool $available=false, bool $deals=false): array {
    $sql = 'SELECT * FROM items WHERE active=1'; $args = [];
    if ($search !== '') { $sql .= ' AND (name LIKE ? OR details LIKE ? OR category LIKE ? OR brand LIKE ?)'; $term='%'.$search.'%'; $args=[$term,$term,$term,$term]; }
    if ($category !== '') { $sql .= ' AND category=?'; $args[]=$category; }
    if ($brand !== '') { $sql .= ' AND brand=?'; $args[]=$brand; }
    if ($maxPrice>0) { $sql .= ' AND price<=?'; $args[]=$maxPrice; }
    if ($available) $sql .= ' AND stock>0';
    if ($deals) $sql .= ' AND compare_price>price';
    $sql .= ' ORDER BY '.(['featured'=>'featured DESC,id DESC','price-low'=>'price ASC,id ASC','price-high'=>'price DESC,id ASC','name'=>'name ASC,id ASC','new'=>'id DESC'][$sort] ?? 'featured DESC,id DESC');
    $s=db()->prepare($sql); $s->execute($args); return $s->fetchAll();
}
function categories(): array { return db()->query('SELECT DISTINCT category FROM items WHERE active=1 ORDER BY category')->fetchAll(PDO::FETCH_COLUMN); }
function brands(): array { return db()->query("SELECT DISTINCT brand FROM items WHERE active=1 AND brand<>'' ORDER BY brand")->fetchAll(PDO::FETCH_COLUMN); }
function saved_ids(string $kind): array { return array_values(array_map('intval',$_SESSION[$kind]??[])); }
function saved_products(string $kind): array {
    $out=[];foreach(saved_ids($kind) as $id){if($p=stock_item($id))$out[]=$p;}return $out;
}
function toggle_saved(string $kind,int $id,int $limit): bool {
    if(!stock_item($id))throw new DomainException('Product is unavailable.');
    $items=saved_ids($kind);
    if(in_array($id,$items,true)){$_SESSION[$kind]=array_values(array_diff($items,[$id]));return false;}
    if(count($items)>=$limit)throw new DomainException('You can save up to '.$limit.' products in this list.');
    $items[]=$id;$_SESSION[$kind]=$items;return true;
}
function has_sprite(): bool { return is_file(__DIR__.'/images/catalog-sheet.png'); }
function picture(array $p, string $class=''): string {
    $tile=(int)($p['photo_tile']??0);
    if($tile>=1&&$tile<=16&&has_sprite())return '<span class="photo-tile tile-'.$tile.' '.e($class).'" role="img" aria-label="'.e($p['name'].' (illustrative)').'"></span>';
    return '<img class="'.e($class).'" src="'.e(image_path($p['image_url']??'')).'" alt="'.e($p['name']??'Product').'" loading="lazy">';
}
function specs(array $p): array { return array_values(array_filter(array_map('trim',explode('|',(string)($p['specs']??''))))); }
function featured_price(array $p): bool {return isset($p['compare_price'])&&cents($p['compare_price'])>cents($p['price']);}
function related_products(array $p): array {
    $s=db()->prepare('SELECT * FROM items WHERE active=1 AND category=? AND id<>? ORDER BY featured DESC,id DESC LIMIT 4');$s->execute([$p['category'],$p['id']]);return $s->fetchAll();
}
function catalog_ready(): bool {
    // Clear error on an old database; the upgrade is deliberately explicit and non-destructive.
    try { db()->query('SELECT brand,sku,specs,compare_price,featured,photo_tile FROM items LIMIT 1'); return true; }
    catch(PDOException $ex){return false;}
}

function place_order(array $customer): string {
    $current=cart(); if (!$current) throw new DomainException('Your cart is empty.');
    ksort($current); $pdo=db(); $pdo->beginTransaction();
    try {
        $items=[]; $total=0;
        $s=$pdo->prepare('SELECT id,name,price,stock,active FROM items WHERE id=? FOR UPDATE');
        foreach ($current as $id=>$qty) {
            $s->execute([(int)$id]); $item=$s->fetch();
            if (!$item || !$item['active'] || $qty<1 || $qty>99 || $qty>$item['stock']) throw new DomainException('An item is no longer available in that quantity. Please update your cart.');
            $item['qty']=(int)$qty; $total+=cents($item['price'])*$qty; $items[]=$item;
        }
        $ref=strtoupper(bin2hex(random_bytes(8)));
        $s=$pdo->prepare('INSERT INTO orders (reference,customer_name,customer_email,customer_address,customer_message,total) VALUES (?,?,?,?,?,?)');
        $s->execute([$ref,$customer['name'],$customer['email'],$customer['address'],$customer['message'],price_string($total)]);
        $oid=(int)$pdo->lastInsertId();
        $insert=$pdo->prepare('INSERT INTO order_items (order_id,item_id,item_name,unit_price,quantity) VALUES (?,?,?,?,?)');
        $update=$pdo->prepare('UPDATE items SET stock=stock-? WHERE id=?');
        foreach ($items as $p) {
            $insert->execute([$oid,$p['id'],$p['name'],$p['price'],$p['qty']]);
            $update->execute([$p['qty'],$p['id']]);
        }
        $pdo->commit(); set_cart([]); $_SESSION['last_order']=$ref; return $ref;
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
}
function validate_customer(array $c): ?string {
    if (strlen($c['name'])<2 || strlen($c['name'])>120) return 'Enter a valid full name (2–120 characters).';
    if (strlen($c['email'])>254 || !filter_var($c['email'],FILTER_VALIDATE_EMAIL)) return 'Enter a valid email address.';
    if (strlen($c['address'])<5 || strlen($c['address'])>500) return 'Enter a delivery address (5–500 characters).';
    if (strlen($c['message'])>1000) return 'Keep your order note under 1,000 characters.';
    return null;
}
function change_order(int $id,string $next): void {
    $pdo=db(); $pdo->beginTransaction();
    try {
        $s=$pdo->prepare('SELECT status FROM orders WHERE id=? FOR UPDATE'); $s->execute([$id]); $old=$s->fetchColumn();
        $allowed=['Pending'=>['Processing','Cancelled'],'Processing'=>['Completed','Cancelled'],'Completed'=>[],'Cancelled'=>[]];
        if (!$old || !in_array($next,$allowed[$old] ?? [],true)) throw new DomainException('That order status change is not allowed.');
        if ($next==='Cancelled') {
            $s=$pdo->prepare('SELECT item_id,quantity FROM order_items WHERE order_id=? ORDER BY item_id'); $s->execute([$id]);
            $u=$pdo->prepare('UPDATE items SET stock=stock+? WHERE id=?');
            foreach ($s->fetchAll() as $row) $u->execute([$row['quantity'],$row['item_id']]);
        }
        $s=$pdo->prepare('UPDATE orders SET status=? WHERE id=?'); $s->execute([$next,$id]); $pdo->commit();
    } catch(Throwable $ex) { if($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
}
function product_input(): array {
    $name=postv('name'); $details=postv('details'); $price=postv('price'); $category=postv('category'); $stock=postv('stock'); $image=postv('image_url');
    if (!$name || strlen($name)>120 || !$details || strlen($details)>5000 || !$category || strlen($category)>60) throw new DomainException('Provide a product name, description and category within their limits.');
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/',$price) || (float)$price<=0) throw new DomainException('Enter a valid positive price with up to two decimals.');
    if (!ctype_digit($stock) || (int)$stock>100000) throw new DomainException('Enter a stock quantity from 0 to 100,000.');
    if (!in_array($image,image_options(),true)) throw new DomainException('Select an available product image.');
    $brand=postv('brand');$specs=postv('specs');$compare=postv('compare_price');$tile=(int)postv('photo_tile');
    if(strlen($brand)>60||strlen($specs)>2000||$tile<0||$tile>16)throw new DomainException('Check brand, specifications and photo selection.');
    if($compare!==''&&(!preg_match('/^\d{1,7}(\.\d{1,2})?$/',$compare)||cents($compare)<=cents($price)))throw new DomainException('The comparison price must exceed the actual price.');
    return [$name,$details,price_string(cents($price)),$category,$image,(int)$stock,postv('active')==='1'?1:0,$brand,$specs,$compare===''?null:price_string(cents($compare)),postv('featured')==='1'?1:0,$tile];
}
