-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 20, 2026 at 10:29 PM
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
-- Database: `trendai`
--

-- --------------------------------------------------------

--
-- Table structure for table `brand_profiles`
--

CREATE TABLE `brand_profiles` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `brand_name` varchar(100) NOT NULL,
  `category` varchar(100) NOT NULL,
  `audience` text NOT NULL,
  `brand_values` text NOT NULL,
  `tone` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brand_profiles`
--

INSERT INTO `brand_profiles` (`user_id`, `brand_name`, `category`, `audience`, `brand_values`, `tone`, `updated_at`) VALUES
(9, 'SmartPosti', 'Logistika', 'Pagrindinė (B2B): e. parduotuvės ir įmonės Baltijos šalyse, ypač smulkios ir vidutinės, kurioms reikia pristatymo į paštomatus, kurjerių ir sandėliavimo. Taip pat tos, kurios parduoda į Suomiją ar kitas ES šalis.\r\nAntrinė (B2C): maždaug 20–45 m. miestiečiai, perkantys internetu. Jiems svarbu greitis, patogumas ir galimybė siuntą pasiimti paštomate jiems patogiu metu.', 'Patikimumas (Reliable): skaidrumas ir atvirumas, pažadų tesėjimas, atsakomybė, kai iškyla problemų. \r\nPagarba (Respectful): rūpinimasis žmonėmis ir aplinka, pasididžiavimas bendru darbu, kolegų, klientų ir partnerių vertinimas. \r\nPažangumas (Progressive): nuolatinis įgūdžių ir veiklos tobulinimas, atvirumas pokyčiams, siekis būti lyderiais.', 'Draugiškas ir artimas: kreipiasi „tu“ formoje („Prisijunk prie „SmartPosti“), socialiniuose tinkluose naudoja jaustukus. \r\nRūpestingas, orientuotas į klientą: „At SmartPosti, your convenience is our priority“, šūkis „Pristatome tai, kas svarbiausia!“, grotažymė #DeliveredWithCare. \r\nPatikimas ir profesionalus: kalbant su verslu, tonas dalykiškas, akcentuojami skaidrumas, kokybė ir patikimumas.\r\nModernus ir pažangus: nuolat pabrėžia inovacijas, tvarumą ir elektromobilius.', '2026-11-17 13:00:42');

-- --------------------------------------------------------

--
-- Table structure for table `post_observations`
--

CREATE TABLE `post_observations` (
  `id` int(10) UNSIGNED NOT NULL,
  `post_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `observed_on` date NOT NULL,
  `views` int(10) UNSIGNED DEFAULT NULL,
  `likes` int(10) UNSIGNED DEFAULT NULL,
  `comments` int(10) UNSIGNED DEFAULT NULL,
  `shares` int(10) UNSIGNED DEFAULT NULL,
  `saves` int(10) UNSIGNED DEFAULT NULL,
  `comment_tone` enum('positive','neutral','mixed','negative') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `post_observations`
--

INSERT INTO `post_observations` (`id`, `post_id`, `user_id`, `observed_on`, `views`, `likes`, `comments`, `shares`, `saves`, `comment_tone`, `created_at`) VALUES
(3, 5, 9, '2026-11-17', 4900000, 569000, 3000, 109100, 18700, NULL, '2026-11-17 12:37:47'),
(4, 5, 9, '2026-11-24', 9000000, 654200, 3100, 110300, 20700, 'positive', '2026-11-24 11:24:18'),
(5, 6, 9, '2026-11-24', 1300000, 118500, 138, 3657, 7936, 'positive', '2026-11-24 11:38:12'),
(6, 7, 9, '2026-11-24', 10900000, 2500000, 16800, 452900, 133700, 'positive', '2026-11-24 11:56:38'),
(7, 8, 9, '2026-11-24', 239500, 33200, 150, 7447, 2196, 'positive', '2026-11-24 12:02:13'),
(8, 8, 9, '2026-11-30', 262300, 34200, 156, NULL, 2300, 'positive', '2026-11-30 12:11:29'),
(9, 7, 9, '2026-11-30', 11700000, 2600000, 17600, NULL, 140300, 'positive', '2026-11-30 12:15:36'),
(10, 8, 9, '2026-12-02', 266500, 34400, 157, NULL, 2300, 'positive', '2026-12-02 21:30:44'),
(11, 7, 9, '2026-12-02', 11900000, 2600000, 17800, NULL, 141400, 'positive', '2026-12-02 21:32:47'),
(12, 9, 9, '2026-12-02', 4900000, 918100, 36700, NULL, 51100, 'neutral', '2026-12-02 21:38:05'),
(13, 10, 9, '2026-12-02', 6200000, 1100000, 3400, NULL, 101200, 'positive', '2026-12-02 21:40:50'),
(14, 9, 9, '2026-12-03', 7000000, 1300000, 48300, 26600, 79900, NULL, '2026-12-03 11:25:21'),
(15, 9, 9, '2026-12-10', 8600000, 1500000, 53700, 31700, 94800, 'neutral', '2026-12-10 12:20:24'),
(16, 11, 9, '2026-12-10', 6000000, 1400000, 1300, 62300, 71400, 'positive', '2026-12-10 12:25:36'),
(17, 8, 9, '2026-12-10', 276200, 34700, 159, 7818, 2300, 'positive', '2026-12-10 16:30:44'),
(18, 11, 9, '2026-12-11', 6100000, 1400000, 1300, 64000, 73400, 'positive', '2026-12-11 15:37:21'),
(19, 8, 9, '2026-12-11', 277500, 34800, 160, 7827, 2356, 'positive', '2026-12-11 15:46:18'),
(20, 9, 9, '2026-12-11', 8600000, 1500000, 53700, 31700, 94900, 'neutral', '2026-12-11 16:01:42'),
(21, 9, 9, '2026-12-15', 8700000, 1500000, 53700, 31800, 94900, 'positive', '2026-12-15 11:19:06'),
(22, 11, 9, '2026-12-15', 6400000, 1500000, 1430, 66900, 77000, 'positive', '2026-12-15 11:21:15'),
(23, 8, 9, '2026-12-15', 281400, 35000, 160, 7852, 2371, 'positive', '2026-12-15 11:25:55'),
(25, 13, 9, '2026-12-16', 3000000, 548700, 908, 34100, 27300, 'positive', '2026-12-16 10:21:50'),
(26, 13, 9, '2026-12-17', 3500000, 624600, 1000, 38000, 30600, 'positive', '2026-12-17 09:46:24'),
(27, 14, 9, '2026-12-17', 649500, 127400, 396, 6563, 5464, 'positive', '2026-12-17 09:53:45'),
(28, 13, 9, '2026-12-19', 4000000, 699500, 1097, 41500, 33700, 'positive', '2026-12-19 18:30:20'),
(29, 11, 9, '2026-12-19', 6800000, 1600000, 1519, 70700, 82500, 'positive', '2026-12-19 18:33:35'),
(30, 9, 9, '2026-12-19', 8700000, 1500000, 53600, 31800, 94900, 'positive', '2026-12-19 18:36:02'),
(31, 15, 1, '2026-12-20', 14900000, 3900000, 12700, 256700, 122200, 'positive', '2026-12-20 16:54:00'),
(32, 16, 1, '2026-12-20', 1200000, 258400, 387, 4783, 10300, 'positive', '2026-12-20 17:02:31'),
(33, 17, NULL, '2026-12-20', 1000, 100, 10, NULL, NULL, NULL, '2026-12-20 17:59:24'),
(35, 14, NULL, '2026-12-20', 1000000, 189900, 584, 9351, 8560, 'positive', '2026-12-20 18:32:33');

-- --------------------------------------------------------

--
-- Table structure for table `stage_evaluations`
--

CREATE TABLE `stage_evaluations` (
  `id` int(11) NOT NULL,
  `trend_id` int(10) UNSIGNED NOT NULL,
  `evaluated_on` date NOT NULL,
  `stage_key` varchar(20) NOT NULL,
  `score` decimal(3,1) NOT NULL,
  `max_score` tinyint(4) NOT NULL,
  `close_key` varchar(20) DEFAULT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stage_evaluations`
--

INSERT INTO `stage_evaluations` (`id`, `trend_id`, `evaluated_on`, `stage_key`, `score`, `max_score`, `close_key`, `period_start`, `period_end`, `user_id`, `created_at`) VALUES
(1, 8, '2026-11-24', 'fade', 3.0, 5, NULL, '2026-11-17', '2026-11-24', 9, '2026-11-24 11:46:38'),
(3, 6, '2026-11-24', 'fade', 2.5, 5, NULL, '2026-11-02', '2026-11-24', 9, '2026-11-24 11:46:12'),
(11, 11, '2026-11-30', 'peak', 3.0, 5, NULL, '2026-11-24', '2026-11-30', 9, '2026-11-30 12:11:32'),
(12, 10, '2026-11-30', 'peak', 3.0, 5, NULL, '2026-11-24', '2026-11-30', 9, '2026-11-30 12:15:37'),
(13, 11, '2026-12-02', 'peak', 3.0, 5, NULL, '2026-11-24', '2026-12-02', 9, '2026-12-02 21:30:55'),
(14, 10, '2026-12-02', 'fade', 3.0, 5, NULL, '2026-11-24', '2026-12-02', 9, '2026-12-02 21:32:51'),
(15, 1, '2026-12-02', 'peak', 4.0, 5, NULL, '2026-10-09', '2026-12-02', 9, '2026-12-02 21:41:09'),
(16, 3, '2026-12-02', 'decline', 2.5, 4, NULL, '2026-10-09', '2026-12-02', 9, '2026-12-02 21:43:01'),
(17, 12, '2026-12-03', 'peak', 5.0, 6, NULL, '2026-12-02', '2026-12-03', 9, '2026-12-03 11:25:23'),
(18, 12, '2026-12-10', 'peak', 5.0, 6, NULL, '2026-12-02', '2026-12-10', 9, '2026-12-10 12:20:32'),
(20, 11, '2026-12-10', 'peak', 5.0, 6, NULL, '2026-11-24', '2026-12-10', 9, '2026-12-10 16:30:48'),
(21, 13, '2026-12-11', 'peak', 5.0, 6, NULL, '2026-12-10', '2026-12-11', 9, '2026-12-11 15:37:23'),
(22, 11, '2026-12-11', 'peak', 5.0, 6, NULL, '2026-11-24', '2026-12-11', 9, '2026-12-11 15:46:24'),
(25, 12, '2026-12-11', 'peak', 5.0, 6, NULL, '2026-12-02', '2026-12-11', 9, '2026-12-11 16:01:50'),
(26, 12, '2026-12-15', 'peak', 5.0, 6, NULL, '2026-12-02', '2026-12-15', 9, '2026-12-15 11:19:06'),
(27, 13, '2026-12-15', 'peak', 5.0, 6, NULL, '2026-12-10', '2026-12-15', 9, '2026-12-15 11:21:15'),
(28, 11, '2026-12-15', 'peak', 5.0, 6, NULL, '2026-11-24', '2026-12-15', 9, '2026-12-15 11:25:55'),
(30, 14, '2026-12-16', 'decline', 3.5, 6, 'fade', '2026-12-15', '2026-12-16', 9, '2026-12-16 10:22:27'),
(31, 14, '2026-12-17', 'fade', 4.5, 6, NULL, '2026-12-15', '2026-12-17', 9, '2026-12-17 09:46:24'),
(32, 11, '2026-12-17', 'peak', 5.0, 6, NULL, '2026-11-24', '2026-12-17', 9, '2026-12-17 09:53:46'),
(33, 14, '2026-12-19', 'fade', 4.5, 6, NULL, '2026-12-15', '2026-12-19', 9, '2026-12-19 18:30:20'),
(34, 13, '2026-12-19', 'peak', 5.0, 6, NULL, '2026-12-10', '2026-12-19', 9, '2026-12-19 18:33:35'),
(35, 12, '2026-12-19', 'peak', 5.0, 6, NULL, '2026-12-02', '2026-12-19', 9, '2026-12-19 18:36:02'),
(37, 12, '2026-12-20', 'peak', 5.0, 6, NULL, '2026-12-02', '2026-12-19', NULL, '2026-12-20 19:12:34'),
(39, 11, '2026-12-20', 'peak', 5.0, 6, NULL, '2026-11-30', '2026-12-20', NULL, '2026-12-20 19:12:34');

-- --------------------------------------------------------

--
-- Table structure for table `suitability_evaluations`
--

CREATE TABLE `suitability_evaluations` (
  `id` int(11) NOT NULL,
  `trend_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `stage_key` varchar(20) NOT NULL,
  `stage_evaluated_on` date NOT NULL,
  `brand_fit` enum('low','medium','high') NOT NULL,
  `audience_fit` enum('low','medium','high') NOT NULL,
  `values_fit` enum('low','medium','high') NOT NULL,
  `tone_fit` enum('low','medium','high') NOT NULL,
  `authenticity` enum('low','medium','high') NOT NULL,
  `sentiment` enum('low','medium','high') NOT NULL,
  `risk` enum('low','medium','high') NOT NULL,
  `fit_level` enum('low','medium','high') NOT NULL,
  `recommendation` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suitability_evaluations`
--

INSERT INTO `suitability_evaluations` (`id`, `trend_id`, `user_id`, `stage_key`, `stage_evaluated_on`, `brand_fit`, `audience_fit`, `values_fit`, `tone_fit`, `authenticity`, `sentiment`, `risk`, `fit_level`, `recommendation`, `created_at`) VALUES
(1, 8, 9, 'fade', '2026-11-24', 'medium', 'high', 'medium', 'medium', 'medium', 'high', 'low', 'medium', 'avoid', '2026-11-24 15:57:45'),
(2, 12, 9, 'peak', '2026-12-03', 'medium', 'medium', 'medium', 'medium', 'medium', 'medium', 'low', 'medium', 'use_fast', '2026-12-03 11:26:58'),
(3, 12, 9, 'peak', '2026-12-10', 'medium', 'medium', 'medium', 'medium', 'medium', 'medium', 'low', 'medium', 'use_fast', '2026-12-11 15:54:29'),
(4, 12, 9, 'peak', '2026-12-11', 'medium', 'medium', 'medium', 'medium', 'medium', 'medium', 'low', 'medium', 'use_fast', '2026-12-11 16:04:36'),
(11, 12, 9, 'peak', '2026-12-20', 'medium', 'medium', 'medium', 'medium', 'medium', 'medium', 'low', 'medium', 'use_fast', '2026-12-20 18:53:59');

-- --------------------------------------------------------

--
-- Table structure for table `tracked_posts`
--

CREATE TABLE `tracked_posts` (
  `id` int(10) UNSIGNED NOT NULL,
  `trend_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `url` varchar(500) NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tracked_posts`
--

INSERT INTO `tracked_posts` (`id`, `trend_id`, `user_id`, `url`, `label`, `created_at`) VALUES
(5, 8, 9, 'https://www.tiktok.com/@mikewestonofficial/video/7707423481985502478?q=mike%20wetson&t=1794918967203', NULL, '2026-11-17 12:37:47'),
(6, 6, 9, 'https://vm.tiktok.com/ZN8uFBFca/', NULL, '2026-11-24 11:38:12'),
(7, 10, 9, 'https://www.tiktok.com/@theblackguynamedgreg/video/7706544698806029588?q=You%27re%20a%20villain%20but', NULL, '2026-11-24 11:56:38'),
(8, 11, 9, 'https://vm.tiktok.com/ZN8uFV7sP/', '@leserafilm', '2026-11-24 12:02:13'),
(9, 12, 9, 'https://www.tiktok.com/@oremeri/video/7714681781802355989?q=Spotify%20Wrapped', '@creqio', '2026-12-02 21:38:05'),
(10, 1, 9, 'https://www.tiktok.com/@oshima_/video/7691237187857222930?q=Upside%20down%20transition', NULL, '2026-12-02 21:40:50'),
(11, 13, 9, 'https://www.tiktok.com/@vlogsnemi/video/7713606038376680737?q=Hunger%20Games', NULL, '2026-12-10 12:25:36'),
(13, 14, 9, 'https://www.tiktok.com/@theviralhits/video/7719290531733376286?q=Robert%20Pattinson%20song', NULL, '2026-12-16 10:21:50'),
(14, 11, 9, 'https://www.tiktok.com/@pttnznn/video/7719878506842311944?q=Robert%20Pattinson', NULL, '2026-12-17 09:53:45'),
(15, 15, 1, 'https://www.tiktok.com/@captaintoddb/video/7715528905448361223', NULL, '2026-12-20 16:54:00'),
(16, 15, 1, 'https://www.tiktok.com/@inatalieking/video/7719578106092162335', NULL, '2026-12-20 17:02:31'),
(17, 13, NULL, 'https://www.tiktok.com/@trendingtemplates6/video/7721130578283728150?q=Hunger%20Games', NULL, '2026-12-20 17:59:24');

-- --------------------------------------------------------

--
-- Table structure for table `trends`
--

CREATE TABLE `trends` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trends`
--

INSERT INTO `trends` (`id`, `name`, `created_by`, `created_at`) VALUES
(1, 'Upside down transition', 1, '2026-10-12 11:09:55'),
(2, 'Message from a', 1, '2026-10-12 12:46:10'),
(3, 'I just wanna be okay song', 1, '2026-10-12 12:47:01'),
(6, 'Taking a picture halloween', 9, '2026-11-02 21:12:23'),
(8, 'Outlook down', 9, '2026-11-17 12:37:47'),
(10, 'You\'re a villain but', 9, '2026-11-24 11:56:38'),
(11, 'Robert Pattinson', 9, '2026-11-24 12:02:13'),
(12, 'Spotify Wrapped', 9, '2026-12-02 21:38:05'),
(13, 'Hunger Games', 9, '2026-12-10 12:25:36'),
(14, 'Robert Pattinson song', 9, '2026-12-15 12:12:43'),
(15, 'I\'m with you', 1, '2026-12-20 16:54:00');

-- --------------------------------------------------------

--
-- Table structure for table `trend_areas`
--

CREATE TABLE `trend_areas` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trend_areas`
--

INSERT INTO `trend_areas` (`id`, `name`, `sort_order`) VALUES
(1, 'Maistas ir gėrimai', 1),
(2, 'Grožis ir asmens priežiūra', 2),
(3, 'Mada ir aksesuarai', 3),
(4, 'Sportas ir sveikata', 4),
(5, 'Kelionės', 5),
(6, 'Namai ir interjeras', 6),
(7, 'Gyvūnai', 7),
(8, 'Technologijos', 8),
(9, 'Žaidimai', 9),
(10, 'Pramogos, popkultūra ir internetinė kultūra', 10),
(11, 'Humoras ir kasdienybė', 12),
(12, 'Kita', 13),
(13, 'Muzika ir šokiai', 11);

-- --------------------------------------------------------

--
-- Table structure for table `trend_area_links`
--

CREATE TABLE `trend_area_links` (
  `trend_id` int(10) UNSIGNED NOT NULL,
  `area_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trend_area_links`
--

INSERT INTO `trend_area_links` (`trend_id`, `area_id`) VALUES
(1, 2),
(1, 3),
(2, 10),
(2, 11),
(3, 11),
(6, 3),
(8, 8),
(8, 11),
(10, 11),
(11, 10),
(11, 11),
(12, 10),
(12, 13),
(13, 10),
(14, 10),
(14, 11),
(14, 13),
(15, 10),
(15, 13);

-- --------------------------------------------------------

--
-- Table structure for table `trend_observations`
--

CREATE TABLE `trend_observations` (
  `id` int(10) UNSIGNED NOT NULL,
  `trend_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `observed_on` date NOT NULL,
  `popularity` tinyint(3) UNSIGNED DEFAULT NULL,
  `saturation` tinyint(3) UNSIGNED DEFAULT NULL,
  `google_trend` enum('up','stable','down','none') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trend_observations`
--

INSERT INTO `trend_observations` (`id`, `trend_id`, `user_id`, `observed_on`, `popularity`, `saturation`, `google_trend`, `created_at`) VALUES
(1, 1, 1, '2026-10-08', 82, 75, 'up', '2026-10-12 11:09:55'),
(2, 2, 1, '2026-10-08', 32, 74, 'stable', '2026-10-12 12:46:10'),
(6, 3, 1, '2026-10-08', 64, 87, 'up', '2026-10-12 12:54:43'),
(7, 1, 1, '2026-10-09', 81, 75, 'up', '2026-10-12 13:37:35'),
(8, 2, 1, '2026-10-09', 26, 74, 'stable', '2026-10-12 13:51:07'),
(9, 3, 1, '2026-10-09', 63, 87, 'down', '2026-10-12 13:51:35'),
(10, 1, 1, '2026-10-10', 84, 75, 'stable', '2026-10-12 13:52:18'),
(11, 2, 1, '2026-10-10', 30, 74, 'down', '2026-10-12 13:53:22'),
(12, 3, 1, '2026-10-10', 64, 87, 'up', '2026-10-12 13:53:51'),
(13, 1, 1, '2026-10-11', 88, 75, 'down', '2026-10-12 13:57:20'),
(14, 2, 1, '2026-10-11', 26, 74, 'stable', '2026-10-12 13:58:07'),
(15, 3, 1, '2026-10-11', 65, 87, 'down', '2026-10-12 13:58:34'),
(16, 1, 1, '2026-10-12', 88, 75, 'down', '2026-10-12 13:59:19'),
(17, 2, 1, '2026-10-12', 26, 74, 'stable', '2026-10-12 13:59:51'),
(18, 3, 1, '2026-10-12', 63, 87, 'down', '2026-10-12 14:00:14'),
(19, 1, 1, '2026-10-13', 85, 75, 'down', '2026-10-13 20:07:46'),
(20, 2, 1, '2026-10-13', 20, 74, 'up', '2026-10-13 20:08:26'),
(21, 3, 1, '2026-10-13', 60, 87, 'stable', '2026-10-13 20:09:12'),
(22, 1, 1, '2026-10-14', 80, 75, 'up', '2026-10-15 10:06:23'),
(23, 2, 1, '2026-10-14', 24, 74, 'stable', '2026-10-15 10:07:10'),
(24, 3, 1, '2026-10-14', 61, 87, 'down', '2026-10-15 10:07:44'),
(29, 6, 9, '2026-11-02', 63, 98, 'up', '2026-11-02 21:46:59'),
(31, 8, 9, '2026-11-17', 69, 97, 'stable', '2026-11-17 12:37:47'),
(33, 8, 9, '2026-11-24', 40, 97, 'none', '2026-11-24 11:24:18'),
(34, 6, 9, '2026-11-24', 16, 98, 'none', '2026-11-24 11:38:12'),
(35, 10, 9, '2026-11-24', 71, 98, 'up', '2026-11-24 11:56:38'),
(36, 11, 9, '2026-11-24', 91, 53, 'down', '2026-11-24 12:02:13'),
(37, 11, 9, '2026-11-30', 81, 93, 'none', '2026-11-30 12:11:29'),
(38, 10, 9, '2026-11-30', 39, 100, 'stable', '2026-11-30 12:15:36'),
(39, 11, 9, '2026-12-02', 80, 93, 'none', '2026-12-02 21:30:44'),
(40, 10, 9, '2026-12-02', 32, 100, 'up', '2026-12-02 21:32:47'),
(41, 12, 9, '2026-12-02', 93, 98, 'up', '2026-12-02 21:38:05'),
(42, 1, 9, '2026-12-02', 63, 75, 'none', '2026-12-02 21:40:50'),
(43, 3, 9, '2026-12-02', 31, 87, 'none', '2026-12-02 21:42:59'),
(44, 12, 9, '2026-12-03', 93, 98, 'stable', '2026-12-03 11:25:21'),
(45, 12, 9, '2026-12-10', 89, 98, 'none', '2026-12-10 12:20:24'),
(46, 13, 9, '2026-12-10', 93, 96, 'down', '2026-12-10 12:25:36'),
(47, 11, 9, '2026-12-10', 81, 93, 'none', '2026-12-10 16:30:44'),
(48, 13, 9, '2026-12-11', 93, 96, 'down', '2026-12-11 15:37:21'),
(49, 11, 9, '2026-12-11', 89, 93, 'none', '2026-12-11 15:46:18'),
(50, 12, 9, '2026-12-11', 82, 98, 'none', '2026-12-11 16:01:42'),
(51, 12, 9, '2026-12-15', 75, 98, 'none', '2026-12-15 11:19:06'),
(52, 13, 9, '2026-12-15', 93, 96, 'stable', '2026-12-15 11:21:15'),
(53, 11, 9, '2026-12-15', 84, 93, 'none', '2026-12-15 11:25:55'),
(54, 14, 9, '2026-12-15', 64, 72, 'up', '2026-12-15 12:12:43'),
(55, 14, 9, '2026-12-16', 64, 72, 'up', '2026-12-16 10:22:25'),
(56, 14, 9, '2026-12-17', 42, 72, 'down', '2026-12-17 09:46:24'),
(57, 11, 9, '2026-12-17', 90, 93, 'stable', '2026-12-17 09:53:45'),
(58, 14, 9, '2026-12-19', 23, 77, 'down', '2026-12-19 18:30:20'),
(59, 13, 9, '2026-12-19', 92, 96, 'stable', '2026-12-19 18:33:35'),
(60, 12, 9, '2026-12-19', 71, 98, 'none', '2026-12-19 18:36:02'),
(61, 15, 1, '2026-12-20', 58, 100, 'stable', '2026-12-20 16:54:00'),
(66, 11, NULL, '2026-12-20', 86, 93, 'stable', '2026-12-20 18:32:33');

-- --------------------------------------------------------

--
-- Table structure for table `trend_types`
--

CREATE TABLE `trend_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trend_types`
--

INSERT INTO `trend_types` (`id`, `name`, `sort_order`) VALUES
(1, 'Garsas', 1),
(2, 'Juokelis', 2),
(3, 'Iššūkis', 3),
(4, 'Turinio formatas', 4),
(5, 'Tema', 5),
(6, 'Frazė', 6);

-- --------------------------------------------------------

--
-- Table structure for table `trend_type_links`
--

CREATE TABLE `trend_type_links` (
  `trend_id` int(10) UNSIGNED NOT NULL,
  `type_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trend_type_links`
--

INSERT INTO `trend_type_links` (`trend_id`, `type_id`) VALUES
(1, 1),
(1, 4),
(2, 5),
(2, 6),
(3, 1),
(6, 1),
(8, 5),
(10, 2),
(11, 2),
(11, 5),
(12, 5),
(13, 5),
(14, 1),
(15, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('user','admin') NOT NULL DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `created_at`, `role`) VALUES
(1, 'Gabriele7', '$2y$10$ytq60xt2vQmeA6C3ipA4ve2D/HFlYhX0LqtcmB6qCO47Hp9UhcBKe', '2026-10-12 10:09:23', 'admin'),
(9, 'SmartPosti', '$2y$10$FivNZdEtEashINAXM.7MaO8zof6GXl8da36VQNKcnIn1.iVgsIFJC', '2026-10-15 10:35:11', 'user');

-- --------------------------------------------------------

--
-- Table structure for table `user_trends`
--

CREATE TABLE `user_trends` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `trend_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_trends`
--

INSERT INTO `user_trends` (`user_id`, `trend_id`, `created_at`) VALUES
(1, 1, '2026-10-15 12:34:40'),
(1, 2, '2026-10-15 12:34:40'),
(1, 3, '2026-10-15 12:34:40'),
(1, 15, '2026-12-20 16:54:00'),
(9, 1, '2026-10-15 13:58:11'),
(9, 2, '2026-10-15 13:58:10'),
(9, 3, '2026-10-15 13:12:04'),
(9, 11, '2026-11-24 12:02:13'),
(9, 12, '2026-12-02 21:38:05'),
(9, 13, '2026-12-10 12:25:36'),
(9, 15, '2026-12-20 17:55:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `brand_profiles`
--
ALTER TABLE `brand_profiles`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `post_observations`
--
ALTER TABLE `post_observations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `post_id` (`post_id`,`user_id`,`observed_on`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `stage_evaluations`
--
ALTER TABLE `stage_evaluations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_per_day` (`trend_id`,`evaluated_on`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `suitability_evaluations`
--
ALTER TABLE `suitability_evaluations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `trend_user` (`trend_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `tracked_posts`
--
ALTER TABLE `tracked_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `trend_id` (`trend_id`,`url`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `trends`
--
ALTER TABLE `trends`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `trend_areas`
--
ALTER TABLE `trend_areas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `trend_area_links`
--
ALTER TABLE `trend_area_links`
  ADD PRIMARY KEY (`trend_id`,`area_id`),
  ADD KEY `area_id` (`area_id`);

--
-- Indexes for table `trend_observations`
--
ALTER TABLE `trend_observations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `trend_id` (`trend_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `trend_types`
--
ALTER TABLE `trend_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `trend_type_links`
--
ALTER TABLE `trend_type_links`
  ADD PRIMARY KEY (`trend_id`,`type_id`),
  ADD KEY `type_id` (`type_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_trends`
--
ALTER TABLE `user_trends`
  ADD PRIMARY KEY (`user_id`,`trend_id`),
  ADD KEY `trend_id` (`trend_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `post_observations`
--
ALTER TABLE `post_observations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `stage_evaluations`
--
ALTER TABLE `stage_evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `suitability_evaluations`
--
ALTER TABLE `suitability_evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `tracked_posts`
--
ALTER TABLE `tracked_posts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `trends`
--
ALTER TABLE `trends`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `trend_areas`
--
ALTER TABLE `trend_areas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `trend_observations`
--
ALTER TABLE `trend_observations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `trend_types`
--
ALTER TABLE `trend_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `brand_profiles`
--
ALTER TABLE `brand_profiles`
  ADD CONSTRAINT `brand_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `post_observations`
--
ALTER TABLE `post_observations`
  ADD CONSTRAINT `post_observations_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `tracked_posts` (`id`),
  ADD CONSTRAINT `post_observations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `stage_evaluations`
--
ALTER TABLE `stage_evaluations`
  ADD CONSTRAINT `stage_evaluations_ibfk_1` FOREIGN KEY (`trend_id`) REFERENCES `trends` (`id`),
  ADD CONSTRAINT `stage_evaluations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `suitability_evaluations`
--
ALTER TABLE `suitability_evaluations`
  ADD CONSTRAINT `suitability_evaluations_ibfk_1` FOREIGN KEY (`trend_id`) REFERENCES `trends` (`id`),
  ADD CONSTRAINT `suitability_evaluations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `tracked_posts`
--
ALTER TABLE `tracked_posts`
  ADD CONSTRAINT `tracked_posts_ibfk_1` FOREIGN KEY (`trend_id`) REFERENCES `trends` (`id`),
  ADD CONSTRAINT `tracked_posts_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `trends`
--
ALTER TABLE `trends`
  ADD CONSTRAINT `trends_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `trend_area_links`
--
ALTER TABLE `trend_area_links`
  ADD CONSTRAINT `trend_area_links_ibfk_1` FOREIGN KEY (`trend_id`) REFERENCES `trends` (`id`),
  ADD CONSTRAINT `trend_area_links_ibfk_2` FOREIGN KEY (`area_id`) REFERENCES `trend_areas` (`id`);

--
-- Constraints for table `trend_observations`
--
ALTER TABLE `trend_observations`
  ADD CONSTRAINT `trend_observations_ibfk_1` FOREIGN KEY (`trend_id`) REFERENCES `trends` (`id`),
  ADD CONSTRAINT `trend_observations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `trend_type_links`
--
ALTER TABLE `trend_type_links`
  ADD CONSTRAINT `trend_type_links_ibfk_1` FOREIGN KEY (`trend_id`) REFERENCES `trends` (`id`),
  ADD CONSTRAINT `trend_type_links_ibfk_2` FOREIGN KEY (`type_id`) REFERENCES `trend_types` (`id`);

--
-- Constraints for table `user_trends`
--
ALTER TABLE `user_trends`
  ADD CONSTRAINT `user_trends_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_trends_ibfk_2` FOREIGN KEY (`trend_id`) REFERENCES `trends` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
