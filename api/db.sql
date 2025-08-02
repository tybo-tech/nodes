-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: mysql
-- Generation Time: Aug 02, 2025 at 08:26 AM
-- Server version: 8.0.43
-- PHP Version: 8.2.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `docker`
--

-- --------------------------------------------------------

--
-- Table structure for table `meta_values`
--

CREATE TABLE `meta_values` (
  `id` int NOT NULL,
  `node_id` int NOT NULL,
  `collection_id` int DEFAULT NULL,
  `key` varchar(255) DEFAULT NULL,
  `value` text,
  `path` varchar(255) DEFAULT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `nodes`
--

CREATE TABLE `nodes` (
  `id` int NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `data` json DEFAULT NULL,
  `parent_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `nodes`
--

INSERT INTO `nodes` (`id`, `type`, `data`, `parent_id`, `created_at`, `updated_at`) VALUES
(4, 'collection', '{\"name\": \"Companies\", \"type\": \"collection\", \"fields\": [{\"key\": \"name_mdoqqw2v_6ku48m\", \"type\": \"text\", \"label\": \"Name\", \"source\": \"static\", \"options\": [], \"multiple\": false, \"required\": false, \"labelField\": \"name\", \"valueField\": \"id\", \"placeholder\": \"\", \"defaultValue\": \"\"}, {\"key\": \"director_mdp96kt7_o0ykt1\", \"type\": \"select\", \"label\": \"Director\", \"source\": \"collection\", \"options\": [], \"multiple\": false, \"required\": true, \"labelField\": \"e_mdp92oob_abrt2q\", \"valueField\": \"id\", \"placeholder\": \"\", \"defaultValue\": \"\", \"sourceCollectionId\": \"6\"}, {\"key\": \"director_mdp9luhb_70x6c5\", \"type\": \"select\", \"label\": \"Directors\", \"source\": \"collection\", \"options\": [], \"multiple\": true, \"required\": false, \"labelField\": \"e_mdp92oob_abrt2q\", \"valueField\": \"id\", \"placeholder\": \"\", \"defaultValue\": \"\", \"sourceCollectionId\": \"6\"}], \"groups\": [], \"targetType\": \"custom\"}', NULL, '2025-07-29 15:44:14', '2025-07-30 01:06:29'),
(5, '4', '{\"name_mdoqqw2v_6ku48m\": \"Kiti\", \"director_mdp96kt7_o0ykt1\": \"7\", \"director_mdp9luhb_70x6c5\": [8]}', NULL, '2025-07-29 16:18:27', '2025-07-30 01:08:48'),
(6, 'collection', '{\"name\": \"User\", \"type\": \"collection\", \"fields\": [{\"key\": \"e_mdp92vqw_epxejk\", \"type\": \"text\", \"label\": \"Email\", \"source\": \"static\", \"groupId\": \"p_mdp9fm22_yzdue2\", \"options\": [], \"multiple\": false, \"required\": false, \"labelField\": \"name\", \"valueField\": \"id\", \"placeholder\": \"\", \"defaultValue\": \"\"}, {\"key\": \"e_mdp92oob_abrt2q\", \"type\": \"text\", \"label\": \"Name\", \"source\": \"static\", \"groupId\": \"p_mdp9fm22_yzdue2\", \"options\": [], \"multiple\": false, \"required\": true, \"labelField\": \"name\", \"valueField\": \"id\", \"placeholder\": \"\", \"defaultValue\": \"\"}, {\"key\": \"g_mdp93419_6q9yd8\", \"type\": \"select\", \"label\": \"Gender\", \"source\": \"static\", \"groupId\": \"p_mdp9fm22_yzdue2\", \"options\": [\"Male\", \"Female\"], \"multiple\": false, \"required\": true, \"labelField\": \"name\", \"valueField\": \"id\", \"placeholder\": \"\", \"defaultValue\": \"\"}], \"groups\": [{\"id\": \"p_mdp9fm22_yzdue2\", \"name\": \"Personal Details\", \"order\": 0, \"description\": \"\"}], \"targetType\": \"custom\"}', NULL, '2025-07-30 00:52:32', '2025-07-30 01:02:11'),
(7, '6', '{\"e_mdp92oob_abrt2q\": \"Ndumiso\", \"e_mdp92vqw_epxejk\": \"ndu@mail.com\", \"g_mdp93419_6q9yd8\": \"Male\", \"p_mdp92z9t_ejvg7s\": \"0842529472\"}', NULL, '2025-07-30 00:53:13', '2025-07-30 00:53:13'),
(8, '6', '{\"e_mdp92oob_abrt2q\": \"John Doe\", \"e_mdp92vqw_epxejk\": \"accountstt@tybo.co.za\", \"g_mdp93419_6q9yd8\": \"Male\"}', NULL, '2025-07-30 01:05:54', '2025-07-30 01:06:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `meta_values`
--
ALTER TABLE `meta_values`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `nodes`
--
ALTER TABLE `nodes`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- Indexes for table `meta_values`
--
ALTER TABLE `meta_values`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_node_id` (`node_id`),
  ADD KEY `idx_collection_id` (`collection_id`),
  ADD KEY `idx_key` (`key`),
  ADD KEY `idx_entity_type` (`entity_type`),
  ADD KEY `idx_key_value` (`key`, `value`(255)),
  ADD KEY `idx_node_key` (`node_id`, `key`);

--
-- AUTO_INCREMENT for table `meta_values`
--
ALTER TABLE `meta_values`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `nodes`
--
ALTER TABLE `nodes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
