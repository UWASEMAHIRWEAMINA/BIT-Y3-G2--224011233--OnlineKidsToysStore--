# Online Kids Toys Store System

## Introduction
E-commerce website for children's toys built with PHP, MySQL, HTML, CSS, JS.

## Features
Customer: register, login, browse, search, filter, cart, checkout, orders.
Admin: responsive dashboard, dynamic store statistics, low-stock alerts, and paginated CRUD for users, toys, orders, and order items. Administrators can filter and search records, update orders through Pending, Processing, Shipped, Delivered, or Cancelled, and review recent orders.

## Tech
HTML5, CSS3, Vanilla JS, PHP (native), MySQL, PDO.

## Requirements
XAMPP (Apache + MySQL + PHP).

## Installation
1. Copy folder to C:\xampp\htdocs\online-kids-toys-store
2. Start Apache and MySQL in XAMPP.
3. Import database/schema.sql then database/seed.sql via phpMyAdmin.
4. Update config/database.php if needed.
5. Open http://localhost/online-kids-toys-store/public/index.php

## Credentials
Admin: admin@kidstoys.com / Admin@123
Customer: john@example.com / Customer@123

## Admin verification
1. Sign in with the admin account and open `http://localhost/online-kids-toys-store/admin/dashboard.php`.
2. Use the sidebar to create, search/filter, edit, and delete a user and toy. Deletions require confirmation; users cannot delete their own active admin account, and toys referenced by an order cannot be deleted.
3. Create an order, change its status from the Orders page, and open its details. Add, edit, and delete an order item from Order items; the parent order total is recalculated after each change.
4. Confirm the dashboard counts/sales and recent orders change after adding records. Set a toy's stock below 10 to see the low-stock notification; the Toys page has a low-stock filter.
5. Test CSRF handling by submitting an admin form without its `csrf_token`; the write must be rejected. Sign in as a customer and request an `/admin/` URL; access must be denied.

## Security
password_hash, password_verify, PDO prepared statements, CSRF tokens, session regeneration, RBAC, transactions.

DEMO VIDEO
(https://drive.google.com/file/d/1JZST8urqnjZyrYi5D2aVYkQDv7eGupQU/view?usp=sharing)
