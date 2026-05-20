# Bookstore Database Management System

A PHP + MySQL bookstore management system for a Database course final project. The system includes customer registration/login, book search, cart and checkout, customer order history, customer profile management, and an admin panel for inventory, replenishment orders, and analytical reports.

## Main Features

### Customer
- Register and log in as a customer
- Search books by ISBN, title, author, category, publisher, and availability
- Add books to cart
- Update or remove cart items
- Checkout using card information
- View previous orders and spending summary
- Edit profile information and change password

### Admin
- Admin dashboard with inventory and order statistics
- Add new books, publishers, and authors
- Manage books: search, edit, and delete
- Confirm or cancel publisher replenishment orders
- Generate reports, including:
  - Previous month sales
  - Specific day sales
  - Top 5 customers in the last 3 months
  - Top 10 selling books in the last 3 months
  - Replenishment count for a specific book

## Repository Structure

```text
.
├── database/
│   ├── schema.sql
│   ├── sample_data.sql
│   └── example_queries.sql
├── docs/
│   └── DB-ProjectF.pdf
├── *.php
├── *.html
├── README.md
└── .gitignore
```

## Database Setup

1. Open phpMyAdmin or MySQL CLI.
2. Import `database/schema.sql` first.
3. Optionally import `database/sample_data.sql` for testing.
4. Use `database/example_queries.sql` to test the main reports and stored procedures.

The default database name is:

```sql
bookstore_db
```

Default admin account from `schema.sql`:

```text
Username: admin
Password: admin123
```

## Local Run with XAMPP

1. Copy the project folder into `htdocs`.
2. Start Apache and MySQL from XAMPP.
3. Import the SQL files.
4. Open:

```text
http://localhost/DBProject/login.html
```

## Notes

- The project uses MySQLi prepared statements in the main user-input queries.
- Passwords are stored as SHA-256 hashes to match the existing login, registration, and profile code.
- The schema includes triggers and stored procedures used by the PHP pages:
  - `sp_Customer_Checkout`
  - `sp_Admin_Confirm_Order`
  - Stock decrease trigger after customer order items are inserted
  - Replenishment trigger when stock drops below threshold
  - Stock increase trigger when replenishment orders are confirmed

## Documentation

The full project report is available in:

```text
docs/DB-ProjectF.pdf
```
