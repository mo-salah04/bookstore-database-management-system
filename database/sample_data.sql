-- Optional sample data for testing the bookstore project
USE bookstore_db;

INSERT INTO Publishers (Publisher_Name, Publisher_Address) VALUES
('Pearson', 'London, UK'),
('O''Reilly Media', 'Sebastopol, USA'),
('McGraw Hill', 'New York, USA')
ON DUPLICATE KEY UPDATE Publisher_Address = VALUES(Publisher_Address);

INSERT INTO Publisher_Phone (Publisher_ID, Publisher_Phone) VALUES
(1, '+441234567890'),
(2, '+18005550123'),
(3, '+12125550111')
ON DUPLICATE KEY UPDATE Publisher_Phone = VALUES(Publisher_Phone);

INSERT INTO Book (ISBN, Book_Title, Category, Publisher_ID, Publication_Year, Book_Quantity, Book_Threshold, Selling_price) VALUES
('9780131103627', 'The C Programming Language', 'Programming', 1, 1988, 12, 5, 650.00),
('9781492057611', 'Learning SQL', 'Database', 2, 2020, 8, 4, 520.00),
('9780073523323', 'Database System Concepts', 'Database', 3, 2019, 6, 3, 700.00),
('9780132350884', 'Clean Code', 'Programming', 1, 2008, 10, 5, 610.00)
ON DUPLICATE KEY UPDATE Book_Title = VALUES(Book_Title);

INSERT INTO Authors (ISBN, Author) VALUES
('9780131103627', 'Brian W. Kernighan'),
('9780131103627', 'Dennis M. Ritchie'),
('9781492057611', 'Alan Beaulieu'),
('9780073523323', 'Abraham Silberschatz'),
('9780073523323', 'Henry F. Korth'),
('9780132350884', 'Robert C. Martin')
ON DUPLICATE KEY UPDATE Author = VALUES(Author);

INSERT INTO Customer (Customer_Email, Customer_Username, Customer_Password, Customer_FN, Customer_LN, Customer_Address, Customer_Phone) VALUES
('mohammed@example.com', 'mohammed', SHA2('password123', 256), 'Mohammed', 'Hussain', 'Alexandria, Egypt', '01000000000'),
('customer@example.com', 'customer1', SHA2('password123', 256), 'Test', 'Customer', 'Cairo, Egypt', '01111111111')
ON DUPLICATE KEY UPDATE Customer_Username = VALUES(Customer_Username);

INSERT INTO Cart_Item (Customer_Email, ISBN, Item_Book_Quantity) VALUES
('mohammed@example.com', '9781492057611', 1),
('mohammed@example.com', '9780132350884', 2)
ON DUPLICATE KEY UPDATE Item_Book_Quantity = VALUES(Item_Book_Quantity);
