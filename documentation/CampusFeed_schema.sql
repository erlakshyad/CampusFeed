-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Linux (x86_64)
--
-- Host: localhost    Database: campusfeed
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `ACADEMIC_YEARS`
--

DROP TABLE IF EXISTS `ACADEMIC_YEARS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ACADEMIC_YEARS` (
  `academic_year_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(20) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  PRIMARY KEY (`academic_year_id`),
  UNIQUE KEY `uq_academic_year_label` (`label`),
  CONSTRAINT `chk_academic_year_dates` CHECK (`end_date` > `start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ALUMNI`
--

DROP TABLE IF EXISTS `ALUMNI`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ALUMNI` (
  `alumni_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `alumni_code` varchar(30) NOT NULL,
  `department_id` int(10) unsigned NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `passing_year` year(4) NOT NULL,
  `present_qualification` varchar(200) DEFAULT NULL,
  `present_position` varchar(200) DEFAULT NULL,
  `area_of_expertise` varchar(200) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_email` varchar(255) DEFAULT NULL,
  `contact_number` varchar(30) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`alumni_id`),
  UNIQUE KEY `uq_alumni_code` (`alumni_code`),
  UNIQUE KEY `uq_alumni_user` (`user_id`),
  KEY `idx_alumni_department` (`department_id`),
  KEY `idx_alumni_passing_year` (`passing_year`),
  CONSTRAINT `fk_alumni_department` FOREIGN KEY (`department_id`) REFERENCES `DEPARTMENTS` (`department_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_alumni_user` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_alumni_status` CHECK (`status` in ('active','inactive'))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `COURSES`
--

DROP TABLE IF EXISTS `COURSES`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `COURSES` (
  `course_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `course_code` varchar(30) NOT NULL,
  `course_name` varchar(200) NOT NULL,
  `department_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`course_id`),
  UNIQUE KEY `uq_course_code` (`course_code`),
  KEY `fk_courses_department` (`department_id`),
  CONSTRAINT `fk_courses_department` FOREIGN KEY (`department_id`) REFERENCES `DEPARTMENTS` (`department_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `COURSE_OFFERINGS`
--

DROP TABLE IF EXISTS `COURSE_OFFERINGS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `COURSE_OFFERINGS` (
  `course_offering_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int(10) unsigned NOT NULL,
  `semester_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`course_offering_id`),
  UNIQUE KEY `uq_course_offering` (`course_id`,`semester_id`),
  KEY `idx_course_offerings_semester` (`semester_id`),
  KEY `idx_course_offerings_course` (`course_id`),
  CONSTRAINT `fk_course_offerings_course` FOREIGN KEY (`course_id`) REFERENCES `COURSES` (`course_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_course_offerings_semester` FOREIGN KEY (`semester_id`) REFERENCES `SEMESTERS` (`semester_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `DEPARTMENTS`
--

DROP TABLE IF EXISTS `DEPARTMENTS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `DEPARTMENTS` (
  `department_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `department_code` varchar(30) NOT NULL,
  `department_name` varchar(150) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`department_id`),
  UNIQUE KEY `uq_department_code` (`department_code`),
  UNIQUE KEY `uq_department_name` (`department_name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FACILITIES`
--

DROP TABLE IF EXISTS `FACILITIES`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FACILITIES` (
  `facility_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `facility_code` varchar(50) NOT NULL,
  `facility_name` varchar(150) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`facility_id`),
  UNIQUE KEY `uq_facility_code` (`facility_code`),
  UNIQUE KEY `uq_facility_name` (`facility_name`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FACULTY`
--

DROP TABLE IF EXISTS `FACULTY`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FACULTY` (
  `faculty_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `department_id` int(10) unsigned NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `designation` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`faculty_id`),
  UNIQUE KEY `uq_faculty_employee_code` (`employee_code`),
  UNIQUE KEY `uq_faculty_user` (`user_id`),
  KEY `idx_faculty_department` (`department_id`),
  CONSTRAINT `fk_faculty_department` FOREIGN KEY (`department_id`) REFERENCES `DEPARTMENTS` (`department_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_faculty_user` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FACULTY_COURSE_OFFERINGS`
--

DROP TABLE IF EXISTS `FACULTY_COURSE_OFFERINGS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FACULTY_COURSE_OFFERINGS` (
  `assignment_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `faculty_id` int(10) unsigned NOT NULL,
  `course_offering_id` int(10) unsigned NOT NULL,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`assignment_id`),
  UNIQUE KEY `uq_faculty_course_offering` (`faculty_id`,`course_offering_id`),
  KEY `fk_faculty_assignment_offering` (`course_offering_id`),
  CONSTRAINT `fk_faculty_assignment_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `FACULTY` (`faculty_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_faculty_assignment_offering` FOREIGN KEY (`course_offering_id`) REFERENCES `COURSE_OFFERINGS` (`course_offering_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FEEDBACK_CYCLES`
--

DROP TABLE IF EXISTS `FEEDBACK_CYCLES`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FEEDBACK_CYCLES` (
  `feedback_cycle_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `semester_id` int(10) unsigned NOT NULL,
  `cycle_type` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`feedback_cycle_id`),
  KEY `fk_feedback_cycle_creator` (`created_by`),
  KEY `idx_feedback_cycles_semester` (`semester_id`),
  CONSTRAINT `fk_feedback_cycle_creator` FOREIGN KEY (`created_by`) REFERENCES `USERS` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_cycle_semester` FOREIGN KEY (`semester_id`) REFERENCES `SEMESTERS` (`semester_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_feedback_cycle_dates` CHECK (`end_at` > `start_at`),
  CONSTRAINT `chk_feedback_cycle_status` CHECK (`status` in ('draft','scheduled','open','closed','archived'))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FEEDBACK_FORMS`
--

DROP TABLE IF EXISTS `FEEDBACK_FORMS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FEEDBACK_FORMS` (
  `feedback_form_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `feedback_type_id` int(10) unsigned NOT NULL,
  `version_number` int(10) unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `scoring_scheme_id` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`feedback_form_id`),
  UNIQUE KEY `uq_feedback_form_version` (`feedback_type_id`,`version_number`),
  KEY `fk_feedback_form_scoring` (`scoring_scheme_id`),
  KEY `fk_feedback_form_creator` (`created_by`),
  CONSTRAINT `fk_feedback_form_creator` FOREIGN KEY (`created_by`) REFERENCES `USERS` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_form_scoring` FOREIGN KEY (`scoring_scheme_id`) REFERENCES `SCORING_SCHEMES` (`scoring_scheme_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_form_type` FOREIGN KEY (`feedback_type_id`) REFERENCES `FEEDBACK_TYPES` (`feedback_type_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_feedback_form_status` CHECK (`status` in ('draft','published','open','closed','archived')),
  CONSTRAINT `chk_feedback_form_dates` CHECK (`effective_from` is null or `effective_to` is null or `effective_to` >= `effective_from`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FEEDBACK_FORM_ACTIVATIONS`
--

DROP TABLE IF EXISTS `FEEDBACK_FORM_ACTIVATIONS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FEEDBACK_FORM_ACTIVATIONS` (
  `activation_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `feedback_cycle_id` int(10) unsigned NOT NULL,
  `feedback_form_id` int(10) unsigned NOT NULL,
  `opens_at` datetime NOT NULL,
  `closes_at` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`activation_id`),
  UNIQUE KEY `uq_cycle_form_activation` (`feedback_cycle_id`,`feedback_form_id`),
  KEY `idx_activation_cycle` (`feedback_cycle_id`),
  KEY `idx_activation_form` (`feedback_form_id`),
  CONSTRAINT `fk_activation_cycle` FOREIGN KEY (`feedback_cycle_id`) REFERENCES `FEEDBACK_CYCLES` (`feedback_cycle_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_activation_form` FOREIGN KEY (`feedback_form_id`) REFERENCES `FEEDBACK_FORMS` (`feedback_form_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_activation_dates` CHECK (`closes_at` > `opens_at`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FEEDBACK_QUESTIONS`
--

DROP TABLE IF EXISTS `FEEDBACK_QUESTIONS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FEEDBACK_QUESTIONS` (
  `question_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `feedback_form_id` int(10) unsigned NOT NULL,
  `rating_scale_id` int(10) unsigned DEFAULT NULL,
  `facility_id` int(10) unsigned DEFAULT NULL,
  `display_order` int(10) unsigned NOT NULL,
  `weight` decimal(10,4) NOT NULL DEFAULT 1.0000,
  `question_type` varchar(30) NOT NULL,
  `question_text` text NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`question_id`),
  UNIQUE KEY `uq_feedback_question_order` (`feedback_form_id`,`display_order`),
  KEY `fk_feedback_question_scale` (`rating_scale_id`),
  KEY `fk_feedback_question_facility` (`facility_id`),
  CONSTRAINT `fk_feedback_question_facility` FOREIGN KEY (`facility_id`) REFERENCES `FACILITIES` (`facility_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_question_form` FOREIGN KEY (`feedback_form_id`) REFERENCES `FEEDBACK_FORMS` (`feedback_form_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_question_scale` FOREIGN KEY (`rating_scale_id`) REFERENCES `RATING_SCALES` (`rating_scale_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_question_type` CHECK (`question_type` in ('rating','text')),
  CONSTRAINT `chk_question_weight` CHECK (`weight` >= 0),
  CONSTRAINT `chk_question_status` CHECK (`status` in ('active','inactive'))
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FEEDBACK_RESPONSES`
--

DROP TABLE IF EXISTS `FEEDBACK_RESPONSES`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FEEDBACK_RESPONSES` (
  `response_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `submission_id` int(10) unsigned NOT NULL,
  `question_id` int(10) unsigned NOT NULL,
  `rating_option_id` int(10) unsigned DEFAULT NULL,
  `response_text` text DEFAULT NULL,
  `response_label_snapshot` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`response_id`),
  UNIQUE KEY `uq_submission_question` (`submission_id`,`question_id`),
  KEY `idx_response_question` (`question_id`),
  KEY `idx_response_rating_option` (`rating_option_id`),
  CONSTRAINT `fk_response_question` FOREIGN KEY (`question_id`) REFERENCES `FEEDBACK_QUESTIONS` (`question_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_response_rating_option` FOREIGN KEY (`rating_option_id`) REFERENCES `RATING_SCALE_OPTIONS` (`option_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_response_submission` FOREIGN KEY (`submission_id`) REFERENCES `FEEDBACK_SUBMISSIONS` (`submission_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FEEDBACK_SUBMISSIONS`
--

DROP TABLE IF EXISTS `FEEDBACK_SUBMISSIONS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FEEDBACK_SUBMISSIONS` (
  `submission_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `activation_id` int(10) unsigned NOT NULL,
  `submitted_by_user_id` int(10) unsigned NOT NULL,
  `department_id` int(10) unsigned DEFAULT NULL,
  `section_id` int(10) unsigned DEFAULT NULL,
  `course_offering_id` int(10) unsigned DEFAULT NULL,
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  `submission_status` varchar(20) NOT NULL DEFAULT 'submitted',
  `is_historical_import` tinyint(1) NOT NULL DEFAULT 0,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `dedupe_offering_id` int(10) unsigned GENERATED ALWAYS AS (coalesce(`course_offering_id`,0)) STORED,
  PRIMARY KEY (`submission_id`),
  UNIQUE KEY `uq_submission_dedupe` (`activation_id`,`submitted_by_user_id`,`dedupe_offering_id`),
  KEY `idx_submission_activation` (`activation_id`),
  KEY `idx_submission_user` (`submitted_by_user_id`),
  KEY `idx_submission_department` (`department_id`),
  KEY `idx_submission_section` (`section_id`),
  KEY `idx_submission_course` (`course_offering_id`),
  KEY `idx_submission_import_batch` (`import_batch_id`),
  CONSTRAINT `fk_submission_activation` FOREIGN KEY (`activation_id`) REFERENCES `FEEDBACK_FORM_ACTIVATIONS` (`activation_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_submission_course_offering` FOREIGN KEY (`course_offering_id`) REFERENCES `COURSE_OFFERINGS` (`course_offering_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_submission_department` FOREIGN KEY (`department_id`) REFERENCES `DEPARTMENTS` (`department_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_submission_import_batch` FOREIGN KEY (`import_batch_id`) REFERENCES `IMPORT_BATCHES` (`import_batch_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_submission_section` FOREIGN KEY (`section_id`) REFERENCES `SECTIONS` (`section_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_submission_user` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `USERS` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_submission_status` CHECK (`submission_status` in ('draft','submitted','invalid','withdrawn'))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `FEEDBACK_TYPES`
--

DROP TABLE IF EXISTS `FEEDBACK_TYPES`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `FEEDBACK_TYPES` (
  `feedback_type_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`feedback_type_id`),
  UNIQUE KEY `uq_feedback_type_code` (`code`),
  UNIQUE KEY `uq_feedback_type_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `IMPORT_BATCHES`
--

DROP TABLE IF EXISTS `IMPORT_BATCHES`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `IMPORT_BATCHES` (
  `import_batch_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `feedback_type_id` int(10) unsigned NOT NULL,
  `imported_by` int(10) unsigned NOT NULL,
  `source_description` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `row_count` int(10) unsigned NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `imported_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`import_batch_id`),
  KEY `fk_import_batch_type` (`feedback_type_id`),
  KEY `fk_import_batch_user` (`imported_by`),
  CONSTRAINT `fk_import_batch_type` FOREIGN KEY (`feedback_type_id`) REFERENCES `FEEDBACK_TYPES` (`feedback_type_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_import_batch_user` FOREIGN KEY (`imported_by`) REFERENCES `USERS` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_import_status` CHECK (`status` in ('pending','processing','completed','failed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `NON_TEACHING_STAFF`
--

DROP TABLE IF EXISTS `NON_TEACHING_STAFF`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `NON_TEACHING_STAFF` (
  `staff_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `department_id` int(10) unsigned NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `designation` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`staff_id`),
  UNIQUE KEY `uq_nts_employee_code` (`employee_code`),
  UNIQUE KEY `uq_nts_user` (`user_id`),
  KEY `idx_nts_department` (`department_id`),
  CONSTRAINT `fk_nts_department` FOREIGN KEY (`department_id`) REFERENCES `DEPARTMENTS` (`department_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_nts_user` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `NON_TEACHING_STAFF_FACILITY_SCOPE`
--

DROP TABLE IF EXISTS `NON_TEACHING_STAFF_FACILITY_SCOPE`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `NON_TEACHING_STAFF_FACILITY_SCOPE` (
  `scope_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `facility_id` int(10) unsigned NOT NULL,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`scope_id`),
  UNIQUE KEY `uq_nts_facility_scope` (`staff_id`,`facility_id`),
  KEY `fk_nts_scope_facility` (`facility_id`),
  CONSTRAINT `fk_nts_scope_facility` FOREIGN KEY (`facility_id`) REFERENCES `FACILITIES` (`facility_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_nts_scope_staff` FOREIGN KEY (`staff_id`) REFERENCES `NON_TEACHING_STAFF` (`staff_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `RATING_SCALES`
--

DROP TABLE IF EXISTS `RATING_SCALES`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `RATING_SCALES` (
  `rating_scale_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`rating_scale_id`),
  UNIQUE KEY `uq_rating_scale_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `RATING_SCALE_OPTIONS`
--

DROP TABLE IF EXISTS `RATING_SCALE_OPTIONS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `RATING_SCALE_OPTIONS` (
  `option_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rating_scale_id` int(10) unsigned NOT NULL,
  `option_label` varchar(100) NOT NULL,
  `display_order` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`option_id`),
  UNIQUE KEY `uq_rating_option_label` (`rating_scale_id`,`option_label`),
  UNIQUE KEY `uq_rating_option_order` (`rating_scale_id`,`display_order`),
  CONSTRAINT `fk_rating_options_scale` FOREIGN KEY (`rating_scale_id`) REFERENCES `RATING_SCALES` (`rating_scale_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `SCORING_SCHEMES`
--

DROP TABLE IF EXISTS `SCORING_SCHEMES`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `SCORING_SCHEMES` (
  `scoring_scheme_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `feedback_type_id` int(10) unsigned NOT NULL,
  `version_number` int(10) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`scoring_scheme_id`),
  UNIQUE KEY `uq_scoring_scheme_version` (`feedback_type_id`,`version_number`),
  CONSTRAINT `fk_scoring_scheme_type` FOREIGN KEY (`feedback_type_id`) REFERENCES `FEEDBACK_TYPES` (`feedback_type_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_scoring_scheme_dates` CHECK (`effective_from` is null or `effective_to` is null or `effective_to` >= `effective_from`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `SCORING_SCHEME_OPTION_VALUES`
--

DROP TABLE IF EXISTS `SCORING_SCHEME_OPTION_VALUES`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `SCORING_SCHEME_OPTION_VALUES` (
  `scheme_option_value_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `scoring_scheme_id` int(10) unsigned NOT NULL,
  `option_id` int(10) unsigned NOT NULL,
  `point_value` decimal(10,2) NOT NULL,
  PRIMARY KEY (`scheme_option_value_id`),
  UNIQUE KEY `uq_scheme_option` (`scoring_scheme_id`,`option_id`),
  KEY `fk_scheme_option_value` (`option_id`),
  CONSTRAINT `fk_scheme_option_scheme` FOREIGN KEY (`scoring_scheme_id`) REFERENCES `SCORING_SCHEMES` (`scoring_scheme_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_scheme_option_value` FOREIGN KEY (`option_id`) REFERENCES `RATING_SCALE_OPTIONS` (`option_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `SECTIONS`
--

DROP TABLE IF EXISTS `SECTIONS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `SECTIONS` (
  `section_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `department_id` int(10) unsigned NOT NULL,
  `section_code` varchar(20) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`section_id`),
  UNIQUE KEY `uq_section_department` (`department_id`,`section_code`),
  CONSTRAINT `fk_sections_department` FOREIGN KEY (`department_id`) REFERENCES `DEPARTMENTS` (`department_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `SEMESTERS`
--

DROP TABLE IF EXISTS `SEMESTERS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `SEMESTERS` (
  `semester_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `academic_year_id` int(10) unsigned NOT NULL,
  `semester_number` tinyint(3) unsigned NOT NULL,
  `name` varchar(50) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  PRIMARY KEY (`semester_id`),
  UNIQUE KEY `uq_semester_year_number` (`academic_year_id`,`semester_number`),
  CONSTRAINT `fk_semesters_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `ACADEMIC_YEARS` (`academic_year_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_semester_number` CHECK (`semester_number` between 1 and 6),
  CONSTRAINT `chk_semester_dates` CHECK (`start_date` is null or `end_date` is null or `end_date` > `start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `STUDENTS`
--

DROP TABLE IF EXISTS `STUDENTS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `STUDENTS` (
  `student_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `enrollment_no` varchar(30) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `section_id` int(10) unsigned NOT NULL,
  `admission_academic_year_id` int(10) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `uq_student_enrollment` (`enrollment_no`),
  UNIQUE KEY `uq_student_user` (`user_id`),
  KEY `idx_students_section` (`section_id`),
  KEY `idx_students_admission_year` (`admission_academic_year_id`),
  CONSTRAINT `fk_students_admission_year` FOREIGN KEY (`admission_academic_year_id`) REFERENCES `ACADEMIC_YEARS` (`academic_year_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_students_section` FOREIGN KEY (`section_id`) REFERENCES `SECTIONS` (`section_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `USERS` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_student_status` CHECK (`status` in ('active','inactive','graduated','left'))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `STUDENT_COURSE_ENROLLMENTS`
--

DROP TABLE IF EXISTS `STUDENT_COURSE_ENROLLMENTS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `STUDENT_COURSE_ENROLLMENTS` (
  `enrollment_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `course_offering_id` int(10) unsigned NOT NULL,
  `enrolled_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`enrollment_id`),
  UNIQUE KEY `uq_student_course_offering` (`student_id`,`course_offering_id`),
  KEY `fk_student_enrollment_offering` (`course_offering_id`),
  CONSTRAINT `fk_student_enrollment_offering` FOREIGN KEY (`course_offering_id`) REFERENCES `COURSE_OFFERINGS` (`course_offering_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_student_enrollment_student` FOREIGN KEY (`student_id`) REFERENCES `STUDENTS` (`student_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `USERS`
--

DROP TABLE IF EXISTS `USERS`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `USERS` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(30) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  CONSTRAINT `chk_users_role` CHECK (`role` in ('admin','student','alumni','faculty','non_teaching_staff','iqac')),
  CONSTRAINT `chk_users_status` CHECK (`status` in ('active','inactive','suspended'))
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-09-30 22:09:35
