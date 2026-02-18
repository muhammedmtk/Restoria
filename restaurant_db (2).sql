-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 11, 2025 at 05:33 PM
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
-- Database: `restaurant_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_messages`
--

CREATE TABLE `admin_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `sent_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `discount_percent` int(11) DEFAULT NULL CHECK (`discount_percent` between 1 and 100),
  `valid_until` date DEFAULT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `issued_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `earning_methods`
--

CREATE TABLE `earning_methods` (
  `id` int(11) NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `points` int(11) DEFAULT NULL,
  `icon_class` varchar(100) DEFAULT NULL,
  `action_type` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `earning_methods`
--

INSERT INTO `earning_methods` (`id`, `title`, `description`, `points`, `icon_class`, `action_type`) VALUES
(1, 'Order Food', 'Earn 1 point for every $1 spent', 1, 'fas fa-shopping-bag', 'order'),
(2, 'Like Facebook Page', 'Follow us on Facebook', 50, 'fab fa-facebook', 'facebook'),
(3, 'Follow Instagram', 'Follow our Instagram account', 50, 'fab fa-instagram', 'instagram'),
(4, 'Write Review', 'Rate your dining experience', 100, 'fas fa-star', 'review'),
(5, 'Share Food Photo', 'Upload a photo of your meal', 75, 'fas fa-camera', 'photo'),
(6, 'Refer Friends', 'Invite friends to join', 200, 'fas fa-user-friends', 'referral');

-- --------------------------------------------------------

--
-- Table structure for table `leaderboard`
--

CREATE TABLE `leaderboard` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_points` int(11) DEFAULT 0,
  `level` enum('Bronze','Silver','Gold','Platinum') DEFAULT 'Bronze',
  `last_updated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `item_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `points` int(11) NOT NULL,
  `description` varchar(100) NOT NULL,
  `catagory` varchar(50) DEFAULT NULL,
  `image` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`item_id`, `name`, `price`, `points`, `description`, `catagory`, `image`) VALUES
(77, 'FOUR CHEESE GARLIC BREAD', 32.00, 15, 'Toasted French bread topped with romano, cheddar', 'appetizers', 'image/menu-1.png'),
(78, 'SHRIMP SCAMPI', 25.00, 12, 'Jumbo shrimp sauteed in white wine, butter and garlic', 'appetizers', 'image/menu-2.png'),
(79, 'FRIED CALAMARI', 38.00, 18, 'Breaded calamari, lightly fried in canola oil', 'appetizers', 'image/menu-3.png'),
(80, 'PEACHY JALAPENO GUACAMOLE', 38.00, 18, 'Ground cumin, avocados, peeled and cubed', 'appetizers', 'image/menu-4.png'),
(81, 'RASTRAMI ROLL', 29.00, 14, 'Spreadable cream cheese, crumbled blue cheese', 'appetizers', 'image/menu-6.png'),
(82, 'BROWNIE BATTER DIP', 25.00, 12, 'Cream cheese, softened butter, brown sugar', 'appetizers', 'image/menu-5.png'),
(83, 'CAPRESE SALAD KABOBS', 23.00, 11, 'Cherry-size fresh mozzarella cheese balls', 'appetizers', 'image/menu-image-1.png'),
(84, 'SHRIMP SCAMPI', 17.00, 8, 'Jumbo shrimp sauteed in white wine, butter and garlic', 'appetizers', 'image/menu-image-2.png'),
(85, 'CORN FED CHICKEN', 17.00, 8, 'Wild mushrooms, truffle potatoes, braised leeks carrots', 'main_courses', 'image/menu-image-3.png'),
(86, 'NDUJA PORK CHICKEN TERRINE', 41.00, 20, 'Smoked duck breast, pistachio, smoked pancetta', 'main_courses', 'image/menu-image-4.png'),
(87, 'PAN SEARED SCALLOPS', 29.00, 14, 'Saffron, celeriac puree, black pudding, Parma ham', 'main_courses', 'image/menu-image-5.png'),
(88, 'BAKED CAMEMBERT', 25.00, 12, 'Red onion marmelade, garlic Foccacia bread, grilled figs', 'main_courses', 'image/menu-image-6.png'),
(89, 'BRAISED OX CHEEK RAVIOLI', 23.00, 11, 'Mediterranean olives casserole, celeriac puree, mushrooms', 'main_courses', 'image/menu-image-7.png'),
(90, 'BEEF BURGER MEAL', 32.00, 16, 'Classic Greek salad, barrel aged Feta cheese, pitta bread', 'main_courses', 'image/menu-image-8.png'),
(91, 'ROASTED LAMB RUMP', 25.00, 12, 'Grilled lamb cutlets, pomegranate glaze, butternut squash', 'main_courses', 'image/menu-image-9.png'),
(92, 'PAN SEARED SEA BASS', 38.00, 18, 'Saffron and mussel\'s broth, new potatoes, edamame beans', 'main_courses', 'image/menu-image-10.png'),
(93, 'KING PRAWNS AND LOBSTER', 38.00, 18, 'Creamy saffron, sauce Vierge', 'main_courses', 'image/menu-image-11.png'),
(94, 'CITRUS CURED SALMON', 41.00, 20, 'Horseradish creme fraiche, beetroot mousse, citrus oil', 'main_courses', 'image/menu-image-12.png'),
(95, 'CREOLE CREAM CHEESECAKE', 17.00, 8, 'Creole cream cheese, chocolate filigree and warm caramel', 'deserts', 'image/79e48b3a2fa426a9a2b38bc45825f076.jpg'),
(96, 'BANANAS FOSTER', 41.00, 20, 'Bananas with Caribbean rum served with vanilla ice cream', 'deserts', 'image/79e48b3a2fa426a9a2b38bc45825f076.jpg'),
(97, 'SOUTHERN PECAN PIE', 29.00, 14, 'Warm buttery caramel, chocolate syrup and ice cream', 'deserts', 'image/79e48b3a2fa426a9a2b38bc45825f076.jpg'),
(98, 'LEMON MERINGUE PIE', 32.00, 16, 'Dark chocolate mousse, candied pecan crunch and caramel', 'deserts', 'image/79e48b3a2fa426a9a2b38bc45825f076.jpg'),
(99, 'BANANAS FOSTER', 25.00, 12, 'Bananas with Caribbean rum served with vanilla ice cream', 'deserts', 'image/79e48b3a2fa426a9a2b38bc45825f076.jpg'),
(100, 'TEXAS APPLE COBBLER', 38.00, 18, 'Southern Pecan Streusel, creole cream and cheese ice cream', 'deserts', 'image/79e48b3a2fa426a9a2b38bc45825f076.jpg'),
(101, 'Free Coffee', 0.00, 0, '', 'Special', NULL),
(102, 'Hot/Cold Appetizer', 0.00, 0, '', 'Special', NULL),
(103, 'Main Course', 0.00, 0, '', 'Special', NULL),
(104, 'Coupon/Discount', 0.00, 0, '', 'Special', NULL),
(105, 'Dessert', 0.00, 0, '', 'Special', NULL),
(106, 'Premium Selection', 0.00, 0, '', 'Special', NULL),
(107, 'Dinner for Two', 0.00, 0, '', 'Special', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `sender` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `sent_at` datetime DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `user_id`, `sender`, `message`, `sent_at`, `is_read`) VALUES
(1, 19, 'user', 'مرحبا', '2025-07-11 05:41:51', 1),
(2, 19, 'admin', 'كيف حالك ', '2025-07-11 06:05:39', 1),
(3, 19, 'user', 'كيف حالك', '2025-07-11 06:11:49', 1),
(4, 19, 'admin', 'الحمدلله بخير', '2025-07-11 06:12:13', 1),
(5, 20, 'admin', 'hi ahmed', '2025-07-11 06:15:04', 0),
(6, 21, 'admin', 'hi', '2025-07-11 15:11:45', 0),
(7, 21, 'admin', 'how are you ', '2025-07-11 15:11:50', 0),
(8, 21, 'admin', 'hi', '2025-07-11 15:21:54', 0),
(9, 21, 'admin', 'hi', '2025-07-11 15:28:44', 0),
(10, 19, 'user', 'thank you', '2025-07-11 17:50:29', 0),
(11, 19, 'user', 'thank you', '2025-07-11 17:51:35', 0);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `total_points` int(11) DEFAULT 0,
  `order_type` enum('delivery','dine-in') NOT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `delivery_notes` text DEFAULT NULL,
  `status` enum('pending','confirmed','cancelled') DEFAULT 'pending',
  `payment_method` enum('cash','instapay','vodafone','paypal') NOT NULL,
  `payment_receipt` varchar(255) DEFAULT NULL,
  `order_date` datetime DEFAULT current_timestamp(),
  `completion_time` datetime DEFAULT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_email` varchar(255) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `order_items` text DEFAULT NULL,
  `order_image` varchar(255) DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `is_loyalty_order` tinyint(4) DEFAULT 0,
  `table_number` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `total_price`, `total_points`, `order_type`, `address`, `city`, `area`, `delivery_notes`, `status`, `payment_method`, `payment_receipt`, `order_date`, `completion_time`, `customer_name`, `customer_email`, `customer_phone`, `qr_code`, `order_items`, `order_image`, `confirmed_at`, `is_loyalty_order`, `table_number`) VALUES
(113, 21, 112.15, 45, 'delivery', 'Arish north sinai elzohour', 'Al-Arish', 'nasr city', '', 'confirmed', 'instapay', NULL, '2025-07-11 10:42:17', NULL, 'mohamed tarek Kandeil', 'Mt837022@gmail.com', '+201286995670', NULL, '{\\\"BROWNIE BATTER DIP\\\":{\\\"name\\\":\\\"BROWNIE BATTER DIP\\\",\\\"price\\\":25,\\\"points\\\":12,\\\"quantity\\\":1},\\\"CAPRESE SALAD KABOBS\\\":{\\\"name\\\":\\\"CAPRESE SALAD KABOBS\\\",\\\"price\\\":23,\\\"points\\\":11,\\\"quantity\\\":1},\\\"SHRIMP SCAMPI\\\":{\\\"name\\\":\\\"SHRIMP SCAMPI\\\",\\\"price\\\":17,\\\"points\\\":8,\\\"quantity\\\":1},\\\"RASTRAMI ROLL\\\":{\\\"name\\\":\\\"RASTRAMI ROLL\\\",\\\"price\\\":29,\\\"points\\\":14,\\\"quantity\\\":1}}', 'receipts/proof_1752223337_6870ce69f2603.png', NULL, 0, NULL),
(114, 21, 107.16, 45, 'dine-in', '', '', '', '', 'confirmed', 'instapay', NULL, '2025-07-11 11:08:01', NULL, 'mohamed tarek Kandeil', 'Mt837022@gmail.com', '+201286995670', NULL, '{\\\"BROWNIE BATTER DIP\\\":{\\\"name\\\":\\\"BROWNIE BATTER DIP\\\",\\\"price\\\":25,\\\"points\\\":12,\\\"quantity\\\":1},\\\"CAPRESE SALAD KABOBS\\\":{\\\"name\\\":\\\"CAPRESE SALAD KABOBS\\\",\\\"price\\\":23,\\\"points\\\":11,\\\"quantity\\\":1},\\\"SHRIMP SCAMPI\\\":{\\\"name\\\":\\\"SHRIMP SCAMPI\\\",\\\"price\\\":17,\\\"points\\\":8,\\\"quantity\\\":1},\\\"RASTRAMI ROLL\\\":{\\\"name\\\":\\\"RASTRAMI ROLL\\\",\\\"price\\\":29,\\\"points\\\":14,\\\"quantity\\\":1}}', 'receipts/proof_1752224881_6870d471e5a15.png', '2025-07-11 11:10:35', 0, NULL),
(115, 20, 113.29, 46, 'delivery', 'Arish north sinai elzohour', 'Al-Arish', 'nasr city', '', 'confirmed', 'instapay', NULL, '2025-07-11 13:01:32', NULL, 'ahmed tarek Kandeil', 'Mt837022@gmail.com', '+201286995670', NULL, '{\\\"BEEF BURGER MEAL\\\":{\\\"name\\\":\\\"BEEF BURGER MEAL\\\",\\\"price\\\":32,\\\"points\\\":16,\\\"quantity\\\":1},\\\"ROASTED LAMB RUMP\\\":{\\\"name\\\":\\\"ROASTED LAMB RUMP\\\",\\\"price\\\":25,\\\"points\\\":12,\\\"quantity\\\":1},\\\"PAN SEARED SEA BASS\\\":{\\\"name\\\":\\\"PAN SEARED SEA BASS\\\",\\\"price\\\":38,\\\"points\\\":18,\\\"quantity\\\":1}}', 'receipts/proof_1752231692_6870ef0c01138.png', NULL, 0, NULL),
(116, 21, 4.99, 0, 'delivery', 'Arish north sinai elzohour', 'Al-Arish', 'nasr city', '', 'confirmed', 'cash', NULL, '2025-07-11 13:19:56', NULL, 'mohamed tarek Kandeil', 'Mt837022@gmail.com', '+201286995670', NULL, '[]', '', NULL, 0, NULL),
(117, 21, 137.23, 55, 'delivery', 'Arish north sinai elzohour', 'Al-Arish', 'nasr city', '', 'confirmed', 'cash', NULL, '2025-07-11 13:21:19', NULL, 'mohamed tarek Kandeil', 'Mt837022@gmail.com', '+201286995670', NULL, '{\\\"SHRIMP SCAMPI\\\":{\\\"name\\\":\\\"SHRIMP SCAMPI\\\",\\\"price\\\":17,\\\"points\\\":8,\\\"quantity\\\":1},\\\"CAPRESE SALAD KABOBS\\\":{\\\"name\\\":\\\"CAPRESE SALAD KABOBS\\\",\\\"price\\\":23,\\\"points\\\":11,\\\"quantity\\\":1},\\\"PEACHY JALAPENO GUACAMOLE\\\":{\\\"name\\\":\\\"PEACHY JALAPENO GUACAMOLE\\\",\\\"price\\\":38,\\\"points\\\":18,\\\"quantity\\\":1},\\\"FRIED CALAMARI\\\":{\\\"name\\\":\\\"FRIED CALAMARI\\\",\\\"price\\\":38,\\\"points\\\":18,\\\"quantity\\\":1}}', '', NULL, 0, NULL),
(118, 21, 243.25, 99, 'delivery', 'Arish north sinai elzohour', 'Al-Arish', 'nasr city', '', 'confirmed', 'cash', NULL, '2025-07-11 13:32:39', NULL, 'mohamed tarek Kandeil', 'Mt837022@gmail.com', '+201286995670', NULL, '{\\\"SHRIMP SCAMPI\\\":{\\\"name\\\":\\\"SHRIMP SCAMPI\\\",\\\"price\\\":17,\\\"points\\\":8,\\\"quantity\\\":2},\\\"PEACHY JALAPENO GUACAMOLE\\\":{\\\"name\\\":\\\"PEACHY JALAPENO GUACAMOLE\\\",\\\"price\\\":38,\\\"points\\\":18,\\\"quantity\\\":2},\\\"FRIED CALAMARI\\\":{\\\"name\\\":\\\"FRIED CALAMARI\\\",\\\"price\\\":38,\\\"points\\\":18,\\\"quantity\\\":2},\\\"CAPRESE SALAD KABOBS\\\":{\\\"name\\\":\\\"CAPRESE SALAD KABOBS\\\",\\\"price\\\":23,\\\"points\\\":11,\\\"quantity\\\":1}}', '', NULL, 0, NULL),
(119, 21, 31.21, 11, 'delivery', 'Arish north sinai elzohour', 'Al-Arish', 'nasr city', '', 'confirmed', 'cash', NULL, '2025-07-11 13:49:40', NULL, 'mohamed tarek Kandeil', 'Mt837022@gmail.com', '+201286995670', NULL, '{\\\"CAPRESE SALAD KABOBS\\\":{\\\"name\\\":\\\"CAPRESE SALAD KABOBS\\\",\\\"price\\\":23,\\\"points\\\":11,\\\"quantity\\\":1}}', '', NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `points` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_image` varchar(255) DEFAULT NULL,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `table_number` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `item_id`, `item_name`, `quantity`, `price`, `points`, `user_id`, `order_image`, `status`, `table_number`) VALUES
(62, 114, 77, 'BROWNIE BATTER DIP', 1, 25.00, 15, 21, 'receipts/proof_1752224881_6870d471e5a15.png', 'confirmed', NULL),
(63, 114, 77, 'CAPRESE SALAD KABOBS', 1, 23.00, 15, 21, 'receipts/proof_1752224881_6870d471e5a15.png', 'confirmed', NULL),
(64, 114, 77, 'SHRIMP SCAMPI', 1, 17.00, 15, 21, 'receipts/proof_1752224881_6870d471e5a15.png', 'confirmed', NULL),
(65, 114, 77, 'RASTRAMI ROLL', 1, 29.00, 15, 21, 'receipts/proof_1752224881_6870d471e5a15.png', 'confirmed', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `photo_uploads`
--

CREATE TABLE `photo_uploads` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `caption` text DEFAULT NULL,
  `upload_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `points_transactions`
--

CREATE TABLE `points_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `type` enum('earn','redeem','bonus') NOT NULL,
  `source` varchar(100) DEFAULT NULL,
  `points` int(11) NOT NULL,
  `date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `points_transactions`
--

INSERT INTO `points_transactions` (`id`, `user_id`, `order_id`, `type`, `source`, `points`, `date`) VALUES
(8, 21, 114, 'earn', 'order_scan', 60, '2025-07-11 11:10:35');

-- --------------------------------------------------------

--
-- Table structure for table `referrals`
--

CREATE TABLE `referrals` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `referred_email` varchar(100) DEFAULT NULL,
  `referred_user_id` int(11) DEFAULT NULL,
  `referral_code` varchar(50) DEFAULT NULL,
  `points_awarded` tinyint(1) DEFAULT 0,
  `date_sent` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review_text` text DEFAULT NULL,
  `review_date` datetime DEFAULT current_timestamp(),
  `item_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `points_required` int(11) NOT NULL,
  `icon_class` varchar(100) DEFAULT 'fas fa-gift',
  `product_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rewards`
--

INSERT INTO `rewards` (`id`, `title`, `description`, `points_required`, `icon_class`, `product_id`) VALUES
(1, 'Free Coffee', 'Any hot or cold coffee', 100, 'fas fa-coffee', 101),
(2, 'Free Appetizer', 'Choose any appetizer', 250, 'fas fa-hamburger', 102),
(3, 'Free Main Course', 'Any main dish up to $25', 500, 'fas fa-pizza-slice', 103),
(4, '20% Off Coupon', 'Valid for 30 days', 750, '0', 104),
(5, 'Free Dessert', 'Premium dessert selection', 1000, 'fas fa-birthday-cake', 105),
(6, 'Free Meal for Two', 'Complete dinner experience', 1500, 'fas fa-utensils', 106);

-- --------------------------------------------------------

--
-- Table structure for table `reward_redemptions`
--

CREATE TABLE `reward_redemptions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reward_name` varchar(100) DEFAULT NULL,
  `points_spent` int(11) DEFAULT NULL,
  `redemption_code` varchar(50) DEFAULT NULL,
  `redemption_date` datetime DEFAULT current_timestamp(),
  `product_id` int(11) NOT NULL,
  `used` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `spin_logs`
--

CREATE TABLE `spin_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `result` varchar(100) NOT NULL,
  `date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `spin_wheel_logs`
--

CREATE TABLE `spin_wheel_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `spin_result` varchar(100) DEFAULT NULL,
  `spin_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(25) NOT NULL,
  `email` varchar(20) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(25) NOT NULL,
  `md5_pass` varchar(32) NOT NULL,
  `gender` enum('male','female') NOT NULL,
  `birthday` varchar(11) NOT NULL,
  `profile_picture` longtext NOT NULL,
  `referral_code` varchar(20) DEFAULT NULL,
  `total_points` int(11) DEFAULT 0,
  `role` enum('customer','employee','admin') NOT NULL DEFAULT 'customer',
  `status` varchar(20) DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `phone`, `password`, `md5_pass`, `gender`, `birthday`, `profile_picture`, `referral_code`, `total_points`, `role`, `status`, `created_at`) VALUES
(19, 'admin', 'admin@example.com', NULL, '12345678', '25d55ad283aa400af464c76d713c07ad', 'male', '1990-01-01', '', 'REF195D0C', 0, 'admin', 'active', '2025-07-11 03:36:29'),
(20, 'ahmed tarek', 'Mt837022@gmail.com', '01286995670', 'X3FKGHAU3A', '92bf38a6e6faa2ff2a67ea411be35ad8', 'male', '', '', 'REF2021A9', 46, 'employee', 'active', '2025-07-11 03:36:29'),
(21, 'mohamed tarek', 'Mt837022@gmail.com', NULL, '1234567890', 'e807f1fcf82d132f9bb018ca6738a19f', 'male', '11-9-1999', '', '89F10FFA', 270, 'customer', 'active', '2025-07-11 11:30:23'),
(22, 'ahmed ahmed', 'Mt837022@gmail.com', '01276051294', '1234567890', 'e807f1fcf82d132f9bb018ca6738a19f', 'male', '', '', NULL, 60, 'employee', 'active', '2025-07-11 17:38:36');

--
-- Triggers `users`
--
DELIMITER $$
CREATE TRIGGER `update_user_levels_after_points_update` AFTER UPDATE ON `users` FOR EACH ROW BEGIN
    DECLARE new_progress INT;
    DECLARE new_level VARCHAR(20);
    DECLARE level_goal INT;

    -- جلب القيمة الجديدة لـ total_points
    SET new_progress = NEW.total_points;

    -- حساب الهدف بناءً على المستويات
    SET level_goal = CASE 
        WHEN new_progress < 500 THEN 500
        WHEN new_progress < 1000 THEN 1000
        WHEN new_progress < 1500 THEN 1500
        ELSE 1500
    END;

    -- تحديد المستوى الجديد
    SET new_level = CASE 
        WHEN new_progress < 500 THEN 'Bronze'
        WHEN new_progress < 1000 THEN 'Silver'
        WHEN new_progress < 1500 THEN 'Gold'
        ELSE 'Platinum'
    END;

    -- حساب progress_points (الفائض أو القيمة الكلية حسب المستوى)
    IF new_progress > level_goal THEN
        SET new_progress = new_progress - level_goal + (SELECT COALESCE(progress_points, 0) FROM user_levels WHERE user_id = NEW.id);
    END IF;
    IF new_progress > 1500 THEN
        SET new_progress = 0; -- أو الفرق لو Platinum
    END IF;

    -- إنشاء سجل لو مش موجود، أو تحديث لو موجود
    INSERT INTO user_levels (user_id, level, progress_points, updated_at)
    VALUES (NEW.id, new_level, new_progress, NOW())
    ON DUPLICATE KEY UPDATE
        level = new_level,
        progress_points = new_progress,
        updated_at = NOW();
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `user_levels`
--

CREATE TABLE `user_levels` (
  `user_id` int(11) NOT NULL,
  `level` varchar(50) NOT NULL DEFAULT 'Bronze',
  `progress_points` int(11) DEFAULT 0,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_levels`
--

INSERT INTO `user_levels` (`user_id`, `level`, `progress_points`, `updated_at`) VALUES
(19, 'Bronze', 0, '2025-07-10 22:58:33'),
(20, 'Bronze', 46, '2025-07-11 14:01:32'),
(21, 'Bronze', 270, '2025-07-11 14:49:40'),
(22, 'Bronze', 60, '2025-07-11 17:45:20');

-- --------------------------------------------------------

--
-- Table structure for table `user_points`
--

CREATE TABLE `user_points` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `change_type` enum('earn','redeem','bonus') NOT NULL,
  `points` int(11) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `date` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_points`
--

INSERT INTO `user_points` (`id`, `user_id`, `change_type`, `points`, `description`, `date`, `created_at`) VALUES
(47, 22, 'earn', 60, 'help', '2025-07-11 17:45:20', '2025-07-11 17:45:20');

-- --------------------------------------------------------

--
-- Table structure for table `user_rewards`
--

CREATE TABLE `user_rewards` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reward_id` int(11) NOT NULL,
  `redeem_date` datetime DEFAULT current_timestamp(),
  `code` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_messages`
--
ALTER TABLE `admin_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `earning_methods`
--
ALTER TABLE `earning_methods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leaderboard`
--
ALTER TABLE `leaderboard`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`item_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `fk_order_items_item` (`item_id`),
  ADD KEY `fk_order_items_user_fk` (`user_id`);

--
-- Indexes for table `photo_uploads`
--
ALTER TABLE `photo_uploads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `points_transactions`
--
ALTER TABLE `points_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `referrals`
--
ALTER TABLE `referrals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `referred_user_id` (`referred_user_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `spin_logs`
--
ALTER TABLE `spin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `spin_wheel_logs`
--
ALTER TABLE `spin_wheel_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `referral_code` (`referral_code`);

--
-- Indexes for table `user_levels`
--
ALTER TABLE `user_levels`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `user_points`
--
ALTER TABLE `user_points`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_rewards`
--
ALTER TABLE `user_rewards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reward_id` (`reward_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_messages`
--
ALTER TABLE `admin_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `earning_methods`
--
ALTER TABLE `earning_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `leaderboard`
--
ALTER TABLE `leaderboard`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=120;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `photo_uploads`
--
ALTER TABLE `photo_uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `points_transactions`
--
ALTER TABLE `points_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `referrals`
--
ALTER TABLE `referrals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `spin_logs`
--
ALTER TABLE `spin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `spin_wheel_logs`
--
ALTER TABLE `spin_wheel_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `user_points`
--
ALTER TABLE `user_points`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `user_rewards`
--
ALTER TABLE `user_rewards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_messages`
--
ALTER TABLE `admin_messages`
  ADD CONSTRAINT `admin_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `admin_messages_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `coupons`
--
ALTER TABLE `coupons`
  ADD CONSTRAINT `coupons_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leaderboard`
--
ALTER TABLE `leaderboard`
  ADD CONSTRAINT `leaderboard_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_item` FOREIGN KEY (`item_id`) REFERENCES `menu_items` (`item_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_items_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `photo_uploads`
--
ALTER TABLE `photo_uploads`
  ADD CONSTRAINT `photo_uploads_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `points_transactions`
--
ALTER TABLE `points_transactions`
  ADD CONSTRAINT `points_transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `points_transactions_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE SET NULL;

--
-- Constraints for table `referrals`
--
ALTER TABLE `referrals`
  ADD CONSTRAINT `referrals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `referrals_ibfk_2` FOREIGN KEY (`referred_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  ADD CONSTRAINT `reward_redemptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `spin_logs`
--
ALTER TABLE `spin_logs`
  ADD CONSTRAINT `spin_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `spin_wheel_logs`
--
ALTER TABLE `spin_wheel_logs`
  ADD CONSTRAINT `spin_wheel_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_levels`
--
ALTER TABLE `user_levels`
  ADD CONSTRAINT `user_levels_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_points`
--
ALTER TABLE `user_points`
  ADD CONSTRAINT `user_points_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_rewards`
--
ALTER TABLE `user_rewards`
  ADD CONSTRAINT `user_rewards_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_rewards_ibfk_2` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
