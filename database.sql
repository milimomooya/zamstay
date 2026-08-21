-- ZAMSTAY MySQL Database Schema
-- Student Boarding House Platform for Zambia

CREATE DATABASE IF NOT EXISTS `zamstay` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `zamstay`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('student', 'owner', 'admin') NOT NULL DEFAULT 'student',
    `phone` VARCHAR(30) DEFAULT NULL,
    `university` VARCHAR(100) DEFAULT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `is_verified` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Boarding Houses Table
CREATE TABLE IF NOT EXISTS `boarding_houses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `university` VARCHAR(100) NOT NULL,
    `location_address` VARCHAR(255) NOT NULL,
    `price_per_month` DECIMAL(10, 2) NOT NULL,
    `deposit_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `room_types` VARCHAR(255) NOT NULL DEFAULT 'Single, Shared',
    `gender_preference` ENUM('Co-ed', 'Female Only', 'Male Only') DEFAULT 'Co-ed',
    `distance_to_campus` VARCHAR(50) DEFAULT '10 mins walk',
    `amenities` TEXT DEFAULT NULL,
    `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
    `is_featured` TINYINT(1) DEFAULT 0,
    `views_count` INT DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. House Images Table
CREATE TABLE IF NOT EXISTS `house_images` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `house_id` INT NOT NULL,
    `image_url` VARCHAR(255) NOT NULL,
    `is_primary` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`house_id`) REFERENCES `boarding_houses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Reviews Table
CREATE TABLE IF NOT EXISTS `reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `house_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `rating` INT NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
    `comment` TEXT NOT NULL,
    `status` ENUM('published', 'flagged') DEFAULT 'published',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`house_id`) REFERENCES `boarding_houses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Bookings Table
CREATE TABLE IF NOT EXISTS `bookings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `house_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `room_type` VARCHAR(100) NOT NULL,
    `move_in_date` DATE NOT NULL,
    `status` ENUM('pending', 'accepted', 'rejected', 'cancelled') DEFAULT 'pending',
    `notes` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`house_id`) REFERENCES `boarding_houses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Verification Requests Table
CREATE TABLE IF NOT EXISTS `verification_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `document_type` VARCHAR(100) NOT NULL,
    `document_url` VARCHAR(255) NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    `admin_notes` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Reports Table
CREATE TABLE IF NOT EXISTS `reports` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `reporter_id` INT NOT NULL,
    `target_type` ENUM('house', 'user', 'review') NOT NULL,
    `target_id` INT NOT NULL,
    `reason` VARCHAR(255) NOT NULL,
    `details` TEXT DEFAULT NULL,
    `status` ENUM('pending', 'resolved', 'dismissed') DEFAULT 'pending',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`reporter_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Messages Table
CREATE TABLE IF NOT EXISTS `messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sender_id` INT NOT NULL,
    `receiver_id` INT NOT NULL,
    `house_id` INT DEFAULT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Login Logs Table
CREATE TABLE IF NOT EXISTS `login_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `ip_address` VARCHAR(45) DEFAULT '127.0.0.1',
    `user_agent` TEXT DEFAULT NULL,
    `login_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===================================================
-- SEED DATA FOR DEMO & TESTING
-- Password for all seed users is 'Password123!' (hashed with PASSWORD_BCRYPT)
-- Hash: generated with PASSWORD_BCRYPT for 'Password123!'
-- ===================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `phone`, `university`, `is_verified`) VALUES
(1, 'System Administrator', 'admin@zamstay.co.zm', '$2y$12$p7Dv/Kh5ioFft3Kn5bgiQekh8J1qxMLJmCciAc9c51BXrU/ifHwM2', 'admin', '+260 971 000 000', 'University of Zambia', 1),
(2, 'Chipo Banda', 'student@unza.zm', '$2y$12$p7Dv/Kh5ioFft3Kn5bgiQekh8J1qxMLJmCciAc9c51BXrU/ifHwM2', 'student', '+260 977 123 456', 'University of Zambia (UNZA)', 1),
(3, 'Mutale Mulenga', 'owner@zamstay.co.zm', '$2y$12$p7Dv/Kh5ioFft3Kn5bgiQekh8J1qxMLJmCciAc9c51BXrU/ifHwM2', 'owner', '+260 966 987 654', 'Copperbelt University (CBU)', 1),
(4, 'Thabo Phiri', 'thabo@student.cbu.zm', '$2y$12$p7Dv/Kh5ioFft3Kn5bgiQekh8J1qxMLJmCciAc9c51BXrU/ifHwM2', 'student', '+260 955 444 333', 'Copperbelt University (CBU)', 0),
(5, 'Grace Tembo', 'grace@landlord.co.zm', '$2y$12$p7Dv/Kh5ioFft3Kn5bgiQekh8J1qxMLJmCciAc9c51BXrU/ifHwM2', 'owner', '+260 978 555 777', 'Mulungushi University', 1);

INSERT INTO `boarding_houses` (`id`, `owner_id`, `title`, `description`, `university`, `location_address`, `price_per_month`, `deposit_amount`, `room_types`, `gender_preference`, `distance_to_campus`, `amenities`, `status`, `is_featured`, `views_count`) VALUES
(1, 3, 'Kalingalinga Executive Student Haven', 'Modern fully tiled student accommodation located 5 minutes from UNZA Greet East Gate. Includes uninterrupted solar backup system, fast Fiber WiFi, 24/7 guarded gate, and private study desk.', 'University of Zambia (UNZA)', 'Plot 452 Kalingalinga Road, Great East Campus Area, Lusaka', 2200.00, 1000.00, 'Single Room, 2-Bedspace', 'Co-ed', '5 mins walk', 'Solar Power, WiFi Internet, 24/7 Security, Borehole Water, Laundry Area, Kitchen Access', 'approved', 1, 142),
(2, 3, 'Riverside Elite Suites', 'Secure female student hostel near CBU main campus gate. Features self-contained single rooms, individual study lights, electric fence, and daily common area cleaning service.', 'Copperbelt University (CBU)', '12 Riverside Drive, Nkana West, Kitwe', 1850.00, 900.00, 'Self-Contained Single, Double Room', 'Female Only', '8 mins walk', 'Electric Fence, Water Tank, Solar Lighting, Study Desk, Fitted Wardrobe', 'approved', 1, 98),
(3, 5, 'Kabwe City Scholar Village', 'Spacious boarding house close to Mulungushi Town Campus. Peaceful atmosphere ideal for serious study with shaded gardens and shared fully equipped kitchen.', 'Mulungushi University', '34 Great North Road, Town Campus Vicinity, Kabwe', 1400.00, 700.00, '2-Bedspace, 4-Bedspace Shared', 'Co-ed', '12 mins walk', 'Borehole Water, Kitchen Stove, Refrigerator, DSTV Lounge, Caretaker Onsite', 'approved', 0, 64),
(4, 3, 'Munali Heights Student Lodge', 'Brand new student residence featuring high speed Starlink internet, continuous running hot water, solar backup, and individual study booths.', 'University of Zambia (UNZA)', 'Plot 109 Munali Access Road, Lusaka', 2600.00, 1300.00, 'Executive Single Room', 'Co-ed', '10 mins walk', 'Starlink WiFi, Solar Backup, Hot Shower, CCTV Cameras, Microwave', 'approved', 1, 210),
(5, 5, 'LMMU Medical Scholars Residency', 'Quiet, ultra-clean boarding house tailored for medical students near Levy Mwanawasa Hospital and LMMU campus.', 'Levy Mwanawasa Medical University (LMMU)', 'Chainama Area, off Great East Rd, Lusaka', 2100.00, 1000.00, 'Single, Shared 2-Bedspace', 'Female Only', '6 mins walk', 'Quiet Environment, Generator Backup, Security Guard, Prepaid Electric Meter', 'approved', 0, 45),
(6, 3, 'Apex View Luxury Hostels', 'Modern apartments with individual kitchenettes and study nooks for Apex Medical University students.', 'Lusaka Apex Medical University', 'Kasama Road, Lilayi, Lusaka', 2400.00, 1200.00, 'Self-Contained Studio', 'Co-ed', '4 mins walk', 'Self-Contained Kitchenette, Solar Power, WiFi, Gated Parking', 'pending', 0, 12);

INSERT INTO `house_images` (`id`, `house_id`, `image_url`, `is_primary`) VALUES
(1, 1, 'assets/img/house1_main.jpg', 1),
(2, 1, 'assets/img/house1_room.jpg', 0),
(3, 2, 'assets/img/house2_main.jpg', 1),
(4, 3, 'assets/img/house3_main.jpg', 1),
(5, 4, 'assets/img/house4_main.jpg', 1),
(6, 5, 'assets/img/house5_main.jpg', 1),
(7, 6, 'assets/img/house6_main.jpg', 1);

INSERT INTO `reviews` (`id`, `house_id`, `student_id`, `rating`, `comment`, `status`) VALUES
(1, 1, 2, 5, 'The solar power setup is a lifesaver during load-shedding! Fast WiFi for online lectures. Very clean environment.', 'published'),
(2, 2, 4, 4, 'Very safe for female students. The electric fence and security guard give peace of mind. Highly recommended for CBU students.', 'published');

INSERT INTO `bookings` (`id`, `house_id`, `student_id`, `room_type`, `move_in_date`, `status`, `notes`) VALUES
(1, 1, 2, 'Single Room', '2026-09-01', 'accepted', 'Need a ground floor room if available.'),
(2, 2, 4, 'Self-Contained Single', '2026-09-15', 'pending', 'Checking availability for semester 2 intake.');

INSERT INTO `verification_requests` (`id`, `user_id`, `document_type`, `document_url`, `status`, `admin_notes`) VALUES
(1, 4, 'NRC / Student ID Card', 'uploads/docs/thabo_student_id.pdf', 'pending', 'Awaiting admin review of CBU student ID card');

INSERT INTO `reports` (`id`, `reporter_id`, `target_type`, `target_id`, `reason`, `details`, `status`) VALUES
(1, 2, 'house', 6, 'Unapproved Listing Inspection', 'Requesting safety verification on water supply prior to final approval.', 'pending');
