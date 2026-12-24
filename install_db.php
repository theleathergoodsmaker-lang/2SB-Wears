<?php
declare(strict_types=1);
// Run: C:\xampp\php\php.exe install_db.php
require_once __DIR__ . '/includes/config.php';

$rootDsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
$root = new PDO($rootDsn, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$dbName = str_replace('`', '', DB_NAME);
$root->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$root->exec("USE `$dbName`");

$stmts = [
"CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','editor') NOT NULL DEFAULT 'admin',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS settings (`key` VARCHAR(100) PRIMARY KEY, `value` TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NULL,
  name VARCHAR(180) NOT NULL,
  slug VARCHAR(200) NOT NULL UNIQUE,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  seo_title VARCHAR(255) NULL,
  meta_description VARCHAR(320) NULL,
  canonical_url VARCHAR(255) NULL,
  og_image VARCHAR(255) NULL,
  og_title VARCHAR(255) NULL,
  og_description VARCHAR(320) NULL,
  index_status ENUM('index','noindex') NOT NULL DEFAULT 'index',
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX (parent_id), INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NULL,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  short_description TEXT NULL,
  description MEDIUMTEXT NULL,
  features TEXT NULL,
  materials VARCHAR(255) NULL,
  colors VARCHAR(255) NULL,
  customization_options TEXT NULL,
  moq VARCHAR(120) NULL,
  price VARCHAR(80) NULL,
  oem_private_label VARCHAR(120) NULL,
  status ENUM('draft','published','scheduled') NOT NULL DEFAULT 'draft',
  publish_at DATETIME NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  seo_title VARCHAR(255) NULL,
  meta_description VARCHAR(320) NULL,
  canonical_url VARCHAR(255) NULL,
  og_image VARCHAR(255) NULL,
  og_title VARCHAR(255) NULL,
  og_description VARCHAR(320) NULL,
  schema_json MEDIUMTEXT NULL,
  index_status ENUM('index','noindex') NOT NULL DEFAULT 'index',
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX (category_id), INDEX (status), INDEX (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS product_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  alt_text VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  INDEX (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS product_related (
  product_id INT NOT NULL,
  related_product_id INT NOT NULL,
  PRIMARY KEY (product_id, related_product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS blogs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(120) NULL,
  title VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  excerpt TEXT NULL,
  content MEDIUMTEXT NULL,
  featured_image VARCHAR(255) NULL,
  featured_alt VARCHAR(255) NULL,
  author_name VARCHAR(120) NULL,
  status ENUM('draft','published','scheduled') NOT NULL DEFAULT 'draft',
  publish_at DATETIME NULL,
  seo_title VARCHAR(255) NULL,
  meta_description VARCHAR(320) NULL,
  canonical_url VARCHAR(255) NULL,
  og_image VARCHAR(255) NULL,
  og_title VARCHAR(255) NULL,
  og_description VARCHAR(320) NULL,
  schema_json MEDIUMTEXT NULL,
  index_status ENUM('index','noindex') NOT NULL DEFAULT 'index',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS blog_tags (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS blog_tag_map (blog_id INT NOT NULL, tag_id INT NOT NULL, PRIMARY KEY (blog_id, tag_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS blog_related (blog_id INT NOT NULL, related_blog_id INT NOT NULL, PRIMARY KEY (blog_id, related_blog_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS pages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  content MEDIUMTEXT NULL,
  featured_image VARCHAR(255) NULL,
  seo_title VARCHAR(255) NULL,
  meta_description VARCHAR(320) NULL,
  canonical_url VARCHAR(255) NULL,
  og_image VARCHAR(255) NULL,
  og_title VARCHAR(255) NULL,
  og_description VARCHAR(320) NULL,
  schema_json MEDIUMTEXT NULL,
  index_status ENUM('index','noindex') NOT NULL DEFAULT 'index',
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS inquiries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('general','quote','oem','contact') NOT NULL DEFAULT 'general',
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(80) NULL,
  company VARCHAR(180) NULL,
  country VARCHAR(120) NULL,
  product_id INT NULL,
  subject VARCHAR(255) NULL,
  message TEXT NULL,
  quantity VARCHAR(120) NULL,
  status ENUM('new','in_progress','closed') NOT NULL DEFAULT 'new',
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX (status), INDEX (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS media (
  id INT AUTO_INCREMENT PRIMARY KEY,
  filename VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  path VARCHAR(255) NOT NULL,
  mime VARCHAR(120) NULL,
  size INT NULL,
  width INT NULL,
  height INT NULL,
  alt_text VARCHAR(255) NULL,
  title_text VARCHAR(255) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS redirects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  from_url VARCHAR(255) NOT NULL,
  to_url VARCHAR(255) NOT NULL,
  type ENUM('301','302') NOT NULL DEFAULT '301',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uniq_from (from_url)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS activity_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(60) NOT NULL,
  entity_type VARCHAR(60) NOT NULL,
  entity_id VARCHAR(60) NULL,
  summary VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  INDEX (created_at), INDEX (entity_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];
foreach ($stmts as $sql) { $root->exec($sql); }
echo "tables ok\n";

$pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$now = date('Y-m-d H:i:s');

$adminCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($adminCount === 0) {
  $st = $pdo->prepare('INSERT INTO users (name,email,password_hash,role,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?)');
  $st->execute(['Admin', 'admin@2sbwears.com', password_hash('Admin@12345', PASSWORD_DEFAULT), 'admin', 'active', $now, $now]);
  echo "admin seeded (admin@2sbwears.com / Admin@12345)\n";
}

$defaults = [
  'site_name' => '2SB Wears',
  'site_tagline' => 'Ride Hard. Built Right.',
  'site_url' => 'http://localhost/2sb-homepage',
  'contact_email' => 'info@2sbwears.com',
  'contact_phone' => '+92 300 0000000',
  'contact_address' => 'Sialkot, Pakistan',
  'whatsapp' => '',
  'social_instagram' => '',
  'social_facebook' => '',
  'social_linkedin' => '',
  'default_meta_title' => '2SB Wears – Premium Motorcycle Leather Gear Manufacturer',
  'default_meta_description' => '2SB Wears manufactures premium motorcycle leather jackets, suits, gloves, pants and boots for B2B brands. OEM/private label, custom designs, bulk orders.',
  'robots_txt' => "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /includes\nDisallow: /search-suggest.php\nDisallow: /categories/?q=\nDisallow: /*?q=\n\nUser-agent: GPTBot\nUser-agent: OAI-SearchBot\nUser-agent: ChatGPT-User\nUser-agent: ClaudeBot\nUser-agent: Claude-SearchBot\nUser-agent: Claude-User\nUser-agent: PerplexityBot\nUser-agent: Perplexity-User\nUser-agent: Google-Extended\nUser-agent: Applebot\nUser-agent: Applebot-Extended\nUser-agent: meta-externalagent\nUser-agent: Amazonbot\nUser-agent: CCBot\nUser-agent: cohere-ai\nUser-agent: DuckAssistBot\nUser-agent: MistralAI-User\nAllow: /\nDisallow: /admin\nDisallow: /includes\nDisallow: /search-suggest.php\nDisallow: /categories/?q=\nDisallow: /*?q=\n\nSitemap: http://localhost/2sb-homepage/sitemap.xml\n",
  'footer_about' => '2SB Wears is a B2B motorcycle leather gear manufacturer delivering premium quality, custom branding and reliable bulk production.',
  'home_hero_title' => "Ride Hard.\nBuilt Right.",
  'home_hero_text' => 'Premium motorcycle leather gear manufactured for brands that demand quality, consistency, and confidence on every ride.',
];
$ins = $pdo->prepare('INSERT IGNORE INTO settings (`key`,`value`) VALUES (?,?)');
foreach ($defaults as $k=>$v) { $ins->execute([$k,$v]); }
echo "settings ok\n";

$pages = [
  ['Home','home','Home','', '2SB Wears – Premium Motorcycle Leather Gear Manufacturer','Premium B2B motorcycle leather gear manufacturer. OEM/private label jackets, suits, gloves, pants and boots.'],
  ['About Us','about','About Us','<p>2SB Wears is a motorcycle leather gear manufacturing partner focused on quality, consistency, and B2B reliability.</p>','About 2SB Wears – Motorcycle Leather Gear Manufacturer','Learn about 2SB Wears, a B2B manufacturer of premium motorcycle leather jackets, suits, gloves, pants and boots.'],
  ['Manufacturing','manufacturing','Manufacturing','<p>From material selection to final quality check, 2SB Wears supports brands with reliable OEM/private label manufacturing.</p>','Manufacturing – 2SB Wears','Explore 2SB Wears manufacturing process: material selection, development, production and quality control.'],
  ['Contact','contact','Contact Us','<p>Contact 2SB Wears for bulk orders, OEM/private label manufacturing and B2B inquiries.</p>','Contact 2SB Wears – Request a Quote','Contact 2SB Wears for bulk motorcycle gear manufacturing, OEM/private label and B2B quotes.'],
];
$pgCount = (int)$pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn();
if ($pgCount === 0) {
  $st = $pdo->prepare('INSERT INTO pages (name,slug,title,content,seo_title,meta_description,canonical_url,og_title,og_description,index_status,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
  foreach ($pages as $pg) {
    [$name,$slug,$title,$content,$seo,$meta] = $pg;
    $st->execute([$name,$slug,$title,$content,$seo,$meta,'', $seo, $meta,'index',$now]);
  }
  echo "pages seeded\n";
}

$cats = [
  ['Motorbike Suits','motorbike-suits','Custom racing and riding suits manufactured for B2B brands.','images/cat-suits.jpg'],
  ['Motorbike Jackets','motorbike-jackets','Premium leather motorcycle jackets with OEM/private label options.','images/cat-jackets.jpg'],
  ['Motorbike Gloves','motorbike-gloves','Protective riding gloves built for comfort and control.','images/cat-gloves.jpg'],
  ['Motorbike Pants','motorbike-pants','Durable riding pants engineered for performance and safety.','images/cat-pants.jpg'],
  ['Motorbike Boots','motorbike-boots','Motorcycle boots manufactured for protection and durability.','images/product-boots.jpg'],
  ['Accessories','accessories','Motorcycle leather accessories for your product line.','images/cat-accessories.jpg'],
];
$catCount = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
if ($catCount === 0) {
  $st = $pdo->prepare('INSERT INTO categories (name,slug,description,image,seo_title,meta_description,index_status,sort_order,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
  $i=1;
  foreach ($cats as $c) {
    [$name,$slug,$desc,$img] = $c;
    $st->execute([$name,$slug,$desc,$img,$name.' – 2SB Wears',$desc,'index',$i++,'active',$now,$now]);
  }
  echo "categories seeded\n";
}

$pCount = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
if ($pCount === 0) {
  $catId = (int)$pdo->query("SELECT id FROM categories WHERE slug='motorbike-jackets' LIMIT 1")->fetchColumn();
  $st = $pdo->prepare('INSERT INTO products (category_id,name,slug,short_description,description,features,materials,colors,customization_options,moq,oem_private_label,status,publish_at,is_featured,seo_title,meta_description,index_status,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
  $st->execute([$catId,'Premium Leather Motorbike Jacket','premium-leather-motorbike-jacket','B2B premium motorcycle leather jacket with custom branding options.','<p>Premium motorcycle leather jacket manufactured for brands and importers. Built with selected leather, reinforced stitching and customizable branding for OEM/private label programs.</p>',"CE-ready armor pockets\nReinforced stitching\nVentilation panels\nCustom branding\nBulk production",'Cowhide / Kangaroo leather','Black, White, Custom','Logo, labels, patches, packaging, sizing, design', '20 pcs', 'Available', 'published', $now, 1, 'Premium Leather Motorbike Jacket – 2SB Wears Manufacturer','B2B premium leather motorbike jacket manufacturer. OEM/private label, custom designs, MOQ-based bulk production.','index',1,$now,$now]);
  $pid = (int)$pdo->lastInsertId();
  $pdo->prepare('INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (?,?,?,?,?)')->execute([$pid,'images/product-jacket.jpg','Premium leather motorbike jacket by 2SB Wears',1,1]);
  echo "sample product seeded\n";
}

echo "install complete\n";
