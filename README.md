# ReMobile – Second-Hand Mobile Marketplace

A complete Second-Hand Mobile Marketplace built with HTML5, CSS3, Bootstrap 5,
JavaScript, Core PHP (MySQLi) and MySQL. Built as a BCA final year project.

## Setup Instructions (XAMPP)

1. Copy the entire `ReMobile` folder into `xampp/htdocs/`, so the path looks like:
   `xampp/htdocs/ReMobile/`
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and import the file
   `database/remobile.sql`. This creates the `remobile` database with all
   tables, sample brands/categories, and two demo accounts.
3b. Also import, in order, these two non-destructive migration files (each
    only adds columns/tables and is safe to run on top of step 3):
    - `database/messaging-migration.sql` — messaging read-tracking + per-seller contact permissions
    - `database/reservation-notifications-migration.sql` — reservation request workflow + notifications
4. Because MySQL cannot run PHP's `password_hash()` function, the demo
   accounts are inserted with placeholder passwords. Open this URL **once**
   in your browser to activate them:

   `http://localhost/ReMobile/setup-passwords.php`

5. Visit `http://localhost/ReMobile/` — the site is ready to use.

## Demo Accounts (after running setup-passwords.php)

| Role     | Email                | Password     |
|----------|-----------------------|---------------|
| Admin    | admin@remobile.com    | Admin@123     |
| Customer | john@example.com      | Customer@123  |

## Project Structure

```
ReMobile/
├── admin/              Admin panel (dashboard, users, brands, categories, mobiles)
├── assets/              css / js / images
├── config/
│   └── database.php     The ONLY database connection file
├── database/
│   ├── remobile.sql                              Full database schema + sample data
│   ├── messaging-migration.sql                    Messaging read-tracking + contact permissions
│   └── reservation-notifications-migration.sql    Reservation requests + notifications
├── includes/             Reusable header, navbar, sidebar, footer, functions, auth-check
├── uploads/              Uploaded mobile listing photos
├── index.php             Home page
├── login.php / register.php / logout.php
├── forgot-password.php / change-password.php / profile.php
├── add-mobile.php / edit-mobile.php / delete-mobile.php / my-listings.php
├── mobile-details.php / search.php
├── about.php / contact.php / 404.php
└── setup-passwords.php   One-time helper (delete after first run)
```

## Key Features

- Secure authentication with `password_hash()` / `password_verify()`
- Sessions for login state, "Remember Me" cookies for 30-day auto-login
- Full CRUD for Users, Brands, Categories and Mobile listings
- Admin dashboard with live statistics
- Search & filter mobiles by brand, category, price, RAM, storage, condition
- Image upload for listings with safe filename handling
- All database queries use **prepared statements** (no SQL injection)
- All output is escaped with `htmlspecialchars()` (no XSS)
- Fully responsive Bootstrap 5 UI

## Notes

- Only one database connection file exists: `config/database.php`.
- After confirming the demo accounts work, you may delete
  `setup-passwords.php` for extra security (optional).
