-- Bookstore Database Project Schema
-- Compatible with MySQL / MariaDB (XAMPP phpMyAdmin)

DROP DATABASE IF EXISTS bookstore_db;
CREATE DATABASE bookstore_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bookstore_db;

CREATE TABLE Publishers (
    Publisher_ID INT AUTO_INCREMENT PRIMARY KEY,
    Publisher_Name VARCHAR(150) NOT NULL UNIQUE,
    Publisher_Address VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE Publisher_Phone (
    Publisher_ID INT NOT NULL,
    Publisher_Phone VARCHAR(20) NOT NULL,
    PRIMARY KEY (Publisher_ID, Publisher_Phone),
    CONSTRAINT fk_publisher_phone_publisher
        FOREIGN KEY (Publisher_ID) REFERENCES Publishers(Publisher_ID)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Book (
    ISBN VARCHAR(20) PRIMARY KEY,
    Book_Title VARCHAR(200) NOT NULL,
    Category ENUM('Science','Art','Religion','History','Geography','Romance','Fantasy','Drama','Computer Science','Programming','Database','Other') NOT NULL DEFAULT 'Other',
    Publisher_ID INT NOT NULL,
    Publication_Year INT,
    Book_Quantity INT NOT NULL DEFAULT 0,
    Book_Threshold INT NOT NULL DEFAULT 5,
    Selling_price DECIMAL(10,2) NOT NULL,
    CONSTRAINT chk_book_quantity CHECK (Book_Quantity >= 0),
    CONSTRAINT chk_book_threshold CHECK (Book_Threshold >= 0),
    CONSTRAINT chk_book_price CHECK (Selling_price >= 0),
    CONSTRAINT chk_publication_year CHECK (Publication_Year IS NULL OR Publication_Year BETWEEN 1000 AND 2100),
    CONSTRAINT fk_book_publisher
        FOREIGN KEY (Publisher_ID) REFERENCES Publishers(Publisher_ID)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Authors (
    ISBN VARCHAR(20) NOT NULL,
    Author VARCHAR(150) NOT NULL,
    PRIMARY KEY (ISBN, Author),
    CONSTRAINT fk_authors_book
        FOREIGN KEY (ISBN) REFERENCES Book(ISBN)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Customer (
    Customer_Email VARCHAR(150) PRIMARY KEY,
    Customer_Username VARCHAR(100) NOT NULL UNIQUE,
    Customer_Password VARCHAR(255) NOT NULL,
    Customer_FN VARCHAR(100) NOT NULL,
    Customer_LN VARCHAR(100) NOT NULL,
    Customer_Address VARCHAR(255),
    Customer_Phone VARCHAR(20)
) ENGINE=InnoDB;

CREATE TABLE Admin (
    Admin_Username VARCHAR(100) PRIMARY KEY,
    Admin_Email VARCHAR(150) NOT NULL UNIQUE,
    Admin_Password VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE Cart_Item (
    Customer_Email VARCHAR(150) NOT NULL,
    ISBN VARCHAR(20) NOT NULL,
    Item_Book_Quantity INT NOT NULL DEFAULT 1,
    PRIMARY KEY (Customer_Email, ISBN),
    CONSTRAINT chk_cart_quantity CHECK (Item_Book_Quantity > 0),
    CONSTRAINT fk_cart_customer
        FOREIGN KEY (Customer_Email) REFERENCES Customer(Customer_Email)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cart_book
        FOREIGN KEY (ISBN) REFERENCES Book(ISBN)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Customers_Orders (
    Customers_Order_ID INT AUTO_INCREMENT PRIMARY KEY,
    Customer_Email VARCHAR(150) NOT NULL,
    Customer_Order_Total_Price DECIMAL(10,2) NOT NULL DEFAULT 0,
    Customer_Order_Date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Customer_Credit_Card_No VARCHAR(20),
    Customer_Credit_Card_Expiry_Date DATE,
    CONSTRAINT chk_order_total CHECK (Customer_Order_Total_Price >= 0),
    CONSTRAINT fk_customer_orders_customer
        FOREIGN KEY (Customer_Email) REFERENCES Customer(Customer_Email)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Order_items (
    Customers_Order_ID INT NOT NULL,
    ISBN VARCHAR(20) NOT NULL,
    Quantity_of_item_for_an_order INT NOT NULL,
    Unit_price DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (Customers_Order_ID, ISBN),
    CONSTRAINT chk_order_item_qty CHECK (Quantity_of_item_for_an_order > 0),
    CONSTRAINT chk_order_item_price CHECK (Unit_price >= 0),
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (Customers_Order_ID) REFERENCES Customers_Orders(Customers_Order_ID)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_book
        FOREIGN KEY (ISBN) REFERENCES Book(ISBN)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Library_Books_order (
    Books_Order_ID INT AUTO_INCREMENT PRIMARY KEY,
    ISBN VARCHAR(20) NOT NULL,
    Publisher_ID INT NOT NULL,
    Quantity INT NOT NULL DEFAULT 50,
    Order_Date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Order_status ENUM('Pending','Confirmed','Canceled') NOT NULL DEFAULT 'Pending',
    CONSTRAINT chk_library_order_qty CHECK (Quantity > 0),
    CONSTRAINT fk_library_order_book
        FOREIGN KEY (ISBN) REFERENCES Book(ISBN)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_library_order_publisher
        FOREIGN KEY (Publisher_ID) REFERENCES Publishers(Publisher_ID)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

DELIMITER $$

CREATE TRIGGER trg_book_before_update_no_negative_stock
BEFORE UPDATE ON Book
FOR EACH ROW
BEGIN
    IF NEW.Book_Quantity < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error: Insufficient stock. Transaction aborted.';
    END IF;
END$$

CREATE TRIGGER trg_book_after_update_auto_replenishment
AFTER UPDATE ON Book
FOR EACH ROW
BEGIN
    IF NEW.Book_Quantity < NEW.Book_Threshold
       AND OLD.Book_Quantity >= OLD.Book_Threshold
       AND NOT EXISTS (
           SELECT 1
           FROM Library_Books_order
           WHERE ISBN = NEW.ISBN AND Order_status = 'Pending'
       ) THEN
        INSERT INTO Library_Books_order (ISBN, Publisher_ID, Quantity, Order_Date, Order_status)
        VALUES (NEW.ISBN, NEW.Publisher_ID, 50, NOW(), 'Pending');
    END IF;
END$$

CREATE TRIGGER trg_library_order_after_confirm_add_stock
AFTER UPDATE ON Library_Books_order
FOR EACH ROW
BEGIN
    IF OLD.Order_status <> 'Confirmed' AND NEW.Order_status = 'Confirmed' THEN
        UPDATE Book
        SET Book_Quantity = Book_Quantity + NEW.Quantity
        WHERE ISBN = NEW.ISBN;
    END IF;
END$$

CREATE TRIGGER trg_order_items_after_insert_decrease_stock
AFTER INSERT ON Order_items
FOR EACH ROW
BEGIN
    UPDATE Book
    SET Book_Quantity = Book_Quantity - NEW.Quantity_of_item_for_an_order
    WHERE ISBN = NEW.ISBN;
END$$

CREATE PROCEDURE sp_Admin_Confirm_Order(IN p_Books_Order_ID INT)
BEGIN
    UPDATE Library_Books_order
    SET Order_status = 'Confirmed'
    WHERE Books_Order_ID = p_Books_Order_ID
      AND Order_status = 'Pending';
END$$

CREATE PROCEDURE sp_Customer_Checkout(
    IN p_Customer_Email VARCHAR(150),
    IN p_CardNo VARCHAR(20),
    IN p_CardExpiry DATE
)
BEGIN
    DECLARE v_Order_ID INT;
    DECLARE v_Total DECIMAL(10,2);
    DECLARE v_Invalid_Items INT DEFAULT 0;

    START TRANSACTION;

    SELECT COUNT(*)
    INTO v_Invalid_Items
    FROM Cart_Item ci
    JOIN Book b ON ci.ISBN = b.ISBN
    WHERE ci.Customer_Email = p_Customer_Email
      AND ci.Item_Book_Quantity > b.Book_Quantity;

    IF v_Invalid_Items > 0 THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error: one or more cart items exceed available stock.';
    END IF;

    SELECT COALESCE(SUM(ci.Item_Book_Quantity * b.Selling_price), 0)
    INTO v_Total
    FROM Cart_Item ci
    JOIN Book b ON ci.ISBN = b.ISBN
    WHERE ci.Customer_Email = p_Customer_Email;

    IF v_Total = 0 THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error: cart is empty.';
    END IF;

    INSERT INTO Customers_Orders
        (Customer_Email, Customer_Order_Total_Price, Customer_Order_Date, Customer_Credit_Card_No, Customer_Credit_Card_Expiry_Date)
    VALUES
        (p_Customer_Email, v_Total, NOW(), p_CardNo, p_CardExpiry);

    SET v_Order_ID = LAST_INSERT_ID();

    INSERT INTO Order_items
        (Customers_Order_ID, ISBN, Quantity_of_item_for_an_order, Unit_price)
    SELECT
        v_Order_ID,
        ci.ISBN,
        ci.Item_Book_Quantity,
        b.Selling_price
    FROM Cart_Item ci
    JOIN Book b ON ci.ISBN = b.ISBN
    WHERE ci.Customer_Email = p_Customer_Email;

    DELETE FROM Cart_Item
    WHERE Customer_Email = p_Customer_Email;

    COMMIT;
END$$

DELIMITER ;

-- Default admin account used by setup_admin.php/login.php
-- username: admin | password: admin123
INSERT INTO Admin (Admin_Username, Admin_Email, Admin_Password)
VALUES ('admin', 'admin@bookstore.com', SHA2('admin123', 256))
ON DUPLICATE KEY UPDATE Admin_Email = VALUES(Admin_Email);
