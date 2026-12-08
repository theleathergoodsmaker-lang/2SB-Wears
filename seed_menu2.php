<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
$pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$now=date('Y-m-d H:i:s');
$pdo->exec('DELETE FROM menu_items');
$ins=$pdo->prepare('INSERT INTO menu_items (parent_id,label,url,sort_order,is_active,open_new_tab,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?)');
$ins->execute([null,'Home','/',1,1,0,$now,$now]);
$ins->execute([null,'Categories','/shop/',2,1,0,$now,$now]); $catId=(int)$pdo->lastInsertId();
foreach ([['Gloves','/category/motorbike-gloves/'],['Jackets','/category/motorbike-jackets/'],['Shoes','/category/motorbike-shoes/'],['Suits','/category/motorbike-suits/'],['Pants','/category/motorbike-pants/'],['Accessories','/category/accessories/']] as $i=>$it) {
  $ins->execute([$catId,$it[0],$it[1],$i+1,1,0,$now,$now]);
}
$ins->execute([null,'Our Process','/our-process/',3,1,0,$now,$now]);
$ins->execute([null,'Resources','/blog/',4,1,0,$now,$now]); $resId=(int)$pdo->lastInsertId();
$ins->execute([$resId,'Blogs','/blog/',1,1,0,$now,$now]);
$ins->execute([$resId,'Privacy Policy','/privacy-policy/',2,1,0,$now,$now]);
$ins->execute([$resId,'Terms & Conditions','/terms-and-conditions/',3,1,0,$now,$now]);
$ins->execute([null,'About','/about/',5,1,0,$now,$now]);
$ins->execute([null,'Contact','/contact/',6,1,0,$now,$now]);
echo "ok\n";
