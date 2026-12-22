# 2SB Wears – B2B Motorcycle Gear Website + CMS

Source code for the 2SB Wears B2B motorcycle gear website ([2sbwears.com](https://www.2sbwears.com)) and its PHP/MySQL admin CMS. The site is built for wholesale, OEM and private label inquiries — no retail prices, cart, reviews or ratings.

## Project Structure

- `index.php` – homepage
- `category.php`, `shop.php` – category and all-categories/search pages
- `product.php` – product pages (specifications, FAQs, quote form, related products)
- `buyers-guide.php` – B2B motorcycle gear buyers guide (under Resources menu)
- Static service pages: `about.php`, `our-process.php`, `manufacturing.php`, `oem-private-label.php`, `bulk-orders.php`, `partnerships.php`, `request-a-quote.php`, `contact.php`, etc.
- `blog.php`, `blog-post.php` – blog listing and posts
- `search-suggest.php` – live product/category search suggestions (JSON)
- `includes/` – configuration, database connection, shared helpers, header/footer
- `admin/` – DB-driven admin CMS (products, categories, pages, blogs, inquiries, media, SEO, settings, users)
- `css/style.css`, `js/main.js`, `images/`, `uploads/`
- `.htaccess` – clean URL routing and performance settings

## Local Development

Copy the project into your XAMPP web root (for example `C:\xampp\htdocs\2sb-homepage`) and open:

```
http://localhost/2sb-homepage/
```

The database schema and seed defaults are in `install_db.php`.

## Configuration

Database settings are loaded in `includes/config.php`:

- Local (`localhost` / `127.0.0.1`): defaults to `127.0.0.1`, database `2sb_wears`, user `root`, empty password.
- Production: database/user defaults are defined in `config.php`, while **the database password must be provided through the `DB_PASS` environment variable**. Do not commit real credentials to the repository.

You can also override `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PORT`, `APP_ENV` and `BASE_URL` with environment variables.

## Notes

- Product images are uploaded through the admin panel and stored in `uploads/` (ignored by Git).
- Frontend asset links use `filemtime()` cache busting for CSS/JS.
