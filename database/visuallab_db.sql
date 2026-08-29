-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 13, 2026 at 12:15 PM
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
-- Database: `visuallab_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `advertisements`
--

CREATE TABLE `advertisements` (
  `id` int(10) UNSIGNED NOT NULL,
  `study_id` int(10) UNSIGNED NOT NULL,
  `design_label` enum('A','B','C','D') NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `advertisements`
--

INSERT INTO `advertisements` (`id`, `study_id`, `design_label`, `image_path`, `created_at`) VALUES
(19, 14, 'A', 'uploads/ads/study_14_A_6a009f5520cc68.11070698.png', '2026-05-10 15:08:05'),
(20, 14, 'B', 'uploads/ads/study_14_B_6a009f57922157.46284345.png', '2026-05-10 15:08:07'),
(21, 15, 'A', 'uploads/ads/study_15_A_6a031fa77f5ee1.16468296.png', '2026-05-12 12:40:07'),
(22, 15, 'B', 'uploads/ads/study_15_B_6a031faa919698.03120857.png', '2026-05-12 12:40:10'),
(23, 15, 'C', 'uploads/ads/study_15_C_6a031fadef0a62.72825099.png', '2026-05-12 12:40:13'),
(24, 15, 'D', 'uploads/ads/study_15_D_6a031fb14494d6.28347325.png', '2026-05-12 12:40:17'),
(25, 16, 'A', 'uploads/ads/study_16_A_6a033fcf08a3a3.90799341.jpg', '2026-05-12 14:57:19'),
(27, 16, 'B', 'uploads/ads/study_16_B_6a033fda0f3539.27897966.jpg', '2026-05-12 14:57:30');

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` int(10) UNSIGNED NOT NULL,
  `study_id` int(10) UNSIGNED DEFAULT NULL,
  `section` enum('perception','cognitive','emotional','behavioral','custom') NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('variant_selection','rating_scale') NOT NULL DEFAULT 'variant_selection',
  `is_required` tinyint(1) DEFAULT 1,
  `is_enabled` tinyint(1) DEFAULT 1,
  `order_index` int(10) UNSIGNED DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`id`, `study_id`, `section`, `question_text`, `question_type`, `is_required`, `is_enabled`, `order_index`, `created_at`) VALUES
(1, NULL, 'perception', 'Which advertisement is more visually attractive?', 'variant_selection', 1, 1, 1, '2026-05-09 00:40:02'),
(2, NULL, 'perception', 'Which design catches your attention more?', 'variant_selection', 1, 1, 2, '2026-05-09 00:40:02'),
(3, NULL, 'perception', 'Which advertisement has a better layout composition?', 'variant_selection', 1, 1, 3, '2026-05-09 00:40:02'),
(4, NULL, 'perception', 'Which design has better visual hierarchy?', 'variant_selection', 1, 1, 4, '2026-05-09 00:40:02'),
(5, NULL, 'perception', 'Which advertisement appears more aesthetically pleasing?', 'variant_selection', 1, 1, 5, '2026-05-09 00:40:02'),
(6, NULL, 'perception', 'Which design uses colors more effectively?', 'variant_selection', 1, 1, 6, '2026-05-09 00:40:02'),
(7, NULL, 'perception', 'Which advertisement has more readable typography?', 'variant_selection', 1, 1, 7, '2026-05-09 00:40:02'),
(8, NULL, 'perception', 'Which design looks more modern and appealing?', 'variant_selection', 1, 1, 8, '2026-05-09 00:40:02'),
(9, NULL, 'perception', 'Which advertisement presents the product/service more effectively?', 'variant_selection', 1, 1, 9, '2026-05-09 00:40:02'),
(10, NULL, 'perception', 'Which advertisement leaves a stronger first impression?', 'variant_selection', 1, 1, 10, '2026-05-09 00:40:02'),
(11, NULL, 'cognitive', 'Which advertisement communicates the message more clearly?', 'variant_selection', 1, 1, 1, '2026-05-09 00:40:02'),
(12, NULL, 'cognitive', 'Which design is easier to understand?', 'variant_selection', 1, 1, 2, '2026-05-09 00:40:02'),
(13, NULL, 'cognitive', 'Which advertisement looks more professional?', 'variant_selection', 1, 1, 3, '2026-05-09 00:40:02'),
(14, NULL, 'cognitive', 'Which design feels more trustworthy?', 'variant_selection', 1, 1, 4, '2026-05-09 00:40:02'),
(15, NULL, 'cognitive', 'Which advertisement gives clearer product information?', 'variant_selection', 1, 1, 5, '2026-05-09 00:40:02'),
(16, NULL, 'cognitive', 'Which design appears more organized?', 'variant_selection', 1, 1, 6, '2026-05-09 00:40:02'),
(17, NULL, 'cognitive', 'Which advertisement makes the product/service easier to remember?', 'variant_selection', 1, 1, 7, '2026-05-09 00:40:02'),
(18, NULL, 'cognitive', 'Which design better represents the brand?', 'variant_selection', 1, 1, 8, '2026-05-09 00:40:02'),
(19, NULL, 'cognitive', 'Which advertisement appears more credible?', 'variant_selection', 1, 1, 9, '2026-05-09 00:40:02'),
(20, NULL, 'cognitive', 'Which advertisement helps you understand the purpose better?', 'variant_selection', 1, 1, 10, '2026-05-09 00:40:02'),
(21, NULL, 'emotional', 'Which advertisement feels more emotionally appealing?', 'variant_selection', 1, 1, 1, '2026-05-09 00:40:02'),
(22, NULL, 'emotional', 'Which design creates more interest?', 'variant_selection', 1, 1, 2, '2026-05-09 00:40:02'),
(23, NULL, 'emotional', 'Which advertisement feels more enjoyable to view?', 'variant_selection', 1, 1, 3, '2026-05-09 00:40:02'),
(24, NULL, 'emotional', 'Which design gives a stronger emotional impact?', 'variant_selection', 1, 1, 4, '2026-05-09 00:40:02'),
(25, NULL, 'emotional', 'Which advertisement feels more relatable?', 'variant_selection', 1, 1, 5, '2026-05-09 00:40:02'),
(26, NULL, 'emotional', 'Which design creates a more positive impression?', 'variant_selection', 1, 1, 6, '2026-05-09 00:40:02'),
(27, NULL, 'emotional', 'Which advertisement feels more engaging?', 'variant_selection', 1, 1, 7, '2026-05-09 00:40:02'),
(28, NULL, 'emotional', 'Which design do you emotionally connect with more?', 'variant_selection', 1, 1, 8, '2026-05-09 00:40:02'),
(29, NULL, 'emotional', 'Which advertisement feels more creative?', 'variant_selection', 1, 1, 9, '2026-05-09 00:40:02'),
(30, NULL, 'emotional', 'Which design gives a stronger overall emotional appeal?', 'variant_selection', 1, 1, 10, '2026-05-09 00:40:02'),
(31, NULL, 'behavioral', 'Which advertisement would make you more likely to click?', 'variant_selection', 1, 1, 1, '2026-05-09 00:40:02'),
(32, NULL, 'behavioral', 'Which design would encourage you to purchase?', 'variant_selection', 1, 1, 2, '2026-05-09 00:40:02'),
(33, NULL, 'behavioral', 'Which advertisement would make you engage with the brand?', 'variant_selection', 1, 1, 3, '2026-05-09 00:40:02'),
(34, NULL, 'behavioral', 'Which design feels more persuasive?', 'variant_selection', 1, 1, 4, '2026-05-09 00:40:02'),
(35, NULL, 'behavioral', 'Which advertisement would make you want to learn more?', 'variant_selection', 1, 1, 5, '2026-05-09 00:40:02'),
(36, NULL, 'behavioral', 'Which design would make you share the advertisement?', 'variant_selection', 1, 1, 6, '2026-05-09 00:40:02'),
(37, NULL, 'behavioral', 'Which advertisement increases your interest in the product/service?', 'variant_selection', 1, 1, 7, '2026-05-09 00:40:02'),
(38, NULL, 'behavioral', 'Which design would influence your buying decision more?', 'variant_selection', 1, 1, 8, '2026-05-09 00:40:02'),
(39, NULL, 'behavioral', 'Which advertisement would make you consider trying the product/service?', 'variant_selection', 1, 1, 9, '2026-05-09 00:40:02'),
(40, NULL, 'behavioral', 'Which design would most likely affect your purchasing intention?', 'variant_selection', 1, 1, 10, '2026-05-09 00:40:02'),
(726, 14, 'perception', 'Which advertisement is more visually attractive?', 'variant_selection', 0, 0, 0, '2026-05-10 15:08:39'),
(727, 14, 'perception', 'Which design catches your attention more?', 'variant_selection', 0, 0, 1, '2026-05-10 15:08:39'),
(728, 14, 'perception', 'Which advertisement has a better layout composition?', 'variant_selection', 0, 0, 2, '2026-05-10 15:08:39'),
(729, 14, 'perception', 'Which design has better visual hierarchy?', 'variant_selection', 0, 0, 3, '2026-05-10 15:08:39'),
(730, 14, 'perception', 'Which advertisement appears more aesthetically pleasing?', 'variant_selection', 0, 0, 4, '2026-05-10 15:08:39'),
(731, 14, 'perception', 'Which design uses colors more effectively?', 'variant_selection', 0, 0, 5, '2026-05-10 15:08:39'),
(732, 14, 'perception', 'Which advertisement has more readable typography?', 'variant_selection', 0, 0, 6, '2026-05-10 15:08:39'),
(733, 14, 'perception', 'Which design looks more modern and appealing?', 'variant_selection', 0, 0, 7, '2026-05-10 15:08:39'),
(734, 14, 'perception', 'Which advertisement presents the product/service more effectively?', 'variant_selection', 0, 0, 8, '2026-05-10 15:08:39'),
(735, 14, 'perception', 'Which advertisement leaves a stronger first impression?', 'variant_selection', 1, 1, 9, '2026-05-10 15:08:39'),
(736, 14, 'cognitive', 'Which advertisement communicates the message more clearly?', 'variant_selection', 0, 0, 0, '2026-05-10 15:08:39'),
(737, 14, 'cognitive', 'Which design is easier to understand?', 'variant_selection', 0, 0, 1, '2026-05-10 15:08:39'),
(738, 14, 'cognitive', 'Which advertisement looks more professional?', 'variant_selection', 0, 0, 2, '2026-05-10 15:08:39'),
(739, 14, 'cognitive', 'Which design feels more trustworthy?', 'variant_selection', 0, 0, 3, '2026-05-10 15:08:39'),
(740, 14, 'cognitive', 'Which advertisement gives clearer product information?', 'variant_selection', 0, 0, 4, '2026-05-10 15:08:39'),
(741, 14, 'cognitive', 'Which design appears more organized?', 'variant_selection', 0, 0, 5, '2026-05-10 15:08:39'),
(742, 14, 'cognitive', 'Which advertisement makes the product/service easier to remember?', 'variant_selection', 0, 0, 6, '2026-05-10 15:08:39'),
(743, 14, 'cognitive', 'Which design better represents the brand?', 'variant_selection', 0, 0, 7, '2026-05-10 15:08:39'),
(744, 14, 'cognitive', 'Which advertisement appears more credible?', 'variant_selection', 0, 0, 8, '2026-05-10 15:08:39'),
(745, 14, 'cognitive', 'Which advertisement helps you understand the purpose better?', 'variant_selection', 1, 1, 9, '2026-05-10 15:08:39'),
(746, 14, 'emotional', 'Which advertisement feels more emotionally appealing?', 'variant_selection', 0, 0, 0, '2026-05-10 15:08:39'),
(747, 14, 'emotional', 'Which design creates more interest?', 'variant_selection', 0, 0, 1, '2026-05-10 15:08:39'),
(748, 14, 'emotional', 'Which advertisement feels more enjoyable to view?', 'variant_selection', 0, 0, 2, '2026-05-10 15:08:39'),
(749, 14, 'emotional', 'Which design gives a stronger emotional impact?', 'variant_selection', 0, 0, 3, '2026-05-10 15:08:39'),
(750, 14, 'emotional', 'Which advertisement feels more relatable?', 'variant_selection', 0, 0, 4, '2026-05-10 15:08:39'),
(751, 14, 'emotional', 'Which design creates a more positive impression?', 'variant_selection', 0, 0, 5, '2026-05-10 15:08:39'),
(752, 14, 'emotional', 'Which advertisement feels more engaging?', 'variant_selection', 0, 0, 6, '2026-05-10 15:08:39'),
(753, 14, 'emotional', 'Which design do you emotionally connect with more?', 'variant_selection', 0, 0, 7, '2026-05-10 15:08:39'),
(754, 14, 'emotional', 'Which advertisement feels more creative?', 'variant_selection', 0, 0, 8, '2026-05-10 15:08:39'),
(755, 14, 'emotional', 'Which design gives a stronger overall emotional appeal?', 'variant_selection', 1, 1, 9, '2026-05-10 15:08:39'),
(756, 14, 'behavioral', 'Which advertisement would make you more likely to click?', 'variant_selection', 1, 1, 0, '2026-05-10 15:08:39'),
(757, 14, 'behavioral', 'Which design would encourage you to purchase?', 'variant_selection', 0, 0, 1, '2026-05-10 15:08:39'),
(758, 14, 'behavioral', 'Which advertisement would make you engage with the brand?', 'variant_selection', 0, 0, 2, '2026-05-10 15:08:39'),
(759, 14, 'behavioral', 'Which design feels more persuasive?', 'variant_selection', 0, 0, 3, '2026-05-10 15:08:39'),
(760, 14, 'behavioral', 'Which advertisement would make you want to learn more?', 'variant_selection', 0, 0, 4, '2026-05-10 15:08:39'),
(761, 14, 'behavioral', 'Which design would make you share the advertisement?', 'variant_selection', 1, 1, 5, '2026-05-10 15:08:39'),
(762, 14, 'behavioral', 'Which advertisement increases your interest in the product/service?', 'variant_selection', 1, 1, 6, '2026-05-10 15:08:39'),
(763, 14, 'behavioral', 'Which design would influence your buying decision more?', 'variant_selection', 1, 1, 7, '2026-05-10 15:08:39'),
(764, 14, 'behavioral', 'Which advertisement would make you consider trying the product/service?', 'variant_selection', 1, 1, 8, '2026-05-10 15:08:39'),
(765, 14, 'behavioral', 'Which design would most likely affect your purchasing intention?', 'variant_selection', 1, 1, 9, '2026-05-10 15:08:39'),
(806, 15, 'perception', 'Which advertisement is more visually attractive?', 'variant_selection', 0, 0, 0, '2026-05-12 12:47:10'),
(807, 15, 'perception', 'Which design catches your attention more?', 'variant_selection', 0, 0, 1, '2026-05-12 12:47:10'),
(808, 15, 'perception', 'Which advertisement has a better layout composition?', 'variant_selection', 0, 0, 2, '2026-05-12 12:47:10'),
(809, 15, 'perception', 'Which design has better visual hierarchy?', 'variant_selection', 0, 0, 3, '2026-05-12 12:47:10'),
(810, 15, 'perception', 'Which advertisement appears more aesthetically pleasing?', 'variant_selection', 0, 0, 4, '2026-05-12 12:47:10'),
(811, 15, 'perception', 'Which design uses colors more effectively?', 'variant_selection', 1, 1, 5, '2026-05-12 12:47:10'),
(812, 15, 'perception', 'Which advertisement has more readable typography?', 'variant_selection', 0, 0, 6, '2026-05-12 12:47:10'),
(813, 15, 'perception', 'Which design looks more modern and appealing?', 'variant_selection', 0, 0, 7, '2026-05-12 12:47:10'),
(814, 15, 'perception', 'Which advertisement presents the product/service more effectively?', 'variant_selection', 0, 0, 8, '2026-05-12 12:47:10'),
(815, 15, 'perception', 'Which advertisement leaves a stronger first impression?', 'variant_selection', 0, 0, 9, '2026-05-12 12:47:10'),
(816, 15, 'cognitive', 'Which advertisement communicates the message more clearly?', 'variant_selection', 0, 0, 0, '2026-05-12 12:47:10'),
(817, 15, 'cognitive', 'Which design is easier to understand?', 'variant_selection', 0, 0, 1, '2026-05-12 12:47:10'),
(818, 15, 'cognitive', 'Which advertisement looks more professional?', 'variant_selection', 0, 0, 2, '2026-05-12 12:47:10'),
(819, 15, 'cognitive', 'Which design feels more trustworthy?', 'variant_selection', 0, 0, 3, '2026-05-12 12:47:10'),
(820, 15, 'cognitive', 'Which advertisement gives clearer product information?', 'variant_selection', 0, 0, 4, '2026-05-12 12:47:10'),
(821, 15, 'cognitive', 'Which design appears more organized?', 'variant_selection', 0, 0, 5, '2026-05-12 12:47:10'),
(822, 15, 'cognitive', 'Which advertisement makes the product/service easier to remember?', 'variant_selection', 0, 0, 6, '2026-05-12 12:47:10'),
(823, 15, 'cognitive', 'Which design better represents the brand?', 'variant_selection', 0, 0, 7, '2026-05-12 12:47:10'),
(824, 15, 'cognitive', 'Which advertisement appears more credible?', 'variant_selection', 0, 0, 8, '2026-05-12 12:47:10'),
(825, 15, 'cognitive', 'Which advertisement helps you understand the purpose better?', 'variant_selection', 1, 1, 9, '2026-05-12 12:47:10'),
(826, 15, 'emotional', 'Which advertisement feels more emotionally appealing?', 'variant_selection', 0, 0, 0, '2026-05-12 12:47:10'),
(827, 15, 'emotional', 'Which design creates more interest?', 'variant_selection', 0, 0, 1, '2026-05-12 12:47:10'),
(828, 15, 'emotional', 'Which advertisement feels more enjoyable to view?', 'variant_selection', 0, 0, 2, '2026-05-12 12:47:10'),
(829, 15, 'emotional', 'Which design gives a stronger emotional impact?', 'variant_selection', 0, 0, 3, '2026-05-12 12:47:10'),
(830, 15, 'emotional', 'Which advertisement feels more relatable?', 'variant_selection', 0, 0, 4, '2026-05-12 12:47:10'),
(831, 15, 'emotional', 'Which design creates a more positive impression?', 'variant_selection', 0, 0, 5, '2026-05-12 12:47:10'),
(832, 15, 'emotional', 'Which advertisement feels more engaging?', 'variant_selection', 0, 0, 6, '2026-05-12 12:47:10'),
(833, 15, 'emotional', 'Which design do you emotionally connect with more?', 'variant_selection', 0, 0, 7, '2026-05-12 12:47:10'),
(834, 15, 'emotional', 'Which advertisement feels more creative?', 'variant_selection', 0, 0, 8, '2026-05-12 12:47:10'),
(835, 15, 'emotional', 'Which design gives a stronger overall emotional appeal?', 'variant_selection', 1, 1, 9, '2026-05-12 12:47:10'),
(836, 15, 'behavioral', 'Which advertisement would make you more likely to click?', 'variant_selection', 0, 0, 0, '2026-05-12 12:47:10'),
(837, 15, 'behavioral', 'Which design would encourage you to purchase?', 'variant_selection', 0, 0, 1, '2026-05-12 12:47:10'),
(838, 15, 'behavioral', 'Which advertisement would make you engage with the brand?', 'variant_selection', 0, 0, 2, '2026-05-12 12:47:10'),
(839, 15, 'behavioral', 'Which design feels more persuasive?', 'variant_selection', 0, 0, 3, '2026-05-12 12:47:10'),
(840, 15, 'behavioral', 'Which advertisement would make you want to learn more?', 'variant_selection', 0, 0, 4, '2026-05-12 12:47:10'),
(841, 15, 'behavioral', 'Which design would make you share the advertisement?', 'variant_selection', 0, 0, 5, '2026-05-12 12:47:10'),
(842, 15, 'behavioral', 'Which advertisement increases your interest in the product/service?', 'variant_selection', 0, 0, 6, '2026-05-12 12:47:10'),
(843, 15, 'behavioral', 'Which design would influence your buying decision more?', 'variant_selection', 0, 0, 7, '2026-05-12 12:47:10'),
(844, 15, 'behavioral', 'Which advertisement would make you consider trying the product/service?', 'variant_selection', 0, 0, 8, '2026-05-12 12:47:10'),
(845, 15, 'behavioral', 'Which design would most likely affect your purchasing intention?', 'variant_selection', 1, 1, 9, '2026-05-12 12:47:10'),
(886, 16, 'perception', 'Alin sa mga advertisement ang mas kaakit-akit sa mata?', 'variant_selection', 0, 0, 0, '2026-05-13 10:12:52'),
(887, 16, 'perception', 'Alin sa mga disenyo ang mas nakakaakit ng iyong pansin?', 'variant_selection', 0, 0, 1, '2026-05-13 10:12:52'),
(888, 16, 'perception', 'Alin sa mga advertisement ang may mas magandang layout composition?', 'variant_selection', 0, 0, 2, '2026-05-13 10:12:52'),
(889, 16, 'perception', 'Alin sa mga disenyo ang may mas malinaw na visual hierarchy?', 'variant_selection', 0, 0, 3, '2026-05-13 10:12:52'),
(890, 16, 'perception', 'Alin sa mga advertisement ang mas maganda sa paningin?', 'variant_selection', 1, 1, 4, '2026-05-13 10:12:52'),
(891, 16, 'perception', 'Alin sa mga disenyo ang mas epektibong gumagamit ng mga kulay?', 'variant_selection', 0, 0, 5, '2026-05-13 10:12:52'),
(892, 16, 'perception', 'Alin sa mga advertisement ang may mas madaling basahing typography?', 'variant_selection', 0, 0, 6, '2026-05-13 10:12:52'),
(893, 16, 'perception', 'Alin sa mga disenyo ang mas moderno at kaakit-akit?', 'variant_selection', 0, 0, 7, '2026-05-13 10:12:52'),
(894, 16, 'perception', 'Alin sa mga advertisement ang mas epektibong nagpapakita ng produkto/serbisyo?', 'variant_selection', 0, 0, 8, '2026-05-13 10:12:52'),
(895, 16, 'perception', 'Alin sa mga advertisement ang nag-iiwan ng mas malakas na unang impresyon?', 'variant_selection', 0, 0, 9, '2026-05-13 10:12:52'),
(896, 16, 'cognitive', 'Alin sa mga advertisement ang mas malinaw na nagpaparating ng mensahe?', 'variant_selection', 0, 0, 0, '2026-05-13 10:12:52'),
(897, 16, 'cognitive', 'Alin sa mga disenyo ang mas madaling maunawaan?', 'variant_selection', 0, 0, 1, '2026-05-13 10:12:52'),
(898, 16, 'cognitive', 'Alin sa mga advertisement ang mas mukhang propesyonal?', 'variant_selection', 0, 0, 2, '2026-05-13 10:12:52'),
(899, 16, 'cognitive', 'Alin sa mga disenyo ang mas kapani-paniwala?', 'variant_selection', 0, 0, 3, '2026-05-13 10:12:52'),
(900, 16, 'cognitive', 'Alin sa mga advertisement ang nagbibigay ng mas malinaw na impormasyon tungkol sa produkto?', 'variant_selection', 0, 0, 4, '2026-05-13 10:12:52'),
(901, 16, 'cognitive', 'Alin sa mga disenyo ang mas organisado ang hitsura?', 'variant_selection', 0, 0, 5, '2026-05-13 10:12:52'),
(902, 16, 'cognitive', 'Alin sa mga advertisement ang mas nagpapaalala ng produkto/serbisyo?', 'variant_selection', 0, 0, 6, '2026-05-13 10:12:52'),
(903, 16, 'cognitive', 'Alin sa mga disenyo ang mas kumakatawan sa brand?', 'variant_selection', 0, 0, 7, '2026-05-13 10:12:52'),
(904, 16, 'cognitive', 'Alin sa mga advertisement ang mas kapani-paniwala?', 'variant_selection', 0, 0, 8, '2026-05-13 10:12:52'),
(905, 16, 'cognitive', 'Alin sa mga advertisement ang mas nakatutulong sa pag-unawa ng layunin nito?', 'variant_selection', 0, 0, 9, '2026-05-13 10:12:52'),
(906, 16, 'emotional', 'Alin sa mga advertisement ang mas nakaka-apekto sa damdamin?', 'variant_selection', 0, 0, 0, '2026-05-13 10:12:52'),
(907, 16, 'emotional', 'Alin sa mga disenyo ang mas nakakagawa ng interes?', 'variant_selection', 0, 0, 1, '2026-05-13 10:12:52'),
(908, 16, 'emotional', 'Alin sa mga advertisement ang mas masaya at kasiya-siyang panoorin?', 'variant_selection', 0, 0, 2, '2026-05-13 10:12:52'),
(909, 16, 'emotional', 'Alin sa mga disenyo ang may mas malakas na emosyonal na epekto?', 'variant_selection', 0, 0, 3, '2026-05-13 10:12:52'),
(910, 16, 'emotional', 'Alin sa mga advertisement ang mas nakaka-relate?', 'variant_selection', 0, 0, 4, '2026-05-13 10:12:52'),
(911, 16, 'emotional', 'Alin sa mga disenyo ang nagbibigay ng mas positibong impresyon?', 'variant_selection', 0, 0, 5, '2026-05-13 10:12:52'),
(912, 16, 'emotional', 'Alin sa mga advertisement ang mas nakaka-engganyo?', 'variant_selection', 0, 0, 6, '2026-05-13 10:12:52'),
(913, 16, 'emotional', 'Alin sa mga disenyo ang mas nararamdamang koneksyon mo emosyonal?', 'variant_selection', 0, 0, 7, '2026-05-13 10:12:52'),
(914, 16, 'emotional', 'Alin sa mga advertisement ang mas malikhain?', 'variant_selection', 0, 0, 8, '2026-05-13 10:12:52'),
(915, 16, 'emotional', 'Alin sa mga disenyo ang may mas malakas na pangkalahatang emosyonal na apela?', 'variant_selection', 1, 1, 9, '2026-05-13 10:12:52'),
(916, 16, 'behavioral', 'Alin sa mga advertisement ang mas malamang na iki-click mo?', 'variant_selection', 0, 0, 0, '2026-05-13 10:12:52'),
(917, 16, 'behavioral', 'Alin sa mga disenyo ang mas malamang na mag-udyok sa iyo na bumili?', 'variant_selection', 0, 0, 1, '2026-05-13 10:12:52'),
(918, 16, 'behavioral', 'Alin sa mga advertisement ang mas malamang na makipag-ugnayan ka sa brand?', 'variant_selection', 0, 0, 2, '2026-05-13 10:12:52'),
(919, 16, 'behavioral', 'Alin sa mga disenyo ang mas nakaka-impluwensya?', 'variant_selection', 0, 0, 3, '2026-05-13 10:12:52'),
(920, 16, 'behavioral', 'Alin sa mga advertisement ang mas nagpapahiwatig sa iyo na alamin ang higit pa?', 'variant_selection', 0, 0, 4, '2026-05-13 10:12:52'),
(921, 16, 'behavioral', 'Alin sa mga disenyo ang mas malamang na ibahagi mo?', 'variant_selection', 0, 0, 5, '2026-05-13 10:12:52'),
(922, 16, 'behavioral', 'Alin sa mga advertisement ang mas nagpapataas ng iyong interes sa produkto/serbisyo?', 'variant_selection', 0, 0, 6, '2026-05-13 10:12:52'),
(923, 16, 'behavioral', 'Alin sa mga disenyo ang mas nakaka-impluwensya sa iyong desisyon sa pagbili?', 'variant_selection', 0, 0, 7, '2026-05-13 10:12:52'),
(924, 16, 'behavioral', 'Alin sa mga advertisement ang mas malamang na subukan mo ang produkto/serbisyo?', 'variant_selection', 0, 0, 8, '2026-05-13 10:12:52'),
(925, 16, 'behavioral', 'Alin sa mga disenyo ang pinaka-malamang na makakaapekto sa iyong intensyon sa pagbili?', 'variant_selection', 1, 1, 9, '2026-05-13 10:12:52'),
(926, 16, 'perception', 'Awdawd', 'variant_selection', 1, 1, 100, '2026-05-13 10:12:52'),
(927, 16, 'cognitive', 'awdwaD', 'variant_selection', 1, 1, 101, '2026-05-13 10:12:52');

-- --------------------------------------------------------

--
-- Table structure for table `respondents`
--

CREATE TABLE `respondents` (
  `id` int(10) UNSIGNED NOT NULL,
  `study_id` int(10) UNSIGNED NOT NULL,
  `session_token` varchar(64) NOT NULL,
  `randomized_order` varchar(10) DEFAULT NULL,
  `is_submitted` tinyint(1) DEFAULT 0,
  `submitted_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `age` tinyint(3) UNSIGNED DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `monthly_income` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `respondents`
--

INSERT INTO `respondents` (`id`, `study_id`, `session_token`, `randomized_order`, `is_submitted`, `submitted_at`, `created_at`, `age`, `gender`, `monthly_income`) VALUES
(23, 14, '08e3e4b1cd8398e096a2f0d0cbf720b0', 'B,A', 1, '2026-05-10 23:44:33', '2026-05-10 15:44:12', 22, 'Male', '₱5,000 and below'),
(24, 14, 'cfdff645903e26ebb7b036cf84350942', 'A,B', 0, NULL, '2026-05-11 00:36:36', 22, 'Male', '₱5,000 and below'),
(25, 15, '65ca64e1fed87781ec4c445a384ce0b8', 'C,A,B,D', 1, '2026-05-12 20:43:37', '2026-05-12 12:42:49', 22, 'Male', '₱5,000 and below'),
(26, 15, '73584bd9270764944ebe188ea0aae0df', 'D,A,C,B', 0, NULL, '2026-05-12 12:46:45', NULL, NULL, NULL),
(27, 15, 'ec0c27600e72ea67ed6394053932a1f0', 'A,D,C,B', 1, '2026-05-12 20:47:37', '2026-05-12 12:47:20', 22, 'Male', '₱5,000 and below'),
(28, 16, '5e26ffb280825b60726deb21659becdb', 'A,B', 0, NULL, '2026-05-12 14:57:48', 40, 'Male', '₱5,001 – ₱10,000'),
(29, 16, '88d7aae36bc4947fe5b1113371cddcb7', 'A,B', 0, NULL, '2026-05-13 10:11:45', 60, 'Male', '₱5,001 – ₱10,000'),
(30, 16, '93c8ed3f92919639bf9a579785b792f6', 'A,B', 1, '2026-05-13 18:13:18', '2026-05-13 10:13:03', 22, 'Male', '₱5,000 and below');

-- --------------------------------------------------------

--
-- Table structure for table `responses`
--

CREATE TABLE `responses` (
  `id` int(10) UNSIGNED NOT NULL,
  `respondent_id` int(10) UNSIGNED NOT NULL,
  `question_id` int(10) UNSIGNED NOT NULL,
  `answer` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `responses`
--

INSERT INTO `responses` (`id`, `respondent_id`, `question_id`, `answer`, `created_at`) VALUES
(116, 23, 735, 'B', '2026-05-10 15:44:22'),
(117, 23, 745, 'B', '2026-05-10 15:44:24'),
(118, 23, 755, 'A', '2026-05-10 15:44:26'),
(119, 23, 756, 'B', '2026-05-10 15:44:27'),
(120, 23, 761, 'A', '2026-05-10 15:44:29'),
(121, 23, 762, 'B', '2026-05-10 15:44:30'),
(122, 23, 763, 'A', '2026-05-10 15:44:31'),
(123, 23, 764, 'B', '2026-05-10 15:44:32'),
(124, 23, 765, 'A', '2026-05-10 15:44:33'),
(146, 27, 811, 'A', '2026-05-12 12:47:32'),
(147, 27, 825, 'D', '2026-05-12 12:47:34'),
(148, 27, 835, 'A', '2026-05-12 12:47:36'),
(149, 27, 845, 'B', '2026-05-12 12:47:37'),
(155, 30, 890, 'A', '2026-05-13 10:13:11'),
(156, 30, 926, 'B', '2026-05-13 10:13:13'),
(157, 30, 927, 'A', '2026-05-13 10:13:14'),
(158, 30, 915, 'B', '2026-05-13 10:13:16'),
(159, 30, 925, 'A', '2026-05-13 10:13:18');

-- --------------------------------------------------------

--
-- Table structure for table `studies`
--

CREATE TABLE `studies` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `target_audience` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `experiment_goal` varchar(100) DEFAULT NULL,
  `response_target` int(10) UNSIGNED DEFAULT 300,
  `survey_duration` int(10) UNSIGNED DEFAULT 7,
  `language` varchar(50) DEFAULT 'English',
  `status` enum('draft','published','closed','archived') DEFAULT 'draft',
  `public_token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `studies`
--

INSERT INTO `studies` (`id`, `user_id`, `title`, `description`, `target_audience`, `category`, `experiment_goal`, `response_target`, `survey_duration`, `language`, `status`, `public_token`, `created_at`) VALUES
(14, 1, 'awd', 'awd', '[\"Gen Z\"]', 'Marketing', 'Engagement', 300, 7, 'English', 'published', 'a5068c169d78ec440edce133a37b416a', '2026-05-10 15:07:58'),
(15, 1, 'awdawdwa', 'awdawdwad', '[\"Gen Z\",\"Gen Y\",\"Millennials\"]', 'Content', 'Sales', 300, 7, 'English', 'published', '6bfee355dee75759dce48a629226b20f', '2026-05-12 12:40:01'),
(16, 1, 'awd', 'awdawd', '[\"Gen Z\",\"Gen Y\"]', 'Marketing', 'Engagement', 300, 7, 'Filipino', 'published', '63c75925aea9461543a1776aa76d2006', '2026-05-12 14:57:16');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `fullname` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `profile_picture`, `created_at`) VALUES
(1, 'testingname', 'testingname@gmail.com', '$2y$10$3MxF7wEhowNGd9.IcB.5ouicAIfqVyIgLxaa8qg8eUXSwSgpwUuAa', 'uploads/profile/user_1_1778384015.png', '2026-05-09 00:54:17');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advertisements`
--
ALTER TABLE `advertisements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `study_id` (`study_id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `study_id` (`study_id`);

--
-- Indexes for table `respondents`
--
ALTER TABLE `respondents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_token` (`session_token`),
  ADD KEY `study_id` (`study_id`);

--
-- Indexes for table `responses`
--
ALTER TABLE `responses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `respondent_id` (`respondent_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `studies`
--
ALTER TABLE `studies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `public_token` (`public_token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advertisements`
--
ALTER TABLE `advertisements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=928;

--
-- AUTO_INCREMENT for table `respondents`
--
ALTER TABLE `respondents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `responses`
--
ALTER TABLE `responses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=160;

--
-- AUTO_INCREMENT for table `studies`
--
ALTER TABLE `studies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `advertisements`
--
ALTER TABLE `advertisements`
  ADD CONSTRAINT `advertisements_ibfk_1` FOREIGN KEY (`study_id`) REFERENCES `studies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`study_id`) REFERENCES `studies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `respondents`
--
ALTER TABLE `respondents`
  ADD CONSTRAINT `respondents_ibfk_1` FOREIGN KEY (`study_id`) REFERENCES `studies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `responses`
--
ALTER TABLE `responses`
  ADD CONSTRAINT `responses_ibfk_1` FOREIGN KEY (`respondent_id`) REFERENCES `respondents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `responses_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `studies`
--
ALTER TABLE `studies`
  ADD CONSTRAINT `studies_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
