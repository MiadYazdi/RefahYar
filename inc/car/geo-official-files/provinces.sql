-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 03, 2026 at 06:41 PM
-- Server version: 8.0.45-cll-lve
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `refahyar_demo`
--

-- --------------------------------------------------------

--
-- Table structure for table `provinces`
--

CREATE TABLE `provinces` (
  `id` int NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `country_id` int DEFAULT NULL,
  `en_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `provinces`
--

INSERT INTO `provinces` (`id`, `name`, `country_id`, `en_name`) VALUES
(1, 'آذربایجان شرقی', 1, 'East Azerbaijan'),
(2, 'آذربایجان غربی', 1, 'West Azerbaijan'),
(3, 'اردبیل', 1, 'Ardabil'),
(4, 'اصفهان', 1, 'Isfahan'),
(5, 'البرز', 1, 'Alborz'),
(6, 'ایلام', 1, 'Ilam'),
(7, 'بوشهر', 1, 'Bushehr'),
(8, 'تهران', 1, 'Tehran'),
(9, 'چهارمحال و بختیاری', 1, 'Chaharmahal and Bakhtiari'),
(10, 'خراسان جنوبی', 1, 'South Khorasan'),
(11, 'خراسان رضوی', 1, 'Razavi Khorasan'),
(12, 'خراسان شمالی', 1, 'North Khorasan'),
(13, 'خوزستان', 1, 'Khuzestan'),
(14, 'زنجان', 1, 'Zanjan'),
(15, 'سمنان', 1, 'Semnan'),
(16, 'سیستان و بلوچستان', 1, 'Sistan and Baluchestan'),
(17, 'فارس', 1, 'Fars'),
(18, 'قزوین', 1, 'Qazvin'),
(19, 'قم', 1, 'Qom'),
(20, 'کردستان', 1, 'Kurdistan'),
(21, 'کرمان', 1, 'Kerman'),
(22, 'کرمانشاه', 1, 'Kermanshah'),
(23, 'کهگیلویه و بویراحمد', 1, 'Kohgiluyeh and Boyer-Ahmad'),
(24, 'گلستان', 1, 'Golestan'),
(25, 'لرستان', 1, 'Lorestan'),
(26, 'گیلان', 1, 'Gilan'),
(27, 'مازندران', 1, 'Mazandaran'),
(28, 'مرکزی', 1, 'Markazi'),
(29, 'هرمزگان', 1, 'Hormozgan'),
(30, 'همدان', 1, 'Hamadan'),
(31, 'یزد', 1, 'Yazd');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
