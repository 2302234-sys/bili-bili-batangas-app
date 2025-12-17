-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: fdb1032.awardspace.net
-- Generation Time: Dec 16, 2025 at 02:35 PM
-- Server version: 8.0.32
-- PHP Version: 8.1.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `4674278_bilibili`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `username`, `email`, `password`, `first_name`, `last_name`, `created_at`) VALUES
(1, 'admin', 'admin@bilibili.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System', 'Admin', '2025-11-30 08:51:16');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `customer_id` int NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(20) DEFAULT 'active',
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`customer_id`, `first_name`, `last_name`, `email`, `phone`, `address`, `password`, `created_at`, `status`, `profile_image`) VALUES
(1, 'Marie', 'Antoinette', 'customer@test.com', '0978964823', 'Kumintang Ibaba', '$2y$10$1xGBggCGUcUGYRYogsj4fuqsc.JxHka86a1yzB6Lt69x.924.f2uO', '2025-11-30 09:03:32', 'active', NULL),
(2, 'Princess', 'Arce', 'princess@gmail.com', '09763143543', 'batangas city', '$2y$10$t/tbNkt.dpKPItTuZjJiG.mgGL6lEqUMnUTijYEptz/zQH6hWH88G', '2025-12-01 07:37:04', 'active', 'uploads/profiles/customer_2_1764767138.jpg'),
(3, 'Kristia', 'Hernandez', 'kris@blah.com', '09395768783', 'Tabangao', '$2y$10$IeBjFPHhITqW3ofHteOlh.54tApLeg5U/MdoUE5/VM54/MQ3Xp59a', '2025-12-02 09:01:56', 'active', 'uploads/profiles/customer_3_1765342446.jpg'),
(4, 'for', 'prototype', 'prototype@gmail.com', '09754563485', 'Kumintang Ibaba', '$2y$10$34Ff194TLMhn81NxuEPgxuj95vJ995DKOZqHlUDmxxkT3R7.hXt1.', '2025-12-03 05:34:10', 'active', NULL),
(5, 'Rhuvielyn', 'Brucal', 'rhu@gmail.com', '09785661234', 'Sagnatab City', '$2y$10$bpi4U1q1YEa9AlAwCp.saOcQ6vAKlhhD8P5g.ke.vgPARwAqk.p5O', '2025-12-03 07:21:14', 'active', NULL),
(6, 'Badet', 'Macaraig', 'badet@gmail.com', '09876532123', 'Batangas City', '$2y$10$eL//3c4i4N7SA437E3uQY.l3Qwe5q5UM1uEkP2HIHMlG8oeH.QWgO', '2025-12-04 02:30:19', 'active', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `delivery`
--

CREATE TABLE `delivery` (
  `delivery_id` int NOT NULL,
  `rider_id` int DEFAULT NULL,
  `order_id` int NOT NULL,
  `customer_id` int NOT NULL,
  `vendor_id` int NOT NULL,
  `delivery_time` timestamp NULL DEFAULT NULL,
  `delivery_status` enum('pending','accepted','at_vendor','picked_up','delivered','cancelled') DEFAULT 'pending',
  `delivery_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `customer_rating` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `delivery`
--

INSERT INTO `delivery` (`delivery_id`, `rider_id`, `order_id`, `customer_id`, `vendor_id`, `delivery_time`, `delivery_status`, `delivery_fee`, `customer_rating`, `created_at`) VALUES
(4, 1, 4, 1, 1, '2025-11-30 15:22:32', 'delivered', 50.00, NULL, '2025-11-30 15:07:58'),
(5, 1, 3, 1, 1, '2025-11-30 15:25:50', 'delivered', 50.00, NULL, '2025-11-30 15:21:08'),
(6, 1, 2, 1, 1, '2025-11-30 15:51:57', 'delivered', 50.00, NULL, '2025-11-30 15:21:15'),
(7, 1, 1, 1, 1, '2025-11-30 16:11:12', 'delivered', 50.00, NULL, '2025-11-30 15:21:19'),
(8, 1, 6, 2, 3, '2025-12-01 09:19:25', 'delivered', 50.00, NULL, '2025-12-01 09:19:06'),
(9, 1, 7, 2, 3, '2025-12-01 14:17:34', 'delivered', 50.00, NULL, '2025-12-01 14:16:57'),
(10, 1, 9, 2, 3, '2025-12-01 15:00:48', 'delivered', 50.00, NULL, '2025-12-01 14:59:39'),
(13, 5, 12, 1, 3, '2025-12-03 08:32:04', 'delivered', 110.00, NULL, '2025-12-02 06:45:47'),
(14, 5, 13, 1, 3, '2025-12-03 08:31:48', 'delivered', 90.00, NULL, '2025-12-02 09:02:04'),
(15, 5, 14, 4, 1, '2025-12-03 08:28:27', 'delivered', 70.00, NULL, '2025-12-03 05:40:28'),
(16, 5, 15, 2, 3, '2025-12-03 08:40:38', 'delivered', 50.00, NULL, '2025-12-03 08:36:30'),
(17, 1, 16, 5, 1, '2025-12-03 09:22:10', 'delivered', 70.00, NULL, '2025-12-03 08:58:01'),
(18, 1, 17, 1, 3, '2025-12-03 09:02:25', 'delivered', 150.00, NULL, '2025-12-03 09:00:47'),
(19, 1, 18, 5, 11, '2025-12-03 09:27:06', 'delivered', 70.00, NULL, '2025-12-03 09:24:03'),
(20, 1, 19, 5, 8, '2025-12-03 18:40:22', 'delivered', 430.00, NULL, '2025-12-03 09:30:30'),
(21, 1, 20, 5, 1, '2025-12-03 09:43:48', 'delivered', 70.00, NULL, '2025-12-03 09:42:54'),
(22, NULL, 21, 2, 3, NULL, 'pending', 50.00, NULL, '2025-12-10 02:05:00'),
(23, NULL, 22, 1, 3, NULL, 'pending', 90.00, NULL, '2025-12-10 02:21:46'),
(24, 5, 23, 5, 10, '2025-12-10 04:43:30', 'delivered', 450.00, NULL, '2025-12-10 04:41:16'),
(25, 5, 24, 1, 9, '2025-12-11 07:41:59', 'delivered', 230.00, NULL, '2025-12-11 07:36:52');

-- --------------------------------------------------------

--
-- Table structure for table `order`
--

CREATE TABLE `order` (
  `order_id` int NOT NULL,
  `customer_id` int NOT NULL,
  `order_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` enum('pending','processing','ready','on_delivery','delivered','completed','cancelled') NOT NULL DEFAULT 'pending',
  `shipping_address` text NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `fulfillment_type` enum('delivery','pickup') NOT NULL DEFAULT 'delivery',
  `payment_method` varchar(50) NOT NULL DEFAULT 'Cash on Delivery',
  `payment_status` enum('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `pickup_time` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order`
--

INSERT INTO `order` (`order_id`, `customer_id`, `order_date`, `total_amount`, `order_status`, `shipping_address`, `customer_name`, `customer_phone`, `fulfillment_type`, `payment_method`, `payment_status`, `pickup_time`, `completed_at`) VALUES
(1, 1, '2025-11-30 09:15:31', 1000.00, '', 'Kumintang Ibaba', 'Marie Antoinette', '09876321412', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-11-30 16:11:12'),
(2, 1, '2025-11-30 09:16:35', 1000.00, '', 'Kumintang Ibaba', 'Marie Antoinette', '09876321412', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-11-30 15:51:57'),
(3, 1, '2025-11-30 13:29:55', 500.00, '', 'Kumintang Ibaba', 'Marie Antoinette', '09876321412', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-11-30 15:25:50'),
(4, 1, '2025-11-30 14:52:54', 2000.00, '', 'Kumintang Ibaba', 'Marie Antoinette', '09876321412', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-11-30 15:22:32'),
(5, 1, '2025-11-30 16:20:27', 500.00, 'cancelled', 'Kumintang Ibaba', 'Marie Antoinette', '09876321412', 'delivery', 'Cash on Delivery', 'pending', NULL, NULL),
(6, 2, '2025-12-01 09:13:15', 250.00, '', 'Batangas', 'Princess Arce', '0987654321', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-01 09:19:25'),
(7, 2, '2025-12-01 14:15:49', 75.00, '', 'Batangas', 'Princess Arce', '0987654321', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-01 14:17:34'),
(8, 2, '2025-12-01 14:29:24', 500.00, 'ready', 'Calaca', 'Princess Arce', '0987654321', 'delivery', 'GCash', 'pending', NULL, NULL),
(9, 2, '2025-12-01 14:58:38', 25.00, '', 'Ibaan', 'Princess Arce', '0987654321', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-01 15:00:48'),
(12, 1, '2025-12-02 06:45:47', 560.00, '', 'Libjo, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Marie Antoinette', '09876321412', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-03 08:32:04'),
(13, 1, '2025-12-02 09:02:04', 790.00, '', 'SM City Batangas, National Highway 439, Pastor Village, Pallocan West, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Marie Antoinette', '09876321412', 'delivery', 'GCash', 'pending', NULL, '2025-12-03 08:31:48'),
(14, 4, '2025-12-03 05:40:28', 670.00, '', 'Vape Xtreme, Hilltop Road, Hilltop, Kumintang Ibaba, Poblacion, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'for prototype', '09369426215', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-03 08:28:27'),
(15, 2, '2025-12-03 08:36:30', 100.00, '', 'Golden Gate General Hospital, P. Prieto Street, Barangay 4, Poblacion, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Princess Arce', '4567819234254141', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-03 08:40:38'),
(16, 5, '2025-12-03 08:58:01', 270.00, 'completed', 'Durham Drive, Capitol Hills, Kumintang Ibaba, Poblacion, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Rhuvielyn Brucal', '09876543212', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-03 09:22:10'),
(17, 1, '2025-12-03 09:00:47', 300.00, '', 'Shell Housing, San Isidro, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Marie Antoinette', '978641239', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-03 09:02:25'),
(18, 5, '2025-12-03 09:24:03', 510.00, 'completed', 'Tramo, Purok 2 Calicanto Crossing, Calicanto, Tramo, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Rhuvielyn Brucal', '09876543212', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-03 09:27:06'),
(19, 5, '2025-12-03 09:30:30', 1178.00, 'completed', 'D. Castillo Street, Poblacion, Sampaguita, Mabini, Batangas, Calabarzon, 4202, Philippines', 'Rhuvielyn Brucal', '09876543212', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-03 18:40:22'),
(20, 5, '2025-12-03 09:42:54', 570.00, 'completed', 'Pallocan West, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Rhuvielyn Brucal', '09876543212', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-03 09:43:48'),
(21, 2, '2025-12-10 02:05:00', 300.00, 'ready', 'Batangas City East Central Elementary School, P. Herrera Street, Barangay 6, Poblacion, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Princess Arce', '0987654321', 'delivery', 'Cash on Delivery', 'pending', NULL, NULL),
(22, 1, '2025-12-10 02:21:46', 340.00, 'ready', 'Badjao footbridge, Badjao Community, Wawa, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Marie Antoinette', '09876321412', 'delivery', 'Cash on Delivery', 'pending', NULL, NULL),
(23, 5, '2025-12-10 04:41:16', 540.00, 'completed', 'Orense, Bauan, Batangas, Calabarzon, 4201, Philippines', 'Rhuvielyn Brucal', '03216565584', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-10 04:43:30'),
(24, 1, '2025-12-11 07:36:52', 2150.00, 'completed', 'Sonia\'s Paint Center and Construction Supplies, Tulo, Batangas City, Batangas, Calabarzon, 4200, Philippines', 'Marie Antoinette', '09875676568', 'delivery', 'Cash on Delivery', 'pending', NULL, '2025-12-11 07:41:59');

-- --------------------------------------------------------

--
-- Table structure for table `order_item`
--

CREATE TABLE `order_item` (
  `order_item_id` int NOT NULL,
  `order_id` int NOT NULL,
  `product_id` int NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `quantity` int NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_item`
--

INSERT INTO `order_item` (`order_item_id`, `order_id`, `product_id`, `product_name`, `quantity`, `price`) VALUES
(1, 1, 1, 'Premium Filet Mignon Steaks', 2, 500.00),
(2, 2, 1, 'Premium Filet Mignon Steaks', 2, 500.00),
(3, 3, 1, 'Premium Filet Mignon Steaks', 1, 500.00),
(4, 4, 1, 'Premium Filet Mignon Steaks', 4, 500.00),
(5, 5, 1, 'Premium Filet Mignon Steaks', 1, 500.00),
(6, 6, 4, 'Tabo', 1, 25.00),
(7, 6, 5, 'Mop', 1, 75.00),
(8, 6, 6, 'Timba', 1, 100.00),
(9, 6, 7, 'Walis', 1, 50.00),
(10, 7, 5, 'Mop', 1, 75.00),
(11, 8, 1, 'Premium Filet Mignon Steaks', 1, 500.00),
(12, 9, 4, 'Tabo', 1, 25.00),
(19, 12, 5, 'Mop', 1, 75.00),
(20, 12, 4, 'Tabo', 1, 25.00),
(21, 12, 7, 'Walis', 1, 50.00),
(22, 12, 6, 'Timba', 1, 100.00),
(23, 12, 2, 'eawam', 1, 200.00),
(24, 13, 4, 'Tabo', 2, 25.00),
(25, 13, 5, 'Mop', 2, 75.00),
(26, 13, 1, 'Premium Filet Mignon Steaks', 1, 500.00),
(27, 14, 1, 'Premium Filet Mignon Steaks', 1, 500.00),
(28, 14, 5, 'Mop', 1, 75.00),
(29, 14, 4, 'Tabo', 1, 25.00),
(30, 15, 7, 'Walis', 1, 50.00),
(31, 16, 2, 'Fresh Yummy Delicious', 1, 200.00),
(32, 17, 5, 'Mop', 1, 75.00),
(33, 17, 4, 'Tabo', 1, 25.00),
(34, 17, 7, 'Walis', 1, 50.00),
(35, 18, 56, 'Upuan for Kids', 1, 150.00),
(36, 18, 53, 'Kitchen Basket', 1, 150.00),
(37, 18, 54, 'Plastic Plate', 1, 70.00),
(38, 18, 55, 'Baso (Set of 5)', 1, 70.00),
(39, 19, 48, 'Lysol - All Purpose Cleaner', 2, 119.00),
(40, 19, 49, 'Tide', 2, 10.00),
(41, 19, 44, 'Salamin', 1, 200.00),
(42, 19, 55, 'Baso (Set of 5)', 1, 70.00),
(43, 19, 54, 'Plastic Plate', 1, 70.00),
(44, 19, 53, 'Kitchen Basket', 1, 150.00),
(45, 20, 1, 'Premium Filet Mignon Steaks', 1, 500.00),
(46, 21, 6, 'Timba', 1, 100.00),
(47, 21, 7, 'Walis', 1, 50.00),
(48, 21, 4, 'Tabo', 1, 25.00),
(49, 21, 5, 'Mop', 1, 75.00),
(50, 22, 4, 'Tabo', 1, 25.00),
(51, 22, 7, 'Walis', 1, 50.00),
(52, 22, 6, 'Timba', 1, 100.00),
(53, 22, 5, 'Mop', 1, 75.00),
(54, 23, 65, 'Orange', 2, 45.00),
(55, 24, 22, 'Pampano', 1, 450.00),
(56, 24, 11, 'Pata', 1, 220.00),
(57, 24, 9, 'Porkchop', 1, 900.00),
(58, 24, 19, 'Repolyo', 1, 90.00),
(59, 24, 18, 'Carrots', 1, 180.00),
(60, 24, 17, 'Patatas', 1, 80.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_reviews`
--

CREATE TABLE `order_reviews` (
  `review_id` int NOT NULL,
  `order_id` int NOT NULL,
  `customer_id` int NOT NULL,
  `rider_rating` int NOT NULL,
  `shop_rating` int NOT NULL,
  `product_rating` int NOT NULL,
  `feedback` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_reviews`
--

INSERT INTO `order_reviews` (`review_id`, `order_id`, `customer_id`, `rider_rating`, `shop_rating`, `product_rating`, `feedback`, `created_at`) VALUES
(1, 15, 2, 5, 5, 4, '', '2025-12-03 08:42:51'),
(2, 16, 5, 3, 3, 2, '', '2025-12-03 09:22:42'),
(3, 20, 5, 3, 1, 3, '', '2025-12-03 09:44:24'),
(4, 23, 5, 3, 4, 5, '', '2025-12-10 04:45:08'),
(5, 24, 1, 5, 5, 5, '', '2025-12-11 07:42:30');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `transaction_id` int NOT NULL,
  `order_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_status` varchar(50) NOT NULL DEFAULT 'pending',
  `payment_date` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `product_id` int NOT NULL,
  `vendor_id` int NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `description` text,
  `product_image` varchar(255) DEFAULT NULL,
  `current_stock` int NOT NULL DEFAULT '0',
  `category` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `min_stock_alert` int DEFAULT '5',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`product_id`, `vendor_id`, `product_name`, `description`, `product_image`, `current_stock`, `category`, `price`, `min_stock_alert`, `created_at`, `updated_at`, `status`) VALUES
(1, 1, 'Premium Filet Mignon Steaks', 'The most tender steak you can buy.\r\n\r\nThese thick, hand-cut medallions are perfect for a quick, luxurious dinner. They feature a rich, buttery flavour and a melt-in-your-mouth texture.\r\n\r\nReady to grill, pan-sear, or broil!', 'uploads/products/product_1_1764493887_692c0a3fc0f3d.jpg', 12, 'Meat & Poultry', 500.00, 5, '2025-11-30 09:11:27', '2025-12-03 09:42:54', 'active'),
(2, 1, 'Fresh Yummy Delicious', 'Rose', 'uploads/products/product_1_1764664953_692ea67983a7b.jpg', 0, 'Meat & Poultry', 200.00, 5, '2025-12-01 06:55:29', '2025-12-10 07:37:29', 'active'),
(3, 1, 'Pineapple', 'yellow', 'uploads/products/product_1_1764574533_692d45451ae08.png', 100, 'Fruits', 250.00, 5, '2025-12-01 07:35:33', '2025-12-03 08:13:10', 'active'),
(4, 3, 'Tabo', 'basang basa', 'uploads/products/product_3_1764575185_692d47d1583df.png', 41, 'Home Essentials', 25.00, 5, '2025-12-01 07:46:25', '2025-12-10 02:21:46', 'active'),
(5, 3, 'Mop', 'Mopping until the end', 'uploads/products/product_3_1764575264_692d482081f90.jpg', 66, 'Home Essentials', 75.00, 5, '2025-12-01 07:47:44', '2025-12-10 07:51:56', 'inactive'),
(6, 3, 'Timba', '', 'uploads/products/product_3_1764575302_692d4846eecd6.jpg', 46, 'Home Essentials', 100.00, 5, '2025-12-01 07:48:22', '2025-12-10 07:39:37', 'inactive'),
(7, 3, 'Walis', 'Malinis pati iyong memory', 'uploads/products/product_3_1764575345_692d4871e75fb.jpg', 94, 'Home Essentials', 50.00, 10, '2025-12-01 07:49:05', '2025-12-10 07:47:08', 'active'),
(8, 4, 'Kasim', '', 'uploads/products/product_4_1764660177_692e93d1dc238.jpg', 50, 'Meat & Poultry', 180.00, 5, '2025-12-02 07:22:57', '2025-12-02 07:22:57', 'active'),
(9, 4, 'Porkchop', '', 'uploads/products/product_4_1764660300_692e944c25ed4.png', 49, 'Meat & Poultry', 900.00, 5, '2025-12-02 07:25:00', '2025-12-11 07:36:52', 'active'),
(10, 4, 'Ulo', 'per kilo', 'uploads/products/product_4_1764660348_692e947c8f0e3.jpg', 50, 'Meat & Poultry', 220.00, 5, '2025-12-02 07:25:48', '2025-12-02 07:25:48', 'active'),
(11, 4, 'Pata', 'per kilo', 'uploads/products/product_4_1764660550_692e954648502.jpg', 49, 'Meat & Poultry', 220.00, 5, '2025-12-02 07:29:10', '2025-12-11 07:36:52', 'active'),
(12, 4, 'Ground Pork', 'per kilo', 'uploads/products/product_4_1764660647_692e95a75391f.jpg', 50, 'Meat & Poultry', 90.00, 5, '2025-12-02 07:30:47', '2025-12-02 07:30:47', 'active'),
(13, 4, 'Pork Liempo', 'per kilo', 'uploads/products/product_4_1764660685_692e95cd79c70.jpg', 50, 'Meat & Poultry', 190.00, 5, '2025-12-02 07:31:25', '2025-12-02 07:31:25', 'active'),
(14, 7, 'Bawang', 'per kilo', 'uploads/products/product_7_1764661162_692e97aa08b69.jpg', 50, 'Vegetables', 80.00, 5, '2025-12-02 07:39:22', '2025-12-02 07:39:22', 'active'),
(15, 7, 'Sibuyas', 'per kilo', 'uploads/products/product_7_1764661191_692e97c7b32ea.jpg', 50, 'Vegetables', 80.00, 5, '2025-12-02 07:39:51', '2025-12-02 07:39:51', 'active'),
(16, 7, 'Kamatis', 'per kilo', 'uploads/products/product_7_1764661229_692e97ed4ed07.jpg', 50, 'Vegetables', 80.00, 5, '2025-12-02 07:40:29', '2025-12-02 07:40:29', 'active'),
(17, 7, 'Patatas', 'per kilo', 'uploads/products/product_7_1764661256_692e9808867fa.jpg', 49, 'Vegetables', 80.00, 5, '2025-12-02 07:40:56', '2025-12-11 07:36:52', 'active'),
(18, 7, 'Carrots', 'per kilo', 'uploads/products/product_7_1764661294_692e982e759aa.jpg', 49, 'Vegetables', 180.00, 5, '2025-12-02 07:41:34', '2025-12-11 07:36:52', 'active'),
(19, 7, 'Repolyo', 'per kilo', 'uploads/products/product_7_1764661620_692e9974a7e6f.jpg', 49, 'Vegetables', 90.00, 5, '2025-12-02 07:47:00', '2025-12-11 07:36:52', 'active'),
(20, 9, 'Tilapia', 'per kilo', 'uploads/products/product_9_1764663531_692ea0eb677ed.jpg', 50, 'Fish & Seafood', 180.00, 5, '2025-12-02 08:18:51', '2025-12-02 08:18:51', 'active'),
(21, 9, 'Salmon Head', 'per kilo', 'uploads/products/product_9_1764663562_692ea10a3fff1.jpg', 50, 'Fish & Seafood', 290.00, 5, '2025-12-02 08:19:22', '2025-12-02 08:19:22', 'active'),
(22, 9, 'Pampano', 'per kilo', 'uploads/products/product_9_1764663636_692ea15453f09.jpg', 49, 'Fish & Seafood', 450.00, 5, '2025-12-02 08:20:36', '2025-12-11 07:36:52', 'active'),
(23, 9, 'Maya maya', 'per kilo', 'uploads/products/product_9_1764663684_692ea184839ef.jpg', 50, 'Fish & Seafood', 280.00, 5, '2025-12-02 08:21:24', '2025-12-02 08:21:24', 'active'),
(24, 9, 'Galunggong', 'per kilo', 'uploads/products/product_9_1764663749_692ea1c5b9c1f.jpg', 50, 'Fish & Seafood', 190.00, 5, '2025-12-02 08:22:29', '2025-12-02 08:22:29', 'active'),
(25, 9, 'Bangus', 'per kilo', 'uploads/products/product_9_1764663773_692ea1dd2c17a.jpg', 50, 'Fish & Seafood', 230.00, 5, '2025-12-02 08:22:53', '2025-12-02 08:22:53', 'active'),
(26, 12, 'Watermelon', 'per kilo', 'uploads/products/product_12_1764664289_692ea3e11ed95.jpg', 50, 'Fruits', 90.00, 5, '2025-12-02 08:31:29', '2025-12-02 08:31:29', 'active'),
(27, 12, 'Orange', 'per kilo', 'uploads/products/product_12_1764664376_692ea438b05a7.jpg', 50, 'Fruits', 90.00, 5, '2025-12-02 08:32:56', '2025-12-02 08:32:56', 'active'),
(28, 12, 'Mangga', 'per kilo', 'uploads/products/product_12_1764664406_692ea456e0555.jpg', 50, 'Fruits', 90.00, 5, '2025-12-02 08:33:26', '2025-12-02 08:33:26', 'active'),
(29, 12, 'Lemon', 'per kilo', 'uploads/products/product_12_1764664435_692ea4732cb6d.jpg', 50, 'Fruits', 90.00, 5, '2025-12-02 08:33:55', '2025-12-02 08:33:55', 'active'),
(30, 12, 'Banana', 'per kilo', 'uploads/products/product_12_1764664472_692ea498963f3.jpg', 50, 'Fruits', 90.00, 5, '2025-12-02 08:34:32', '2025-12-02 08:34:32', 'active'),
(31, 12, 'Apple', 'per kilo', 'uploads/products/product_12_1764664500_692ea4b401d4c.jpg', 50, 'Fruits', 90.00, 5, '2025-12-02 08:35:00', '2025-12-02 08:35:00', 'active'),
(32, 5, 'Lettuce', 'Newly picked lettuce', 'uploads/products/product_5_1764740172_692fcc4c277d6.jpg', 25, 'Vegetables', 109.00, 5, '2025-12-03 05:36:12', '2025-12-03 05:36:12', 'active'),
(33, 16, 'Datu Puti Vinegar', '', 'uploads/products/product_16_1764741765_692fd2850984f.jpg', 50, 'Spices & Condiments', 120.00, 5, '2025-12-03 06:02:45', '2025-12-03 06:02:45', 'active'),
(34, 16, 'UFC Banana Ketchup', '', 'uploads/products/product_16_1764741844_692fd2d410dd9.jpg', 50, 'Spices & Condiments', 90.00, 5, '2025-12-03 06:04:04', '2025-12-03 06:04:04', 'active'),
(35, 16, 'Tomato Ketchup', '', 'uploads/products/product_16_1764741874_692fd2f260309.jpg', 50, 'Spices & Condiments', 139.00, 5, '2025-12-03 06:04:34', '2025-12-03 06:04:34', 'active'),
(37, 16, 'Sriracha', '', 'uploads/products/product_16_1764742112_692fd3e0edc19.jpg', 50, 'Spices & Condiments', 169.00, 5, '2025-12-03 06:08:32', '2025-12-03 06:08:32', 'active'),
(39, 16, 'Datu Puti Soy Sauce', '', 'uploads/products/product_16_1764742178_692fd4222d0d8.jpg', 50, 'Spices & Condiments', 120.00, 5, '2025-12-03 06:09:38', '2025-12-03 06:09:38', 'active'),
(40, 5, 'Cucumber', 'Ano daw ang tawag sa cucumber na masarap?', 'uploads/products/product_5_1764742198_692fd4367bb2b.jpg', 50, 'Fruits', 25.00, 5, '2025-12-03 06:09:58', '2025-12-03 06:09:58', 'active'),
(42, 16, 'Lady\'s Choice Mayonnaise', '', 'uploads/products/product_16_1764742217_692fd449ade8d.jpg', 50, 'Spices & Condiments', 49.00, 5, '2025-12-03 06:10:17', '2025-12-03 06:10:17', 'active'),
(43, 16, 'Mang Tomas', '', 'uploads/products/product_16_1764742253_692fd46dc1b83.jpg', 50, 'Spices & Condiments', 129.00, 5, '2025-12-03 06:10:53', '2025-12-03 06:10:53', 'active'),
(44, 8, 'Salamin', 'Salamin Salamin sa dingding, nasan ang pag-ibig?', 'uploads/products/product_8_1764743872_692fdac083835.jpg', 9, 'Home Essentials', 200.00, 5, '2025-12-03 06:37:52', '2025-12-03 09:30:30', 'active'),
(45, 8, 'Pride', 'Ano daw ang tawag sa tao na hindi marunong mag-sorry? Ano? Edi ma-pride. haha funny mo naman. aww, thanks!', 'uploads/products/product_8_1764743981_692fdb2d5e0a5.png', 50, 'Home Essentials', 20.00, 5, '2025-12-03 06:39:41', '2025-12-03 06:39:41', 'active'),
(46, 8, 'Tops', 'Wala sa baba kasi tops siya', 'uploads/products/product_8_1764744044_692fdb6c18d68.jpg', 30, 'Home Essentials', 19.00, 5, '2025-12-03 06:40:44', '2025-12-03 06:40:44', 'active'),
(47, 8, 'Perla', 'Perla para sa perlas', 'uploads/products/product_8_1764744089_692fdb99466ec.jpg', 45, 'Home Essentials', 15.00, 5, '2025-12-03 06:41:29', '2025-12-03 06:41:29', 'active'),
(48, 8, 'Lysol - All Purpose Cleaner', 'Pwede rin pang-skincare', 'uploads/products/product_8_1764744159_692fdbdf85594.jpg', 21, 'Home Essentials', 119.00, 5, '2025-12-03 06:42:39', '2025-12-03 09:30:30', 'active'),
(49, 8, 'Tide', 'Minahal mue b talga aq', 'uploads/products/product_8_1764744334_692fdc8e9685b.jpg', 98, 'Home Essentials', 10.00, 5, '2025-12-03 06:45:34', '2025-12-03 09:30:30', 'active'),
(50, 8, 'Ariel', 'Minsan oo, minsan hindi. Minsan tama, minsan mali', 'uploads/products/product_8_1764744399_692fdccf25049.jpg', 19, 'Home Essentials', 79.00, 5, '2025-12-03 06:46:39', '2025-12-03 06:46:39', 'active'),
(51, 11, 'Vintage Paper', 'Yung plato sa handaan', 'uploads/products/product_11_1764745262_692fe02ed59bf.jpg', 30, 'Home Essentials', 99.00, 5, '2025-12-03 07:01:02', '2025-12-03 07:01:02', 'active'),
(52, 11, 'Fruit/Vegetable Plate', 'Lagayan ng gulay o prutas', 'uploads/products/product_11_1764745319_692fe06738e15.jpg', 13, 'Home Essentials', 99.00, 5, '2025-12-03 07:01:59', '2025-12-03 07:01:59', 'active'),
(53, 11, 'Kitchen Basket', 'Patuyuan ng gamit sa kozina', 'uploads/products/product_11_1764745379_692fe0a330ac4.jpg', 3, 'Home Essentials', 150.00, 5, '2025-12-03 07:02:59', '2025-12-03 09:30:30', 'active'),
(54, 11, 'Plastic Plate', 'Yung plato ng McDo', 'uploads/products/product_11_1764745423_692fe0cf460e5.jpg', 48, 'Home Essentials', 70.00, 5, '2025-12-03 07:03:43', '2025-12-03 09:30:30', 'active'),
(55, 11, 'Baso (Set of 5)', 'Buy 1, Take 4', 'uploads/products/product_11_1764745498_692fe11ab10a7.jpg', 148, 'Home Essentials', 70.00, 5, '2025-12-03 07:04:58', '2025-12-03 09:30:30', 'active'),
(56, 11, 'Upuan for Kids', 'Pwede rin upuan ng matanda kung matigas ang ulo', 'uploads/products/product_11_1764745554_692fe15268c54.jpg', 14, 'Home Essentials', 150.00, 5, '2025-12-03 07:05:54', '2025-12-03 09:24:03', 'active'),
(57, 10, 'Mango', 'Bagong pitas lang', 'uploads/products/product_10_1764748797_692fedfde66f7.jpg', 30, 'Fruits', 50.00, 5, '2025-12-03 07:59:57', '2025-12-03 07:59:57', 'active'),
(58, 10, 'Peras', 'Lasang apple din, less tamis lang', 'uploads/products/product_10_1764748893_692fee5d1cb6c.jpg', 20, 'Fruits', 50.00, 5, '2025-12-03 08:01:33', '2025-12-10 07:37:40', 'inactive'),
(59, 10, 'Kiwi', '', 'uploads/products/product_10_1764748932_692fee842b2f7.jpg', 65, 'Fruits', 100.00, 5, '2025-12-03 08:02:12', '2025-12-03 08:02:12', 'active'),
(60, 10, 'Grapes', '', 'uploads/products/product_10_1764748981_692feeb5eeb73.jpg', 207, 'Fruits', 70.00, 5, '2025-12-03 08:03:01', '2025-12-03 08:03:01', 'active'),
(61, 10, 'Pineapple', '', 'uploads/products/product_10_1764749008_692feed097b04.webp', 32, 'Fruits', 150.00, 5, '2025-12-03 08:03:28', '2025-12-03 08:03:28', 'active'),
(62, 10, 'Papaya', '', 'uploads/products/product_10_1764749037_692feeede1050.jpg', 5, 'Fruits', 60.00, 5, '2025-12-03 08:03:57', '2025-12-10 07:37:23', 'inactive'),
(63, 10, 'Watermelon', '', 'uploads/products/product_10_1764749074_692fef12a0f8d.jpg', 3, 'Fruits', 150.00, 5, '2025-12-03 08:04:34', '2025-12-10 07:35:14', 'inactive'),
(64, 10, 'Apple', '', 'uploads/products/product_10_1764749110_692fef36de21b.jpg', 20, 'Fruits', 50.00, 5, '2025-12-03 08:05:10', '2025-12-10 07:37:21', 'active'),
(65, 10, 'Orange', '', 'uploads/products/product_10_1764749639_692ff14707bce.jpg', 30, 'Fruits', 45.00, 5, '2025-12-03 08:05:36', '2025-12-10 07:37:22', 'inactive'),
(66, 20, 'Soy Sauce', '', 'uploads/products/product_20_1765428688_693a4dd059476.jpg', 50, 'Spices & Condiments', 49.00, 5, '2025-12-11 04:51:28', '2025-12-11 04:51:28', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `report`
--

CREATE TABLE `report` (
  `report_id` int NOT NULL,
  `admin_id` int NOT NULL,
  `report_type` varchar(50) NOT NULL,
  `report_data` text,
  `generation_date` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `report_details`
--

CREATE TABLE `report_details` (
  `report_details_id` int NOT NULL,
  `report_id` int DEFAULT NULL,
  `customer_id` int DEFAULT NULL,
  `vendor_id` int DEFAULT NULL,
  `rider_id` int DEFAULT NULL,
  `order_id` int DEFAULT NULL,
  `product_id` int DEFAULT NULL,
  `delivery_id` int DEFAULT NULL,
  `transaction_id` int DEFAULT NULL,
  `detail_label` varchar(100) DEFAULT NULL,
  `detail_value` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rider`
--

CREATE TABLE `rider` (
  `rider_id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `vehicle_type` varchar(50) NOT NULL DEFAULT 'Motorcycle',
  `vehicle_plate` varchar(20) DEFAULT NULL,
  `license_filepath` text,
  `availability_status` enum('yes','no') NOT NULL DEFAULT 'no',
  `rating` float DEFAULT '5',
  `status` enum('pending','approved','active','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `rider`
--

INSERT INTO `rider` (`rider_id`, `name`, `email`, `address`, `password`, `phone`, `vehicle_type`, `vehicle_plate`, `license_filepath`, `availability_status`, `rating`, `status`, `created_at`, `profile_image`) VALUES
(1, 'Miguel Lito', 'rider@test.com', 'San Pascual', '$2y$10$jmfx0A2pUHpiT456XF/a/ew6E1LeFEgk9VsV4sbJuTc5CnkXGCrky', '0978463123', 'Motorcycle', 'IHY 143', 'uploads/licenses/license_1_1764494062.jpg', 'yes', 3, 'pending', '2025-11-30 09:14:06', 'uploads/profiles/rider_1_1764774933.jpg'),
(2, 'Roberto Roberts', 'roberts@gmail.com', 'ewan', '$2y$10$/EBn6QAtiBVZSUro8PmXVOnCJqoQmYRWRXUYCakXnKLLYMpovMOpG', '7894689632', 'Motorcycle', NULL, NULL, 'no', 5, 'rejected', '2025-11-30 11:00:19', NULL),
(3, 'Roberto Roberts', 'robert@gmail.com', 'ewan', '$2y$10$2MykPSYL3OSvzonGCqjtze9a1RLFfilntAyQCyZxzODtBqLmXwD52', '7894689632', 'Motorcycle', NULL, NULL, 'no', 5, 'pending', '2025-11-30 11:20:06', NULL),
(4, 'biboy hotdog', 'boy@gmail.com', 'Libjo', '$2y$10$tq3t9gHTfvjaCmd5CfOgzuHdDmO9JfVDSgdWKINJal/MrwyNbE6j6', '09643425123', 'Motorcycle', NULL, NULL, 'no', 5, 'active', '2025-12-02 06:00:40', NULL),
(5, 'John Magsino', 'johnjohn@gmail.com', 'Batangas City', '$2y$10$ZMooGhDtKQPNuvrWGzoIfec//yQK/mCQzs1e/lTO4cSi3qb9xkrW2', '0923158464', 'Motorcycle', 'MWA 143', 'uploads/licenses/license_5_1764664481.jpg', 'yes', 4.3333, 'active', '2025-12-02 08:34:14', NULL),
(6, '', 'bugs@blah.com', 'Sta. Clara', '$2y$10$1Q5AKkxcGuk0darEP8/MJeLNMIt8n0mPs5mF2MDzTX00zC5BYnTDS', '09875734657', 'Motorcycle', 'GDH 4773', 'uploads/licenses/license_6_1764664715.jpg', 'no', 5, 'active', '2025-12-02 08:36:58', 'uploads/profiles/rider_6_1765342408.jpg'),
(7, 'Jojo Magsino', 'jojo@gmail.com', 'Batangas City', '$2y$10$7Fg1FuHAxLPqQAO9AbDmpufX1iZoUdQKCHANTCCXmyvtCjoV/TGsy', '09643434', 'Motorcycle', 'ILY 5728', 'uploads/licenses/license_7_1764664775.jpg', 'no', 5, 'active', '2025-12-02 08:38:50', NULL),
(8, 'Ian Bitoon', 'i@blah.com', 'Sta. Rita', '$2y$10$OFiPZx7QVTMi3Ju8Z2Y1GuG5J2a/p15.36nPqmRFJUufacfN6Y0bO', '09874765997', 'Motorcycle', 'HDT 7645', 'uploads/licenses/license_8_1764664924.jpg', 'no', 5, 'active', '2025-12-02 08:41:22', NULL),
(9, 'Gian Pita', 'g@blah.com', 'Cuta', '$2y$10$cUb7NNnZUyrtrqEUfcuk4ubN0tRqyB0SaFaQsHth3xIiP4vQfrZVK', '09875686786', 'Motorcycle', 'JHDG 7645', 'uploads/licenses/license_9_1764665023.jpg', 'no', 5, 'active', '2025-12-02 08:43:18', NULL),
(10, 'Mckenley Briones', 'm@blah.com', 'Calicanto', '$2y$10$YFIPXk5xRkAbCIScMDhHpukWcUOFnifK2KOIqFMuJukUm2F2x/74C', '09483577988', 'Motorcycle', 'HGS 8746', 'uploads/licenses/license_10_1764665150.jpg', 'no', 5, 'active', '2025-12-02 08:45:21', NULL),
(11, 'Coco Martin', 'coco@gmail.com', 'Batangas City', '$2y$10$ppDH6TFZEsS4MwBRFwpGd.Ge.HGC.eLC8iVYK2MAD9SycqN8hr1Rm', '9164664', 'Motorcycle', NULL, NULL, 'no', 5, 'pending', '2025-12-02 08:45:35', NULL),
(14, 'Amelia Guerrero', 'a@blah.com', 'Alangilan', '$2y$10$SWFlBOIocWwKGgtZ/fsgbOGod0rVOgVMJOHBuR2cu/DY65/vkYyfi', '09837476869', 'Motorcycle', 'HJSG 764', 'uploads/licenses/license_14_1764665325.jpg', 'no', 5, 'active', '2025-12-02 08:48:09', NULL),
(15, 'Jhong Boulevard', 'jhong@gmail.com', 'Batangas City', '$2y$10$7Y5Y4DpGy0ABJzgrh5BxTOG5B3hC657qmzCPE2QWd3LaeE7tnyY2u', '9464343', 'Motorcycle', 'HEH 7372', 'uploads/licenses/license_15_1764665414.jpg', 'no', 5, 'active', '2025-12-02 08:49:52', NULL),
(16, 'Uwan Bagyo', 'u@blah.com', 'Pinamucan', '$2y$10$nd0KyeU29FLhOtucVS4UQ.3dVvx4hph.z.Fc1a5sLQsR0uuhipfd2', '09493747563', 'Motorcycle', 'JHSG 875', 'uploads/licenses/license_16_1764665453.jpg', 'no', 5, 'active', '2025-12-02 08:50:20', NULL),
(17, 'Anne Sintunado', 'anne@blah.com', 'Balagtas', '$2y$10$e7eRnCpGs9w9j8jnn8DC9OzOuvxwgYriENldUM1GIfKwUIFuDTIdi', '09874365636', 'Motorcycle', 'HSG 7645', 'uploads/licenses/license_17_1764665568.jpg', 'no', 5, 'active', '2025-12-02 08:52:16', NULL),
(18, 'Yolanda Hagupit', 'y@blah.com', 'Ferry', '$2y$10$kav2CAJoxTygRoB9ewLIZe8pQ5WBCZ1HMTQo1VCu8eATf5Sd0lWve', '09758765797', 'Motorcycle', 'JGD 8754', 'uploads/licenses/license_18_1764665784.jpg', 'no', 5, 'active', '2025-12-02 08:55:24', NULL),
(19, 'Kristine Baguio', 'k@blah.com', 'Mabacong', '$2y$10$QwNiSmFaWDzv63tuDzv6DOLWCAc9qjy7OqTxVXJDy.yvvMA2l0pbS', '09543264746', 'Motorcycle', 'JGW 9643', 'uploads/licenses/license_19_1764665925.jpg', 'no', 5, 'active', '2025-12-02 08:57:53', NULL),
(20, 'Raffy Tulfo', 'raffytulfo@gmail.com', 'Cuta, Batangas City', '$2y$10$ZpYekbs6LEsy0M18mD/82OXybqQ5FDwlzDzU5tcaPEHUXrh5l6GV2', '0946134', 'Motorcycle', 'BIS 728', 'uploads/licenses/license_20_1764666013.jpg', 'no', 5, 'active', '2025-12-02 08:58:58', NULL),
(21, 'Mojo Jojo', 'mojo@gmail.com', 'Sta. Rita', '$2y$10$.EEPths/eDvU13/5HciISOLLIjmhIzxCYDZJGgmueF8H3kAOOa/JO', '09743764665', 'Motorcycle', 'JDG 1245', 'uploads/licenses/license_21_1764742719.jpg', 'no', 5, 'active', '2025-12-03 06:15:55', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vendor`
--

CREATE TABLE `vendor` (
  `vendor_id` int NOT NULL,
  `business_name` varchar(100) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `password` varchar(255) NOT NULL,
  `stall_name` varchar(100) DEFAULT NULL,
  `market_section` varchar(50) DEFAULT NULL,
  `permit_no` varchar(50) DEFAULT NULL,
  `permit_filepath` text,
  `status` enum('pending','approved','active','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_open` enum('yes','no') NOT NULL DEFAULT 'no',
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `vendor`
--

INSERT INTO `vendor` (`vendor_id`, `business_name`, `first_name`, `last_name`, `email`, `phone`, `address`, `password`, `stall_name`, `market_section`, `permit_no`, `permit_filepath`, `status`, `created_at`, `is_open`, `profile_image`) VALUES
(1, 'Pending Shop', 'Angielyn', 'Roxases', 'angielynroxas@gmail.com', '09876321412', 'Kumintang Ibaba', '$2y$10$qednCcrB9dk9usHuz5bm0u80bwFKagqFLosJX6iIjEv5ATEmnKUlG', 'Angielyn not Quinto Vegetables', 'Meat Section', 'BP-2025-12004', 'uploads/permits/permit_1_1764493573.png', 'rejected', '2025-11-30 09:05:25', 'no', 'uploads/profiles/vendor_1_1764773421.jpeg'),
(2, 'Pending Shop', 'Auiao', 'Qona', 'vendor@test.com', '0978641239', 'Inibam', '$2y$10$cLIjykp5IMtfeevzeNA.YOTIDVxoBuJds9DossO2jsq85EiUswjg2', NULL, NULL, NULL, NULL, 'active', '2025-11-30 13:17:28', 'yes', NULL),
(3, '', 'Jade', 'Diamond', 'jade@gmail.com', '563712842763', 'Calaca', '$2y$10$HZ73ZsXLzQAfqIxEGCUib.cDTVklD/ZsUBk1XJFdCciCA3jiqiTJu', 'Jade\'s Diamond Home Essential', 'Home Essentials', 'BP-2025-123', 'uploads/permits/permit_3_1764574853.jpg', 'active', '2025-12-01 07:40:06', 'yes', 'uploads/profiles/vendor_3_1764767222.jpg'),
(4, '', 'Biboy', 'Laure', 'bboy@blah.com', '09676557886', 'Kumintang Ibaba', '$2y$10$TivIcoo2Tl.iIYcU58HiBu2ehDd33epAF/SaVDpQteBfMA/scg3lK', 'Biboy\'s Pork Shop', 'Meat Section', 'BP82763-123', 'uploads/permits/permit_4_1764659216.jpg', 'active', '2025-12-02 07:04:29', 'yes', NULL),
(5, '', 'Juliet', 'Magsaysay', 'huleyet@gmail.com', '0923158464', 'Batangas', '$2y$10$8RHcoLLTt7dEtWHFyTGZIeqpc09UVSN.dx7WgeBVIzWz37HQDrQl6', 'Aling Juliet Shop', 'Dry Goods', 'BP-2025-62717', 'uploads/permits/permit_5_1764659548.jpg', 'active', '2025-12-02 07:10:33', 'yes', NULL),
(6, '', 'Buboy', 'Magsino', 'buboy@gmail.com', '09946644', 'Batangas City', '$2y$10$ls717y.W0TsN09LungK77eOlB8pU5AjcFAef65BtfL.Onty3q9U6u', 'Buboy’s Fresh Veggies', 'Vegetable Section', 'BP-2025-12346', 'uploads/permits/permit_6_1764660840.jpg', 'active', '2025-12-02 07:33:05', 'no', NULL),
(7, '', 'Bini', 'Joannah', 'j@blah.com', '09645284669', 'Libjo', '$2y$10$xnFuQfJT9fFA6CVQyULa6eHCnmxHB4Anybvv6ydV9GnWWs2fMsCjW', 'Bini Joannah Veggies', 'Vegetable Section', 'BP453654-87263', 'uploads/permits/permit_7_1764660830.jpg', 'active', '2025-12-02 07:33:07', 'yes', NULL),
(8, '', 'Bini', 'Marian', 'binibini@gmail.com', '09946644', 'Batangas City', '$2y$10$Up8ypEvsu/Hi/LlL5t3FpuhwcCvdTNLEbaYfSk8HgfIJPRpyrVu2y', 'Binibini’s Shop', 'Home Essentials', 'BP-2020-52718', 'uploads/permits/permit_8_1764661122.jpg', 'active', '2025-12-02 07:37:35', 'yes', NULL),
(9, '', 'nenet', 'labriga', 'n@blah.com', '09837467684', 'Gulod Labac', '$2y$10$AgYHkOoMWOs8VlzE3Q.ifupS8zYS2HTedOEsR6WS5XHzVziWWtqLW', 'Nenet\'s Fish Shop', 'Fish Section', 'BP68723566', 'uploads/permits/permit_9_1764663294.jpg', 'active', '2025-12-02 08:14:09', 'yes', NULL),
(10, '', 'Janiz', 'Kuyukoy', 'kuyukoy@gmail.com', '0934346', 'Batangas', '$2y$10$DKkCT9ibJwfDqOCUweTdwugCVbQrMFforDhLq0Job861SUktB0jDK', 'KKK OK', 'Meat Section', 'BP-2024-62829', 'uploads/permits/permit_10_1764663727.jpeg', 'pending', '2025-12-02 08:17:35', 'yes', NULL),
(11, '', 'Jorji', 'Panopio', 'jorji@gmail.com', '649438', 'Calicanto, Batangas City', '$2y$10$471adttEvW3oeo9bWIYtL.IWrpLEsbU2d/LU453wWx4Prorx6Nt4G', 'Jorji’s Gorgeous Essentials', 'Dry Goods', 'BP-2019-63636', 'uploads/permits/permit_11_1764664105.jpg', 'pending', '2025-12-02 08:23:13', 'yes', NULL),
(12, '', 'nathalia', 'batumbakal', 'nat@blah.com', '09867634978', 'Simlong', '$2y$10$JNY8vAYxTa03lyvpDQB3WuzZsPERiSk8QDbtiqNi4wHrkzmh8G9Ti', 'Nathalia\'s Fruits', 'Fruit Section', 'BP98547892', 'uploads/permits/permit_12_1764664085.png', 'pending', '2025-12-02 08:24:30', 'yes', NULL),
(13, '', 'Merry', 'Manalo', 'merry@gmail.com', '09387452659', 'Simlong', '$2y$10$XWcdNeMo.5aaC2P5LpmFRuwwsh4FRKhpBd2TQY2v/JHLaE/ooEn9K', 'Pending Shop', NULL, NULL, NULL, 'pending', '2025-12-03 05:46:40', 'yes', NULL),
(16, '', 'Merry', 'Manalo', 'm@gmail.com', '09387452659', 'Simlong', '$2y$10$x0ztQt.s99rRmeeLpbyHYOlZiLaytdnZdgSbEkpAppacjMud6Thpa', 'Merry\'s Grocery', 'Dry Goods', 'BP836535', 'uploads/permits/permit_16_1764741039.jpeg', 'pending', '2025-12-03 05:47:43', 'yes', NULL),
(18, '', 'sdghh', 'jfhdj', 'k@blah.com', '09384972743', 'dmxvn', '$2y$10$cbKOoRGGlS4dRgxvIteFsekle44adhYZ8N9qzA/24ICRbgDaqvNY6', 'Pending Shop', NULL, NULL, NULL, 'rejected', '2025-12-03 08:53:22', 'no', NULL),
(19, '', 'Anika', 'Manalo', 'anika@test.com', '09783146987', 'Kumintang Ibaba', '$2y$10$hWu6lYfEec.TTJNxuTWmv.JDJyC6ruQoTsQ5CqkTtF0A3oJP9mcDG', 'AnikaManalo', 'Home Essentials', 'BP-2025-1234', 'uploads/permits/permit_19_1765168601.jpg', 'active', '2025-12-08 04:36:04', 'no', NULL),
(20, '', 'Agude', 'Lapospongan', 'agude@gmail.com', '09747568377', 'Soro-Soro Ibaba', '$2y$10$nW0zJuqdqjueWdGuw/vdHeM3h//d2ZhmQyA34LscOvIXsehdcBoEO', 'Agude\'s Groceries', 'Dry Goods', 'BP 12345', 'uploads/permits/permit_20_1765428582.png', 'active', '2025-12-11 04:47:21', 'yes', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `delivery`
--
ALTER TABLE `delivery`
  ADD PRIMARY KEY (`delivery_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `vendor_id` (`vendor_id`),
  ADD KEY `rider_id` (`rider_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `idx_status` (`delivery_status`);

--
-- Indexes for table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `idx_status` (`order_status`),
  ADD KEY `idx_order_date` (`order_date`);

--
-- Indexes for table `order_item`
--
ALTER TABLE `order_item`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `order_reviews`
--
ALTER TABLE `order_reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `vendor_id` (`vendor_id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_stock` (`current_stock`);

--
-- Indexes for table `report`
--
ALTER TABLE `report`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `report_details`
--
ALTER TABLE `report_details`
  ADD PRIMARY KEY (`report_details_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `rider_id` (`rider_id`),
  ADD KEY `report_id` (`report_id`),
  ADD KEY `vendor_id` (`vendor_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `delivery_id` (`delivery_id`);

--
-- Indexes for table `rider`
--
ALTER TABLE `rider`
  ADD PRIMARY KEY (`rider_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_availability` (`availability_status`);

--
-- Indexes for table `vendor`
--
ALTER TABLE `vendor`
  ADD PRIMARY KEY (`vendor_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `customer_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `delivery`
--
ALTER TABLE `delivery`
  MODIFY `delivery_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `order`
--
ALTER TABLE `order`
  MODIFY `order_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `order_item`
--
ALTER TABLE `order_item`
  MODIFY `order_item_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `order_reviews`
--
ALTER TABLE `order_reviews`
  MODIFY `review_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `transaction_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `product_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT for table `report`
--
ALTER TABLE `report`
  MODIFY `report_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `report_details`
--
ALTER TABLE `report_details`
  MODIFY `report_details_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rider`
--
ALTER TABLE `rider`
  MODIFY `rider_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `vendor`
--
ALTER TABLE `vendor`
  MODIFY `vendor_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `delivery`
--
ALTER TABLE `delivery`
  ADD CONSTRAINT `delivery_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `delivery_ibfk_2` FOREIGN KEY (`vendor_id`) REFERENCES `vendor` (`vendor_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `delivery_ibfk_3` FOREIGN KEY (`rider_id`) REFERENCES `rider` (`rider_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `delivery_ibfk_4` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`) ON DELETE RESTRICT;

--
-- Constraints for table `order`
--
ALTER TABLE `order`
  ADD CONSTRAINT `order_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE;

--
-- Constraints for table `order_item`
--
ALTER TABLE `order_item`
  ADD CONSTRAINT `order_item_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_item_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON DELETE RESTRICT;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`vendor_id`) REFERENCES `vendor` (`vendor_id`) ON DELETE CASCADE;

--
-- Constraints for table `report`
--
ALTER TABLE `report`
  ADD CONSTRAINT `report_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`) ON DELETE CASCADE;

--
-- Constraints for table `report_details`
--
ALTER TABLE `report_details`
  ADD CONSTRAINT `report_details_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `report_details_ibfk_2` FOREIGN KEY (`rider_id`) REFERENCES `rider` (`rider_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `report_details_ibfk_3` FOREIGN KEY (`report_id`) REFERENCES `report` (`report_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `report_details_ibfk_4` FOREIGN KEY (`vendor_id`) REFERENCES `vendor` (`vendor_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `report_details_ibfk_5` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `report_details_ibfk_6` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `report_details_ibfk_7` FOREIGN KEY (`delivery_id`) REFERENCES `delivery` (`delivery_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
