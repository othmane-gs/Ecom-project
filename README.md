# DuoShop Project

A dual-interface e-commerce application demonstrating Native PHP and Symfony sharing a single database.

## Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Composer

## Project Structure

- `ecom-client/`: Native PHP application (Catalog, Cart, Checkout).
- `ecom-admin/`: Symfony application (Order History, Admin Management).
- `database.sql`: Database schema and seed data.

## Setup Instructions

### 1. Database Setup

1. Make sure your MySQL server is running.
2. Create the database and tables using the provided script:
   ```bash
   mysql -u root < database.sql
   ```
   *Note: If your MySQL root user has a password, add `-p` and enter it when prompted.*

### 2. Native PHP App (`ecom-client`)

1. Navigate to the client directory:
   ```bash
   cd ecom-client
   ```
2. Configure database credentials in `config/db.php` if they differ from default (`root`, no password).
3. Start the built-in PHP server:
   ```bash
   php -S localhost:3000 -t public
   ```
4. Access the app at [º7J](http://localhost:3000).

### 3. Symfony Admin App (`ecom-admin`)

1. Navigate to the admin directory:
   ```bash
   cd ecom-admin
   ```
2. Install dependencies (if not already installed):
   ```bash
   composer install
   ```
3. The `.env` file is already configured for the shared `shop_project` database (MySQL).
4. Start the Symfony server:
   ```bash
   symfony server:start
   # OR use the internal PHP server
   php -S localhost:8001 -t public
   ```
5. Access the app at [http://localhost:8001](http://localhost:8001).

## Credentials 

DO NOT use these in production.

- **Admin User**: `admin@test.com` / `password`

## Features

- **Storefront (Native PHP)**: Browse products, add to cart, checkout (simulated email), login/register.
- **Admin (Symfony)**: View all orders, change order status (paid/shipped/cancelled).
- **User Dashboard (Symfony)**: View personal order history.
