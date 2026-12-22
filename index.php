<?php
declare(strict_types=1);
ini_set('display_errors','0');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self'; style-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");
require __DIR__.'/app.php';
require __DIR__.'/view.php';
try {
    db(); // Surface configuration failures before any HTML is sent.
    if(!catalog_ready()){head('Database upgrade required');empty_state('Import database/upgrade.sql','Open phpMyAdmin and import the upgrade.sql file in the database folder. Your original orders and admin account will be preserved.','index.php','Retry');foot();exit;}
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        check_csrf(); $action=postv('action');
        switch($action) {
            case 'add':
                $id=(int)postv('id'); $qty=postv('quantity')===''?1:(int)postv('quantity');
                $p=stock_item($id); $c=cart(); $new=($c[$id]??0)+$qty;
                if (!$p||$qty<1||$new>99||$new>$p['stock']) { notify('That amount is not available in stock.','error'); go('cart'); }
                $c[$id]=$new; set_cart($c); notify($p['name'].' added to your cart.'); go('cart');
            case 'update':
                $c=cart();$remove=(int)postv('remove');
                if($remove){unset($c[$remove]);set_cart($c);notify('Product removed.');go('cart');}
                $input=is_array($_POST['qty']??null)?$_POST['qty']:[];
                foreach($c as $id=>$old){
                    if(!isset($input[$id])||!is_string($input[$id])||!ctype_digit($input[$id])){notify('Use whole quantities from 0 to 99.','error');go('cart');}
                    $qty=(int)$input[$id]; if($qty===0){unset($c[$id]);continue;}
                    $p=stock_item((int)$id);
                    if(!$p||$qty>99||$qty>$p['stock']){notify('Check available stock or remove the unavailable item.','error');go('cart');}
                    $c[$id]=$qty;
                }
                set_cart($c);notify('Cart updated.');go('cart');
            case 'checkout':
                $c=['name'=>postv('name'),'email'=>postv('email'),'address'=>postv('address'),'message'=>postv('message')];
                if($error=validate_customer($c)){$_SESSION['checkout_input']=$c;notify($error,'error');go('checkout');}
                try { place_order($c);go('success'); }catch(DomainException $ex){notify($ex->getMessage(),'error');go('cart');}
            case 'toggle-saved':
                $kind=postv('kind')==='compare'?'compare':'wishlist';$id=(int)postv('id');
                try{$added=toggle_saved($kind,$id,$kind==='compare'?4:50);notify($added?'Product added to '.$kind.'.':'Product removed from '.$kind.'.');}catch(DomainException $ex){notify($ex->getMessage(),'error');}
                $from=postv('from');if($from==='product')go('product',['id'=>$id]);if(in_array($from,['wishlist','compare'],true))go($from);go($kind);
            case 'login':
                $user=postv('username'); $password=postv('password'); $now=time();
                $attempts=array_values(array_filter($_SESSION['attempts']??[],fn($t)=>$t>$now-60));
                if(count($attempts)>=5){notify('Too many attempts. Wait one minute and try again.','error');go('login');}
                $s=db()->prepare('SELECT id,password_hash FROM admins WHERE username=?');$s->execute([$user]);$admin=$s->fetch();
                if(!$admin||!password_verify($password,$admin['password_hash'])){$attempts[]=$now;$_SESSION['attempts']=$attempts;notify('Invalid credentials.','error');go('login');}
                session_regenerate_id(true);$_SESSION['admin_id']=$admin['id'];unset($_SESSION['attempts']);notify('Welcome back.');go('admin');
            case 'logout':
                require_admin();unset($_SESSION['admin_id']);session_regenerate_id(true);notify('Signed out.');go('login');
            case 'save-product':
                require_admin();$id=(int)postv('id');
                try{
                    $data=product_input();
                    if($id){$s=db()->prepare('UPDATE items SET name=?,details=?,price=?,category=?,image_url=?,stock=?,active=?,brand=?,specs=?,compare_price=?,featured=?,photo_tile=? WHERE id=?');$s->execute(array_merge($data,[$id]));}
                    else{$s=db()->prepare('INSERT INTO items(name,details,price,category,image_url,stock,active,brand,specs,compare_price,featured,photo_tile) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');$s->execute($data);}
                    notify('Product saved.');go('admin');
                }catch(DomainException $ex){$_SESSION['product_input']=array_intersect_key($_POST,array_flip(['name','details','price','category','image_url','stock','active','brand','specs','compare_price','featured','photo_tile']));$_SESSION['product_input']['active']=postv('active')==='1'?1:0;$_SESSION['product_input']['featured']=postv('featured')==='1'?1:0;notify($ex->getMessage(),'error');go('admin-product',['id'=>$id]);}
            case 'order-status':
                require_admin();$id=(int)postv('id');try{change_order($id,postv('status'));notify('Order updated.');}catch(DomainException $ex){notify($ex->getMessage(),'error');}go('admin-order',['id'=>$id]);
            default: http_response_code(400);exit('Unknown action.');
        }
    }
    switch(getv('page','shop')){
        case 'shop':show_shop();break;
        case 'product':show_product();break;
        case 'wishlist':show_wishlist();break;
        case 'compare':show_compare();break;
        case 'cart':show_cart();break;
        case 'checkout':show_checkout();break;
        case 'success':show_success();break;
        case 'login':show_login();break;
        case 'admin':show_admin();break;
        case 'admin-product':show_admin_product();break;
        case 'admin-order':show_admin_order();break;
        default:http_response_code(404);head('Not found');empty_state('Page not found','Return to the catalog to continue.');foot();
    }
}catch(Throwable $ex){
    error_log('Circuit Shop: '.$ex->getMessage());http_response_code(500);
    if(!headers_sent()){head('Setup or connection error');?><section class="panel empty"><h1>Shop unavailable</h1><p>Check that Apache and MySQL are running, and import database/setup.sql through phpMyAdmin. See README.md for setup and troubleshooting.</p><a class="btn" href="index.php">Try again</a></section><?php foot();}
    else echo '<p class="notice error">Something went wrong. Please try again.</p>';
}
