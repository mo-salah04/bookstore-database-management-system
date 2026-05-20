-- Example SQL queries for reports, search, cart, and checkout testing
USE bookstore_db;

-- 1) Advanced book search by title/author/category/publisher
SELECT
    b.ISBN,
    b.Book_Title,
    b.Category,
    b.Book_Quantity,
    b.Book_Threshold,
    b.Selling_price,
    p.Publisher_Name,
    GROUP_CONCAT(a.Author SEPARATOR ', ') AS Authors
FROM Book b
JOIN Publishers p ON b.Publisher_ID = p.Publisher_ID
LEFT JOIN Authors a ON b.ISBN = a.ISBN
WHERE b.ISBN LIKE '%'
  AND b.Book_Title LIKE '%SQL%'
  AND b.Category LIKE '%'
  AND p.Publisher_Name LIKE '%'
GROUP BY b.ISBN
HAVING Authors LIKE '%Alan%'
ORDER BY b.Book_Title;

-- 2) Total sales for books in the previous month
SELECT
    COUNT(*) AS total_orders,
    COALESCE(SUM(co.Customer_Order_Total_Price), 0) AS total_revenue,
    COALESCE(SUM(oi.Quantity_of_item_for_an_order), 0) AS books_sold
FROM Customers_Orders co
LEFT JOIN Order_items oi ON co.Customers_Order_ID = oi.Customers_Order_ID
WHERE co.Customer_Order_Date >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 1 MONTH)
  AND co.Customer_Order_Date < DATE_FORMAT(NOW(), '%Y-%m-01');

-- 3) Total sales for a specific date
SELECT
    COUNT(*) AS total_orders,
    COALESCE(SUM(co.Customer_Order_Total_Price), 0) AS total_revenue,
    COALESCE(SUM(oi.Quantity_of_item_for_an_order), 0) AS books_sold
FROM Customers_Orders co
LEFT JOIN Order_items oi ON co.Customers_Order_ID = oi.Customers_Order_ID
WHERE DATE(co.Customer_Order_Date) = '2025-12-28';

-- 4) Top 5 customers in the last 3 months
SELECT
    c.Customer_Username,
    c.Customer_Email,
    c.Customer_FN,
    c.Customer_LN,
    COUNT(co.Customers_Order_ID) AS total_orders,
    SUM(co.Customer_Order_Total_Price) AS total_spent
FROM Customers_Orders co
JOIN Customer c ON co.Customer_Email = c.Customer_Email
WHERE co.Customer_Order_Date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
GROUP BY c.Customer_Email, c.Customer_Username, c.Customer_FN, c.Customer_LN
ORDER BY total_spent DESC
LIMIT 5;

-- 5) Top 10 selling books in the last 3 months
SELECT
    b.ISBN,
    b.Book_Title,
    b.Category,
    SUM(oi.Quantity_of_item_for_an_order) AS total_copies_sold,
    SUM(oi.Quantity_of_item_for_an_order * oi.Unit_price) AS revenue
FROM Order_items oi
JOIN Customers_Orders co ON oi.Customers_Order_ID = co.Customers_Order_ID
JOIN Book b ON oi.ISBN = b.ISBN
WHERE co.Customer_Order_Date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
GROUP BY b.ISBN, b.Book_Title, b.Category
ORDER BY total_copies_sold DESC
LIMIT 10;

-- 6) Total number of replenishment orders for a specific book
SELECT
    b.Book_Title,
    b.ISBN,
    COUNT(*) AS times_restocked,
    SUM(lo.Quantity) AS total_quantity_ordered
FROM Library_Books_order lo
JOIN Book b ON lo.ISBN = b.ISBN
WHERE lo.ISBN = '9781492057611'
GROUP BY b.ISBN, b.Book_Title;

-- 7) Add a book to a customer cart
INSERT INTO Cart_Item (Customer_Email, ISBN, Item_Book_Quantity)
VALUES ('mohammed@example.com', '9780131103627', 1)
ON DUPLICATE KEY UPDATE Item_Book_Quantity = Item_Book_Quantity + VALUES(Item_Book_Quantity);

-- 8) Process checkout using the stored procedure
CALL sp_Customer_Checkout('mohammed@example.com', '4111111111111111', '2028-12-01');

-- 9) Confirm a pending publisher replenishment order
CALL sp_Admin_Confirm_Order(1);
