# Project Overview

This project is a database-driven online bookstore system. The report describes the ER diagram, schema, user roles, admin/customer features, SQL reports, and user interface screens.

## Core Database Entities

- `Customer`
- `Admin`
- `Book`
- `Authors`
- `Publishers`
- `Publisher_Phone`
- `Cart_Item`
- `Customers_Orders`
- `Order_items`
- `Library_Books_order`

## Important SQL Logic Added

The `database/schema.sql` file contains:

- Full table definitions
- Primary keys and foreign keys
- Check constraints
- Stored procedures
- Triggers for stock and replenishment automation
- A default admin account

The `database/example_queries.sql` file contains ready-to-run examples for:

- Advanced book search
- Sales reports
- Top customers
- Top selling books
- Cart insert
- Checkout procedure
- Replenishment confirmation procedure

## Code Review Fix

`setup_admin.php` was updated so the default admin password uses SHA-256 hashing, matching `login.php`, `register.php`, and `customer-profile.php`.
