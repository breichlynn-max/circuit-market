<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app.php';
$fail=0;
function check(bool $ok,string $name): void { global $fail; echo ($ok?'PASS ':'FAIL ').$name.PHP_EOL; if(!$ok)$fail++; }
try {
 check(e('<script>')==='&lt;script&gt;','HTML escape');
 check(cents('999.99')===99999,'Price cents');
 check(price_string(123456)==='1234.56','Price formatting');
 check(cart_total([['price'=>'199.99','quantity'=>3]])===59997,'Cart total');
 check(validate_customer(['name'=>'Demo User','email'=>'bad','address'=>'Demo address','message'=>''])!==null,'Reject bad email');
 check(validate_customer(['name'=>'Demo User','email'=>'test@example.com','address'=>'123 Demo Street','message'=>''])===null,'Accept valid demo customer');
 check(cart_valid([['available'=>true,'quantity'=>2,'stock'=>1]])===false,'Reject quantity above stock');
 check(count(image_options())>=4,'Original product images');
 check(db()->query('SELECT 1')->fetchColumn()==1,'MySQL connection');
 foreach(['items','orders','order_items','admins'] as $table) check(db()->query('SELECT COUNT(*) FROM '.$table)->fetchColumn()!==false,'Table '.$table);
 check(is_array(catalog('','', 'price-low')),'Catalog sorted query');
 check(is_array(catalog('laptop','','featured')),'Catalog search query');
 check(is_array(categories()),'Category query');
 check(catalog_ready(),'Marketplace upgrade columns');
 check(count(catalog('','', 'featured','Apple'))>=1,'Apple brand filter');
 check(is_array(brands()),'Brand list');
 check(has_sprite(),'Catalog illustrations');
} catch(Throwable $ex) { echo 'FAIL: '.$ex->getMessage().PHP_EOL; $fail++; }
exit($fail?1:0);
