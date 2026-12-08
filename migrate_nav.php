<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
$pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE TABLE IF NOT EXISTS menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NULL,
  label VARCHAR(120) NOT NULL,
  url VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  open_new_tab TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX(parent_id), INDEX(is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "menu_items ok\n";
$now = date('Y-m-d H:i:s');
$has = $pdo->prepare("SELECT id FROM categories WHERE slug=? LIMIT 1");
$has->execute(['helmets']);
if (!$has->fetch()) {
  $pdo->prepare("INSERT INTO categories (name,slug,description,seo_title,meta_description,index_status,sort_order,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)")
    ->execute(['Helmets','helmets','Motorcycle helmet category page. Contact 2SB Wears for B2B sourcing and custom branding options.','Helmets – 2SB Wears','Explore helmet options at 2SB Wears. Contact us for B2B inquiries, customization and availability.','index',7,'active',$now,$now]);
  echo "helmets category created\n";
}
$has = $pdo->prepare("SELECT id FROM pages WHERE slug=? LIMIT 1");
$has->execute(['shop']);
if (!$has->fetch()) {
  $pdo->prepare("INSERT INTO pages (name,slug,title,content,seo_title,meta_description,canonical_url,og_title,og_description,index_status,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
    ->execute(['Shop','shop','Shop Motorcycle Gear','<p>Browse 2SB Wears motorcycle gear categories. We manufacture B2B motorcycle leather products with OEM/private label and customization options. Request a quote for bulk orders.</p>','Shop Motorcycle Gear – 2SB Wears','Shop B2B motorcycle gear categories from 2SB Wears. Jackets, gloves, helmets and accessories with OEM/private label options.','','Shop Motorcycle Gear – 2SB Wears','Browse 2SB Wears motorcycle gear categories.','index',$now]);
  echo "shop page created\n";
}
$count = (int)$pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
if ($count === 0) {
  $ins = $pdo->prepare('INSERT INTO menu_items (parent_id,label,url,sort_order,is_active,open_new_tab,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?)');
  $ins->execute([null,'Home','/',1,1,0,$now,$now]);
  $ins->execute([null,'Shop','/shop.php',2,1,0,$now,$now]); $shopId = (int)$pdo->lastInsertId();
  $ins->execute([$shopId,'Jackets','/category.php?slug=motorbike-jackets',1,1,0,$now,$now]);
  $ins->execute([$shopId,'Gloves','/category.php?slug=motorbike-gloves',2,1,0,$now,$now]);
  $ins->execute([$shopId,'Helmets','/category.php?slug=helmets',3,1,0,$now,$now]);
  $ins->execute([$shopId,'Accessories','/category.php?slug=accessories',4,1,0,$now,$now]);
  $ins->execute([null,'About','/page.php?slug=about',3,1,0,$now,$now]);
  $ins->execute([null,'Contact','/contact.php',4,1,0,$now,$now]);
  echo "menu seeded\n";
}
echo "done\n";
