-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 12:41 PM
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
-- Database: `snc_cafe_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_events`
--

CREATE TABLE `audit_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `module` enum('menu','recipe','inventory','order','kitchen','settings','discount') NOT NULL,
  `action` varchar(60) NOT NULL,
  `actor_id` int(10) UNSIGNED DEFAULT NULL,
  `actor_name` varchar(120) NOT NULL,
  `target_type` varchar(30) NOT NULL,
  `target_id` bigint(20) UNSIGNED DEFAULT NULL,
  `target_name` varchar(160) NOT NULL,
  `before_details` mediumtext DEFAULT NULL,
  `after_details` mediumtext DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_events`
--

INSERT INTO `audit_events` (`id`, `module`, `action`, `actor_id`, `actor_name`, `target_type`, `target_id`, `target_name`, `before_details`, `after_details`, `created_at`) VALUES
(45, 'order', 'paid', 2, 'Front Cashier', 'order', 76, 'SNC-20261127-0076', NULL, '{\"items_count\":2,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261127-0076\",\"payment_method\":\"gcash\",\"total_amount\":\"144.00\"}', '2026-11-27 07:31:43'),
(46, 'menu', 'availability_changed', 1, 'SNC Business Owner', 'menu_item', 4, 'Matcha Oat Latte', '{\"category\":\"Beverages\",\"is_available\":1,\"name\":\"Matcha Oat Latte\",\"price\":\"175.00\"}', '{\"category\":\"Beverages\",\"is_available\":0,\"name\":\"Matcha Oat Latte\",\"price\":\"175.00\"}', '2026-11-27 07:34:54'),
(47, 'menu', 'availability_changed', 1, 'SNC Business Owner', 'menu_item', 4, 'Matcha Oat Latte', '{\"category\":\"Beverages\",\"is_available\":0,\"name\":\"Matcha Oat Latte\",\"price\":\"175.00\"}', '{\"category\":\"Beverages\",\"is_available\":1,\"name\":\"Matcha Oat Latte\",\"price\":\"175.00\"}', '2026-11-27 07:34:55'),
(48, 'menu', 'availability_changed', 1, 'SNC Business Owner', 'menu_item', 4, 'Matcha Oat Latte', '{\"category\":\"Beverages\",\"is_available\":1,\"name\":\"Matcha Oat Latte\",\"price\":\"175.00\"}', '{\"category\":\"Beverages\",\"is_available\":0,\"name\":\"Matcha Oat Latte\",\"price\":\"175.00\"}', '2026-11-27 07:34:56'),
(49, 'menu', 'availability_changed', 1, 'SNC Business Owner', 'menu_item', 4, 'Matcha Oat Latte', '{\"category\":\"Beverages\",\"is_available\":0,\"name\":\"Matcha Oat Latte\",\"price\":\"175.00\"}', '{\"category\":\"Beverages\",\"is_available\":1,\"name\":\"Matcha Oat Latte\",\"price\":\"175.00\"}', '2026-11-27 07:34:57'),
(100, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 5, 'SNC-20261126-0005', '{\"kitchen_status\":\"ready\"}', '{\"kitchen_status\":\"completed\"}', '2026-11-27 07:46:38'),
(101, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 40, 'SNC-20261126-0040', '{\"kitchen_status\":\"ready\"}', '{\"kitchen_status\":\"completed\"}', '2026-11-27 07:46:39'),
(102, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 76, 'SNC-20261127-0076', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-27 07:46:43'),
(167, 'order', 'void_requested', 2, 'Front Cashier', 'order', 76, 'SNC-20261127-0076', NULL, '{\"reason\":\"she\'s a bitcch\",\"request_status\":\"pending\"}', '2026-11-27 08:10:07'),
(168, 'order', 'voided', 1, 'SNC Business Owner', 'order', 76, 'SNC-20261127-0076', '{\"kitchen_status\":\"preparing\",\"payment_status\":\"paid\",\"total_amount\":\"144.00\"}', '{\"kitchen_status\":\"preparing\",\"payment_status\":\"voided\",\"reason\":\"she\'s a bitcch\",\"total_amount\":\"144.00\"}', '2026-11-27 08:11:02'),
(169, 'order', 'void_approved', 1, 'SNC Business Owner', 'order', 76, 'SNC-20261127-0076', '{\"request_status\":\"pending\"}', '{\"reason\":\"Approved by owner.\",\"request_status\":\"approved\"}', '2026-11-27 08:11:02'),
(194, 'order', 'void_requested', 2, 'Front Cashier', 'order', 40, 'SNC-20261126-0040', NULL, '{\"reason\":\"bading\",\"request_status\":\"pending\"}', '2026-11-27 08:36:28'),
(242, 'settings', 'updated', 1, 'SNC Business Owner', 'settings', 1, 'System Settings', '{\"business_address\":\"\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"\",\"gcash_enabled\":1,\"paper_width\":\"80\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTO\"}', '{\"business_address\":\"\",\"business_name\":\"SNC 2018f\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"\",\"gcash_enabled\":1,\"paper_width\":\"80\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTO\"}', '2026-11-27 09:11:30'),
(243, 'settings', 'updated', 1, 'SNC Business Owner', 'settings', 1, 'System Settings', '{\"business_address\":\"\",\"business_name\":\"SNC 2018f\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"\",\"gcash_enabled\":1,\"paper_width\":\"80\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTO\"}', '{\"business_address\":\"\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"\",\"gcash_enabled\":1,\"paper_width\":\"80\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTO\"}', '2026-11-27 09:11:34'),
(244, 'settings', 'updated', 1, 'SNC Business Owner', 'settings', 1, 'System Settings', '{\"business_address\":\"\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"\",\"gcash_enabled\":1,\"paper_width\":\"80\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTO\"}', '{\"business_address\":\"\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"\",\"gcash_enabled\":1,\"paper_width\":\"80\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTOb\"}', '2026-11-27 09:11:43'),
(245, 'settings', 'updated', 1, 'SNC Business Owner', 'settings', 1, 'System Settings', '{\"business_address\":\"\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"\",\"gcash_enabled\":1,\"paper_width\":\"80\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTOb\"}', '{\"business_address\":\"\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"\",\"gcash_enabled\":1,\"paper_width\":\"58\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTO\"}', '2026-11-27 09:11:54'),
(246, 'settings', 'updated', 1, 'SNC Business Owner', 'settings', 1, 'System Settings', '{\"business_address\":\"\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"\",\"gcash_enabled\":1,\"paper_width\":\"58\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTO\"}', '{\"business_address\":\"James bading\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"43434343\",\"gcash_enabled\":1,\"paper_width\":\"58\",\"receipt_footer\":\"Thank you for dining with us!fdafdfafds\",\"receipt_header\":\"CAFÉ & RESTOfdfdfd\"}', '2026-11-29 13:00:23'),
(247, 'settings', 'updated', 1, 'SNC Business Owner', 'settings', 1, 'System Settings', '{\"business_address\":\"James bading\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"43434343\",\"gcash_enabled\":1,\"paper_width\":\"58\",\"receipt_footer\":\"Thank you for dining with us!fdafdfafds\",\"receipt_header\":\"CAFÉ & RESTOfdfdfd\"}', '{\"business_address\":\"Pagbilao branch\",\"business_name\":\"SNC 2018\",\"card_enabled\":1,\"cash_enabled\":1,\"contact_number\":\"09126681893\",\"gcash_enabled\":1,\"paper_width\":\"58\",\"receipt_footer\":\"Thank you for dining with us!\",\"receipt_header\":\"CAFÉ & RESTO\"}', '2026-11-29 13:00:57'),
(248, 'order', 'voided', 1, 'SNC Business Owner', 'order', 40, 'SNC-20261126-0040', '{\"kitchen_status\":\"completed\",\"payment_status\":\"paid\",\"total_amount\":\"600.00\"}', '{\"kitchen_status\":\"completed\",\"payment_status\":\"voided\",\"reason\":\"bading\",\"total_amount\":\"600.00\"}', '2026-11-29 13:02:33'),
(249, 'order', 'void_approved', 1, 'SNC Business Owner', 'order', 40, 'SNC-20261126-0040', '{\"request_status\":\"pending\"}', '{\"reason\":\"Approved by owner.\",\"request_status\":\"approved\"}', '2026-11-29 13:02:33'),
(250, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 4, 'SNC-20261126-0004', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 13:16:27'),
(251, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 4, 'SNC-20261126-0004', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 13:16:27'),
(252, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 4, 'SNC-20261126-0004', '{\"kitchen_status\":\"ready\"}', '{\"kitchen_status\":\"completed\"}', '2026-11-29 13:16:28'),
(253, 'order', 'paid', 2, 'Front Cashier', 'order', 193, 'SNC-20261129-0193', NULL, '{\"items_count\":13,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0193\",\"payment_method\":\"card\",\"total_amount\":\"3435.00\"}', '2026-11-29 14:38:28'),
(254, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 193, 'SNC-20261129-0193', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 14:39:03'),
(255, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 193, 'SNC-20261129-0193', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 14:39:10'),
(256, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 193, 'SNC-20261129-0193', '{\"kitchen_status\":\"ready\"}', '{\"kitchen_status\":\"completed\"}', '2026-11-29 14:39:15'),
(257, 'order', 'paid', 2, 'Front Cashier', 'order', 194, 'SNC-20261129-0194', NULL, '{\"items_count\":6,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0194\",\"payment_method\":\"cash\",\"total_amount\":\"1199.00\"}', '2026-11-29 14:47:42'),
(258, 'order', 'paid', 2, 'Front Cashier', 'order', 195, 'SNC-20261129-0195', NULL, '{\"items_count\":5,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0195\",\"payment_method\":\"cash\",\"total_amount\":\"1070.00\"}', '2026-11-29 14:47:46'),
(259, 'order', 'paid', 2, 'Front Cashier', 'order', 196, 'SNC-20261129-0196', NULL, '{\"items_count\":4,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0196\",\"payment_method\":\"cash\",\"total_amount\":\"1040.00\"}', '2026-11-29 14:48:11'),
(260, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 195, 'SNC-20261129-0195', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 14:48:22'),
(261, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 195, 'SNC-20261129-0195', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 14:48:22'),
(365, 'discount', 'requested', 2, 'Front Cashier', 'discount_request', 11, 'Custom Discount', NULL, '{\"discount_amount\":\"69.00\",\"reason\":\"lgbt discount\",\"request_status\":\"pending\"}', '2026-11-29 15:04:42'),
(366, 'discount', 'approved', 1, 'SNC Business Owner', 'discount_request', 11, 'Custom Discount', '{\"request_status\":\"pending\"}', '{\"reason\":\"Approved for this cart only.\",\"request_status\":\"approved\"}', '2026-11-29 15:05:30'),
(367, 'discount', 'preset_created', 1, 'SNC Business Owner', 'discount_preset', 7, 'LGBT Discount', NULL, '{\"discount_type\":\"fixed\",\"discount_value\":\"69.00\",\"is_active\":1,\"name\":\"LGBT Discount\",\"reason_required\":0,\"requires_approval\":0}', '2026-11-29 15:07:31'),
(370, 'order', 'paid', 2, 'Front Cashier', 'order', 223, 'SNC-20261129-0223', NULL, '{\"approved_by\":null,\"discount_amount\":\"69.00\",\"discount_name\":\"LGBT Discount\",\"items_count\":1,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0223\",\"payment_method\":\"cash\",\"reason\":\"\",\"total_amount\":\"81.00\"}', '2026-11-29 15:12:38'),
(373, 'order', 'paid', 2, 'Front Cashier', 'order', 224, 'SNC-20261129-0224', NULL, '{\"approved_by\":null,\"discount_amount\":\"69.00\",\"discount_name\":\"LGBT Discount\",\"items_count\":1,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0224\",\"payment_method\":\"cash\",\"reason\":\"\",\"total_amount\":\"81.00\"}', '2026-11-29 15:27:09'),
(374, 'discount', 'requested', 2, 'Front Cashier', 'discount_request', 13, 'Custom Discount', NULL, '{\"discount_amount\":\"20.00\",\"reason\":\"paldo\",\"request_status\":\"pending\"}', '2026-11-29 15:27:49'),
(407, 'order', 'paid', 2, 'Front Cashier', 'order', 239, 'SNC-20261129-0239', NULL, '{\"approved_by\":null,\"discount_amount\":\"0.00\",\"discount_name\":null,\"items_count\":1,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0239\",\"payment_method\":\"cash\",\"reason\":null,\"total_amount\":\"295.00\"}', '2026-11-29 15:48:31'),
(408, 'discount', 'requested', 2, 'Front Cashier', 'discount_request', 19, 'Custom Discount', NULL, '{\"discount_amount\":\"12.00\",\"reason\":\"fsd\",\"request_status\":\"pending\"}', '2026-11-29 15:49:36'),
(424, 'order', 'paid', 2, 'Front Cashier', 'order', 242, 'SNC-20261129-0242', NULL, '{\"approved_by\":null,\"discount_amount\":\"69.00\",\"discount_name\":\"LGBT Discount\",\"items_count\":1,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0242\",\"payment_method\":\"cash\",\"reason\":\"\",\"total_amount\":\"81.00\"}', '2026-11-29 15:58:14'),
(425, 'discount', 'cancelled', 2, 'Front Cashier', 'discount_request', 19, 'Custom Discount', '{\"request_status\":\"pending\"}', '{\"reason\":\"Cashier removed the discount request.\",\"request_status\":\"cancelled\"}', '2026-11-29 15:58:17'),
(426, 'discount', 'cancelled', 2, 'Front Cashier', 'discount_request', 13, 'Custom Discount', '{\"request_status\":\"pending\"}', '{\"reason\":\"Cashier removed the discount request.\",\"request_status\":\"cancelled\"}', '2026-11-29 15:58:18'),
(427, 'discount', 'cancelled', 2, 'Front Cashier', 'discount_request', 11, 'Custom Discount', '{\"request_status\":\"approved\"}', '{\"reason\":\"Cashier removed the discount request.\",\"request_status\":\"cancelled\"}', '2026-11-29 15:58:18'),
(428, 'discount', 'requested', 2, 'Front Cashier', 'discount_request', 23, 'Custom Discount', NULL, '{\"discount_amount\":\"10.00\",\"reason\":\"paldo\",\"request_status\":\"pending\"}', '2026-11-29 15:58:58'),
(429, 'discount', 'approved', 1, 'SNC Business Owner', 'discount_request', 23, 'Custom Discount', '{\"request_status\":\"pending\"}', '{\"reason\":\"Approved for this cart only.\",\"request_status\":\"approved\"}', '2026-11-29 16:01:03'),
(432, 'order', 'paid', 2, 'Front Cashier', 'order', 243, 'SNC-20261129-0243', NULL, '{\"approved_by\":\"SNC Business Owner\",\"discount_amount\":\"10.00\",\"discount_name\":\"Custom Discount\",\"items_count\":1,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0243\",\"payment_method\":\"cash\",\"reason\":\"paldo\",\"total_amount\":\"140.00\"}', '2026-11-29 16:07:11'),
(433, 'order', 'paid', 2, 'Front Cashier', 'order', 244, 'SNC-20261129-0244', NULL, '{\"approved_by\":null,\"discount_amount\":\"0.00\",\"discount_name\":null,\"items_count\":4,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0244\",\"payment_method\":\"cash\",\"reason\":null,\"total_amount\":\"614.00\"}', '2026-11-29 16:08:25'),
(434, 'menu', 'category_renamed', 1, 'SNC Business Owner', 'category', 3, 'Pastries', '{\"name\":\"Pastriesdse\"}', '{\"affected_items\":1,\"name\":\"Pastries\"}', '2026-11-29 16:46:11'),
(467, 'order', 'paid', 2, 'Front Cashier', 'order', 255, 'SNC-20261129-0255', NULL, '{\"approved_by\":null,\"discount_amount\":\"0.00\",\"discount_name\":null,\"items_count\":1,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0255\",\"payment_method\":\"cash\",\"reason\":null,\"total_amount\":\"150.00\"}', '2026-11-29 17:33:26'),
(510, 'menu', 'availability_changed', 1, 'SNC Business Owner', 'menu_item', 3, 'Caramel Macchiato', '{\"category\":\"Beverages\",\"is_available\":1,\"name\":\"Caramel Macchiato\",\"price\":\"165.00\"}', '{\"category\":\"Beverages\",\"is_available\":0,\"name\":\"Caramel Macchiato\",\"price\":\"165.00\"}', '2026-11-29 18:04:25'),
(511, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 194, 'SNC-20261129-0194', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:21:47'),
(512, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 196, 'SNC-20261129-0196', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:21:53'),
(513, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 194, 'SNC-20261129-0194', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 18:22:02'),
(514, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 196, 'SNC-20261129-0196', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 18:26:43'),
(515, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:29:00'),
(516, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 224, 'SNC-20261129-0224', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:30:19'),
(517, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:30:23'),
(518, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 242, 'SNC-20261129-0242', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:30:24'),
(519, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 243, 'SNC-20261129-0243', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:30:25'),
(520, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:30:25'),
(521, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 255, 'SNC-20261129-0255', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:30:26'),
(522, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 196, 'SNC-20261129-0196', '{\"kitchen_status\":\"ready\"}', '{\"kitchen_status\":\"completed\"}', '2026-11-29 18:30:51'),
(523, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 195, 'SNC-20261129-0195', '{\"kitchen_status\":\"ready\"}', '{\"kitchen_status\":\"completed\"}', '2026-11-29 18:30:52'),
(524, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:00'),
(525, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:01'),
(526, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:01'),
(527, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:01'),
(528, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:02'),
(529, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:03'),
(530, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:03'),
(531, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:04'),
(532, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:04'),
(533, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:04'),
(534, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:04'),
(535, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:04'),
(536, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:05'),
(537, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:05'),
(538, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:07'),
(539, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":0}', '{\"item_name\":\"Caramel Macchiato\",\"prepared_quantity\":1}', '2026-11-29 18:31:07'),
(540, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":0}', '{\"item_name\":\"Beef Tapa Rice Bowl\",\"prepared_quantity\":1}', '2026-11-29 18:31:08'),
(541, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":0}', '{\"item_name\":\"Daniel Paraiso\",\"prepared_quantity\":1}', '2026-11-29 18:31:08'),
(542, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:11'),
(543, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":1}', '{\"item_name\":\"Caramel Macchiato\",\"prepared_quantity\":0}', '2026-11-29 18:31:11'),
(544, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":1}', '{\"item_name\":\"Beef Tapa Rice Bowl\",\"prepared_quantity\":0}', '2026-11-29 18:31:12'),
(545, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":1}', '{\"item_name\":\"Daniel Paraiso\",\"prepared_quantity\":0}', '2026-11-29 18:31:12'),
(546, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:14'),
(547, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":0}', '{\"item_name\":\"Caramel Macchiato\",\"prepared_quantity\":1}', '2026-11-29 18:31:15'),
(548, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":0}', '{\"item_name\":\"Beef Tapa Rice Bowl\",\"prepared_quantity\":1}', '2026-11-29 18:31:15'),
(549, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"prepared_quantity\":0}', '{\"item_name\":\"Daniel Paraiso\",\"prepared_quantity\":1}', '2026-11-29 18:31:15'),
(550, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 244, 'SNC-20261129-0244', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 18:31:16'),
(557, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:33'),
(558, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:33'),
(559, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:34'),
(560, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:31:34'),
(561, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:31:36'),
(562, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 223, 'SNC-20261129-0223', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 18:31:37'),
(592, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":0}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":1}', '2026-11-29 18:32:09'),
(593, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":1}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":0}', '2026-11-29 18:32:10'),
(594, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":0}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":1}', '2026-11-29 18:32:12'),
(595, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":1}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":0}', '2026-11-29 18:32:12'),
(596, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":0}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":1}', '2026-11-29 18:32:13'),
(597, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":1}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":0}', '2026-11-29 18:32:14'),
(598, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":0}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":1}', '2026-11-29 18:32:14'),
(599, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":1}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":0}', '2026-11-29 18:32:14'),
(600, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":0}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":1}', '2026-11-29 18:32:15'),
(601, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":1}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":0}', '2026-11-29 18:32:15'),
(602, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":0}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":1}', '2026-11-29 18:32:15'),
(603, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":1}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":0}', '2026-11-29 18:32:15'),
(604, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 224, 'SNC-20261129-0224', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:32:22'),
(605, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 224, 'SNC-20261129-0224', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 18:32:26'),
(612, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 194, 'SNC-20261129-0194', '{\"kitchen_status\":\"ready\"}', '{\"kitchen_status\":\"completed\"}', '2026-11-29 18:33:02'),
(613, 'order', 'paid', 2, 'Front Cashier', 'order', 281, 'SNC-20261129-0281', NULL, '{\"approved_by\":null,\"discount_amount\":\"0.00\",\"discount_name\":null,\"items_count\":5,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0281\",\"payment_method\":\"cash\",\"reason\":null,\"total_amount\":\"750.00\"}', '2026-11-29 18:33:18'),
(614, 'order', 'paid', 2, 'Front Cashier', 'order', 282, 'SNC-20261129-0282', NULL, '{\"approved_by\":null,\"discount_amount\":\"0.00\",\"discount_name\":null,\"items_count\":5,\"kitchen_status\":\"pending\",\"order_number\":\"SNC-20261129-0282\",\"payment_method\":\"cash\",\"reason\":null,\"total_amount\":\"1140.00\"}', '2026-11-29 18:33:30'),
(615, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:33:47'),
(616, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 281, 'SNC-20261129-0281', '{\"kitchen_status\":\"pending\"}', '{\"kitchen_status\":\"preparing\"}', '2026-11-29 18:33:57'),
(617, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":1}', '2026-11-29 18:34:05'),
(618, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":1}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":2}', '2026-11-29 18:34:06'),
(619, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":2}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":1}', '2026-11-29 18:34:09'),
(620, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":1}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":2}', '2026-11-29 18:34:10'),
(621, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Truffle Cream Pasta\",\"prepared_quantity\":2}', '2026-11-29 18:34:26'),
(622, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":2}', '{\"item_name\":\"Truffle Cream Pasta\",\"prepared_quantity\":0}', '2026-11-29 18:34:27'),
(623, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"prepared_quantity\":0}', '{\"item_name\":\"Crispy Chicken Katsu\",\"prepared_quantity\":1}', '2026-11-29 18:35:38'),
(624, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 242, 'SNC-20261129-0242', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:35:45'),
(625, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 242, 'SNC-20261129-0242', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:35:46'),
(626, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":2}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":1}', '2026-11-29 18:35:52'),
(627, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":1}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":0}', '2026-11-29 18:35:53'),
(628, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":1}', '2026-11-29 18:35:53'),
(629, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":1}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":2}', '2026-11-29 18:35:54'),
(630, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:36:17'),
(631, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:36:18'),
(632, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":2}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":1}', '2026-11-29 18:36:19'),
(633, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":1}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":0}', '2026-11-29 18:36:19'),
(634, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":1}', '2026-11-29 18:36:20'),
(635, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":1}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":2}', '2026-11-29 18:36:21'),
(636, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Truffle Cream Pasta\",\"prepared_quantity\":1}', '2026-11-29 18:36:22'),
(637, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":1}', '{\"item_name\":\"Truffle Cream Pasta\",\"prepared_quantity\":2}', '2026-11-29 18:36:22'),
(638, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":2}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":0}', '2026-11-29 18:36:23'),
(639, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":2}', '{\"item_name\":\"Truffle Cream Pasta\",\"prepared_quantity\":0}', '2026-11-29 18:36:24'),
(640, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Truffle Cream Pasta\",\"prepared_quantity\":2}', '2026-11-29 18:36:24'),
(641, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Matcha Oat Latte\",\"prepared_quantity\":2}', '2026-11-29 18:36:26'),
(642, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 239, 'SNC-20261129-0239', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 18:36:35'),
(643, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 242, 'SNC-20261129-0242', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:36:36'),
(644, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 242, 'SNC-20261129-0242', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 18:36:37'),
(645, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:36:43'),
(646, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 243, 'SNC-20261129-0243', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:37:02'),
(647, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 243, 'SNC-20261129-0243', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 18:37:04'),
(648, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 243, 'SNC-20261129-0243', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 18:37:05'),
(649, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 19:11:39'),
(650, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 282, 'SNC-20261129-0282', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 19:11:40'),
(651, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 281, 'SNC-20261129-0281', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 19:11:49'),
(652, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 281, 'SNC-20261129-0281', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":2}', '2026-11-29 19:11:50'),
(653, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 281, 'SNC-20261129-0281', '{\"prepared_quantity\":2}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":3}', '2026-11-29 19:11:50'),
(654, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 281, 'SNC-20261129-0281', '{\"prepared_quantity\":3}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":4}', '2026-11-29 19:11:50'),
(655, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 281, 'SNC-20261129-0281', '{\"prepared_quantity\":4}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":5}', '2026-11-29 19:11:51'),
(656, 'kitchen', 'status_changed', 3, 'Kitchen Lead', 'order', 281, 'SNC-20261129-0281', '{\"kitchen_status\":\"preparing\"}', '{\"kitchen_status\":\"ready\"}', '2026-11-29 19:11:54'),
(689, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 255, 'SNC-20261129-0255', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 19:17:42'),
(690, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 255, 'SNC-20261129-0255', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 19:17:43'),
(691, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 255, 'SNC-20261129-0255', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 19:19:48'),
(692, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 255, 'SNC-20261129-0255', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 19:19:48'),
(693, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 243, 'SNC-20261129-0243', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 19:19:52'),
(694, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 255, 'SNC-20261129-0255', '{\"prepared_quantity\":0}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":1}', '2026-11-29 19:19:54'),
(695, 'kitchen', 'item_prepared', 3, 'Kitchen Lead', 'order', 255, 'SNC-20261129-0255', '{\"prepared_quantity\":1}', '{\"item_name\":\"Bistre Cold Brew\",\"prepared_quantity\":0}', '2026-11-29 19:19:59'),
(696, 'menu', 'category_renamed', 1, 'SNC Business Owner', 'category', 2, 'Non Cofee', '{\"name\":\"Kitchenff\"}', '{\"affected_items\":3,\"name\":\"Non Cofee\"}', '2026-11-29 19:24:39'),
(697, 'menu', 'category_renamed', 1, 'SNC Business Owner', 'category', 8, 'Cofee', '{\"name\":\"fsadf\"}', '{\"affected_items\":0,\"name\":\"Cofee\"}', '2026-11-29 19:24:41'),
(698, 'menu', 'category_renamed', 1, 'SNC Business Owner', 'category', 6, 'Breakfast', '{\"name\":\"James\"}', '{\"affected_items\":1,\"name\":\"Breakfast\"}', '2026-11-29 19:24:42'),
(732, 'menu', 'category_renamed', 1, 'SNC Business Owner', 'category', 1, 'jkadf', '{\"name\":\"Beverages\"}', '{\"affected_items\":4,\"name\":\"jkadf\"}', '2026-11-29 19:30:05'),
(733, 'menu', 'category_renamed', 1, 'SNC Business Owner', 'category', 8, 'Cofeek', '{\"name\":\"Cofee\"}', '{\"affected_items\":0,\"name\":\"Cofeek\"}', '2026-11-29 19:31:10'),
(734, 'menu', 'category_renamed', 1, 'SNC Business Owner', 'category', 8, 'Cofee', '{\"name\":\"Cofeek\"}', '{\"affected_items\":0,\"name\":\"Cofee\"}', '2026-11-29 19:31:22'),
(735, 'menu', 'category_renamed', 1, 'SNC Business Owner', 'category', 1, 'Beverages', '{\"name\":\"jkadf\"}', '{\"affected_items\":4,\"name\":\"Beverages\"}', '2026-11-29 19:32:14'),
(736, 'menu', 'availability_changed', 3, 'Kitchen Lead', 'menu_item', 4, 'Matcha Oat Latte', '{\"availability_status\":\"available\",\"is_available\":1}', '{\"availability_status\":\"temporarily_unavailable\",\"is_available\":0}', '2026-11-29 19:37:19'),
(737, 'menu', 'availability_changed', 3, 'Kitchen Lead', 'menu_item', 1, 'Iced Spanish Latte', '{\"availability_status\":\"available\",\"is_available\":1}', '{\"availability_status\":\"sold_out\",\"is_available\":0}', '2026-11-29 19:37:20');

-- --------------------------------------------------------

--
-- Table structure for table `audit_recording_info`
--

CREATE TABLE `audit_recording_info` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `started_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_recording_info`
--

INSERT INTO `audit_recording_info` (`id`, `started_at`) VALUES
(1, '2026-11-27 02:21:49');

-- --------------------------------------------------------

--
-- Table structure for table `auth_audit_logs`
--

CREATE TABLE `auth_audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `username_attempted` varchar(60) NOT NULL,
  `portal_selected` enum('admin','staff') DEFAULT NULL,
  `event_type` enum('login_success','login_failed','portal_mismatch','inactive_account','logout') NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `auth_audit_logs`
--

INSERT INTO `auth_audit_logs` (`id`, `user_id`, `username_attempted`, `portal_selected`, `event_type`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:22:10'),
(2, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:30:46'),
(3, 2, 'cashier1', 'admin', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:30:52'),
(4, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:31:06'),
(5, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:32:09'),
(6, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:32:17'),
(7, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:32:55'),
(8, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:33:00'),
(9, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:35:00'),
(10, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:35:05'),
(11, 1, 'admin', 'admin', 'login_failed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:35:14'),
(12, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:35:21'),
(13, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:35:30'),
(14, 2, 'cashier1', 'admin', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:35:34'),
(15, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:35:38'),
(16, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:41:11'),
(17, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:41:13'),
(18, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:43:48'),
(19, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:43:57'),
(20, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:44:58'),
(21, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:45:06'),
(22, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:50:02'),
(23, 1, 'admin', 'staff', 'login_failed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:50:09'),
(24, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:50:12'),
(25, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 19:50:20'),
(26, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:28:42'),
(27, 2, 'cashier1', 'admin', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:28:46'),
(28, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:28:50'),
(29, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:38:10'),
(30, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:45:44'),
(31, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:48:28'),
(32, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:51:19'),
(33, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:51:24'),
(34, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:54:09'),
(35, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:54:16'),
(36, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:54:34'),
(37, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:55:04'),
(38, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:55:17'),
(39, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:57:04'),
(40, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:57:10'),
(41, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:57:24'),
(42, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:57:27'),
(43, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:57:34'),
(44, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:57:37'),
(45, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:57:42'),
(46, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:57:54'),
(47, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:58:03'),
(48, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:59:53'),
(49, 1, 'admin', 'admin', 'login_failed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 21:59:58'),
(50, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:00:02'),
(51, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:01:41'),
(52, 2, 'cashier1', 'admin', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:01:46'),
(53, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:01:49'),
(54, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:02:15'),
(55, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:09:19'),
(56, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:12:54'),
(57, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:13:00'),
(58, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:13:05'),
(59, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:13:09'),
(60, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:13:20'),
(61, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:13:27'),
(62, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:15:06'),
(63, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:35:06'),
(64, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:35:17'),
(65, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:36:07'),
(66, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:36:10'),
(67, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:36:10'),
(68, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:36:14'),
(69, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:36:33'),
(70, 2, 'cashier1', 'admin', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:36:42'),
(71, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:36:49'),
(72, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:36:51'),
(73, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:36:59'),
(74, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:38:33'),
(75, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:38:36'),
(76, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:39:09'),
(77, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:39:46'),
(78, 2, 'cashier1', 'admin', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:39:52'),
(79, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:39:55'),
(80, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:42:38'),
(81, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:42:42'),
(82, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:49:20'),
(83, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-26 22:50:13'),
(84, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-26 22:50:14'),
(85, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:54:09'),
(86, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:56:22'),
(87, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 22:58:53'),
(88, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 23:02:02'),
(89, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 23:08:08'),
(90, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-26 23:09:45'),
(91, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-26 23:09:45'),
(92, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-26 23:09:45'),
(93, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 23:12:11'),
(94, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 23:15:08'),
(95, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 23:24:21'),
(96, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 23:28:09'),
(97, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:06:13'),
(98, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:07:18'),
(99, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:07:18'),
(100, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:07:18'),
(101, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:17:21'),
(102, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:20:22'),
(103, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:26:44'),
(104, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:28:12'),
(105, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:28:13'),
(106, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:28:13'),
(107, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:29:45'),
(108, 2, 'cashier1', 'admin', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:29:49'),
(109, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:29:52'),
(110, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:30:02'),
(111, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:30:06'),
(112, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:30:16'),
(113, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:30:22'),
(114, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:40:51'),
(115, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:41:40'),
(116, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:41:40'),
(117, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:41:41'),
(118, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 01:41:41'),
(119, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:41:50'),
(120, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:42:15'),
(121, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 02:00:17'),
(122, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 02:01:08'),
(123, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 02:01:13'),
(124, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:03:50'),
(125, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:03:50'),
(126, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:03:50'),
(127, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:09:20'),
(128, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:09:20'),
(129, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:09:20'),
(130, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:15:54'),
(135, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 02:16:30'),
(137, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:27:34'),
(138, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:27:34'),
(139, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 02:27:35'),
(140, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 02:28:51'),
(141, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:31:05'),
(142, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:31:12'),
(143, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:32:49'),
(144, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:33:08'),
(145, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 07:38:31'),
(146, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 07:38:31'),
(147, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 07:38:32'),
(149, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:40:03'),
(150, 2, 'cashier1', 'admin', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:40:08'),
(151, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:40:11'),
(152, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:40:50'),
(153, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:40:54'),
(154, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:40:59'),
(155, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:41:16'),
(156, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:41:20'),
(157, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:45:02'),
(158, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:45:07'),
(159, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:46:16'),
(160, 2, 'cashier1', 'admin', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:46:18'),
(161, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:46:23'),
(162, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:46:29'),
(163, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:46:36'),
(164, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:46:44'),
(165, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:46:48'),
(166, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:46:56'),
(167, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:47:01'),
(168, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:47:19'),
(169, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:47:23'),
(171, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:49:16'),
(172, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 07:49:56'),
(173, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 07:49:56'),
(174, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 07:49:56'),
(175, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 07:50:38'),
(176, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 07:50:38'),
(177, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 07:50:39'),
(178, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:50:59'),
(179, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:51:05'),
(180, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:05:23'),
(181, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:05:29'),
(182, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:07:16'),
(183, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:07:22'),
(184, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:07:50'),
(185, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:10:17'),
(186, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:10:21'),
(187, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:11:05'),
(188, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:11:10'),
(189, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:11:49'),
(190, NULL, 'vpaa', 'staff', 'login_failed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:11:57'),
(191, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:12:00'),
(192, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:12:02'),
(193, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:13:23'),
(194, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:13:33'),
(195, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:22:44'),
(196, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 08:33:38'),
(197, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 08:33:38'),
(198, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 08:33:38'),
(199, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:34:11'),
(200, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:34:31'),
(201, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:34:36'),
(202, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:36:05'),
(203, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:36:11'),
(204, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:36:13'),
(205, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:36:17'),
(206, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:36:31'),
(207, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:36:39'),
(208, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 08:44:58'),
(209, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 08:44:58'),
(210, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 08:44:58'),
(211, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:45:22'),
(212, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 08:45:28'),
(214, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 09:08:27'),
(215, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 09:08:27'),
(216, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 09:08:27'),
(217, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 09:16:15'),
(218, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 09:16:15'),
(219, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-27 09:16:16'),
(220, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 13:15:39'),
(221, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 13:15:47'),
(222, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 13:16:19'),
(223, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 13:16:25'),
(224, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 13:16:30'),
(225, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 13:16:38'),
(226, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 13:16:41'),
(227, 1, 'admin', 'admin', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-29 14:36:59'),
(228, 2, 'cashier1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-29 14:37:00'),
(229, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Python-urllib/3.12', '2026-11-29 14:37:00'),
(230, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:37:37'),
(231, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:37:42'),
(232, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:37:45'),
(233, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:37:48'),
(234, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:38:55'),
(235, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:39:00'),
(236, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:39:18'),
(237, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:39:37'),
(238, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:46:44'),
(239, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:46:49'),
(240, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:47:14'),
(241, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:47:23'),
(242, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:47:25'),
(243, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:47:27'),
(244, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:47:29'),
(245, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:47:32'),
(246, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:48:14'),
(247, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:48:20'),
(248, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:49:31'),
(249, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:49:35'),
(251, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:56:06'),
(252, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:56:25'),
(253, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:59:22'),
(254, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 14:59:27'),
(255, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:05:04'),
(256, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:05:08'),
(257, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:05:34'),
(258, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:05:39'),
(259, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:06:26'),
(260, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:06:31'),
(261, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:07:34'),
(262, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:07:42'),
(263, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:11:03'),
(264, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:11:09'),
(265, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:11:49'),
(266, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:11:52'),
(267, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:12:05'),
(268, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:12:09'),
(269, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:12:44'),
(270, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:12:48'),
(271, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:12:50'),
(272, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:13:26'),
(273, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:13:30'),
(274, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:16:17'),
(275, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:16:27'),
(276, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:19:04'),
(277, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:19:11'),
(278, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:26:58'),
(279, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:27:01'),
(280, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:27:10'),
(281, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:27:20'),
(282, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:39:26'),
(283, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:39:32'),
(284, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:50:56'),
(285, 1, 'admin', 'staff', 'portal_mismatch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:51:01'),
(286, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:51:04'),
(287, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:55:51'),
(288, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:56:06'),
(289, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:57:31'),
(290, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:57:36'),
(291, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:58:22'),
(292, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:58:25'),
(293, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:58:36'),
(294, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 15:58:40'),
(295, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:00:18'),
(296, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:00:22'),
(297, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:01:07'),
(298, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:01:10'),
(299, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:04:18'),
(300, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:04:26'),
(301, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:07:12');
INSERT INTO `auth_audit_logs` (`id`, `user_id`, `username_attempted`, `portal_selected`, `event_type`, `ip_address`, `user_agent`, `created_at`) VALUES
(302, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:07:16'),
(303, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:07:20'),
(304, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:07:25'),
(305, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:45:47'),
(306, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 16:45:50'),
(307, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:13:35'),
(308, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:13:41'),
(309, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:32:34'),
(310, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:32:54'),
(311, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:33:15'),
(312, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:33:18'),
(313, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:33:27'),
(314, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:33:35'),
(315, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:34:00'),
(316, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:34:03'),
(317, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:34:32'),
(318, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:34:37'),
(319, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:35:51'),
(320, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 17:35:56'),
(321, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:04:14'),
(322, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:04:19'),
(323, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:04:27'),
(324, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:04:32'),
(325, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:16:47'),
(326, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:16:56'),
(328, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:33:04'),
(329, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:33:10'),
(330, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:33:31'),
(331, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:33:35'),
(332, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:40:06'),
(333, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 18:40:09'),
(334, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:10:31'),
(335, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:10:36'),
(336, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:17:49'),
(337, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:18:15'),
(338, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:23:03'),
(339, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:23:07'),
(340, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:23:20'),
(341, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:23:23'),
(342, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:25:36'),
(343, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:25:47'),
(344, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:25:55'),
(345, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:26:09'),
(347, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:26:58'),
(348, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:27:01'),
(349, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:27:52'),
(350, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:27:56'),
(351, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:29:40'),
(352, 1, 'admin', 'admin', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:29:45'),
(353, 1, 'admin', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:32:18'),
(354, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:32:22'),
(355, 2, 'cashier1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:37:08'),
(356, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:37:12'),
(357, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:37:24'),
(358, 3, 'kitchen1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:37:28'),
(359, 3, 'kitchen1', NULL, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:37:29'),
(360, 2, 'cashier1', 'staff', 'login_success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-29 19:37:32');

-- --------------------------------------------------------

--
-- Table structure for table `discount_presets`
--

CREATE TABLE `discount_presets` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `discount_type` enum('percent','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 0,
  `reason_required` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `discount_presets`
--

INSERT INTO `discount_presets` (`id`, `name`, `discount_type`, `discount_value`, `requires_approval`, `reason_required`, `is_active`, `revision`) VALUES
(7, 'LGBT Discount', 'fixed', 69.00, 0, 0, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `discount_requests`
--

CREATE TABLE `discount_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `requester_id` int(10) UNSIGNED DEFAULT NULL,
  `requester_name` varchar(120) NOT NULL,
  `preset_id` int(10) UNSIGNED DEFAULT NULL,
  `preset_revision` int(10) UNSIGNED DEFAULT NULL,
  `discount_name` varchar(80) NOT NULL,
  `discount_type` enum('percent','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `reason` varchar(240) NOT NULL,
  `items_json` text NOT NULL,
  `cart_hash` char(64) NOT NULL,
  `order_type` enum('dine_in','takeout') NOT NULL,
  `table_or_note` varchar(80) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `request_key` char(32) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewer_id` int(10) UNSIGNED DEFAULT NULL,
  `reviewer_name` varchar(120) DEFAULT NULL,
  `decision_reason` varchar(240) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `used_order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `held_status` enum('held','completed','dismissed') NOT NULL DEFAULT 'held'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `discount_requests`
--

INSERT INTO `discount_requests` (`id`, `requester_id`, `requester_name`, `preset_id`, `preset_revision`, `discount_name`, `discount_type`, `discount_value`, `reason`, `items_json`, `cart_hash`, `order_type`, `table_or_note`, `subtotal`, `discount_amount`, `status`, `request_key`, `created_at`, `reviewer_id`, `reviewer_name`, `decision_reason`, `reviewed_at`, `used_order_id`, `held_status`) VALUES
(11, 2, 'Front Cashier', NULL, NULL, 'Custom Discount', 'fixed', 69.00, 'lgbt discount', '[{\"id\":2,\"name\":\"Bistre Cold Brew\",\"qty\":1,\"price\":15000}]', '947e7228696cbf3d262ad66ace866059df92cc30386d5bb09d7cfc1d112a08de', 'dine_in', '', 150.00, 69.00, 'cancelled', 'd0591604224674211eecef2d57f0eefa', '2026-11-29 15:04:42', 1, 'SNC Business Owner', 'Approved for this cart only.', '2026-11-29 15:05:30', NULL, 'dismissed'),
(13, 2, 'Front Cashier', NULL, NULL, 'Custom Discount', 'fixed', 20.00, 'paldo', '[{\"id\":2,\"name\":\"Bistre Cold Brew\",\"qty\":1,\"price\":15000}]', '947e7228696cbf3d262ad66ace866059df92cc30386d5bb09d7cfc1d112a08de', 'dine_in', '', 150.00, 20.00, 'cancelled', 'd412577eccfdc7d223060c46cb239487', '2026-11-29 15:27:49', NULL, NULL, NULL, NULL, NULL, 'dismissed'),
(19, 2, 'Front Cashier', NULL, NULL, 'Custom Discount', 'fixed', 12.00, 'fsd', '[{\"id\":2,\"name\":\"Bistre Cold Brew\",\"qty\":1,\"price\":15000}]', '947e7228696cbf3d262ad66ace866059df92cc30386d5bb09d7cfc1d112a08de', 'dine_in', '', 150.00, 12.00, 'cancelled', '4a7a896687088b99bacb638b2a0bf751', '2026-11-29 15:49:36', NULL, NULL, NULL, NULL, NULL, 'dismissed'),
(23, 2, 'Front Cashier', NULL, NULL, 'Custom Discount', 'fixed', 10.00, 'paldo', '[{\"id\":2,\"name\":\"Bistre Cold Brew\",\"qty\":1,\"price\":15000}]', '947e7228696cbf3d262ad66ace866059df92cc30386d5bb09d7cfc1d112a08de', 'dine_in', '', 150.00, 10.00, 'approved', '4ad98c7e2cecdabd0d7d6a0a7a82ceeb', '2026-11-29 15:58:58', 1, 'SNC Business Owner', 'Approved for this cart only.', '2026-11-29 16:01:03', 243, 'completed');

-- --------------------------------------------------------

--
-- Table structure for table `held_carts`
--

CREATE TABLE `held_carts` (
  `id` int(10) UNSIGNED NOT NULL,
  `cashier_id` int(10) UNSIGNED NOT NULL,
  `request_key` char(32) NOT NULL,
  `request_hash` char(64) NOT NULL,
  `cart_json` text NOT NULL,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `status` enum('held','completed','dismissed','converted') NOT NULL DEFAULT 'held',
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `held_carts`
--

INSERT INTO `held_carts` (`id`, `cashier_id`, `request_key`, `request_hash`, `cart_json`, `revision`, `status`, `order_id`, `created_at`, `updated_at`) VALUES
(9, 2, '441907f9f4efaf1a5b854e66d5e079af', '4e4ea0d38b066db6fd5297c0657ccb293509f113c8ff30d21a60051b9c1449a8', '{\"items\":[{\"id\":2,\"name\":\"Bistre Cold Brew\",\"qty\":1,\"price\":15000}],\"subtotal\":\"150.00\",\"order_type\":\"dine_in\",\"table_or_note\":\"\",\"payment_method\":\"cash\",\"discount\":{\"kind\":\"none\"},\"discount_name\":null}', 3, 'held', NULL, '2026-11-29 17:59:17', '2026-11-29 18:02:05'),
(10, 2, 'fd0822be773ecec78d0c34213910a212', '5bea1e28161a90e9244faffd49dc63db85792caaee46b1db32795c1f98207afa', '{\"items\":[{\"id\":1,\"name\":\"Iced Spanish Latte\",\"qty\":1,\"price\":16000},{\"id\":2,\"name\":\"Bistre Cold Brew\",\"qty\":2,\"price\":15000},{\"id\":7,\"name\":\"Beef Tapa Rice Bowl\",\"qty\":1,\"price\":26500},{\"id\":11,\"name\":\"Daniel Paraiso\",\"qty\":2,\"price\":3400}],\"subtotal\":\"793.00\",\"order_type\":\"dine_in\",\"table_or_note\":\"\",\"payment_method\":\"cash\",\"discount\":{\"kind\":\"none\"},\"discount_name\":null}', 1, 'held', NULL, '2026-11-29 18:33:23', '2026-11-29 18:33:23');

-- --------------------------------------------------------

--
-- Table structure for table `held_cart_saves`
--

CREATE TABLE `held_cart_saves` (
  `request_key` char(32) NOT NULL,
  `request_hash` char(64) NOT NULL,
  `cashier_id` int(10) UNSIGNED NOT NULL,
  `held_cart_id` int(10) UNSIGNED DEFAULT NULL,
  `revision` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `held_cart_saves`
--

INSERT INTO `held_cart_saves` (`request_key`, `request_hash`, `cashier_id`, `held_cart_id`, `revision`) VALUES
('441907f9f4efaf1a5b854e66d5e079af', '4e4ea0d38b066db6fd5297c0657ccb293509f113c8ff30d21a60051b9c1449a8', 2, 9, 1),
('4f39103ad4fe5d206ae307d913b4769e', 'a0531a188bf6c82a339fd9499bc7570aa68bb591ffd90a6053ce18f5382d3d45', 2, 9, 2),
('f4a0f9124beda7aecce367346b720c87', '8d0d3785839275a482e1e97faa96fbe9a75be9b29acbcf3614f91133e4177cfe', 2, 9, 3),
('fd0822be773ecec78d0c34213910a212', '5bea1e28161a90e9244faffd49dc63db85792caaee46b1db32795c1f98207afa', 2, 10, 1);

-- --------------------------------------------------------

--
-- Table structure for table `inventory_ingredients`
--

CREATE TABLE `inventory_ingredients` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `base_unit` enum('g','ml','pcs') NOT NULL,
  `current_stock` decimal(10,3) NOT NULL DEFAULT 0.000,
  `low_stock_threshold` decimal(10,3) NOT NULL DEFAULT 0.000,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_ingredients`
--

INSERT INTO `inventory_ingredients` (`id`, `name`, `base_unit`, `current_stock`, `low_stock_threshold`, `is_active`, `created_at`, `updated_at`) VALUES
(4, 'Fresh Milk', 'ml', 711.000, 500.000, 1, '2026-11-27 01:13:44', '2026-11-27 01:14:44'),
(8, 'Bangus', 'g', 3433.000, 23.000, 1, '2026-11-27 01:29:03', '2026-11-27 01:29:03');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_movements`
--

CREATE TABLE `inventory_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ingredient_id` int(10) UNSIGNED NOT NULL,
  `ingredient_name` varchar(120) NOT NULL,
  `base_unit` enum('g','ml','pcs') NOT NULL,
  `movement_type` enum('opening','delivery','usage','waste','correction_in','correction_out','sale') NOT NULL,
  `quantity_delta` decimal(10,3) NOT NULL,
  `balance_before` decimal(10,3) NOT NULL,
  `balance_after` decimal(10,3) NOT NULL,
  `reason` varchar(240) NOT NULL,
  `actor_id` int(10) UNSIGNED DEFAULT NULL,
  `actor_name` varchar(120) NOT NULL,
  `request_key` char(32) NOT NULL,
  `request_hash` char(64) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `order_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_movements`
--

INSERT INTO `inventory_movements` (`id`, `ingredient_id`, `ingredient_name`, `base_unit`, `movement_type`, `quantity_delta`, `balance_before`, `balance_after`, `reason`, `actor_id`, `actor_name`, `request_key`, `request_hash`, `created_at`, `order_id`) VALUES
(10, 4, 'Fresh Milk', 'ml', 'opening', 1000.000, 0.000, 1000.000, 'Opening stock', 1, 'SNC Business Owner', '6e7e3ffcb9ddc92a33243525c36d10a5', '412e4fc58a8d8ae5a9cfb4d1b795ad494a25b5f6acad4440810f8e0a265dde6c', '2026-11-27 01:13:44', NULL),
(11, 4, 'Fresh Milk', 'ml', 'delivery', 34.000, 1000.000, 1034.000, 'fa', 1, 'SNC Business Owner', '176de380c4c6c448cbccf8e90e85b16f', '19b4ca4042d69577d614b4f5055ecd1d1887e5464f4af45b8e22f90586fcc7e0', '2026-11-27 01:14:19', NULL),
(12, 4, 'Fresh Milk', 'ml', 'usage', -323.000, 1034.000, 711.000, 'fd', 1, 'SNC Business Owner', '46ede6e9351c62abaffea51278210d03', '48187dc8bc3dbf393bc92e8a95e1f1927cb20f02bcb4548cb2ff794f04f1e5e6', '2026-11-27 01:14:44', NULL),
(13, 8, 'Bangus', 'g', 'opening', 3433.000, 0.000, 3433.000, 'Opening stock', 1, 'SNC Business Owner', '812e218f671be52b5855d3345fdadd7c', 'a3d7f60090441b15eea096e6e9c7351fc72f3bd0bb6529bf382558e2a1f4e4c6', '2026-11-27 01:29:03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `in_app_notifications`
--

CREATE TABLE `in_app_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `recipient_id` int(10) UNSIGNED NOT NULL,
  `recipient_role` enum('admin','cashier') NOT NULL,
  `request_id` bigint(20) UNSIGNED DEFAULT NULL,
  `event_type` enum('void_requested','void_approved','void_rejected','discount_requested','discount_approved','discount_rejected','order_ready') NOT NULL,
  `title` varchar(120) NOT NULL,
  `message` varchar(500) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL,
  `discount_request_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `in_app_notifications`
--

INSERT INTO `in_app_notifications` (`id`, `recipient_id`, `recipient_role`, `request_id`, `event_type`, `title`, `message`, `created_at`, `read_at`, `discount_request_id`, `order_id`) VALUES
(37, 1, 'admin', 40, 'void_requested', 'Void request received', 'Front Cashier requested a void for SNC-20261126-0040. Reason: bading', '2026-11-27 08:36:28', '2026-11-27 08:36:45', NULL, NULL),
(38, 2, 'cashier', 40, 'void_approved', 'Void request approved', 'SNC-20261126-0040 · SNC Business Owner approved your void request. Approved by owner.', '2026-11-29 13:02:33', '2026-11-29 14:38:48', NULL, NULL),
(92, 1, 'admin', NULL, 'discount_requested', 'Discount approval requested', 'Front Cashier requested Custom Discount on a 150.00 PHP cart. Reason: lgbt discount', '2026-11-29 15:04:42', '2026-11-29 15:05:16', 11, NULL),
(93, 2, 'cashier', NULL, 'discount_approved', 'Discount request approved', 'Custom Discount · SNC Business Owner approved your request. Approved for this cart only.', '2026-11-29 15:05:30', '2026-11-29 15:05:52', 11, NULL),
(96, 1, 'admin', NULL, 'discount_requested', 'Discount approval requested', 'Front Cashier requested Custom Discount on a 150.00 PHP cart. Reason: paldo', '2026-11-29 15:27:49', '2026-11-29 15:58:29', 13, NULL),
(133, 1, 'admin', NULL, 'discount_requested', 'Discount approval requested', 'Front Cashier requested Custom Discount on a 150.00 PHP cart. Reason: fsd', '2026-11-29 15:49:36', NULL, 19, NULL),
(140, 1, 'admin', NULL, 'discount_requested', 'Discount approval requested', 'Front Cashier requested Custom Discount on a 150.00 PHP cart. Reason: paldo', '2026-11-29 15:58:58', '2026-11-29 16:00:29', 23, NULL),
(141, 2, 'cashier', NULL, 'discount_approved', 'Discount request approved', 'Custom Discount · SNC Business Owner approved your request. Approved for this cart only.', '2026-11-29 16:01:03', NULL, 23, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `menu_categories`
--

CREATE TABLE `menu_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu_categories`
--

INSERT INTO `menu_categories` (`id`, `name`) VALUES
(1, 'Beverages'),
(6, 'Breakfast'),
(8, 'Cofee'),
(2, 'Non Cofee'),
(3, 'Pastries');

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `category` varchar(60) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `availability_status` enum('available','sold_out','temporarily_unavailable') NOT NULL DEFAULT 'available',
  `availability_revision` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `name`, `category`, `price`, `is_available`, `created_at`, `updated_at`, `availability_status`, `availability_revision`) VALUES
(1, 'Iced Spanish Latte', 'Beverages', 160.00, 0, '2026-11-26 19:20:44', '2026-11-29 19:37:20', 'sold_out', 2),
(2, 'Bistre Cold Brew', 'Beverages', 150.00, 1, '2026-11-26 19:20:44', '2026-11-29 19:32:14', 'available', 1),
(3, 'Caramel Macchiato', 'Beverages', 165.00, 0, '2026-11-26 19:20:44', '2026-11-29 19:32:14', 'sold_out', 1),
(4, 'Matcha Oat Latte', 'Beverages', 175.00, 0, '2026-11-26 19:20:44', '2026-11-29 19:37:19', 'temporarily_unavailable', 2),
(5, 'Truffle Cream Pasta', 'Non Cofee', 320.00, 1, '2026-11-26 19:20:44', '2026-11-29 19:24:39', 'available', 1),
(6, 'Crispy Chicken Katsu', 'Non Cofee', 295.00, 1, '2026-11-26 19:20:44', '2026-11-29 19:24:39', 'available', 1),
(7, 'Beef Tapa Rice Bowl', 'Non Cofee', 265.00, 1, '2026-11-26 19:20:44', '2026-11-29 19:24:39', 'available', 1),
(8, 'Butter Croissant', 'Pastries', 110.00, 1, '2026-11-26 19:20:44', '2026-11-29 16:46:11', 'available', 1),
(11, 'Daniel Paraiso', 'Breakfast', 34.00, 1, '2026-11-26 23:01:35', '2026-11-29 19:24:42', 'available', 1);

-- --------------------------------------------------------

--
-- Table structure for table `menu_recipes`
--

CREATE TABLE `menu_recipes` (
  `menu_item_id` int(10) UNSIGNED NOT NULL,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `stock_tracking` enum('manual','recipe') NOT NULL DEFAULT 'manual'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu_recipes`
--

INSERT INTO `menu_recipes` (`menu_item_id`, `revision`, `updated_by`, `updated_at`, `stock_tracking`) VALUES
(2, 2, 1, '2026-11-27 01:29:15', 'manual');

-- --------------------------------------------------------

--
-- Table structure for table `menu_recipe_ingredients`
--

CREATE TABLE `menu_recipe_ingredients` (
  `menu_item_id` int(10) UNSIGNED NOT NULL,
  `ingredient_id` int(10) UNSIGNED NOT NULL,
  `quantity` decimal(10,3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu_recipe_ingredients`
--

INSERT INTO `menu_recipe_ingredients` (`menu_item_id`, `ingredient_id`, `quantity`) VALUES
(2, 4, 12.000),
(2, 8, 23.000);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_number` varchar(32) NOT NULL,
  `cashier_id` int(10) UNSIGNED DEFAULT NULL,
  `order_type` enum('dine_in','takeout') NOT NULL DEFAULT 'dine_in',
  `table_or_note` varchar(80) NOT NULL DEFAULT '',
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('unpaid','paid','voided') NOT NULL DEFAULT 'paid',
  `kitchen_status` enum('pending','preparing','ready','completed') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  `receipt_profile` text DEFAULT NULL,
  `discount_profile` text DEFAULT NULL,
  `preparation_started_at` datetime DEFAULT NULL,
  `preparation_ready_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `cashier_id`, `order_type`, `table_or_note`, `subtotal`, `discount_amount`, `total_amount`, `payment_status`, `kitchen_status`, `created_at`, `updated_at`, `completed_at`, `receipt_profile`, `discount_profile`, `preparation_started_at`, `preparation_ready_at`) VALUES
(1, 'SNC-20261126-0001', 2, 'takeout', '4', 760.00, 0.00, 760.00, 'paid', 'completed', '2026-11-26 19:32:05', '2026-11-26 19:32:51', '2026-11-26 19:32:51', NULL, NULL, NULL, NULL),
(2, 'SNC-20261126-0002', 2, 'dine_in', '', 1835.00, 0.00, 1835.00, 'paid', 'completed', '2026-11-26 19:37:46', '2026-11-27 01:30:15', '2026-11-27 01:30:15', NULL, NULL, NULL, NULL),
(3, 'SNC-20261126-0003', 2, 'takeout', '', 2435.00, 0.00, 2435.00, 'paid', 'completed', '2026-11-26 19:43:43', '2026-11-26 21:57:00', '2026-11-26 21:57:00', NULL, NULL, NULL, NULL),
(4, 'SNC-20261126-0004', 2, 'dine_in', '', 775.00, 0.00, 775.00, 'paid', 'completed', '2026-11-26 22:13:13', '2026-11-29 13:16:28', '2026-11-29 13:16:28', NULL, NULL, NULL, NULL),
(5, 'SNC-20261126-0005', 2, 'dine_in', '', 1145.00, 0.00, 1145.00, 'paid', 'completed', '2026-11-26 22:13:19', '2026-11-27 07:46:38', '2026-11-27 07:46:38', NULL, NULL, NULL, NULL),
(40, 'SNC-20261126-0040', 2, 'dine_in', '', 600.00, 0.00, 600.00, 'voided', 'completed', '2026-11-27 01:30:01', '2026-11-29 13:02:33', '2026-11-27 07:46:39', NULL, NULL, NULL, NULL),
(76, 'SNC-20261127-0076', 2, 'dine_in', '', 144.00, 0.00, 144.00, 'voided', 'preparing', '2026-11-27 07:31:43', '2026-11-27 08:11:02', NULL, NULL, NULL, NULL, NULL),
(193, 'SNC-20261129-0193', 2, 'dine_in', '', 3435.00, 0.00, 3435.00, 'paid', 'completed', '2026-11-29 14:38:28', '2026-11-29 14:39:15', '2026-11-29 14:39:15', '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', NULL, NULL, NULL),
(194, 'SNC-20261129-0194', 2, 'dine_in', '', 1199.00, 0.00, 1199.00, 'paid', 'completed', '2026-11-29 14:47:42', '2026-11-29 18:33:02', '2026-11-29 18:33:02', '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', NULL, NULL, NULL),
(195, 'SNC-20261129-0195', 2, 'dine_in', '', 1070.00, 0.00, 1070.00, 'paid', 'completed', '2026-11-29 14:47:46', '2026-11-29 18:30:52', '2026-11-29 18:30:52', '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', NULL, NULL, NULL),
(196, 'SNC-20261129-0196', 2, 'dine_in', '', 1040.00, 0.00, 1040.00, 'paid', 'completed', '2026-11-29 14:48:11', '2026-11-29 18:30:51', '2026-11-29 18:30:51', '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', NULL, NULL, NULL),
(223, 'SNC-20261129-0223', 2, 'dine_in', '', 150.00, 69.00, 81.00, 'paid', 'ready', '2026-11-29 15:12:38', '2026-11-29 18:31:37', NULL, '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', '{\"name\":\"LGBT Discount\",\"type\":\"fixed\",\"value\":\"69.00\",\"amount\":\"69.00\",\"reason\":\"\",\"approved_by\":null,\"request_id\":null}', NULL, '2026-11-29 18:31:37'),
(224, 'SNC-20261129-0224', 2, 'dine_in', '', 150.00, 69.00, 81.00, 'paid', 'ready', '2026-11-29 15:27:09', '2026-11-29 18:32:26', NULL, '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', '{\"name\":\"LGBT Discount\",\"type\":\"fixed\",\"value\":\"69.00\",\"amount\":\"69.00\",\"reason\":\"\",\"approved_by\":null,\"request_id\":null}', '2026-11-29 18:30:19', '2026-11-29 18:32:26'),
(239, 'SNC-20261129-0239', 2, 'dine_in', '', 295.00, 0.00, 295.00, 'paid', 'ready', '2026-11-29 15:48:31', '2026-11-29 18:36:35', NULL, '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', NULL, '2026-11-29 18:30:23', '2026-11-29 18:36:35'),
(242, 'SNC-20261129-0242', 2, 'dine_in', '', 150.00, 69.00, 81.00, 'paid', 'ready', '2026-11-29 15:58:14', '2026-11-29 18:36:37', NULL, '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', '{\"name\":\"LGBT Discount\",\"type\":\"fixed\",\"value\":\"69.00\",\"amount\":\"69.00\",\"reason\":\"\",\"approved_by\":null,\"request_id\":null}', '2026-11-29 18:30:24', '2026-11-29 18:36:37'),
(243, 'SNC-20261129-0243', 2, 'dine_in', '', 150.00, 10.00, 140.00, 'paid', 'preparing', '2026-11-29 16:07:11', '2026-11-29 18:30:25', NULL, '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', '{\"name\":\"Custom Discount\",\"type\":\"fixed\",\"value\":\"10.00\",\"amount\":\"10.00\",\"reason\":\"paldo\",\"approved_by\":\"SNC Business Owner\",\"request_id\":23}', '2026-11-29 18:30:25', NULL),
(244, 'SNC-20261129-0244', 2, 'dine_in', '', 614.00, 0.00, 614.00, 'paid', 'ready', '2026-11-29 16:08:25', '2026-11-29 18:31:16', NULL, '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', NULL, '2026-11-29 18:30:25', '2026-11-29 18:31:16'),
(255, 'SNC-20261129-0255', 2, 'dine_in', '', 150.00, 0.00, 150.00, 'paid', 'preparing', '2026-11-29 17:33:26', '2026-11-29 18:30:26', NULL, '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', NULL, '2026-11-29 18:30:26', NULL),
(281, 'SNC-20261129-0281', 2, 'dine_in', '', 750.00, 0.00, 750.00, 'paid', 'ready', '2026-11-29 18:33:18', '2026-11-29 19:11:54', NULL, '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', NULL, '2026-11-29 18:33:57', '2026-11-29 19:11:54'),
(282, 'SNC-20261129-0282', 2, 'dine_in', '', 1140.00, 0.00, 1140.00, 'paid', 'preparing', '2026-11-29 18:33:30', '2026-11-29 18:33:47', NULL, '{\"business_name\":\"SNC 2018\",\"business_address\":\"Pagbilao branch\",\"contact_number\":\"09126681893\",\"receipt_header\":\"CAFÉ & RESTO\",\"receipt_footer\":\"Thank you for dining with us!\"}', NULL, '2026-11-29 18:33:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `menu_item_id` int(10) UNSIGNED DEFAULT NULL,
  `item_name` varchar(120) NOT NULL,
  `notes` varchar(240) NOT NULL DEFAULT '',
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `line_total` decimal(10,2) NOT NULL,
  `prepared_quantity` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_item_id`, `item_name`, `notes`, `unit_price`, `quantity`, `line_total`, `prepared_quantity`) VALUES
(1, 1, 1, 'Iced Spanish Latte', '', 160.00, 1, 160.00, 1),
(2, 1, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(3, 1, 3, 'Caramel Macchiato', '', 165.00, 1, 165.00, 1),
(4, 1, 4, 'Matcha Oat Latte', '', 175.00, 1, 175.00, 1),
(5, 1, 8, 'Butter Croissant', '', 110.00, 1, 110.00, 1),
(6, 2, 1, 'Iced Spanish Latte', '', 160.00, 2, 320.00, 2),
(7, 2, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(8, 2, 3, 'Caramel Macchiato', '', 165.00, 1, 165.00, 1),
(9, 2, 4, 'Matcha Oat Latte', '', 175.00, 1, 175.00, 1),
(10, 2, 5, 'Truffle Cream Pasta', '', 320.00, 1, 320.00, 1),
(11, 2, 7, 'Beef Tapa Rice Bowl', '', 265.00, 1, 265.00, 1),
(12, 2, 8, 'Butter Croissant', '', 110.00, 4, 440.00, 4),
(13, 3, 1, 'Iced Spanish Latte', '', 160.00, 1, 160.00, 1),
(14, 3, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(15, 3, 3, 'Caramel Macchiato', '', 165.00, 1, 165.00, 1),
(16, 3, 4, 'Matcha Oat Latte', '', 175.00, 1, 175.00, 1),
(17, 3, 5, 'Truffle Cream Pasta', '', 320.00, 1, 320.00, 1),
(18, 3, 6, 'Crispy Chicken Katsu', '', 295.00, 1, 295.00, 1),
(19, 3, 7, 'Beef Tapa Rice Bowl', '', 265.00, 4, 1060.00, 4),
(20, 3, 8, 'Butter Croissant', '', 110.00, 1, 110.00, 1),
(21, 4, 1, 'Iced Spanish Latte', '', 160.00, 1, 160.00, 1),
(22, 4, 5, 'Truffle Cream Pasta', '', 320.00, 1, 320.00, 1),
(23, 4, 6, 'Crispy Chicken Katsu', '', 295.00, 1, 295.00, 1),
(24, 5, 1, 'Iced Spanish Latte', '', 160.00, 1, 160.00, 1),
(25, 5, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(26, 5, 3, 'Caramel Macchiato', '', 165.00, 1, 165.00, 1),
(27, 5, 6, 'Crispy Chicken Katsu', '', 295.00, 1, 295.00, 1),
(28, 5, 7, 'Beef Tapa Rice Bowl', '', 265.00, 1, 265.00, 1),
(29, 5, 8, 'Butter Croissant', '', 110.00, 1, 110.00, 1),
(42, 40, 2, 'Bistre Cold Brew', '', 150.00, 4, 600.00, 4),
(100, 76, 8, 'Butter Croissant', '', 110.00, 1, 110.00, 0),
(101, 76, 11, 'Daniel Paraiso', '', 34.00, 1, 34.00, 0),
(155, 193, 4, 'Matcha Oat Latte', '', 175.00, 5, 875.00, 5),
(156, 193, 5, 'Truffle Cream Pasta', '', 320.00, 8, 2560.00, 8),
(157, 194, 1, 'Iced Spanish Latte', '', 160.00, 1, 160.00, 1),
(158, 194, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(159, 194, 6, 'Crispy Chicken Katsu', '', 295.00, 2, 590.00, 2),
(160, 194, 7, 'Beef Tapa Rice Bowl', '', 265.00, 1, 265.00, 1),
(161, 194, 11, 'Daniel Paraiso', '', 34.00, 1, 34.00, 1),
(162, 195, 1, 'Iced Spanish Latte', '', 160.00, 2, 320.00, 2),
(163, 195, 3, 'Caramel Macchiato', '', 165.00, 1, 165.00, 1),
(164, 195, 5, 'Truffle Cream Pasta', '', 320.00, 1, 320.00, 1),
(165, 195, 7, 'Beef Tapa Rice Bowl', '', 265.00, 1, 265.00, 1),
(166, 196, 1, 'Iced Spanish Latte', '', 160.00, 1, 160.00, 1),
(167, 196, 5, 'Truffle Cream Pasta', '', 320.00, 1, 320.00, 1),
(168, 196, 6, 'Crispy Chicken Katsu', '', 295.00, 1, 295.00, 1),
(169, 196, 7, 'Beef Tapa Rice Bowl', '', 265.00, 1, 265.00, 1),
(195, 223, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(196, 224, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(211, 239, 6, 'Crispy Chicken Katsu', '', 295.00, 1, 295.00, 1),
(214, 242, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(215, 243, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 0),
(216, 244, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(217, 244, 3, 'Caramel Macchiato', '', 165.00, 1, 165.00, 1),
(218, 244, 7, 'Beef Tapa Rice Bowl', '', 265.00, 1, 265.00, 1),
(219, 244, 11, 'Daniel Paraiso', '', 34.00, 1, 34.00, 1),
(232, 255, 2, 'Bistre Cold Brew', 'fdfd', 150.00, 1, 150.00, 0),
(256, 281, 2, 'Bistre Cold Brew', '', 150.00, 5, 750.00, 5),
(257, 282, 2, 'Bistre Cold Brew', '', 150.00, 1, 150.00, 1),
(258, 282, 4, 'Matcha Oat Latte', '', 175.00, 2, 350.00, 2),
(259, 282, 5, 'Truffle Cream Pasta', '', 320.00, 2, 640.00, 2);

-- --------------------------------------------------------

--
-- Table structure for table `order_recipe_usage`
--

CREATE TABLE `order_recipe_usage` (
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `menu_item_id` int(10) UNSIGNED NOT NULL,
  `item_name` varchar(120) NOT NULL,
  `quantity_sold` int(10) UNSIGNED NOT NULL,
  `recipe_revision` int(10) UNSIGNED NOT NULL,
  `ingredient_id` int(10) UNSIGNED NOT NULL,
  `base_unit` enum('g','ml','pcs') NOT NULL,
  `quantity_per_item` decimal(10,3) NOT NULL,
  `quantity_used` decimal(10,3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_requests`
--

CREATE TABLE `order_requests` (
  `request_key` char(32) NOT NULL,
  `request_hash` char(64) NOT NULL,
  `cashier_id` int(10) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_requests`
--

INSERT INTO `order_requests` (`request_key`, `request_hash`, `cashier_id`, `order_id`, `created_at`) VALUES
('2f95a9ac51cde9918cb81e00b2d63026', 'e6774dba742362a3393e51cdb8c14ba91fbe8140a9656ca21b89831b7f3162d9', 2, 76, '2026-11-27 07:31:43'),
('475fcec4ac089788de95c5f234c4a380', 'd351043127c0092bdbee329ab94f652c65701aed6cdb68583d75e904bca17a54', 2, 281, '2026-11-29 18:33:18'),
('606f729e5fb25e82943dc43d33d15281', '606b94b24d20a8197efe7cebf55fb5c4529a5ccf73f04b2d7b780666a55f703e', 2, 239, '2026-11-29 15:48:31'),
('62c02d1c4793fac53333d61923548382', '9acc1ad4db184f3e75f182518848cbab737618295e501c17fa3a017024797127', 2, 193, '2026-11-29 14:38:28'),
('68d5ade7402130d6106a1e6949cad43f', '11bc506ed5082b9754d08b1aaf1efdf56a7b365f8251b0ab010e5f881e0f311c', 2, 196, '2026-11-29 14:48:11'),
('6df1e9800c2e662730a381a7263a0906', '2a0d0e3f1a659086bc5dc05521f22c80fd6932b39660c1c51c42d273e5e5ab7a', 2, 282, '2026-11-29 18:33:30'),
('7c0eb499a1005bbf5a81100afda27d58', 'edf78b9dedee87ab87c7ffe820ed417228b6fcf02736891080cb6bf0a7040017', 2, 242, '2026-11-29 15:58:14'),
('8f23ffd211b5fef840621f5ada07d935', '8f44c370acbce1e43826de441904c90194622dba12ce2bb2ad54c98c9b9a8a31', 2, 244, '2026-11-29 16:08:25'),
('90b333c1ddde42fb6d6b00aba2575832', 'ab837f2da8b00a5dcc8a15fc24279027323a1f633abeeef4e9b9798f3729ea2e', 2, 195, '2026-11-29 14:47:46'),
('90dee32976cf330d96fd27dd590b36fc', '4b82d27cd717d46aec63db615f6814ef2f2e8ca0260773a26a41b6e6a482b856', 2, 224, '2026-11-29 15:27:09'),
('c140bdc3ef2b20ab477ac6b4b4379c77', 'eb16b98718bef74234fc4a1f8c30ff9c316b416f5932fb42f269ea3af23f12d7', 2, 255, '2026-11-29 17:33:26'),
('d6082a0bb63336dba0eda8e888df99a4', '4b82d27cd717d46aec63db615f6814ef2f2e8ca0260773a26a41b6e6a482b856', 2, 223, '2026-11-29 15:12:38'),
('de58f98e3663811e14de55d149995557', '68543ab124ae12f9a1ee411dafc2b3b035bcf804cf5a520e179590165fd4bd7f', 2, 194, '2026-11-29 14:47:42'),
('efe3069ded4efc0f2a93c274c04778ef', '846ad876a6ac364c6d23580093467b870d7713ff259f9fcf1ab423a2ff348231', 2, 243, '2026-11-29 16:07:11');

-- --------------------------------------------------------

--
-- Table structure for table `order_voids`
--

CREATE TABLE `order_voids` (
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` int(10) UNSIGNED DEFAULT NULL,
  `actor_name` varchar(120) NOT NULL,
  `reason` varchar(240) NOT NULL,
  `kitchen_status` enum('pending','preparing','ready','completed') NOT NULL,
  `request_key` char(32) NOT NULL,
  `voided_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_voids`
--

INSERT INTO `order_voids` (`order_id`, `actor_id`, `actor_name`, `reason`, `kitchen_status`, `request_key`, `voided_at`) VALUES
(40, 1, 'SNC Business Owner', 'bading', 'completed', '1288d7825bd2713a887b842371b4c6dc', '2026-11-29 13:02:33'),
(76, 1, 'SNC Business Owner', 'she\'s a bitcch', 'preparing', 'f7d7d0f0fcac437b905e72edc00e5068', '2026-11-27 08:11:02');

-- --------------------------------------------------------

--
-- Table structure for table `order_void_requests`
--

CREATE TABLE `order_void_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `requester_id` int(10) UNSIGNED DEFAULT NULL,
  `requester_name` varchar(120) NOT NULL,
  `reason` varchar(240) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `request_key` char(32) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewer_id` int(10) UNSIGNED DEFAULT NULL,
  `reviewer_name` varchar(120) DEFAULT NULL,
  `decision_reason` varchar(240) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `pending_order_id` bigint(20) UNSIGNED GENERATED ALWAYS AS (case when `status` = 'pending' then `order_id` else NULL end) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_void_requests`
--

INSERT INTO `order_void_requests` (`id`, `order_id`, `requester_id`, `requester_name`, `reason`, `status`, `request_key`, `created_at`, `reviewer_id`, `reviewer_name`, `decision_reason`, `reviewed_at`) VALUES
(9, 76, 2, 'Front Cashier', 'she\'s a bitcch', 'approved', 'f7d7d0f0fcac437b905e72edc00e5068', '2026-11-27 08:10:07', 1, 'SNC Business Owner', 'Approved by owner.', '2026-11-27 08:11:02'),
(40, 40, 2, 'Front Cashier', 'bading', 'approved', '1288d7825bd2713a887b842371b4c6dc', '2026-11-27 08:36:28', 1, 'SNC Business Owner', 'Approved by owner.', '2026-11-29 13:02:33');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `method` enum('cash','gcash','card') NOT NULL DEFAULT 'cash',
  `amount_tendered` decimal(10,2) NOT NULL,
  `change_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cashier_id` int(10) UNSIGNED DEFAULT NULL,
  `paid_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `method`, `amount_tendered`, `change_amount`, `cashier_id`, `paid_at`) VALUES
(1, 1, 'cash', 1000.00, 240.00, 2, '2026-11-26 19:32:05'),
(2, 2, 'gcash', 1835.00, 0.00, 2, '2026-11-26 19:37:46'),
(3, 3, 'gcash', 2435.00, 0.00, 2, '2026-11-26 19:43:43'),
(4, 4, 'cash', 775.00, 0.00, 2, '2026-11-26 22:13:13'),
(5, 5, 'cash', 1145.00, 0.00, 2, '2026-11-26 22:13:19'),
(40, 40, 'cash', 600.00, 0.00, 2, '2026-11-27 01:30:01'),
(76, 76, 'gcash', 144.00, 0.00, 2, '2026-11-27 07:31:43'),
(128, 193, 'card', 3435.00, 0.00, 2, '2026-11-29 14:38:28'),
(129, 194, 'cash', 1199.00, 0.00, 2, '2026-11-29 14:47:42'),
(130, 195, 'cash', 1070.00, 0.00, 2, '2026-11-29 14:47:46'),
(131, 196, 'cash', 1040.00, 0.00, 2, '2026-11-29 14:48:11'),
(156, 223, 'cash', 81.00, 0.00, 2, '2026-11-29 15:12:38'),
(157, 224, 'cash', 81.00, 0.00, 2, '2026-11-29 15:27:09'),
(171, 239, 'cash', 295.00, 0.00, 2, '2026-11-29 15:48:31'),
(174, 242, 'cash', 500.00, 419.00, 2, '2026-11-29 15:58:14'),
(175, 243, 'cash', 140.00, 0.00, 2, '2026-11-29 16:07:11'),
(176, 244, 'cash', 614.00, 0.00, 2, '2026-11-29 16:08:25'),
(187, 255, 'cash', 150.00, 0.00, 2, '2026-11-29 17:33:26'),
(207, 281, 'cash', 750.00, 0.00, 2, '2026-11-29 18:33:18'),
(208, 282, 'cash', 1140.00, 0.00, 2, '2026-11-29 18:33:30');

-- --------------------------------------------------------

--
-- Table structure for table `staff_management_logs`
--

CREATE TABLE `staff_management_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` int(10) UNSIGNED DEFAULT NULL,
  `staff_id` int(10) UNSIGNED DEFAULT NULL,
  `actor_name` varchar(120) NOT NULL,
  `staff_name` varchar(120) NOT NULL,
  `event_type` enum('created','updated','activated','deactivated') NOT NULL,
  `before_details` text DEFAULT NULL,
  `after_details` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_management_logs`
--

INSERT INTO `staff_management_logs` (`id`, `actor_id`, `staff_id`, `actor_name`, `staff_name`, `event_type`, `before_details`, `after_details`, `created_at`) VALUES
(25, 1, 16, 'SNC Business Owner', 'Daniel Paraiso', 'created', NULL, '{\"is_active\":1,\"full_name\":\"Daniel Paraiso\",\"username\":\"daniel\",\"role\":\"cashier\"}', '2026-11-29 13:05:16');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `business_name` varchar(120) NOT NULL DEFAULT 'SNC 2018',
  `business_address` varchar(240) NOT NULL DEFAULT '',
  `contact_number` varchar(80) NOT NULL DEFAULT '',
  `receipt_header` varchar(240) NOT NULL DEFAULT 'CAFÉ & RESTO',
  `receipt_footer` varchar(240) NOT NULL DEFAULT 'Thank you for dining with us!',
  `paper_width` enum('58','80') NOT NULL DEFAULT '80',
  `cash_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `gcash_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `card_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `business_name`, `business_address`, `contact_number`, `receipt_header`, `receipt_footer`, `paper_width`, `cash_enabled`, `gcash_enabled`, `card_enabled`, `revision`, `updated_at`) VALUES
(1, 'SNC 2018', 'Pagbilao branch', '09126681893', 'CAFÉ & RESTO', 'Thank you for dining with us!', '58', 1, 1, 1, 7, '2026-11-29 13:00:57');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(60) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `role` enum('admin','cashier','kitchen') NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `staff_revision` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `auth_version` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `full_name`, `role`, `password_hash`, `is_active`, `last_login_at`, `created_at`, `updated_at`, `staff_revision`, `auth_version`) VALUES
(1, 'admin', 'SNC Business Owner', 'admin', '$2y$10$WAHudk2/Z40OEsojXdLUIudaEOaQmXauFIjRoRYP.55Wyp4gjBjDS', 1, '2026-11-29 19:29:45', '2026-11-26 19:20:44', '2026-11-29 19:29:45', 0, 1),
(2, 'cashier1', 'Front Cashier', 'cashier', '$2y$10$E0HOvD/eip0ZYKpL/2sZg.AL22Hz8IqlOjxw8LCmCFCMQnP/kxRly', 1, '2026-11-29 19:37:32', '2026-11-26 19:20:44', '2026-11-29 19:37:32', 0, 1),
(3, 'kitchen1', 'Kitchen Lead', 'kitchen', '$2y$10$xvBR67ScCJ.0hSDUynscJuDXKKb4tXSkKQC6VnpSphd1D6EaEfrLG', 1, '2026-11-29 19:37:28', '2026-11-26 19:20:44', '2026-11-29 19:37:28', 0, 1),
(16, 'daniel', 'Daniel Paraiso', 'cashier', '$2y$10$KmT4/H9Kzdt4ZvUbk3pGHu0OyRZddGhTyoILP7seqzNU.dZawSE/2', 1, NULL, '2026-11-29 13:05:16', '2026-11-29 13:05:16', 0, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_events`
--
ALTER TABLE `audit_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_date` (`created_at`,`id`),
  ADD KEY `idx_audit_actor` (`actor_id`,`created_at`),
  ADD KEY `idx_audit_target` (`target_type`,`target_id`);

--
-- Indexes for table `audit_recording_info`
--
ALTER TABLE `audit_recording_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `auth_audit_logs`
--
ALTER TABLE `auth_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_auth_audit_user` (`user_id`),
  ADD KEY `idx_auth_audit_created` (`created_at`);

--
-- Indexes for table `discount_presets`
--
ALTER TABLE `discount_presets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_discount_name` (`name`);

--
-- Indexes for table `discount_requests`
--
ALTER TABLE `discount_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_key` (`request_key`),
  ADD UNIQUE KEY `used_order_id` (`used_order_id`),
  ADD KEY `idx_discount_review` (`status`,`id`),
  ADD KEY `idx_discount_cashier` (`requester_id`,`id`),
  ADD KEY `fk_discount_reviewer` (`reviewer_id`),
  ADD KEY `fk_discount_preset` (`preset_id`),
  ADD KEY `idx_discount_held` (`requester_id`,`held_status`,`id`);

--
-- Indexes for table `held_carts`
--
ALTER TABLE `held_carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_key` (`request_key`),
  ADD KEY `idx_held_cashier` (`cashier_id`,`status`,`id`),
  ADD KEY `fk_held_cart_order` (`order_id`);

--
-- Indexes for table `held_cart_saves`
--
ALTER TABLE `held_cart_saves`
  ADD PRIMARY KEY (`request_key`),
  ADD KEY `fk_held_save_cart` (`held_cart_id`);

--
-- Indexes for table `inventory_ingredients`
--
ALTER TABLE `inventory_ingredients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_inventory_ingredient_name` (`name`),
  ADD KEY `idx_inventory_active` (`is_active`,`name`);

--
-- Indexes for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_inventory_request` (`request_key`),
  ADD UNIQUE KEY `uq_inventory_order_ingredient` (`order_id`,`ingredient_id`),
  ADD KEY `idx_inventory_movements` (`ingredient_id`,`id`),
  ADD KEY `idx_inventory_movement_date` (`created_at`),
  ADD KEY `fk_inventory_movement_actor` (`actor_id`);

--
-- Indexes for table `in_app_notifications`
--
ALTER TABLE `in_app_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_notification_delivery` (`recipient_id`,`request_id`,`event_type`),
  ADD UNIQUE KEY `uq_discount_notification` (`recipient_id`,`discount_request_id`,`event_type`),
  ADD UNIQUE KEY `uq_ready_notification` (`recipient_id`,`order_id`,`event_type`),
  ADD KEY `idx_notification_inbox` (`recipient_id`,`recipient_role`,`read_at`,`id`),
  ADD KEY `fk_notification_void_request` (`request_id`),
  ADD KEY `fk_notification_order` (`order_id`);

--
-- Indexes for table `menu_categories`
--
ALTER TABLE `menu_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_menu_categories_name` (`name`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_menu_items_name` (`name`),
  ADD KEY `idx_menu_category_avail` (`category`,`is_available`);

--
-- Indexes for table `menu_recipes`
--
ALTER TABLE `menu_recipes`
  ADD PRIMARY KEY (`menu_item_id`),
  ADD KEY `fk_recipe_actor` (`updated_by`);

--
-- Indexes for table `menu_recipe_ingredients`
--
ALTER TABLE `menu_recipe_ingredients`
  ADD PRIMARY KEY (`menu_item_id`,`ingredient_id`),
  ADD KEY `fk_recipe_line_ingredient` (`ingredient_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_orders_number` (`order_number`),
  ADD KEY `idx_orders_kitchen_status` (`kitchen_status`,`created_at`),
  ADD KEY `idx_orders_cashier_created` (`cashier_id`,`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_menu` (`menu_item_id`);

--
-- Indexes for table `order_recipe_usage`
--
ALTER TABLE `order_recipe_usage`
  ADD PRIMARY KEY (`order_id`,`menu_item_id`,`ingredient_id`),
  ADD KEY `fk_recipe_usage_ingredient` (`ingredient_id`);

--
-- Indexes for table `order_requests`
--
ALTER TABLE `order_requests`
  ADD PRIMARY KEY (`request_key`),
  ADD UNIQUE KEY `uq_request_order` (`order_id`),
  ADD KEY `fk_request_cashier` (`cashier_id`);

--
-- Indexes for table `order_voids`
--
ALTER TABLE `order_voids`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `uq_void_request` (`request_key`),
  ADD KEY `fk_void_actor` (`actor_id`);

--
-- Indexes for table `order_void_requests`
--
ALTER TABLE `order_void_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_void_request_submission` (`request_key`),
  ADD UNIQUE KEY `uq_pending_void_order` (`pending_order_id`),
  ADD KEY `idx_void_requests_status` (`status`,`created_at`),
  ADD KEY `fk_void_request_order` (`order_id`),
  ADD KEY `fk_void_request_cashier` (`requester_id`),
  ADD KEY `fk_void_request_owner` (`reviewer_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payments_order` (`order_id`),
  ADD KEY `fk_payments_cashier` (`cashier_id`);

--
-- Indexes for table `staff_management_logs`
--
ALTER TABLE `staff_management_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_staff_log_target` (`staff_id`,`id`),
  ADD KEY `fk_staff_log_actor` (`actor_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD KEY `idx_users_role_active` (`role`,`is_active`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_events`
--
ALTER TABLE `audit_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=738;

--
-- AUTO_INCREMENT for table `auth_audit_logs`
--
ALTER TABLE `auth_audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=361;

--
-- AUTO_INCREMENT for table `discount_presets`
--
ALTER TABLE `discount_presets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `discount_requests`
--
ALTER TABLE `discount_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `held_carts`
--
ALTER TABLE `held_carts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `inventory_ingredients`
--
ALTER TABLE `inventory_ingredients`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=139;

--
-- AUTO_INCREMENT for table `in_app_notifications`
--
ALTER TABLE `in_app_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=199;

--
-- AUTO_INCREMENT for table `menu_categories`
--
ALTER TABLE `menu_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=122;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=294;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=265;

--
-- AUTO_INCREMENT for table `order_void_requests`
--
ALTER TABLE `order_void_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=120;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=212;

--
-- AUTO_INCREMENT for table `staff_management_logs`
--
ALTER TABLE `staff_management_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_events`
--
ALTER TABLE `audit_events`
  ADD CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `auth_audit_logs`
--
ALTER TABLE `auth_audit_logs`
  ADD CONSTRAINT `fk_auth_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `discount_requests`
--
ALTER TABLE `discount_requests`
  ADD CONSTRAINT `fk_discount_preset` FOREIGN KEY (`preset_id`) REFERENCES `discount_presets` (`id`),
  ADD CONSTRAINT `fk_discount_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_discount_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_discount_used_order` FOREIGN KEY (`used_order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `held_carts`
--
ALTER TABLE `held_carts`
  ADD CONSTRAINT `fk_held_cart_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_held_cart_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `held_cart_saves`
--
ALTER TABLE `held_cart_saves`
  ADD CONSTRAINT `fk_held_save_cart` FOREIGN KEY (`held_cart_id`) REFERENCES `held_carts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD CONSTRAINT `fk_inventory_movement_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_inventory_movement_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `inventory_ingredients` (`id`);

--
-- Constraints for table `in_app_notifications`
--
ALTER TABLE `in_app_notifications`
  ADD CONSTRAINT `fk_notification_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_notification_void_request` FOREIGN KEY (`request_id`) REFERENCES `order_void_requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `menu_recipes`
--
ALTER TABLE `menu_recipes`
  ADD CONSTRAINT `fk_recipe_actor` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_recipe_menu` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`);

--
-- Constraints for table `menu_recipe_ingredients`
--
ALTER TABLE `menu_recipe_ingredients`
  ADD CONSTRAINT `fk_recipe_line_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `inventory_ingredients` (`id`),
  ADD CONSTRAINT `fk_recipe_line_recipe` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_recipes` (`menu_item_id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_menu` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `order_recipe_usage`
--
ALTER TABLE `order_recipe_usage`
  ADD CONSTRAINT `fk_recipe_usage_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `inventory_ingredients` (`id`),
  ADD CONSTRAINT `fk_recipe_usage_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `order_requests`
--
ALTER TABLE `order_requests`
  ADD CONSTRAINT `fk_request_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_request_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `order_voids`
--
ALTER TABLE `order_voids`
  ADD CONSTRAINT `fk_void_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_void_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `order_void_requests`
--
ALTER TABLE `order_void_requests`
  ADD CONSTRAINT `fk_void_request_cashier` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_void_request_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `fk_void_request_owner` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `staff_management_logs`
--
ALTER TABLE `staff_management_logs`
  ADD CONSTRAINT `fk_staff_log_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_staff_log_target` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
