-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 07:58 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `cherith_express`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_create_customer_booking` (IN `p_customer_id` INT, IN `p_staff_id` INT, IN `p_product_id` INT, IN `p_quantity` INT, IN `p_change_for` DECIMAL(10,2))   BEGIN
    DECLARE v_order_id INT;
    DECLARE v_msg VARCHAR(255);

    CALL txn_place_water_order(p_customer_id, p_staff_id, p_product_id, p_quantity, p_change_for, v_order_id, v_msg);

    SELECT v_order_id AS generated_order_id, v_msg AS transaction_result;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_generate_daily_remittance_report` (IN `p_report_date` DATE)   BEGIN
    SELECT 
        s.staff_id AS rider_id,
        s.full_name AS rider_name,
        COUNT(rl.delivery_id) AS total_orders_completed,
        IFNULL(SUM(od.quantity), 0) AS total_gallons_delivered,
        fn_get_rider_daily_remittance(s.staff_id, p_report_date) AS total_cash_remitted
    FROM staff s
    LEFT JOIN rider_logistics rl 
        ON s.staff_id = rl.staff_id 
        AND rl.status = 'Completed' 
        AND DATE(rl.delivery_time) = p_report_date
    LEFT JOIN order_detail od 
        ON rl.order_id = od.order_id
    WHERE s.role = 'Delivery Rider'
    GROUP BY s.staff_id, s.full_name
    ORDER BY total_cash_remitted DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_restock_gallon_inventory` (IN `p_product_id` INT, IN `p_added_qty` INT)   BEGIN
    IF p_added_qty <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Restock quantity must be greater than zero.';
    END IF;

    UPDATE product
    SET stock_quantity = stock_quantity + p_added_qty
    WHERE product_id = p_product_id;

    SELECT product_id, product_name, container_type, stock_quantity AS updated_stock
    FROM product
    WHERE product_id = p_product_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `txn_complete_delivery_remittance` (IN `p_delivery_id` INT, IN `p_cash_collected` DECIMAL(10,2), OUT `p_status_msg` VARCHAR(255))   BEGIN
    DECLARE v_order_id INT;
    DECLARE v_expected_total DECIMAL(10,2);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_status_msg = 'TRANSACTION ROLLED BACK: Cash remittance validation failed.';
    END;

    START TRANSACTION;
        SELECT rl.order_id, o.total_amount
        INTO v_order_id, v_expected_total
        FROM rider_logistics rl
        JOIN `order` o ON rl.order_id = o.order_id
        WHERE rl.delivery_id = p_delivery_id;

        IF v_order_id IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Delivery record not found.';
        END IF;

        IF p_cash_collected < v_expected_total THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Collected cash is less than total order amount due.';
        END IF;

        -- Fires trg_after_logistics_update to mark parent order as 'Delivered'
        UPDATE rider_logistics
        SET delivery_time = NOW(),
            cash_collected = p_cash_collected,
            status = 'Completed'
        WHERE delivery_id = p_delivery_id;

    COMMIT;
    SET p_status_msg = 'COMMITTED: Delivery completed and COD cash remittance recorded.';
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `txn_dispatch_rider_order` (IN `p_order_id` INT, IN `p_rider_id` INT, OUT `p_status_msg` VARCHAR(255))   BEGIN
    DECLARE v_role VARCHAR(50);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_status_msg = 'TRANSACTION ROLLED BACK: Dispatch failed (duplicate assignment or invalid rider/order).';
    END;

    START TRANSACTION;
        SELECT role INTO v_role FROM staff WHERE staff_id = p_rider_id;

        IF v_role IS NULL OR v_role <> 'Delivery Rider' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Assigned staff must have Delivery Rider role.';
        END IF;

        INSERT INTO rider_logistics (order_id, staff_id, delivery_time, cash_collected, status)
        VALUES (p_order_id, p_rider_id, NULL, 0.00, 'Out for Delivery');

        UPDATE `order`
        SET order_status = 'Out for Delivery'
        WHERE order_id = p_order_id;

    COMMIT;
    SET p_status_msg = 'COMMITTED: Order dispatched and assigned to delivery rider.';
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `txn_place_water_order` (IN `p_customer_id` INT, IN `p_staff_id` INT, IN `p_product_id` INT, IN `p_quantity` INT, IN `p_change_for` DECIMAL(10,2), OUT `p_new_order_id` INT, OUT `p_status_msg` VARCHAR(255))   BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_new_order_id = NULL;
        SET p_status_msg = 'TRANSACTION ROLLED BACK: Order failed due to insufficient stock or invalid reference.';
    END;

    START TRANSACTION;
        -- Step 1: Create master order record
        INSERT INTO `order` (customer_id, staff_id, order_date, total_amount, order_status, change_required_for)
        VALUES (p_customer_id, p_staff_id, NOW(), 0.00, 'Pending', p_change_for);

        SET p_new_order_id = LAST_INSERT_ID();

        -- Step 2: Insert order detail (fires trg_before_order_detail_insert & trg_after_order_detail_insert)
        INSERT INTO order_detail (order_id, product_id, quantity, subtotal)
        VALUES (p_new_order_id, p_product_id, p_quantity, 0.00);

    COMMIT;
    SET p_status_msg = 'COMMITTED: Water refill order placed and stock updated successfully.';
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_calculate_rider_change` (`p_order_id` INT) RETURNS DECIMAL(10,2) READS SQL DATA BEGIN
    DECLARE v_total DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_bill DECIMAL(10,2) DEFAULT 0.00;

    SELECT total_amount, IFNULL(change_required_for, 0.00)
    INTO v_total, v_bill
    FROM `order`
    WHERE order_id = p_order_id;

    IF v_bill > v_total THEN
        RETURN v_bill - v_total;
    ELSE
        RETURN 0.00;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_compute_subtotal` (`p_qty` INT, `p_unit_price` DECIMAL(10,2)) RETURNS DECIMAL(10,2) DETERMINISTIC BEGIN
    RETURN IFNULL(p_qty, 0) * IFNULL(p_unit_price, 0.00);
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_get_rider_daily_remittance` (`p_rider_id` INT, `p_date` DATE) RETURNS DECIMAL(10,2) READS SQL DATA BEGIN
    DECLARE v_remittance DECIMAL(10,2) DEFAULT 0.00;

    SELECT IFNULL(SUM(cash_collected), 0.00)
    INTO v_remittance
    FROM rider_logistics
    WHERE staff_id = p_rider_id
      AND status = 'Completed'
      AND DATE(delivery_time) = p_date;

    RETURN v_remittance;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `customer_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `contact_number` varchar(20) NOT NULL,
  `purok_address` varchar(100) NOT NULL,
  `nearest_landmark` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`customer_id`, `full_name`, `contact_number`, `purok_address`, `nearest_landmark`, `username`, `password`) VALUES
(1, 'Maria Clara Santos', '09171234501', 'Purok 1, Brgy. Toril, Babak', 'Near Toril Elementary School', 'msantos', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(2, 'Juan Dela Cruz', '09182345602', 'Purok 2, Brgy. Toril, Babak', 'Across Barangay Toril Hall', 'jdelacruz', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(3, 'Ana Marie Reyes', '09193456703', 'Purok 3, Brgy. Toril, Babak', 'Beside Aling Nena Sari-Sari Store', 'areyes', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(4, 'Pedro Bautista Garcia', '09204567804', 'Purok 4, Brgy. Toril, Babak', 'Near Toril Chapel', 'pgarcia', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(5, 'Sofia Mendoza Rodriguez', '09215678905', 'Purok 5, Brgy. Toril, Babak', 'Corner Toril Basketball Court', 'srodriguez', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(6, 'Justin Nabunturan', '09088184444', 'Purok 5, Brgy. San Isidro, Babak', 'Near Sari-Sari Store Aling Nena', 'urstrulydawgs', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(7, 'Carmela Villanueva', '09236789007', 'Purok 6, Brgy. Toril, Babak', 'In front of Toril Health Center', 'cvillanueva', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(8, 'Roberto Ramos Aquino', '09247890108', 'Purok 1, Brgy. Villarica, Babak', 'Near Holy Cross of Babak', 'raquino', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(9, 'Elena Castillo Flores', '09258901209', 'Purok 2, Brgy. Cogon, Babak', 'Beside Cogon Waiting Shed', 'eflores', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(10, 'Miguel Torres Navarro', '09269012310', 'Purok 3, Brgy. Toril, Babak', 'Near Yellow Gate Compound', 'mnavarro', 'bd94dcda26fccb4e68d6a31f9b5aac0b571ae266d822620e901ef7ebe3a11d4f'),
(11, 'Kerwin Noja', '0912 483 3041', 'Purok 5, Toril', 'Ante Bete Store', 'unclenirene', '35bc2092b6851e6e1f292453655eb1d59ee7b3dc687f68ca3ffc68d9b806344c');

-- --------------------------------------------------------

--
-- Table structure for table `order`
--

CREATE TABLE `order` (
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `order_date` datetime NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `order_status` varchar(50) NOT NULL DEFAULT 'Pending',
  `change_required_for` decimal(10,2) DEFAULT NULL
) ;

--
-- Dumping data for table `order`
--

INSERT INTO `order` (`order_id`, `customer_id`, `staff_id`, `order_date`, `total_amount`, `order_status`, `change_required_for`) VALUES
(1, 1, 2, '2026-12-01 08:15:00', 75.00, 'Delivered', 100.00),
(2, 2, 2, '2026-12-01 09:00:00', 125.00, 'Delivered', 200.00),
(3, 3, 4, '2026-12-02 10:30:00', 70.00, 'Delivered', 100.00),
(4, 4, 4, '2026-12-02 11:45:00', 140.00, 'Delivered', 500.00),
(5, 5, 2, '2026-12-03 13:20:00', 150.00, 'Delivered', 200.00),
(6, 6, 9, '2026-12-04 14:10:00', 90.00, 'Delivered', 100.00),
(7, 7, 9, '2026-12-05 15:00:00', 360.00, 'Delivered', 500.00),
(8, 8, 2, '2026-12-06 09:30:00', 100.00, 'Delivered', 100.00),
(9, 9, 4, '2026-12-06 16:00:00', 150.00, 'Delivered', 200.00),
(10, 10, 2, '2026-12-07 08:45:00', 140.00, 'Delivered', 500.00),
(11, 6, 1, '2026-12-07 11:29:12', 420.00, 'Delivered', NULL),
(12, 6, 1, '2026-12-07 11:33:42', 420.00, 'Out for Delivery', NULL),
(13, 6, 1, '2026-12-07 11:34:00', 420.00, 'Out for Delivery', NULL),
(14, 6, 1, '2026-12-07 11:35:41', 420.00, 'Out for Delivery', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_detail`
--

CREATE TABLE `order_detail` (
  `detail_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ;

--
-- Dumping data for table `order_detail`
--

INSERT INTO `order_detail` (`detail_id`, `order_id`, `product_id`, `quantity`, `subtotal`) VALUES
(1, 1, 1, 3, 75.00),
(2, 2, 2, 5, 125.00),
(3, 3, 3, 2, 70.00),
(4, 4, 4, 4, 140.00),
(5, 5, 1, 6, 150.00),
(6, 6, 5, 3, 90.00),
(7, 7, 7, 2, 360.00),
(8, 8, 2, 4, 100.00),
(9, 9, 6, 5, 150.00),
(10, 10, 3, 4, 140.00),
(11, 11, 10, 2, 420.00),
(12, 12, 10, 2, 420.00),
(13, 13, 10, 2, 420.00),
(14, 14, 10, 2, 420.00);

--
-- Triggers `order_detail`
--
DELIMITER $$
CREATE TRIGGER `trg_after_order_detail_insert` AFTER INSERT ON `order_detail` FOR EACH ROW BEGIN
    UPDATE product
    SET stock_quantity = stock_quantity - NEW.quantity
    WHERE product_id = NEW.product_id;

    UPDATE `order`
    SET total_amount = (
        SELECT IFNULL(SUM(subtotal), 0.00)
        FROM order_detail
        WHERE order_id = NEW.order_id
    )
    WHERE order_id = NEW.order_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_before_order_detail_insert` BEFORE INSERT ON `order_detail` FOR EACH ROW BEGIN
    DECLARE v_stock INT;
    DECLARE v_price DECIMAL(10,2);

    SELECT stock_quantity, price INTO v_stock, v_price
    FROM product
    WHERE product_id = NEW.product_id;

    IF v_stock < NEW.quantity THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Insufficient product stock available for this gallon order.';
    END IF;

    SET NEW.subtotal = fn_compute_subtotal(NEW.quantity, v_price);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `product_id` int(11) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `container_type` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0
) ;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`product_id`, `product_name`, `container_type`, `price`, `stock_quantity`) VALUES
(1, 'Purified Water Refill (5 Gal)', 'Slim', 25.00, 141),
(2, 'Purified Water Refill (5 Gal)', 'Round', 25.00, 141),
(3, 'Alkaline Water Refill (5 Gal)', 'Slim', 35.00, 94),
(4, 'Alkaline Water Refill (5 Gal)', 'Round', 35.00, 96),
(5, 'Mineral Water Refill (5 Gal)', 'Slim', 30.00, 117),
(6, 'Mineral Water Refill (5 Gal)', 'Round', 30.00, 115),
(7, 'Purified New Container + Refill', 'Slim', 180.00, 38),
(8, 'Purified New Container + Refill', 'Round', 190.00, 40),
(9, 'Alkaline New Container + Refill', 'Slim', 200.00, 30),
(10, 'Alkaline New Container + Refill', 'Round', 210.00, 22);

-- --------------------------------------------------------

--
-- Table structure for table `rider_logistics`
--

CREATE TABLE `rider_logistics` (
  `delivery_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `delivery_time` datetime DEFAULT NULL,
  `cash_collected` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` varchar(50) NOT NULL DEFAULT 'Pending'
) ;

--
-- Dumping data for table `rider_logistics`
--

INSERT INTO `rider_logistics` (`delivery_id`, `order_id`, `staff_id`, `delivery_time`, `cash_collected`, `status`) VALUES
(1, 1, 5, '2026-12-01 08:50:00', 75.00, 'Completed'),
(2, 2, 6, '2026-12-01 09:40:00', 125.00, 'Completed'),
(3, 3, 5, '2026-12-02 11:15:00', 70.00, 'Completed'),
(4, 4, 7, '2026-12-02 12:30:00', 140.00, 'Completed'),
(5, 5, 6, '2026-12-03 14:00:00', 150.00, 'Completed'),
(6, 6, 8, '2026-12-04 14:55:00', 90.00, 'Completed'),
(7, 7, 10, '2026-12-05 15:45:00', 360.00, 'Completed'),
(8, 8, 5, '2026-12-06 10:10:00', 100.00, 'Completed'),
(9, 9, 7, '2026-12-06 16:45:00', 150.00, 'Completed'),
(10, 10, 8, '2026-12-07 09:25:00', 140.00, 'Completed'),
(11, 14, 5, NULL, 0.00, 'Out for Delivery'),
(12, 13, 5, NULL, 0.00, 'Out for Delivery'),
(13, 12, 5, NULL, 0.00, 'Out for Delivery'),
(14, 11, 5, '2026-12-07 12:17:53', 420.00, 'Completed');

--
-- Triggers `rider_logistics`
--
DELIMITER $$
CREATE TRIGGER `trg_after_logistics_update` AFTER UPDATE ON `rider_logistics` FOR EACH ROW BEGIN
    IF NEW.status = 'Completed' AND OLD.status <> 'Completed' THEN
        UPDATE `order`
        SET order_status = 'Delivered'
        WHERE order_id = NEW.order_id;
    ELSEIF NEW.status = 'Out for Delivery' AND OLD.status <> 'Out for Delivery' THEN
        UPDATE `order`
        SET order_status = 'Out for Delivery'
        WHERE order_id = NEW.order_id;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` varchar(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`, `full_name`, `role`, `username`, `password`) VALUES
(1, 'Raiko Rainer Jones Estrada', 'Administrator', 'admin_raiko', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9'),
(2, 'Mar Neil Jardenico', 'Station Staff', 'staff_marneil', '10176e7b7b24d317acfcf8d2064cfd2f24e154f7b5a96603077d5ef813d6a6b6'),
(3, 'Mark Anthony Sood', 'Manager', 'mgr_mark', '49a0ac18e26df0b0724f5ac5837e436b336527485fc0a388f578913d6ee70e67'),
(4, 'Delmar Sosmena Jr.', 'Station Staff', 'staff_delmar', '10176e7b7b24d317acfcf8d2064cfd2f24e154f7b5a96603077d5ef813d6a6b6'),
(5, 'Carlo Magno Lopez', 'Delivery Rider', 'rider_carlo', 'e85978062768502c68bfd953d2d3793cf799b6abe697543512d8bc41bc60e210'),
(6, 'Ramoncito Diaz Perez', 'Delivery Rider', 'rider_ramon', 'e85978062768502c68bfd953d2d3793cf799b6abe697543512d8bc41bc60e210'),
(7, 'Jayson Morales Cruz', 'Delivery Rider', 'rider_jayson', 'e85978062768502c68bfd953d2d3793cf799b6abe697543512d8bc41bc60e210'),
(8, 'Noelito Lim Tan', 'Delivery Rider', 'rider_noel', 'e85978062768502c68bfd953d2d3793cf799b6abe697543512d8bc41bc60e210'),
(9, 'Grace Ann Mercado', 'Station Staff', 'staff_grace', '10176e7b7b24d317acfcf8d2064cfd2f24e154f7b5a96603077d5ef813d6a6b6'),
(10, 'Danilo Ocampo Rivera', 'Delivery Rider', 'rider_danilo', 'e85978062768502c68bfd953d2d3793cf799b6abe697543512d8bc41bc60e210');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `uq_customer_username` (`username`),
  ADD KEY `full_name_index` (`full_name`),
  ADD KEY `purok_address_index` (`purok_address`),
  ADD KEY `landmark_index` (`nearest_landmark`);

--
-- Indexes for table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `fk_order_customer` (`customer_id`),
  ADD KEY `fk_order_staff` (`staff_id`),
  ADD KEY `order_date_index` (`order_date`);

--
-- Indexes for table `order_detail`
--
ALTER TABLE `order_detail`
  ADD PRIMARY KEY (`detail_id`),
  ADD KEY `fk_detail_order` (`order_id`),
  ADD KEY `fk_detail_product` (`product_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `rider_logistics`
--
ALTER TABLE `rider_logistics`
  ADD PRIMARY KEY (`delivery_id`),
  ADD UNIQUE KEY `uq_logistics_order` (`order_id`),
  ADD KEY `fk_logistics_staff` (`staff_id`),
  ADD KEY `status_index` (`status`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `uq_staff_username` (`username`),
  ADD KEY `role_index` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `order`
--
ALTER TABLE `order`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_detail`
--
ALTER TABLE `order_detail`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rider_logistics`
--
ALTER TABLE `rider_logistics`
  MODIFY `delivery_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staff_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order`
--
ALTER TABLE `order`
  ADD CONSTRAINT `fk_order_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`) ON UPDATE CASCADE;

--
-- Constraints for table `order_detail`
--
ALTER TABLE `order_detail`
  ADD CONSTRAINT `fk_detail_order` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON UPDATE CASCADE;

--
-- Constraints for table `rider_logistics`
--
ALTER TABLE `rider_logistics`
  ADD CONSTRAINT `fk_logistics_order` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_logistics_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
