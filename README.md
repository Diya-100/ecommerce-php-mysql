# MyShop BD — PHP + MySQL E-commerce Website

A complete, deploy-ready e-commerce website built with plain PHP (PDO/MySQLi-free,
uses PDO) and MySQL. No framework required — it runs on any standard cPanel /
shared hosting environment such as **XionBD**.

## Features

**Storefront (customer-facing, no login required)**
- Product catalog with search and category filter
- Product detail pages
- Session-based shopping cart (add / update quantity / remove)
- Checkout form that collects customer name, email, phone, delivery address,
  city, payment method, and notes
- Stock is re-validated and decremented inside a database transaction when an
  order is placed (prevents overselling)
- Order confirmation page with an order number

**Admin panel** (`/admin`)
- Secure login (bcrypt-hashed password, brute-force lockout, CSRF protection)
- Dashboard with key stats (orders, revenue, low stock)
- Add / edit / delete products, including picture upload, description,
  price, stock, category, and active/inactive status
- Product images are validated (real MIME-type + `getimagesize` check, size
  limit) before being saved, and the uploads folder cannot execute scripts
- View every order, including full customer details captured at checkout
  (name, email, phone, address, city, payment method, notes) and the exact
  items/quantities/prices ordered
- Update order status: pending → processing → shipped → completed / cancelled

## Tech stack
- PHP 8.x (uses only core PHP + PDO — no Composer dependencies needed)
- MySQL 5.7+ / MariaDB
- No JavaScript framework — plain CSS/JS, works without JS (progressive
  enhancement only)

---

## 1. Local files overview

```
ecommerce/
├── admin/                  Admin panel (login, dashboard, products, orders)
│   └── includes/
├── assets/                 CSS, JS, placeholder image
├── config/
│   ├── config.php          Site settings (BASE_URL, currency, shipping fees)
│   └── db.php               Database connection (EDIT THIS on the server)
├── includes/                Shared PHP helpers + storefront header/footer
├── uploads/                 Product images are stored here (auto-created)
├── database.sql             Import this into MySQL first
├── index.php, product.php, cart.php, checkout.php, ...   Storefront pages
└── .htaccess                 Security hardening
```

---

## 2. Deploying to XionBD (cPanel hosting)

### Step 1 — Create the database
1. Log in to your XionBD **cPanel**.
2. Open **MySQL® Databases**.
3. Create a new database, e.g. `cpaneluser_shop`.
4. Create a new database user with a strong password, e.g. `cpaneluser_shopadm`.
5. Add the user to the database and grant **ALL PRIVILEGES**.

### Step 2 — Import the schema
1. Open **phpMyAdmin** from cPanel.
2. Select the database you just created.
3. Click **Import**, choose `database.sql` from this project, and run it.
4. This creates all tables and inserts:
   - A default admin account — username `admin`, password `Admin@123`
   - Sample categories and 3 sample products (safe to delete later from the
     admin panel)

### Step 3 — Upload the files
1. Open **File Manager** in cPanel (or use FTP/SFTP with FileZilla).
2. Go to `public_html` (upload to the root if this is your main domain), or
   into a subfolder like `public_html/shop` if you want it at
   `yourdomain.com/shop`.
3. Upload **everything** in this `ecommerce/` folder (all files and folders)
   preserving the folder structure.
4. Make sure the `uploads/` folder exists and is writable. In File Manager,
   right-click `uploads` → Permissions → set to `755` (or `775` if uploads
   fail with a permissions error).

### Step 4 — Configure the database connection
Edit `config/db.php` on the server (File Manager → Edit) and fill in the real
values from Step 1:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'cpaneluser_shop');
define('DB_USER', 'cpaneluser_shopadm');
define('DB_PASS', 'the-password-you-set');
```

### Step 5 — Configure the site
Edit `config/config.php`:
- `BASE_URL` — set to `/` if installed at the domain root, or `/shop/` if
  installed in a subfolder.
- `SITE_NAME`, `CURRENCY_SYMBOL`, and the shipping fee constants — adjust to
  your business.
- `APP_DEBUG` — leave as `false` on the live server (only set to `true`
  temporarily if you need to see PHP error details while debugging).

### Step 6 — Secure the admin account
1. Visit `https://yourdomain.com/admin/login.php`.
2. Log in with `admin` / `Admin@123`.
3. **Immediately change this password.** The easiest way:
   - Run this PHP snippet once (locally or via a throwaway script) to
     generate a new bcrypt hash:
     ```php
     <?php echo password_hash('YourNewStrongPassword', PASSWORD_BCRYPT);
     ```
   - Copy the resulting hash, then in phpMyAdmin run:
     ```sql
     UPDATE admins SET password = 'PASTE_HASH_HERE' WHERE username = 'admin';
     ```

### Step 7 — Enable HTTPS (recommended)
In cPanel, install a free **AutoSSL / Let's Encrypt** certificate (usually
under "SSL/TLS Status" or "Security"). Once active, uncomment the HTTPS
redirect block at the bottom of the root `.htaccess` file.

### Step 8 — Go live checklist
- [ ] `config/db.php` has correct live database credentials
- [ ] `config/config.php` → `BASE_URL` matches your actual install path
- [ ] `config/config.php` → `APP_DEBUG` is `false`
- [ ] Default admin password has been changed
- [ ] `uploads/` folder is writable (permissions 755/775)
- [ ] Sample products either kept or removed from the admin panel
- [ ] HTTPS is enabled

That's it — the store is live.

---

## 3. Running locally for development (optional)

If you want to test on your own computer before uploading:

1. Install PHP 8.x and MySQL/MariaDB, or use a stack like XAMPP/WAMP/Laragon.
2. Create a database and import `database.sql` (same as Step 1/2 above).
3. Edit `config/db.php` with your local database credentials.
4. From the project folder, run PHP's built-in server:
   ```
   php -S localhost:8000
   ```
5. Visit `http://localhost:8000/index.php` for the storefront and
   `http://localhost:8000/admin/login.php` for the admin panel.

---

## 4. Notes on how things work

- **No customer accounts.** The cart is stored in the PHP session; customer
  details are collected fresh at checkout and saved with the order. This
  keeps things simple while still giving the admin everything needed to
  fulfill the order. (If you later want customer accounts/order history,
  that can be added as a separate `customers` table + login flow.)
- **Stock control.** When an order is placed, the code locks each product
  row (`SELECT ... FOR UPDATE`), rechecks stock, inserts the order, inserts
  order items, and decrements stock — all inside one database transaction.
  If anything fails, the whole order is rolled back.
- **Image uploads** are verified using PHP's `finfo` (real MIME type) and
  `getimagesize()` (proves it's a genuine image), not just the file
  extension. The `uploads/.htaccess` file also blocks any script from ever
  being executed from that folder as a second layer of protection.
- **CSRF protection** is applied to every form that changes data (cart
  actions, checkout, admin login, product create/edit/delete, order status
  updates).
