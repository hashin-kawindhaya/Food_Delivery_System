# DishRun – PHP Food Delivery System

## Setup (XAMPP / WAMP / any PHP 8+ with MySQL)
1. Copy the `food-delivery` folder into `htdocs` (XAMPP) or `www` (WAMP).
2. Open phpMyAdmin → Import → choose `database.sql`.
3. Edit DB credentials in `config.php` if needed.
4. Visit http://localhost/food-delivery/ and sign up.
5. Make yourself admin (phpMyAdmin → SQL):
   UPDATE users SET role='admin' WHERE email='you@example.com';
   Log out and back in to see the Admin link.

## Features
- Register / login / logout with password hashing, CSRF protection, session-ID regeneration and login throttling
- Restaurant search, menus, cart (one restaurant at a time), checkout with cash/card on delivery
- Prices re-checked from the database at checkout; orders saved in a transaction
- Order history with live status; customers can cancel pending orders
- Admin: stats, order filtering, status updates, add/open/close restaurants, add items, mark sold out
