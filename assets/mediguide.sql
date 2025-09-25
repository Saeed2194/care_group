-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 25, 2025 at 11:30 AM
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
-- Database: `mediguide`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `scheduled_at` datetime NOT NULL,
  `status` enum('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `doctor_id`, `patient_id`, `scheduled_at`, `status`, `notes`) VALUES
(1, 1, 1, '2025-09-23 18:55:00', 'completed', ''),
(2, 1, 1, '2025-09-23 19:25:00', 'completed', ''),
(3, 1, 1, '2025-09-27 21:30:00', 'pending', 'Due to throat Infection');

-- --------------------------------------------------------

--
-- Table structure for table `cities`
--

CREATE TABLE `cities` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cities`
--

INSERT INTO `cities` (`id`, `name`) VALUES
(2, 'HYD'),
(1, 'KHI'),
(3, 'PUNJAB');

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `city_id` int(10) UNSIGNED DEFAULT NULL,
  `specialty` varchar(200) DEFAULT NULL,
  `bio` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`id`, `user_id`, `name`, `city_id`, `specialty`, `bio`) VALUES
(1, 3, 'John', 2, 'ENT', 'i have working since 10 years'),
(2, 5, 'Steve', 1, 'Orthopedic', 'Working last 10 years'),
(3, 7, 'William', 3, 'Cardio', 'Woking Experience 05 Years');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_availability`
--

CREATE TABLE `doctor_availability` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` tinyint(3) UNSIGNED NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctor_availability`
--

INSERT INTO `doctor_availability` (`id`, `doctor_id`, `day_of_week`, `start_time`, `end_time`) VALUES
(2, 1, 2, '18:25:00', '20:25:00'),
(3, 1, 3, '22:00:00', '23:00:00'),
(4, 1, 6, '21:00:00', '23:00:00'),
(5, 1, 5, '20:00:00', '21:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `city_id` int(10) UNSIGNED DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`id`, `user_id`, `name`, `city_id`, `address`) VALUES
(1, 4, 'John', 1, ''),
(2, 8, 'Ponting', 2, '');

-- --------------------------------------------------------

--
-- Table structure for table `patient_registrations`
--

CREATE TABLE `patient_registrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `address` text NOT NULL,
  `phones_json` text NOT NULL,
  `emails_json` text NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patient_registrations`
--

INSERT INTO `patient_registrations` (`id`, `name`, `address`, `phones_json`, `emails_json`, `password_hash`, `created_at`) VALUES
(1, 'Steve', 'KHI', '[\"03123456789\"]', '[\"sad@gmail.com\"]', '$2y$10$GG9p1./N/wd4g0sRyV5NB.d/CRam2dELWzBIk6uoMu92vZK7bMYUG', '2025-09-22 11:04:56'),
(2, 'Steve', 'sad', '[\"01236547891\"]', '[\"sad@gmail.com\"]', '$2y$10$XzzIJRFIhqemhZ/CCkVgX.tfcidcRDzLhgr9Bl.Ii/qjCeJw6.i.O', '2025-09-22 11:06:06'),
(3, 'John', 'HYD', '[\"01236547891\"]', '[\"sad@gmail.com\"]', '$2y$10$iFeyM.qJb2dtylXHCdP/l.RkCdFNQ2jsLSBOoQK4yTRkKpT3ELumq', '2025-09-22 11:15:38'),
(4, 'Ponting', 'HYD', '[\"03254169872\"]', '[\"ponting@gmail.com\"]', '$2y$10$GnCxZmlBy707bVSRXHBCwOjyKRGZtKsrMK5AMS3mUcP6VbYug0ZEu', '2025-09-24 16:53:49');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','doctor','patient') NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `role`, `name`, `created_at`) VALUES
(2, 'admin@example.com', '$2y$10$IegTKtMK6utlLoAwywmsuuLQA9OnaS3fUAUoTM1Jh.3kS8axKqUbC', 'admin', 'Site Administrator', '2025-09-22 10:59:28'),
(3, 'john@gmail.com', '$2y$10$hYQlspkYc4CfH.3zcYrf2OodgB3fRuXEN82wDgE6h81piaF54NqGm', 'doctor', 'John', '2025-09-22 11:01:13'),
(4, 'sad@gmail.com', '$2y$10$iFeyM.qJb2dtylXHCdP/l.RkCdFNQ2jsLSBOoQK4yTRkKpT3ELumq', 'patient', 'John', '2025-09-22 11:15:38'),
(5, 'steve@gmail.com', '$2y$10$zaD2auHYmK.lEUpgwoy2i.LfAXaUU.kOOQzCjGJqMk.GNRqqQXWGa', 'doctor', '', '2025-09-22 17:13:07'),
(7, 'rjt@gmail.com', '$2y$10$.MAi1DEBjDnSl48mXBmmle3AucjiDIHWm.UtWAautRDQ6zqtNpBTq', 'doctor', 'Rjtz', '2025-09-22 17:35:31'),
(8, 'ponting@gmail.com', '$2y$10$GnCxZmlBy707bVSRXHBCwOjyKRGZtKsrMK5AMS3mUcP6VbYug0ZEu', 'patient', 'Ponting', '2025-09-24 16:53:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_appt_doctor` (`doctor_id`),
  ADD KEY `idx_appt_patient` (`patient_id`),
  ADD KEY `idx_appt_time` (`scheduled_at`);

--
-- Indexes for table `cities`
--
ALTER TABLE `cities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_city_name` (`name`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_doctor_user` (`user_id`),
  ADD KEY `idx_doctor_city` (`city_id`);

--
-- Indexes for table `doctor_availability`
--
ALTER TABLE `doctor_availability`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_avail_doctor_day` (`doctor_id`,`day_of_week`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_patient_user` (`user_id`),
  ADD KEY `idx_patient_city` (`city_id`);

--
-- Indexes for table `patient_registrations`
--
ALTER TABLE `patient_registrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cities`
--
ALTER TABLE `cities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `doctor_availability`
--
ALTER TABLE `doctor_availability`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `patient_registrations`
--
ALTER TABLE `patient_registrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `fk_appt_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_appt_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctors`
--
ALTER TABLE `doctors`
  ADD CONSTRAINT `fk_doctor_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_doctor_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_availability`
--
ALTER TABLE `doctor_availability`
  ADD CONSTRAINT `fk_avail_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `patients`
--
ALTER TABLE `patients`
  ADD CONSTRAINT `fk_patient_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_patient_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
