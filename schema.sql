-- Secure Talk database structure (no data)

CREATE TABLE `active_calls` (
  `id` int(11) NOT NULL,
  `room_id` varchar(100) NOT NULL,
  `caller_name` varchar(100) NOT NULL,
  `target_user` varchar(100) DEFAULT NULL,
  `type` varchar(20) DEFAULT 'video',
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `active_sessions` (
  `session_id` varchar(100) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `device_info` text DEFAULT NULL,
  `lat` varchar(50) DEFAULT 'Checking...',
  `lng` varchar(50) DEFAULT 'Checking...',
  `last_activity` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `ip_address` varchar(100) DEFAULT NULL,
  `timestamp` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_requests` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `device_model` varchar(255) DEFAULT NULL,
  `ip_address` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `message` mediumtext DEFAULT NULL,
  `media_path` varchar(255) DEFAULT NULL,
  `type` enum('text','image','audio','video') DEFAULT 'text',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `reply_to_id` int(11) DEFAULT 0,
  `reply_to` int(11) DEFAULT 0,
  `seen` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reactions` (
  `id` int(11) NOT NULL,
  `message_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `emoji` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `bg_image` varchar(255) DEFAULT 'default_bg.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` int(1) DEFAULT 0,
  `lat` varchar(50) DEFAULT 'Checking...',
  `lng` varchar(50) DEFAULT 'Checking...',
  `ip_address` varchar(50) DEFAULT NULL,
  `last_activity` datetime DEFAULT NULL,
  `is_typing` int(1) DEFAULT 0,
  `is_online` tinyint(1) DEFAULT 0,
  `last_seen` datetime DEFAULT current_timestamp(),
  `device_info` text DEFAULT NULL,
  `pin` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
