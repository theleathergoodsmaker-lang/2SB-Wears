<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
$pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$now = date('Y-m-d H:i:s');

// Ensure categories requested by user exist
$cats = [
  ['Motorcycle Gloves','motorbike-gloves','Premium motorcycle gloves manufactured for brands and distributors. OEM/private label, custom materials and branding options.','images/cat-gloves.jpg',1],
  ['Motorcycle Jackets','motorbike-jackets','Motorcycle jackets developed for B2B customers with custom design, materials and private label branding.','images/cat-jackets.jpg',2],
  ['Motorcycle Shoes','motorbike-shoes','Motorcycle shoes and riding footwear for B2B brands. Custom branding and OEM/private label production support.','images/product-boots.jpg',3],
  ['Motorcycle Riding Suits','motorbike-suits','Motorcycle riding suits manufactured for brands, teams and distributors with custom sizing and branding.','images/cat-suits.jpg',4],
  ['Motorcycle Accessories','accessories','Motorcycle accessories and gear add-ons for private label and wholesale programs.','images/cat-accessories.jpg',6],
  ['Motorcycle Pants','motorbike-pants','Motorcycle riding pants manufactured for comfort, protection and B2B private label programs.','images/cat-pants.jpg',5],
];
$find = $pdo->prepare('SELECT id FROM categories WHERE slug=? LIMIT 1');
$upd = $pdo->prepare('UPDATE categories SET name=?,description=?,image=?,sort_order=?,status=?,updated_at=? WHERE slug=?');
$ins = $pdo->prepare('INSERT INTO categories (name,slug,description,image,seo_title,meta_description,index_status,sort_order,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
foreach ($cats as $c) {
  [$name,$slug,$desc,$img,$sort] = $c;
  $find->execute([$slug]);
  if ($find->fetch()) { $upd->execute([$name,$desc,$img,$sort,'active',$now,$slug]); echo "cat updated $slug\n"; }
  else { $ins->execute([$name,$slug,$desc,$img,$name.' – 2SB Wears',$desc,'index',$sort,'active',$now,$now]); echo "cat created $slug\n"; }
}

// Blog posts
$posts = [
  ['How to Choose the Right Motorcycle Gloves','how-to-choose-right-motorcycle-gloves','A practical guide for riders and B2B buyers on choosing motorcycle gloves by fit, material, riding style and protection needs.','<h2>Start With the Riding Use</h2><p>Motorcycle gloves should match how they will be used: street riding, touring, racing, off-road or urban commuting. For B2B buyers, defining the end use helps determine materials, padding, cuff style and price point.</p><h2>Fit and Comfort</h2><p>Gloves should fit snugly without restricting movement. Check finger length, palm width and wrist closure. A good fit improves control and reduces fatigue.</p><h2>Materials</h2><p>Leather gloves are commonly chosen for abrasion resistance and durability. Textile or mixed-material gloves can offer ventilation and flexibility. The right choice depends on the target market and riding conditions.</p><h2>Protection Features</h2><p>Look for reinforced palms, knuckle protection, padding and secure closures. Brands should select features based on the intended riding category and customer expectations.</p><h2>For Brands and Distributors</h2><p>If you are sourcing private label gloves, confirm sizing range, branding placement, materials and sample approval before bulk production. <a href="request-a-quote.php">Request a quote</a> from 2SB Wears.</p>','How to Choose the Right Motorcycle Gloves – 2SB Wears','Learn how to choose motorcycle gloves by fit, material, riding style and protection. A practical guide for riders and B2B buyers.'],
  ['Motorcycle Jacket Materials: Leather vs Textile','motorcycle-jacket-materials-leather-vs-textile','Compare leather and textile motorcycle jackets for durability, comfort, weather use and B2B product planning.','<h2>Why Material Matters</h2><p>The material of a motorcycle jacket affects comfort, durability, weather performance and how riders perceive the product. For brands, it also affects positioning and cost.</p><h2>Leather Motorcycle Jackets</h2><p>Leather is widely used for motorcycle jackets because of its durability and classic riding look. It is often chosen for premium and sport-oriented products. Leather jackets can also be developed with ventilation, armor pockets and custom branding for private label programs.</p><h2>Textile Motorcycle Jackets</h2><p>Textile jackets can be lighter and more versatile for different weather conditions. They may include mesh panels, liners or waterproof layers depending on the design.</p><h2>Which Is Better?</h2><p>Neither is universally better. Leather is often preferred for abrasion resistance and premium feel, while textile can be preferred for versatility and weather-focused designs. The right option depends on your customer and riding use case.</p><h2>Sourcing for Your Brand</h2><p>2SB Wears supports B2B buyers with motorcycle jacket manufacturing and OEM/private label options. <a href="category.php?slug=motorbike-jackets">View jackets</a> or <a href="request-a-quote.php">request a quote</a>.</p>','Motorcycle Jacket Materials: Leather vs Textile – 2SB Wears','Leather vs textile motorcycle jackets: compare durability, comfort, weather use and which material fits your product line.'],
  ['A Complete Guide to Motorcycle Riding Suits','complete-guide-motorcycle-riding-suits','A complete guide to motorcycle riding suits for brands and riders: types, materials, fit and sourcing considerations.','<h2>What Is a Motorcycle Riding Suit?</h2><p>A motorcycle riding suit is designed to provide coverage and protection for riders. Suits are commonly used in sport, track and performance riding, but they can also be developed for street-focused product lines.</p><h2>One-Piece vs Two-Piece</h2><p>One-piece suits are often used for track and racing because they offer a single connected garment. Two-piece suits can offer more flexibility for riders who want to zip jacket and pants together.</p><h2>Materials and Construction</h2><p>Riding suits are commonly made with leather panels, stretch zones, ventilation and protective armor pockets. The final specification depends on the intended use and brand requirements.</p><h2>Fit and Sizing</h2><p>Correct fit is important for comfort and movement. B2B buyers should define size charts, target markets and measurement standards before sampling.</p><h2>Private Label Riding Suits</h2><p>2SB Wears manufactures riding suits for brands and distributors with custom branding and OEM/private label support. <a href="category.php?slug=motorbike-suits">View riding suits</a> or <a href="request-a-quote.php">request a quote</a>.</p>','A Complete Guide to Motorcycle Riding Suits – 2SB Wears','Complete guide to motorcycle riding suits: one-piece vs two-piece, materials, fit and private label sourcing considerations.'],
];
$findP = $pdo->prepare('SELECT id FROM blogs WHERE slug=? LIMIT 1');
$updP = $pdo->prepare('UPDATE blogs SET title=?,excerpt=?,content=?,status=?,publish_at=?,seo_title=?,meta_description=?,index_status=?,updated_at=? WHERE slug=?');
$insP = $pdo->prepare('INSERT INTO blogs (category_name,title,slug,excerpt,content,featured_image,featured_alt,author_name,status,publish_at,seo_title,meta_description,canonical_url,og_title,og_description,index_status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
foreach ($posts as $p) {
  [$title,$slug,$excerpt,$content,$seo,$meta] = $p;
  $findP->execute([$slug]);
  if ($findP->fetch()) { $updP->execute([$title,$excerpt,$content,'published',$now,$seo,$meta,'index',$now,$slug]); echo "post updated $slug\n"; }
  else { $insP->execute(['Guides',$title,$slug,$excerpt,$content,'images/hero.jpg',$title,'2SB Wears','published',$now,$seo,$meta,'',$seo,$meta,'index',$now,$now]); echo "post created $slug\n"; }
}
echo "done\n";
