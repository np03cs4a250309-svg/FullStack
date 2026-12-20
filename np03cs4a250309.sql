-- phpMyAdmin SQL Dump
-- version 5.2.3deb1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 20, 2026 at 07:28 AM
-- Server version: 11.8.6-MariaDB-5ubuntu0.1 from Ubuntu
-- PHP Version: 8.5.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `np03cs4a250309`
--

-- --------------------------------------------------------

--
-- Table structure for table `Announcements`
--

CREATE TABLE `Announcements` (
  `announcement_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `body` text NOT NULL,
  `published_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `Announcements`
--

INSERT INTO `Announcements` (`announcement_id`, `title`, `body`, `published_date`, `is_active`) VALUES
(1, 'New Web Development Module', 'A new module on responsive design is now available.', '2026-12-01', 1),
(2, 'Revision Week', 'Revision materials will be uploaded before the end of the month.', '2026-12-02', 1),
(3, 'Library Hours Extended', 'Online library access is now open 24 hours a day.', '2026-12-03', 1);

-- --------------------------------------------------------

--
-- Table structure for table `CourseFormats`
--

CREATE TABLE `CourseFormats` (
  `format_id` int(11) NOT NULL,
  `format_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `CourseFormats`
--

INSERT INTO `CourseFormats` (`format_id`, `format_name`) VALUES
(4, 'Lab guides'),
(1, 'Self-paced'),
(3, 'Templates included'),
(2, 'Weekly quizzes');

-- --------------------------------------------------------

--
-- Table structure for table `CourseLevels`
--

CREATE TABLE `CourseLevels` (
  `level_id` int(11) NOT NULL,
  `level_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `CourseLevels`
--

INSERT INTO `CourseLevels` (`level_id`, `level_name`) VALUES
(1, 'Beginner'),
(2, 'Intermediate');

-- --------------------------------------------------------

--
-- Stand-in structure for view `CourseResourceDetails`
-- (See below for the actual view)
--
CREATE TABLE `CourseResourceDetails` (
`course_id` int(11)
,`CourseName` varchar(150)
,`CourseLevel` varchar(50)
,`ResourceTitle` varchar(150)
,`ResourceType` varchar(100)
);

-- --------------------------------------------------------

--
-- Table structure for table `Courses`
--

CREATE TABLE `Courses` (
  `course_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `course_url` varchar(500) DEFAULT NULL,
  `duration_weeks` int(11) NOT NULL,
  `level_id` int(11) NOT NULL,
  `format_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `Courses`
--

INSERT INTO `Courses` (`course_id`, `title`, `description`, `image_url`, `image_alt`, `course_url`, `duration_weeks`, `level_id`, `format_id`) VALUES
(1, 'Web Development Basics', 'Learn HTML, CSS and how to build your first responsive website.', 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?w=600&q=80', 'Code displayed on a laptop screen', 'https://developer.mozilla.org/en-US/docs/Learn', 8, 1, 1),
(2, 'Applied Mathematics', 'Practice algebra, statistics and problem solving with worked examples.', 'https://images.unsplash.com/photo-1509228468518-180dd4864904?w=600&q=80', 'Mathematics equations written on a page', 'https://www.khanacademy.org/math', 10, 2, 2),
(3, 'Academic Writing', 'Improve your essays, referencing and research skills.', 'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?w=600&q=80', 'Student writing notes at a desk', 'https://owl.purdue.edu/owl/purdue_owl.html', 6, 1, 3),
(4, 'Introduction to Science', 'Explore the basics of physics, chemistry and biology.', 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?w=600&q=80', 'Science laboratory equipment on a table', 'https://www.khanacademy.org/science', 12, 1, 4);

-- --------------------------------------------------------

--
-- Table structure for table `LearningResources`
--

CREATE TABLE `LearningResources` (
  `resource_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `resource_type_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `resource_url` varchar(500) DEFAULT NULL,
  `created_at` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `LearningResources`
--

INSERT INTO `LearningResources` (`resource_id`, `course_id`, `resource_type_id`, `title`, `description`, `resource_url`, `created_at`) VALUES
(1, 1, 1, 'Web Development Lecture Notes', 'Notes covering HTML and CSS fundamentals.', 'https://openstax.org/', '2026-12-01'),
(2, 2, 2, 'Mathematics Practice Worksheets', 'Exercises with answers to test mathematical understanding.', 'https://www.khanacademy.org/', '2026-12-02'),
(3, 3, 3, 'Academic Writing E-Books', 'Free textbooks and academic reading materials.', 'https://www.gutenberg.org/', '2026-12-03'),
(4, 1, 5, 'Introduction to HTML Video', 'Sample video lesson for students.', 'https://www.w3schools.com/html/mov_bbb.mp4', '2026-12-04'),
(5, NULL, 6, 'Sample Audio Lesson', 'Audio learning material for students.', 'https://www.w3schools.com/html/horse.mp3', '2026-12-05');

-- --------------------------------------------------------

--
-- Table structure for table `ResourceTypes`
--

CREATE TABLE `ResourceTypes` (
  `resource_type_id` int(11) NOT NULL,
  `type_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `ResourceTypes`
--

INSERT INTO `ResourceTypes` (`resource_type_id`, `type_name`) VALUES
(6, 'Audio Lesson'),
(3, 'E-Books'),
(1, 'Lecture Notes'),
(4, 'Past Papers'),
(2, 'Practice Worksheets'),
(5, 'Video Lesson');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `Announcements`
--
ALTER TABLE `Announcements`
  ADD PRIMARY KEY (`announcement_id`);

--
-- Indexes for table `CourseFormats`
--
ALTER TABLE `CourseFormats`
  ADD PRIMARY KEY (`format_id`),
  ADD UNIQUE KEY `format_name` (`format_name`);

--
-- Indexes for table `CourseLevels`
--
ALTER TABLE `CourseLevels`
  ADD PRIMARY KEY (`level_id`),
  ADD UNIQUE KEY `level_name` (`level_name`);

--
-- Indexes for table `Courses`
--
ALTER TABLE `Courses`
  ADD PRIMARY KEY (`course_id`),
  ADD KEY `level_id` (`level_id`),
  ADD KEY `format_id` (`format_id`);

--
-- Indexes for table `LearningResources`
--
ALTER TABLE `LearningResources`
  ADD PRIMARY KEY (`resource_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `resource_type_id` (`resource_type_id`);

--
-- Indexes for table `ResourceTypes`
--
ALTER TABLE `ResourceTypes`
  ADD PRIMARY KEY (`resource_type_id`),
  ADD UNIQUE KEY `type_name` (`type_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `Announcements`
--
ALTER TABLE `Announcements`
  MODIFY `announcement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `CourseFormats`
--
ALTER TABLE `CourseFormats`
  MODIFY `format_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `CourseLevels`
--
ALTER TABLE `CourseLevels`
  MODIFY `level_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `Courses`
--
ALTER TABLE `Courses`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `LearningResources`
--
ALTER TABLE `LearningResources`
  MODIFY `resource_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `ResourceTypes`
--
ALTER TABLE `ResourceTypes`
  MODIFY `resource_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

-- --------------------------------------------------------

--
-- Structure for view `CourseResourceDetails`
--
DROP TABLE IF EXISTS `CourseResourceDetails`;

CREATE ALGORITHM=UNDEFINED DEFINER=`np03cs4a250309`@`localhost` SQL SECURITY DEFINER VIEW `CourseResourceDetails`  AS SELECT `Courses`.`course_id` AS `course_id`, `Courses`.`title` AS `CourseName`, `CourseLevels`.`level_name` AS `CourseLevel`, `LearningResources`.`title` AS `ResourceTitle`, `ResourceTypes`.`type_name` AS `ResourceType` FROM (((`Courses` join `CourseLevels` on(`Courses`.`level_id` = `CourseLevels`.`level_id`)) join `LearningResources` on(`Courses`.`course_id` = `LearningResources`.`course_id`)) join `ResourceTypes` on(`LearningResources`.`resource_type_id` = `ResourceTypes`.`resource_type_id`)) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `Courses`
--
ALTER TABLE `Courses`
  ADD CONSTRAINT `Courses_ibfk_1` FOREIGN KEY (`level_id`) REFERENCES `CourseLevels` (`level_id`),
  ADD CONSTRAINT `Courses_ibfk_2` FOREIGN KEY (`format_id`) REFERENCES `CourseFormats` (`format_id`);

--
-- Constraints for table `LearningResources`
--
ALTER TABLE `LearningResources`
  ADD CONSTRAINT `LearningResources_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `Courses` (`course_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `LearningResources_ibfk_2` FOREIGN KEY (`resource_type_id`) REFERENCES `ResourceTypes` (`resource_type_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
