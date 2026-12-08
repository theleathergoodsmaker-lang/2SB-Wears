<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
$pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$now=date('Y-m-d H:i:s');
$pdo->exec('DELETE FROM menu_items');
$ins=$pdo->prepare('INSERT INTO menu_items (parent_id,label,url,sort_order,is_active,open_new_tab,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?)');
$ins->execute([null,'Home','/',1,1,0,$now,$now]);
$ins->execute([null,'Categories','/shop.php',2,1,0,$now,$now]); $catId=(int)$pdo->lastInsertId();
foreach ([['Gloves','/category.php?slug=motorbike-gloves'],['Jackets','/category.php?slug=motorbike-jackets'],['Shoes','/category.php?slug=motorbike-shoes'],['Suits','/category.php?slug=motorbike-suits'],['Pants','/category.php?slug=motorbike-pants'],['Accessories','/category.php?slug=accessories']] as $i=>$it) {
  $ins->execute([$catId,$it[0],$it[1],$i+1,1,0,$now,$now]);
}
$ins->execute([null,'Our Process','/our-process.php',3,1,0,$now,$now]);
$ins->execute([null,'Resources','/blog.php',4,1,0,$now,$now]); $resId=(int)$pdo->lastInsertId();
$ins->execute([$resId,'Blogs','/blog.php',1,1,0,$now,$now]);
$ins->execute([$resId,'Privacy Policy','/privacy-policy.php',2,1,0,$now,$now]);
$ins->execute([$resId,'Terms & Conditions','/terms-and-conditions.php',3,1,0,$now,$now]);
$ins->execute([null,'About','/about.php',5,1,0,$now,$now]);
$ins->execute([null,'Contact','/contact.php',6,1,0,$now,$now]);
echo "ok\n";
