-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Хост: MySQL-8.4:3306
-- Время создания: Дек 10 2026 г., 21:54
-- Версия сервера: 8.4.8
-- Версия PHP: 8.5.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `lk_students`
--

-- --------------------------------------------------------

--
-- Структура таблицы `achievement_categories`
--

CREATE TABLE `achievement_categories` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `achievement_levels`
--

CREATE TABLE `achievement_levels` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rank` tinyint UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Вес для сортировки',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `achievement_notifications`
--

CREATE TABLE `achievement_notifications` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `achievement_id` bigint UNSIGNED NOT NULL,
  `type` enum('submitted','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `achievement_review_history`
--

CREATE TABLE `achievement_review_history` (
  `id` bigint UNSIGNED NOT NULL,
  `achievement_id` bigint UNSIGNED NOT NULL,
  `reviewer_id` bigint UNSIGNED NOT NULL,
  `action` enum('submitted','approved','rejected','reopened') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `appeal_categories`
--

CREATE TABLE `appeal_categories` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '100' COMMENT 'Порядок сортировки'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `appeal_categories`
--

INSERT INTO `appeal_categories` (`id`, `name`, `sort_order`) VALUES
(1, 'Столовая', 10),
(2, 'Общежитие', 20),
(3, 'Кабинет', 30),
(4, 'Учебный процесс', 40),
(5, 'Стипендия и выплаты', 50),
(6, 'Документы и справки', 60),
(7, 'IT и личный кабинет', 70),
(8, 'Спорт и мероприятия', 80),
(9, 'Библиотека', 90),
(10, 'Пропускной режим', 100),
(11, 'Другое', 110);

-- --------------------------------------------------------

--
-- Структура таблицы `appeal_comments`
--

CREATE TABLE `appeal_comments` (
  `id` bigint UNSIGNED NOT NULL,
  `appeal_suggestion_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `appeal_suggestions`
--

CREATE TABLE `appeal_suggestions` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `group_id` bigint UNSIGNED DEFAULT NULL,
  `appeal_category_id` bigint UNSIGNED NOT NULL,
  `is_anonymously` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('open','in_progress','reject','apply') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `appeal_surveys`
--

CREATE TABLE `appeal_surveys` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `group_id` bigint UNSIGNED DEFAULT NULL,
  `appeal_category_id` bigint UNSIGNED NOT NULL,
  `is_anonymously` tinyint(1) NOT NULL DEFAULT '0',
  `expired_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `appeal_survey_answers`
--

CREATE TABLE `appeal_survey_answers` (
  `id` bigint UNSIGNED NOT NULL,
  `answer_survey_variant_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `appeal_survey_variations`
--

CREATE TABLE `appeal_survey_variations` (
  `id` bigint UNSIGNED NOT NULL,
  `appeal_survey_id` bigint UNSIGNED NOT NULL,
  `content` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `bell_changes`
--

CREATE TABLE `bell_changes` (
  `id` bigint UNSIGNED NOT NULL,
  `change_date` date NOT NULL,
  `template_id` bigint UNSIGNED NOT NULL,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `bell_notifications`
--

CREATE TABLE `bell_notifications` (
  `id` bigint UNSIGNED NOT NULL,
  `bell_change_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `bell_schedule_slots`
--

CREATE TABLE `bell_schedule_slots` (
  `id` bigint UNSIGNED NOT NULL,
  `template_id` bigint UNSIGNED NOT NULL,
  `pair_number` int UNSIGNED NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_minutes` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `bell_schedule_slots`
--

INSERT INTO `bell_schedule_slots` (`id`, `template_id`, `pair_number`, `start_time`, `end_time`, `break_minutes`, `created_at`, `updated_at`) VALUES
(10, 1, 0, '08:00:00', '08:45:00', 5, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(11, 1, 1, '08:50:00', '09:35:00', 5, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(12, 1, 2, '09:40:00', '10:25:00', 10, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(13, 1, 3, '10:35:00', '11:20:00', 5, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(14, 1, 4, '11:25:00', '12:10:00', 20, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(15, 1, 5, '12:30:00', '13:15:00', 60, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(16, 1, 6, '14:15:00', '15:00:00', 10, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(17, 1, 7, '15:10:00', '15:55:00', 5, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(18, 1, 8, '16:00:00', '16:45:00', 0, '2026-12-10 17:18:23', '2026-12-10 17:18:23');

-- --------------------------------------------------------

--
-- Структура таблицы `bell_schedule_templates`
--

CREATE TABLE `bell_schedule_templates` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `bell_schedule_templates`
--

INSERT INTO `bell_schedule_templates` (`id`, `name`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 'Основное расписание ЭиТ', 1, '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Структура таблицы `companies`
--

CREATE TABLE `companies` (
  `id` bigint UNSIGNED NOT NULL,
  `department_id` bigint UNSIGNED NOT NULL,
  `commander_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `companies`
--

INSERT INTO `companies` (`id`, `department_id`, `commander_id`, `created_at`, `updated_at`) VALUES
(4, 4, NULL, '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Структура таблицы `debts`
--

CREATE TABLE `debts` (
  `id` bigint UNSIGNED NOT NULL,
  `student_id` bigint UNSIGNED NOT NULL,
  `subject_id` bigint UNSIGNED NOT NULL,
  `semester` tinyint DEFAULT NULL,
  `academic_year` varchar(9) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('open','rescheduled','pending_review','closed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `closure_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `document_id` bigint UNSIGNED DEFAULT NULL,
  `created_by` bigint UNSIGNED NOT NULL,
  `closed_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `departments`
--

CREATE TABLE `departments` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `head_user_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `departments`
--

INSERT INTO `departments` (`id`, `name`, `head_user_id`, `created_at`, `updated_at`) VALUES
(4, 'Эксплуатация и технологии', 2, '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Структура таблицы `documents`
--

CREATE TABLE `documents` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `status_id` bigint UNSIGNED NOT NULL,
  `date_from` date NOT NULL,
  `date_to` date NOT NULL,
  `file_path` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `validation_status` enum('pending','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `document_types`
--

CREATE TABLE `document_types` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `processing_time` int UNSIGNED NOT NULL DEFAULT '3',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `document_types`
--

INSERT INTO `document_types` (`id`, `name`, `description`, `processing_time`, `created_at`, `updated_at`) VALUES
(1, 'Справка о болезни', 'Медицинская справка формы 095/у', 3, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(2, 'Заявление на отпуск', 'Рапорт на предоставление отпуска', 5, '2026-12-10 17:18:23', '2026-12-10 17:18:23'),
(3, 'Заявление на материальную помощь', 'Рапорт на получение матпомощи', 7, '2026-12-10 17:18:23', '2026-12-10 17:18:23');

-- --------------------------------------------------------

--
-- Структура таблицы `exam_schedules`
--

CREATE TABLE `exam_schedules` (
  `id` bigint UNSIGNED NOT NULL,
  `type` enum('exam','diff_cert') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `format_type` enum('oral','written','computer') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_id` bigint UNSIGNED NOT NULL,
  `group_id` bigint UNSIGNED NOT NULL,
  `teacher_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED NOT NULL,
  `semester` int NOT NULL,
  `is_consultation` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `exam_schedules`
--

INSERT INTO `exam_schedules` (`id`, `type`, `starts_at`, `ends_at`, `format_type`, `subject_id`, `group_id`, `teacher_id`, `room_id`, `semester`, `is_consultation`, `created_at`, `updated_at`) VALUES
(10, 'exam', '2026-12-21 14:00:00', '2026-12-21 14:45:00', 'oral', 7, 5, 5, 48, 5, 1, NULL, NULL),
(11, 'exam', '2026-12-22 09:00:00', '2026-12-22 09:45:00', 'oral', 7, 5, 5, 48, 5, 0, NULL, NULL),
(12, 'exam', '2026-12-25 09:00:00', '2026-12-25 09:45:00', 'oral', 10, 5, 5, 48, 5, 1, NULL, NULL),
(13, 'exam', '2026-12-26 09:00:00', '2026-12-26 09:45:00', 'oral', 10, 5, 5, 48, 5, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `grades`
--

CREATE TABLE `grades` (
  `id` bigint UNSIGNED NOT NULL,
  `student_id` bigint UNSIGNED NOT NULL,
  `subject_id` bigint UNSIGNED NOT NULL,
  `schedule_lesson_id` bigint UNSIGNED DEFAULT NULL,
  `grade_value` tinyint DEFAULT NULL,
  `grade_type` enum('current','semester') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'current',
  `semester` tinyint DEFAULT NULL,
  `academic_year` varchar(9) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `entered_by` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `grade_logs`
--

CREATE TABLE `grade_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `grade_id` bigint UNSIGNED NOT NULL,
  `changed_by` bigint UNSIGNED NOT NULL,
  `old_value` tinyint DEFAULT NULL,
  `new_value` tinyint DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `journal_day_signatures`
--

CREATE TABLE `journal_day_signatures` (
  `id` bigint UNSIGNED NOT NULL,
  `group_id` bigint UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `sergeant_id` bigint UNSIGNED DEFAULT NULL,
  `sergeant_signed_at` timestamp NULL DEFAULT NULL,
  `commander_id` bigint UNSIGNED DEFAULT NULL,
  `commander_signed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `journal_logs`
--

CREATE TABLE `journal_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `record_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `journal_records`
--

CREATE TABLE `journal_records` (
  `id` bigint UNSIGNED NOT NULL,
  `group_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `status_id` bigint UNSIGNED NOT NULL,
  `document_id` bigint UNSIGNED DEFAULT NULL,
  `date` date NOT NULL,
  `lesson_number` tinyint UNSIGNED NOT NULL,
  `subject_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `remarks`
--

CREATE TABLE `remarks` (
  `id` bigint UNSIGNED NOT NULL,
  `group_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `date` date NOT NULL,
  `text` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `signed_at` timestamp NULL DEFAULT NULL,
  `commander_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `report_approvals`
--

CREATE TABLE `report_approvals` (
  `id` bigint UNSIGNED NOT NULL,
  `report_id` bigint UNSIGNED NOT NULL,
  `approver_id` bigint UNSIGNED NOT NULL,
  `approver_role` enum('curator','commander') NOT NULL,
  `attempt` int UNSIGNED NOT NULL DEFAULT '1',
  `status` enum('pending','approved','returned') DEFAULT 'pending',
  `comment` text,
  `decided_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `report_attachments`
--

CREATE TABLE `report_attachments` (
  `id` bigint UNSIGNED NOT NULL,
  `report_id` bigint UNSIGNED NOT NULL,
  `file_path` varchar(1000) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_type` varchar(50) NOT NULL,
  `file_size` bigint UNSIGNED NOT NULL,
  `uploaded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `report_document_types`
--

CREATE TABLE `report_document_types` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` text,
  `template_path` varchar(500) DEFAULT NULL,
  `processing_time` int UNSIGNED DEFAULT '3',
  `is_active` tinyint(1) DEFAULT '1',
  `department_id` bigint UNSIGNED NOT NULL,
  `is_explanatory` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `report_notifications`
--

CREATE TABLE `report_notifications` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `report_id` bigint UNSIGNED NOT NULL,
  `title` varchar(500) NOT NULL,
  `message` text NOT NULL,
  `notification_type` enum('new_report','approved','rejected','returned','clarification') NOT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `report_resolutions`
--

CREATE TABLE `report_resolutions` (
  `id` bigint UNSIGNED NOT NULL,
  `report_id` bigint UNSIGNED NOT NULL,
  `attempt` int UNSIGNED NOT NULL DEFAULT '1',
  `resolution_type` enum('approved','rejected','needs_clarification') NOT NULL,
  `resolution_text` text NOT NULL,
  `resolution_file_path` varchar(1000) DEFAULT NULL,
  `resolved_by` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `report_submissions`
--

CREATE TABLE `report_submissions` (
  `id` bigint UNSIGNED NOT NULL,
  `registration_number` varchar(50) NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `report_type_id` bigint UNSIGNED NOT NULL,
  `current_attempt` int UNSIGNED NOT NULL DEFAULT '1',
  `status` enum('sent','pending_approval','pending_head_approval','returned','needs_clarification','approved','rejected') DEFAULT 'sent',
  `subject` varchar(500) NOT NULL,
  `body` text NOT NULL,
  `desired_date` date DEFAULT NULL,
  `addressee_type` enum('curator','commander') DEFAULT NULL,
  `comment` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `report_submission_logs`
--

CREATE TABLE `report_submission_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `report_id` bigint UNSIGNED NOT NULL,
  `actor_id` bigint UNSIGNED NOT NULL,
  `action_type` enum('created','submitted','approved_by_curator','approved_by_commander','returned_by_curator','returned_by_commander','approved_by_head','rejected_by_head','clarification_requested') NOT NULL,
  `old_status` enum('sent','pending_approval','pending_head_approval','returned','needs_clarification','approved','rejected') DEFAULT NULL,
  `new_status` enum('sent','pending_approval','pending_head_approval','returned','needs_clarification','approved','rejected') NOT NULL,
  `comment` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `requests`
--

CREATE TABLE `requests` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `doc_type_id` bigint UNSIGNED NOT NULL,
  `status` enum('pending','ready','rejected','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `format` enum('pdf','paper') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pdf',
  `is_urgent` tinyint(1) NOT NULL DEFAULT '0',
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Триггеры `requests`
--
DELIMITER $$
CREATE TRIGGER `trg_requests_urgent_comment_check` BEFORE INSERT ON `requests` FOR EACH ROW BEGIN
    IF NEW.is_urgent = 1 AND (NEW.comment IS NULL OR TRIM(NEW.comment) = '') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'При срочном заказе обязателен комментарий с основанием';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Структура таблицы `request_status_logs`
--

CREATE TABLE `request_status_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `request_id` bigint UNSIGNED NOT NULL,
  `status` enum('pending','ready','rejected','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `rooms`
--

CREATE TABLE `rooms` (
  `id` bigint UNSIGNED NOT NULL,
  `number` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `rooms`
--

INSERT INTO `rooms` (`id`, `number`, `created_at`, `updated_at`) VALUES
(5, 'КабБ/К', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(6, 'Каб№278', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(7, 'Каб№276', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(8, 'Каб №138', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(9, 'Каб№225И', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(10, 'Каб№223И', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(11, 'Каб102Ж', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(12, 'Каббк3', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(13, 'Каб№210И', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(14, 'Каб№226И', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(15, 'Кабб/к37', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(16, 'Кабб/к36', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(17, 'Кабб/к35', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(18, 'Каб№104Р', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(19, 'Каб№306Б', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(20, 'Каб№395', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(21, 'Каб№319Б', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(22, 'Каббк14', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(23, 'Каб№315Б', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(24, 'Каб№542Б', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(25, 'Каб№101Р', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(26, 'Каббк7', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(27, 'Каб№208К', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(28, 'Каб№101К', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(29, 'Каб№263', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(30, 'Каб№430Б', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(31, 'Каб№214И', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(32, 'Кабб/к30', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(33, 'Каб№101И', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(34, 'Каб№302Б', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(35, 'Каб№435Б', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(36, 'Каб№424Б', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(37, 'Каб№137', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(38, 'Каб№102Л/1', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(39, 'Каб№209К', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(40, 'Каб№393', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(41, 'Каб№128', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(42, 'Каб№111К', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(43, 'Каб №113', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(44, 'Каб№386', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(45, 'Каб№130', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(46, 'Каббк11', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(47, 'Каб№277', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(48, '3196', '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Структура таблицы `schedule_change_logs`
--

CREATE TABLE `schedule_change_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `lesson_id` bigint UNSIGNED DEFAULT NULL,
  `group_id` bigint UNSIGNED NOT NULL,
  `changed_by` bigint UNSIGNED NOT NULL,
  `change_summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `group_notified` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `schedule_day_images`
--

CREATE TABLE `schedule_day_images` (
  `id` bigint UNSIGNED NOT NULL,
  `group_id` bigint UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `image_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `schedule_imports`
--

CREATE TABLE `schedule_imports` (
  `id` bigint UNSIGNED NOT NULL,
  `group_id` bigint UNSIGNED DEFAULT NULL,
  `uploaded_by` bigint UNSIGNED NOT NULL,
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('success','error') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'success',
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `imported_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `schedule_lessons`
--

CREATE TABLE `schedule_lessons` (
  `id` bigint UNSIGNED NOT NULL,
  `group_id` bigint UNSIGNED NOT NULL,
  `subgroup` tinyint NOT NULL DEFAULT '0',
  `date` date NOT NULL,
  `pair_number` tinyint UNSIGNED NOT NULL,
  `subject_id` bigint UNSIGNED NOT NULL,
  `teacher_id` bigint UNSIGNED DEFAULT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `source` enum('excel_import','manual') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('7C9UVscZBNg3EF5UymUzv7VjoUfWA1GGXFoQhAS2', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJMa0FsSkp5Qk1XWUVPQWhuV3loN3FzY2REb2Foc3ZjN3VBeVJkQXhYIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2N1cmF0b3JcL3N0dWRlbnRzIiwicm91dGUiOiJjdXJhdG9yLnN0dWRlbnRzLmluZGV4In0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjozLCJwYXNzd29yZF9oYXNoX3dlYiI6ImVjNTk1YmMzODQ3YjYwOTdmNTQyYTAwN2NiZDkxYjdlYzZlODZlOWZlYTVlMjVlNzEzZmUwNWQxMDI2OTIzMzMifQ==', 1796925241);

-- --------------------------------------------------------

--
-- Структура таблицы `statuses`
--

CREATE TABLE `statuses` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_excused` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `statuses`
--

INSERT INTO `statuses` (`id`, `code`, `name`, `is_excused`, `created_at`, `updated_at`) VALUES
(1, 'П', 'Присутствует', 1, '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(2, 'Н', 'Отсутствует', 0, '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(3, 'Б', 'Болеет', 1, '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(4, 'У', 'Уважительная причина', 1, '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Структура таблицы `student_achievements`
--

CREATE TABLE `student_achievements` (
  `id` bigint UNSIGNED NOT NULL,
  `request_number` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `group_id` bigint UNSIGNED DEFAULT NULL,
  `category_id` bigint UNSIGNED NOT NULL,
  `level_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `achieved_at` date NOT NULL,
  `student_comment` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_path` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_mime` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_size` int UNSIGNED DEFAULT NULL,
  `show_in_profile` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('draft','pending','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `reviewed_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reviewer_comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `parent_id` bigint UNSIGNED DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `student_profiles`
--

CREATE TABLE `student_profiles` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `group_id` bigint UNSIGNED DEFAULT NULL,
  `last_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `middle_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `course` int DEFAULT NULL,
  `subgroup` tinyint DEFAULT NULL,
  `group_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `student_profiles`
--

INSERT INTO `student_profiles` (`id`, `user_id`, `group_id`, `last_name`, `first_name`, `middle_name`, `date_of_birth`, `course`, `subgroup`, `group_name`, `created_at`, `updated_at`) VALUES
(2, 9, 5, 'Арунов', 'Андрей', 'Дмитриевич', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(3, 10, 5, 'Ахаев', 'Даулет', 'Асхатович', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(4, 11, 5, 'Бердиев', 'Азат', 'Румилевич', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(5, 12, 5, 'Бурнов', 'Максим', 'Николаевич', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(6, 13, 5, 'Вернер', 'Владислава', 'Анатольевна', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(7, 14, 5, 'Вернер', 'Елизавета', 'Анатольевна', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(8, 15, 5, 'Жуков', 'Кирилл', 'Николаевич', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(9, 16, 5, 'Зеленский', 'Даниил', 'Валерьевич', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(10, 17, 5, 'Исянов', 'Ильяс', 'Исмаилович', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(11, 18, 5, 'Кундикеров', 'Тимур', 'Уразбекович', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(12, 19, 5, 'Кутлалиев', 'Ренальд', 'Ильнурович', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(13, 20, 5, 'Ланцетов', 'Ярослав', 'Андреевич', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(14, 21, 5, 'Лидер', 'Никита', 'Владимирович', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(15, 22, 5, 'Покрованина', 'Диана', 'Артуровна', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(16, 23, 5, 'Сапралиева', 'Альмира', 'Амировна', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(17, 24, 5, 'Сатенов', 'Тимур', 'Бауржанович', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(18, 25, 5, 'Столбовая', 'Дарья', 'Александровна', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(19, 26, 5, 'Тюкапаев', 'Артур', 'Махпурович', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(20, 27, 5, 'Урэгалиев', 'Миржан', 'Нурбулатович', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(21, 28, 5, 'Фролова', 'Анастасия', 'Ивановна', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(22, 29, 5, 'Хидирова', 'Марина', 'Константиновна', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(23, 30, 5, 'Ходанова', 'Анеля', 'Жаскаиновна', NULL, 3, 1, '31 ИСП', '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Структура таблицы `study_groups`
--

CREATE TABLE `study_groups` (
  `id` bigint UNSIGNED NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `course` int DEFAULT NULL,
  `curator_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `study_groups`
--

INSERT INTO `study_groups` (`id`, `company_id`, `name`, `course`, `curator_id`, `created_at`, `updated_at`) VALUES
(5, 4, '31 ИСП', 3, 3, '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Структура таблицы `subjects`
--

CREATE TABLE `subjects` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `subjects`
--

INSERT INTO `subjects` (`id`, `name`, `created_at`, `updated_at`) VALUES
(5, 'Разработка кода информационных систем', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(6, 'Стандартизация, сертификация и техническое документоведение', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(7, 'Инструментальные средства разработки программного обеспечения', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(8, 'Иностранный язык в профессиональной деятельности', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(9, 'Внедрение ИС', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(10, 'Тестирование информационных систем', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(11, 'Проектирование и дизайн информационных систем', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(12, 'Безопасность жизнедеятельности', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(13, 'Дискретная математика с элементами математической логики', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(14, 'Управление проектами', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(15, 'Физическая культура', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(16, 'Инженерно-техническая поддержка сопровождения ИС', '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Структура таблицы `teachers`
--

CREATE TABLE `teachers` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `full_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `default_room_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `teachers`
--

INSERT INTO `teachers` (`id`, `user_id`, `full_name`, `default_room_id`, `created_at`, `updated_at`) VALUES
(5, 4, 'Рахманин С. В.', 21, '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(6, 5, 'Шишманова М. Д.', 5, '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(7, 6, 'Омельченко С. И.', 23, '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(8, 7, 'Суринова Н. С.', 24, '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(9, 8, 'Овсянкин А. С.', 25, '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `role` enum('user','sergeant','teacher','curator','study_office','admin','dispatcher','commander') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `avatar_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar_status` enum('none','pending','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `role`, `avatar_path`, `avatar_status`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
(2, 'Хангельдиева Е. А.', 'khangeldieva@eit.ru', '2026-12-10 17:03:58', 'admin', NULL, 'none', '$2y$12$IvnkA47v5WTiQjC69mBGSen7G3t9VG2a8qTmm9iGPZIH.XL7foKTK', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:43'),
(3, 'Каббасова Лидия Рахметуллаевна', 'kabbasova@eit.ru', '2026-12-10 17:03:58', 'curator', NULL, 'none', '$2y$12$EOihuVTMH5YvXOaFGE3OoeGXYHt6CyXHEV3y7EnP1iGPtPWplEMqS', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:43'),
(4, 'Рахманин С. В.', 'rakhmanin@eit.ru', '2026-12-10 17:03:58', 'teacher', NULL, 'none', '$2y$12$9nRYfFlWDJwp5l2xrMhEouxT1mK1a6KRsqr98C.tXbgq6.1H4CJRW', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:43'),
(5, 'Шишманова М. Д.', 'shishmanova@eit.ru', '2026-12-10 17:03:58', 'teacher', NULL, 'none', '$2y$12$G2/eLhIuEtYbpxTNmX0MqOz6Jm1ukO/fuo704ttW2gVVNbbrB9Fim', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:43'),
(6, 'Омельченко С. И.', 'omelchenko@eit.ru', '2026-12-10 17:03:58', 'teacher', NULL, 'none', '$2y$12$IS0DfGutXPJuG/ubkqsJGuO5oVv1BigDtZjCbtLigKrVTK/K6b0QW', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:44'),
(7, 'Суринова Н. С.', 'surinova@eit.ru', '2026-12-10 17:03:58', 'teacher', NULL, 'none', '$2y$12$9Q37lkgjO0aHl20cp527/.A3DRW.5gdW3SOItOLpS/Tn9GaPRYjuC', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:44'),
(8, 'Овсянкин А. С.', 'ovsyankin@eit.ru', '2026-12-10 17:03:58', 'teacher', NULL, 'none', '$2y$12$g3UyLIxWEPP9AXHHVoCBb.kLjr99HbSsuQq068dhmUO/iHtxfueYm', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:44'),
(9, 'Арунов Андрей Дмитриевич', 'arunov@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$EqXdyZMfOn.tpLxm7Bb8U.hUmPPv4N7RQbUXbvF9vT2..Z7fSv2PC', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:44'),
(10, 'Ахаев Даулет Асхатович', 'akhaev@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$8/pOGfowSJTxwjHAUMn3yOTUY.Xjkvn8z0PK4hpSZIGTL5nJZzBOO', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:44'),
(11, 'Бердиев Азат Румилевич', 'berdiev@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$5My65vYDhCtkcprPlnFcr.mWbB5QkLqjkxKqJOGOtlTsuukdoY8lC', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:45'),
(12, 'Бурнов Максим Николаевич', 'burnov@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$p0GywWqmR.bEFbMw0K2ir.y3mmwdYPul/1BP6Ohtx/eW07GAe69/K', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:45'),
(13, 'Вернер Владислава Анатольевна', 'verner_v@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$yh61pHYcQzHdV0wVHm0T3erUlfUpp4Q88kUFA.3OqUMSo3t.AJRGu', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:45'),
(14, 'Вернер Елизавета Анатольевна', 'verner_e@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$tf0oEn2G1etGE9nG.Ulg2e00GCmLG8/19AcMO9GVgKVpxrajHjQPW', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:45'),
(15, 'Жуков Кирилл Николаевич', 'zhukov_k@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$f79sme5U0GUSxXfBEhN/xOfON9g3uxayvA2LCeJu2K9EBtvEGkiei', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:45'),
(16, 'Зеленский Даниил Валерьевич', 'zelenskiy@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$4fo1Ld70VYmyKVX/KS53teYXw0pxkUJSY0vh3WWQbGtWO/n6elfku', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:46'),
(17, 'Исянов Ильяс Исмаилович', 'isyanov@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$JO0STIEoOlUh5JW473x5wenpOw/lVO0ByR3wmU64y5V4HInBRuxeK', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:46'),
(18, 'Кундикеров Тимур Уразбекович', 'kundikerov@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$fMrfaXp5QmePC6qb1Xc/leocrIClKVosAOgsibvyxYQWzL3vk/M/y', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:46'),
(19, 'Кутлалиев Ренальд Ильнурович', 'kutlaliev@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$lB.XznOweY.bRj6kIm73Gux.CzkqU0ZquAEGe/xdZQsNwV3d43wTq', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:46'),
(20, 'Ланцетов Ярослав Андреевич', 'lancetov@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$sGhQ0Xx0p9KWOkUvo4r/G.vksD6XmV56prYbyShJeT70nLlfzckFa', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:46'),
(21, 'Лидер Никита Владимирович', 'lider@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$3aETboCJu.SN1kRl7dHn6eL1H/je7XAuMWQPAlmX.GeecC8QnQL.i', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:46'),
(22, 'Покрованина Диана Артуровна', 'pokrovanina@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$hyHrYVgpqe1N5BqOp5/2Xeu9V0sWTWV9/YjDQKzQ2AeYEmKFGkqbW', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:47'),
(23, 'Сапралиева Альмира Амировна', 'sapralieva@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$JCrJrIAD0GeXxRV3nMUWoONiU6FMvHrE0MUkS5Kd0vqmYaWn9l1f2', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:47'),
(24, 'Сатенов Тимур Бауржанович', 'satenov@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$3D09orpHyzgX7qYgwQZxwuS3D1yyt01abgiLeqS/flZ3MAfNTlyTa', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:47'),
(25, 'Столбовая Дарья Александровна', 'stolbovaya@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$t3mnepxrV/HDhxOAJUcs/u1yZ2InBmwD5G5JckCTtgTy6H9YMN7oq', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:47'),
(26, 'Тюкапаев Артур Махпурович', 'tyukapaev@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$uTfXK4mMBfHk0pPXOFNU7uPadgaUWTXuNiJC4f4.rOS9VwIlKTgGK', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:47'),
(27, 'Урэгалиев Миржан Нурбулатович', 'uregaliev@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$xXgFI.ksqefwUcb0kK.uGOtlqSCxX19wWNNY5qm/ETgF6F96VMjYi', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:48'),
(28, 'Фролова Анастасия Ивановна', 'frolova@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$UUO.2ZPkdlbqvvJ/DI8V2eB0Ax.xsX1nf8eyl6wTW.zBvk08UWnWu', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:48'),
(29, 'Хидирова Марина Константиновна', 'khidirova@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$aYXN9WbmZxv30LYj7Etqlu8T/h.l.5kqQ9TXy9p0kzzBZTqj61G2y', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:48'),
(30, 'Ходанова Анеля Жаскаиновна', 'khodanova@test.com', '2026-12-10 17:03:58', 'user', NULL, 'none', '$2y$12$jGQkmGW0BORkSD53wDUpwesTOsTdbX1b0sDUyt.eNWh6vsb0VqSBK', NULL, '2026-12-10 17:03:58', '2026-12-10 13:45:48');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `achievement_categories`
--
ALTER TABLE `achievement_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `achievement_categories_code_unique` (`code`),
  ADD KEY `achievement_categories_is_active_sort_order_index` (`is_active`,`sort_order`);

--
-- Индексы таблицы `achievement_levels`
--
ALTER TABLE `achievement_levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `achievement_levels_code_unique` (`code`),
  ADD KEY `achievement_levels_is_active_rank_index` (`is_active`,`rank`);

--
-- Индексы таблицы `achievement_notifications`
--
ALTER TABLE `achievement_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `achievement_notifications_achievement_id_foreign` (`achievement_id`),
  ADD KEY `achievement_notifications_user_id_is_read_index` (`user_id`,`is_read`);

--
-- Индексы таблицы `achievement_review_history`
--
ALTER TABLE `achievement_review_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `achievement_review_history_achievement_id_created_at_index` (`achievement_id`,`created_at`),
  ADD KEY `achievement_review_history_reviewer_id_foreign` (`reviewer_id`);

--
-- Индексы таблицы `appeal_categories`
--
ALTER TABLE `appeal_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `categories_name_unique` (`name`);

--
-- Индексы таблицы `appeal_comments`
--
ALTER TABLE `appeal_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appeal_comments_appeal_suggestion_id_foreign` (`appeal_suggestion_id`),
  ADD KEY `appeal_comments_user_id_foreign` (`user_id`);

--
-- Индексы таблицы `appeal_suggestions`
--
ALTER TABLE `appeal_suggestions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appeal_suggestions_user_id_foreign` (`user_id`),
  ADD KEY `appeal_suggestions_group_id_foreign` (`group_id`),
  ADD KEY `appeal_suggestions_appeal_category_id_foreign` (`appeal_category_id`);

--
-- Индексы таблицы `appeal_surveys`
--
ALTER TABLE `appeal_surveys`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appeal_surveys_user_id_foreign` (`user_id`),
  ADD KEY `appeal_surveys_group_id_foreign` (`group_id`),
  ADD KEY `appeal_surveys_appeal_category_id_foreign` (`appeal_category_id`),
  ADD KEY `idx_appeal_surveys_active` (`expired_at`,`created_at` DESC);

--
-- Индексы таблицы `appeal_survey_answers`
--
ALTER TABLE `appeal_survey_answers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_variant_unique` (`answer_survey_variant_id`,`user_id`),
  ADD KEY `appeal_survey_answers_user_id_foreign` (`user_id`);

--
-- Индексы таблицы `appeal_survey_variations`
--
ALTER TABLE `appeal_survey_variations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appeal_survey_variations_appeal_survey_id_foreign` (`appeal_survey_id`);

--
-- Индексы таблицы `bell_changes`
--
ALTER TABLE `bell_changes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bell_changes_change_date_unique` (`change_date`),
  ADD KEY `bell_changes_template_id_foreign` (`template_id`),
  ADD KEY `bell_changes_created_by_foreign` (`created_by`);

--
-- Индексы таблицы `bell_notifications`
--
ALTER TABLE `bell_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bell_notifications_bell_change_id_foreign` (`bell_change_id`),
  ADD KEY `bell_notifications_user_id_is_read_index` (`user_id`,`is_read`);

--
-- Индексы таблицы `bell_schedule_slots`
--
ALTER TABLE `bell_schedule_slots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bell_schedule_slots_template_id_pair_number_unique` (`template_id`,`pair_number`);

--
-- Индексы таблицы `bell_schedule_templates`
--
ALTER TABLE `bell_schedule_templates`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `companies_department_id_foreign` (`department_id`),
  ADD KEY `companies_commander_id_foreign` (`commander_id`);

--
-- Индексы таблицы `debts`
--
ALTER TABLE `debts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `debts_student_id_foreign` (`student_id`),
  ADD KEY `debts_subject_id_foreign` (`subject_id`),
  ADD KEY `debts_document_id_foreign` (`document_id`),
  ADD KEY `debts_closed_by_foreign` (`closed_by`),
  ADD KEY `debts_created_by_foreign` (`created_by`);

--
-- Индексы таблицы `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_departments_name` (`name`),
  ADD UNIQUE KEY `departments_name_unique` (`name`),
  ADD KEY `departments_head_user_id_foreign` (`head_user_id`);

--
-- Индексы таблицы `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `documents_user_id_foreign` (`user_id`),
  ADD KEY `documents_status_id_foreign` (`status_id`);

--
-- Индексы таблицы `document_types`
--
ALTER TABLE `document_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_types_name_unique` (`name`),
  ADD UNIQUE KEY `uk_document_types_name` (`name`);

--
-- Индексы таблицы `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `exam_schedules_subject_id_foreign` (`subject_id`),
  ADD KEY `exam_schedules_group_id_foreign` (`group_id`),
  ADD KEY `exam_schedules_teacher_id_foreign` (`teacher_id`),
  ADD KEY `exam_schedules_room_id_foreign` (`room_id`);

--
-- Индексы таблицы `grades`
--
ALTER TABLE `grades`
  ADD PRIMARY KEY (`id`),
  ADD KEY `grades_subject_id_foreign` (`subject_id`),
  ADD KEY `grades_schedule_lesson_id_foreign` (`schedule_lesson_id`),
  ADD KEY `grades_student_id_grade_type_semester_index` (`student_id`,`grade_type`,`semester`),
  ADD KEY `grades_entered_by_foreign` (`entered_by`);

--
-- Индексы таблицы `grade_logs`
--
ALTER TABLE `grade_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `grade_logs_grade_id_foreign` (`grade_id`),
  ADD KEY `grade_logs_changed_by_foreign` (`changed_by`);

--
-- Индексы таблицы `journal_day_signatures`
--
ALTER TABLE `journal_day_signatures`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `journal_day_signatures_group_id_date_unique` (`group_id`,`date`),
  ADD KEY `journal_day_signatures_sergeant_id_foreign` (`sergeant_id`),
  ADD KEY `journal_day_signatures_commander_id_foreign` (`commander_id`);

--
-- Индексы таблицы `journal_logs`
--
ALTER TABLE `journal_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `journal_logs_record_id_foreign` (`record_id`),
  ADD KEY `journal_logs_user_id_foreign` (`user_id`);

--
-- Индексы таблицы `journal_records`
--
ALTER TABLE `journal_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `journal_records_user_id_date_lesson_number_unique` (`user_id`,`date`,`lesson_number`),
  ADD KEY `journal_records_group_id_foreign` (`group_id`),
  ADD KEY `journal_records_status_id_foreign` (`status_id`),
  ADD KEY `journal_records_document_id_foreign` (`document_id`);

--
-- Индексы таблицы `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Индексы таблицы `remarks`
--
ALTER TABLE `remarks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `remarks_group_id_foreign` (`group_id`),
  ADD KEY `remarks_user_id_foreign` (`user_id`),
  ADD KEY `remarks_commander_id_foreign` (`commander_id`);

--
-- Индексы таблицы `report_approvals`
--
ALTER TABLE `report_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_report_role_attempt` (`report_id`,`approver_role`,`attempt`),
  ADD KEY `idx_ra_incoming` (`approver_id`,`approver_role`,`status`,`attempt` DESC);

--
-- Индексы таблицы `report_attachments`
--
ALTER TABLE `report_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ra_report` (`report_id`);

--
-- Индексы таблицы `report_document_types`
--
ALTER TABLE `report_document_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_department_code` (`department_id`,`code`),
  ADD KEY `idx_rdt_department` (`department_id`),
  ADD KEY `idx_rdt_active` (`is_active`);

--
-- Индексы таблицы `report_notifications`
--
ALTER TABLE `report_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `report_id` (`report_id`),
  ADD KEY `idx_rn_user_list` (`user_id`,`is_read`,`created_at` DESC);

--
-- Индексы таблицы `report_resolutions`
--
ALTER TABLE `report_resolutions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_report_attempt` (`report_id`,`attempt`),
  ADD KEY `resolved_by` (`resolved_by`),
  ADD KEY `idx_rr_report` (`report_id`);

--
-- Индексы таблицы `report_submissions`
--
ALTER TABLE `report_submissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `registration_number` (`registration_number`),
  ADD KEY `report_type_id` (`report_type_id`),
  ADD KEY `idx_rs_user_archive` (`user_id`,`status`,`created_at` DESC),
  ADD KEY `idx_rs_status_created` (`status`,`created_at` DESC);

--
-- Индексы таблицы `report_submission_logs`
--
ALTER TABLE `report_submission_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `actor_id` (`actor_id`),
  ADD KEY `idx_rsl_timeline` (`report_id`,`created_at` DESC);

--
-- Индексы таблицы `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `requests_user_id_foreign` (`user_id`),
  ADD KEY `requests_doc_type_id_foreign` (`doc_type_id`),
  ADD KEY `requests_approved_by_foreign` (`approved_by`),
  ADD KEY `requests_status_index` (`status`);

--
-- Индексы таблицы `request_status_logs`
--
ALTER TABLE `request_status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_status_logs_request_id_foreign` (`request_id`),
  ADD KEY `request_status_logs_changed_by_foreign` (`changed_by`);

--
-- Индексы таблицы `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_rooms_number` (`number`),
  ADD UNIQUE KEY `rooms_number_unique` (`number`);

--
-- Индексы таблицы `schedule_change_logs`
--
ALTER TABLE `schedule_change_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `schedule_change_logs_lesson_id_foreign` (`lesson_id`),
  ADD KEY `schedule_change_logs_group_id_foreign` (`group_id`),
  ADD KEY `schedule_change_logs_changed_by_foreign` (`changed_by`);

--
-- Индексы таблицы `schedule_day_images`
--
ALTER TABLE `schedule_day_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `schedule_day_images_group_id_foreign` (`group_id`),
  ADD KEY `schedule_day_images_uploaded_by_foreign` (`uploaded_by`);

--
-- Индексы таблицы `schedule_imports`
--
ALTER TABLE `schedule_imports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `schedule_imports_group_id_foreign` (`group_id`),
  ADD KEY `schedule_imports_uploaded_by_foreign` (`uploaded_by`);

--
-- Индексы таблицы `schedule_lessons`
--
ALTER TABLE `schedule_lessons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `schedule_lessons_group_id_foreign` (`group_id`),
  ADD KEY `schedule_lessons_subject_id_foreign` (`subject_id`),
  ADD KEY `schedule_lessons_teacher_id_foreign` (`teacher_id`),
  ADD KEY `schedule_lessons_room_id_foreign` (`room_id`),
  ADD KEY `schedule_lessons_updated_by_foreign` (`updated_by`);

--
-- Индексы таблицы `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Индексы таблицы `statuses`
--
ALTER TABLE `statuses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `statuses_code_unique` (`code`);

--
-- Индексы таблицы `student_achievements`
--
ALTER TABLE `student_achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_achievements_request_number_unique` (`request_number`),
  ADD KEY `student_achievements_category_id_foreign` (`category_id`),
  ADD KEY `student_achievements_level_id_foreign` (`level_id`),
  ADD KEY `student_achievements_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `student_achievements_parent_id_foreign` (`parent_id`),
  ADD KEY `student_achievements_user_id_status_index` (`user_id`,`status`),
  ADD KEY `student_achievements_group_id_status_index` (`group_id`,`status`),
  ADD KEY `student_achievements_status_submitted_at_index` (`status`,`submitted_at`);

--
-- Индексы таблицы `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_profiles_user_id_unique` (`user_id`),
  ADD KEY `student_profiles_group_id_foreign` (`group_id`);

--
-- Индексы таблицы `study_groups`
--
ALTER TABLE `study_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `study_groups_company_id_name_unique` (`company_id`,`name`),
  ADD KEY `study_groups_curator_id_foreign` (`curator_id`);

--
-- Индексы таблицы `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_subjects_name` (`name`),
  ADD UNIQUE KEY `subjects_name_unique` (`name`);

--
-- Индексы таблицы `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_teachers_full_name` (`full_name`),
  ADD UNIQUE KEY `teachers_user_id_unique` (`user_id`),
  ADD KEY `teachers_default_room_id_foreign` (`default_room_id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `achievement_categories`
--
ALTER TABLE `achievement_categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `achievement_levels`
--
ALTER TABLE `achievement_levels`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `achievement_notifications`
--
ALTER TABLE `achievement_notifications`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `achievement_review_history`
--
ALTER TABLE `achievement_review_history`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `appeal_categories`
--
ALTER TABLE `appeal_categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT для таблицы `appeal_comments`
--
ALTER TABLE `appeal_comments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `appeal_suggestions`
--
ALTER TABLE `appeal_suggestions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `appeal_surveys`
--
ALTER TABLE `appeal_surveys`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `appeal_survey_answers`
--
ALTER TABLE `appeal_survey_answers`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `appeal_survey_variations`
--
ALTER TABLE `appeal_survey_variations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `bell_changes`
--
ALTER TABLE `bell_changes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `bell_notifications`
--
ALTER TABLE `bell_notifications`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `bell_schedule_slots`
--
ALTER TABLE `bell_schedule_slots`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT для таблицы `bell_schedule_templates`
--
ALTER TABLE `bell_schedule_templates`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблицы `companies`
--
ALTER TABLE `companies`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `debts`
--
ALTER TABLE `debts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `departments`
--
ALTER TABLE `departments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `documents`
--
ALTER TABLE `documents`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `document_types`
--
ALTER TABLE `document_types`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `exam_schedules`
--
ALTER TABLE `exam_schedules`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT для таблицы `grades`
--
ALTER TABLE `grades`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `grade_logs`
--
ALTER TABLE `grade_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `journal_day_signatures`
--
ALTER TABLE `journal_day_signatures`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `journal_logs`
--
ALTER TABLE `journal_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `journal_records`
--
ALTER TABLE `journal_records`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT для таблицы `remarks`
--
ALTER TABLE `remarks`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `report_approvals`
--
ALTER TABLE `report_approvals`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `report_attachments`
--
ALTER TABLE `report_attachments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `report_document_types`
--
ALTER TABLE `report_document_types`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `report_notifications`
--
ALTER TABLE `report_notifications`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `report_resolutions`
--
ALTER TABLE `report_resolutions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `report_submissions`
--
ALTER TABLE `report_submissions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `report_submission_logs`
--
ALTER TABLE `report_submission_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `requests`
--
ALTER TABLE `requests`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `request_status_logs`
--
ALTER TABLE `request_status_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT для таблицы `schedule_change_logs`
--
ALTER TABLE `schedule_change_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `schedule_day_images`
--
ALTER TABLE `schedule_day_images`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `schedule_imports`
--
ALTER TABLE `schedule_imports`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `schedule_lessons`
--
ALTER TABLE `schedule_lessons`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `statuses`
--
ALTER TABLE `statuses`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT для таблицы `student_achievements`
--
ALTER TABLE `student_achievements`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `student_profiles`
--
ALTER TABLE `student_profiles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT для таблицы `study_groups`
--
ALTER TABLE `study_groups`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT для таблицы `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `achievement_notifications`
--
ALTER TABLE `achievement_notifications`
  ADD CONSTRAINT `achievement_notifications_achievement_id_foreign` FOREIGN KEY (`achievement_id`) REFERENCES `student_achievements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `achievement_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `achievement_review_history`
--
ALTER TABLE `achievement_review_history`
  ADD CONSTRAINT `achievement_review_history_achievement_id_foreign` FOREIGN KEY (`achievement_id`) REFERENCES `student_achievements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `achievement_review_history_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `appeal_comments`
--
ALTER TABLE `appeal_comments`
  ADD CONSTRAINT `appeal_comments_appeal_suggestion_id_foreign` FOREIGN KEY (`appeal_suggestion_id`) REFERENCES `appeal_suggestions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appeal_comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `appeal_suggestions`
--
ALTER TABLE `appeal_suggestions`
  ADD CONSTRAINT `appeal_suggestions_appeal_category_id_foreign` FOREIGN KEY (`appeal_category_id`) REFERENCES `appeal_categories` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `appeal_suggestions_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `appeal_suggestions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `appeal_surveys`
--
ALTER TABLE `appeal_surveys`
  ADD CONSTRAINT `appeal_surveys_appeal_category_id_foreign` FOREIGN KEY (`appeal_category_id`) REFERENCES `appeal_categories` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `appeal_surveys_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `appeal_surveys_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `appeal_survey_answers`
--
ALTER TABLE `appeal_survey_answers`
  ADD CONSTRAINT `appeal_survey_answers_answer_survey_variant_id_foreign` FOREIGN KEY (`answer_survey_variant_id`) REFERENCES `appeal_survey_variations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appeal_survey_answers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `appeal_survey_variations`
--
ALTER TABLE `appeal_survey_variations`
  ADD CONSTRAINT `appeal_survey_variations_appeal_survey_id_foreign` FOREIGN KEY (`appeal_survey_id`) REFERENCES `appeal_surveys` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `bell_changes`
--
ALTER TABLE `bell_changes`
  ADD CONSTRAINT `bell_changes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bell_changes_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `bell_schedule_templates` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `bell_notifications`
--
ALTER TABLE `bell_notifications`
  ADD CONSTRAINT `bell_notifications_bell_change_id_foreign` FOREIGN KEY (`bell_change_id`) REFERENCES `bell_changes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bell_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `bell_schedule_slots`
--
ALTER TABLE `bell_schedule_slots`
  ADD CONSTRAINT `bell_schedule_slots_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `bell_schedule_templates` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `companies`
--
ALTER TABLE `companies`
  ADD CONSTRAINT `companies_commander_id_foreign` FOREIGN KEY (`commander_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `companies_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `debts`
--
ALTER TABLE `debts`
  ADD CONSTRAINT `debts_closed_by_foreign` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `debts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `debts_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `debts_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `debts_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_head_user_id_foreign` FOREIGN KEY (`head_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `statuses` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `documents_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD CONSTRAINT `exam_schedules_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `exam_schedules_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `exam_schedules_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `grades`
--
ALTER TABLE `grades`
  ADD CONSTRAINT `grades_entered_by_foreign` FOREIGN KEY (`entered_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `grades_schedule_lesson_id_foreign` FOREIGN KEY (`schedule_lesson_id`) REFERENCES `schedule_lessons` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `grades_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `grade_logs`
--
ALTER TABLE `grade_logs`
  ADD CONSTRAINT `grade_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `grade_logs_grade_id_foreign` FOREIGN KEY (`grade_id`) REFERENCES `grades` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `journal_day_signatures`
--
ALTER TABLE `journal_day_signatures`
  ADD CONSTRAINT `journal_day_signatures_commander_id_foreign` FOREIGN KEY (`commander_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `journal_day_signatures_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `journal_day_signatures_sergeant_id_foreign` FOREIGN KEY (`sergeant_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `journal_logs`
--
ALTER TABLE `journal_logs`
  ADD CONSTRAINT `journal_logs_record_id_foreign` FOREIGN KEY (`record_id`) REFERENCES `journal_records` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `journal_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `journal_records`
--
ALTER TABLE `journal_records`
  ADD CONSTRAINT `journal_records_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `journal_records_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `journal_records_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `statuses` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `journal_records_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `remarks`
--
ALTER TABLE `remarks`
  ADD CONSTRAINT `remarks_commander_id_foreign` FOREIGN KEY (`commander_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `remarks_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `remarks_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `report_approvals`
--
ALTER TABLE `report_approvals`
  ADD CONSTRAINT `report_approvals_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `report_submissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_approvals_ibfk_2` FOREIGN KEY (`approver_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `report_attachments`
--
ALTER TABLE `report_attachments`
  ADD CONSTRAINT `report_attachments_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `report_submissions` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `report_document_types`
--
ALTER TABLE `report_document_types`
  ADD CONSTRAINT `report_document_types_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `report_notifications`
--
ALTER TABLE `report_notifications`
  ADD CONSTRAINT `report_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_notifications_ibfk_2` FOREIGN KEY (`report_id`) REFERENCES `report_submissions` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `report_resolutions`
--
ALTER TABLE `report_resolutions`
  ADD CONSTRAINT `report_resolutions_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `report_submissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_resolutions_ibfk_2` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `report_submissions`
--
ALTER TABLE `report_submissions`
  ADD CONSTRAINT `report_submissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `report_submissions_ibfk_2` FOREIGN KEY (`report_type_id`) REFERENCES `report_document_types` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `report_submission_logs`
--
ALTER TABLE `report_submission_logs`
  ADD CONSTRAINT `report_submission_logs_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `report_submissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_submission_logs_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `requests_doc_type_id_foreign` FOREIGN KEY (`doc_type_id`) REFERENCES `document_types` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `request_status_logs`
--
ALTER TABLE `request_status_logs`
  ADD CONSTRAINT `request_status_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `request_status_logs_request_id_foreign` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `schedule_change_logs`
--
ALTER TABLE `schedule_change_logs`
  ADD CONSTRAINT `schedule_change_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `schedule_change_logs_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `schedule_change_logs_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `schedule_lessons` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `schedule_day_images`
--
ALTER TABLE `schedule_day_images`
  ADD CONSTRAINT `schedule_day_images_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `schedule_day_images_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `schedule_imports`
--
ALTER TABLE `schedule_imports`
  ADD CONSTRAINT `schedule_imports_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `schedule_imports_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `schedule_lessons`
--
ALTER TABLE `schedule_lessons`
  ADD CONSTRAINT `schedule_lessons_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `schedule_lessons_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `schedule_lessons_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `schedule_lessons_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `schedule_lessons_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `student_achievements`
--
ALTER TABLE `student_achievements`
  ADD CONSTRAINT `student_achievements_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `achievement_categories` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `student_achievements_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `student_achievements_level_id_foreign` FOREIGN KEY (`level_id`) REFERENCES `achievement_levels` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `student_achievements_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `student_achievements` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `student_achievements_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `student_achievements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD CONSTRAINT `student_profiles_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `student_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `study_groups`
--
ALTER TABLE `study_groups`
  ADD CONSTRAINT `study_groups_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `study_groups_curator_id_foreign` FOREIGN KEY (`curator_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `teachers`
--
ALTER TABLE `teachers`
  ADD CONSTRAINT `teachers_default_room_id_foreign` FOREIGN KEY (`default_room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `teachers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
