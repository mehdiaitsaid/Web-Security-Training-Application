# ShopLab

**ShopLab** is a native PHP and MySQL e-commerce web application designed for isolated academic web application security laboratories. It presents a standard online electronics store with customer browsing, product search, customer reviews, user profiles, and an administration dashboard.

## Technology Stack

- **Backend:** PHP 8.x (native PHP, no external frameworks)
- **Database:** MySQL 8.x (`mysqli` extension)
- **Frontend:** HTML5, CSS3, Bootstrap 5, Bootstrap Icons, Vanilla JavaScript
- **Web Server:** Apache (or PHP built-in server for local testing)

## System Requirements

- PHP 8.0 or higher with `mysqli` and `mbstring` extensions enabled
- MySQL 8.0+ (or compatible MySQL server)
- Apache HTTP Server (2.4+) with `mod_php` or PHP-FPM

## Project Directory Structure

```text
shoplab/
├── index.php
├── login.php
├── logout.php
├── register.php
├── products.php
├── product.php
├── profile.php
├── setup.php
├── admin/
│   ├── login.php
│   ├── index.php
│   ├── products.php
│   ├── users.php
│   └── comments.php
├── config/
│   ├── database.php
│   └── app.php
├── includes/
│   ├── header.php
│   ├── navbar.php
│   ├── footer.php
│   ├── auth.php
│   └── functions.php
├── actions/
│   ├── add-comment.php
│   ├── add-product.php
│   ├── update-product.php
│   └── delete-product.php
├── assets/
│   ├── css/style.css
│   ├── js/app.js
│   └── images/
├── .gitignore
└── README.md
```

## MySQL Connection Configuration

Database connection parameters are defined in `config/database.php`:

- **Host:** `127.0.0.1`
- **Port:** `3306`
- **Database:** `shoplab_db`
- **User:** `root`
- **Password:** `rootpassword`

Update `config/database.php` if your local MySQL server uses different credentials.

## Apache Configuration

Point an Apache `VirtualHost` `DocumentRoot` to the `shoplab/` directory:

```apache
<VirtualHost *:80>
    ServerName shoplab.local
    DocumentRoot "/path/to/shoplab"

    <Directory "/path/to/shoplab">
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
```

If deploying in a subdirectory (for example `http://localhost/shoplab/`), set `'base_url' => '/shoplab'` in `config/app.php`.

## Database Initialization (`setup.php`)

1. Ensure MySQL is running.
2. Open `http://localhost/setup.php` in your browser.
3. `setup.php` automatically creates the `shoplab_db` database, builds the `users`, `products`, `comments`, and `credit_cards` tables with foreign keys, and seeds fictional users, products, comments, and synthetic payment records inside database transactions.
4. Click **Open ShopLab** to launch the storefront.

Repeated visits to `setup.php` are idempotent and will not duplicate existing records.

## Launching Locally (PHP Built-in Server)

For quick local verification without Apache:

```bash
php -S 127.0.0.1:8000 -t shoplab
```

Then open `http://127.0.0.1:8000/setup.php` to initialize the database.

## Instructor Configuration (`config/app.php`)

`config/app.php` provides centralized settings for instructors:

- `app_name`: Display name of the store (`ShopLab`).
- `base_url`: URL prefix if hosted in a subdirectory (empty string for root).
- `currency`: Default display currency (`MAD`).
- `lab_mode`: Master switch (`true` enables configured training behaviors; `false` enforces secure behavior across all modules).
- `exercises`: Independent toggles for `admin_login_sqli`, `product_search_sqli`, `stored_xss_comments`, and `session_demo`.
- `allow_db_reset`: Enables or disables the database reset action in `setup.php`.
- `debug_mode`: Controls whether detailed SQL error messages are shown.
- `restrict_to_localhost`: Restricts access to `127.0.0.1` and `::1` when `lab_mode` is enabled.

## Database Reset Instructions

When `allow_db_reset` is set to `true` in `config/app.php`:

1. Navigate to `setup.php`.
2. Click **Reset Database** and confirm in the modal dialog.
3. All tables are dropped, recreated, and re-seeded with the initial dataset, and any disposable laboratory session tokens are cleared.

## Laboratory Isolation Requirements

- Deploy ShopLab **only** in an isolated local or classroom virtual environment.
- Keep `restrict_to_localhost` enabled unless operating inside an isolated private lab network.
- Never expose an intentionally vulnerable configuration to the public internet.
- All user accounts and payment records in `credit_cards` are strictly fictional and synthetic; never enter real personal or financial data.
