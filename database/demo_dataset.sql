USE `class_enrollment_system`;

SET NAMES utf8mb4;

START TRANSACTION;

SET @seed_timestamp = UTC_TIMESTAMP();

DELETE FROM `enrollment_selections`;
DELETE FROM `enrollment_plans`;
DELETE FROM `account_change_logs`;
DELETE FROM `audit_logs`;
DELETE FROM `class_schedules`;
DELETE FROM `classes`;
DELETE FROM `courses`;
DELETE FROM `sessions`;
DELETE FROM `password_reset_tokens`;
DELETE FROM `jobs`;
DELETE FROM `job_batches`;
DELETE FROM `failed_jobs`;
DELETE FROM `cache`;
DELETE FROM `cache_locks`;
DELETE FROM `users`;

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `role`, `account_status`, `university_id`, `phone`, `enrollment_eligible`, `eligibility_reason`, `password_set_at`, `auth_version`, `student_year`, `student_semester`) VALUES
    (1, 'System Admin', 'admin@tarc.edu.my', @seed_timestamp, '$2y$12$xFRR8JAio.XBUgtIAbFw..c2h7Ci9sbm8c9QMndrwASfot0ERuWkO', NULL, @seed_timestamp, @seed_timestamp, 'admin', 'active', 'ADMIN001', NULL, NULL, NULL, @seed_timestamp, 1, NULL, NULL),
    (2, 'Alex Tan', 'student01@tarc.edu.my', @seed_timestamp, '$2y$12$nRPcGXM2tzT8.zVpJJrs7ewBFYhwD4KyB10NYi4JA8IT2H7813SEy', NULL, @seed_timestamp, @seed_timestamp, 'student', 'active', '25WMR00001', '0111000001', 1, NULL, @seed_timestamp, 1, 1, 1),
    (3, 'Emily Lim', 'student02@tarc.edu.my', @seed_timestamp, '$2y$12$gmBnABH2XXqQAEhOoO1t6O0osC9qm8AbzE4DlTLKqcxSf2TSvg1H6', NULL, @seed_timestamp, @seed_timestamp, 'student', 'active', '25WMR00002', '0111000002', 1, NULL, @seed_timestamp, 1, 1, 1),
    (4, 'Daniel Wong', 'student03@tarc.edu.my', @seed_timestamp, '$2y$12$yztd3WUtVFZZiWsUQo6gwuPREwXX6OceDJuVw5MfdbaFG3fV8nu.a', NULL, @seed_timestamp, @seed_timestamp, 'student', 'active', '25WMR00003', '0111000003', 1, NULL, @seed_timestamp, 1, 1, 1),
    (5, 'Chloe Lee', 'student04@tarc.edu.my', @seed_timestamp, '$2y$12$ZJ.zYf66d0Jx.o0ANkRlJ.WsyYMr9Y2huhvo5qrUz7c/N2eFPIBsK', NULL, @seed_timestamp, @seed_timestamp, 'student', 'active', '25WMR00004', '0111000004', 1, NULL, @seed_timestamp, 1, 1, 1),
    (6, 'Ryan Chan', 'student05@tarc.edu.my', @seed_timestamp, '$2y$12$mKang7njGkP71AO3tL4QHO5XQ8/FbhvpQTYVNWY9yewc.OjQ46VMO', NULL, @seed_timestamp, @seed_timestamp, 'student', 'active', '25WMR00005', '0111000005', 1, NULL, @seed_timestamp, 1, 1, 1),
    (7, 'Sofia Ng', 'student06@tarc.edu.my', @seed_timestamp, '$2y$12$DJ0XACYG9P/QYoWRodfYyOdeX6HNTvRU6lqEQRDkrH.9zULh/LAki', NULL, @seed_timestamp, @seed_timestamp, 'student', 'active', '25WMR00006', '0111000006', 1, NULL, @seed_timestamp, 1, 1, 1),
    (8, 'Amir Hakim', 'student07@tarc.edu.my', @seed_timestamp, '$2y$12$k7PrYhaV5vumFmvvWvJukeFbn3Fr/NOQIEAHFhS/NUU4XCjapXBrG', NULL, @seed_timestamp, @seed_timestamp, 'student', 'active', '25WMR00007', '0111000007', 1, NULL, @seed_timestamp, 1, 1, 1),
    (9, 'Nur Aina', 'student08@tarc.edu.my', @seed_timestamp, '$2y$12$7fFhrH5xDmrI6UTur5xuou1RJL1xX6LawDkZpofU.kP7.vcWYMqqK', NULL, @seed_timestamp, @seed_timestamp, 'student', 'active', '25WMR00008', '0111000008', 1, NULL, @seed_timestamp, 1, 1, 1),
    (10, 'Wong Co Co', 'lecturer01@tarc.edu.my', @seed_timestamp, '$2y$12$8JF7BhnQN0txm.XHMky6AOKY6bOr9XGjPTvT5A2Q8FdF03N6z2SUS', NULL, @seed_timestamp, @seed_timestamp, 'lecturer', 'active', 'P0001', '0122000001', NULL, NULL, @seed_timestamp, 1, NULL, NULL),
    (11, 'Hong Ya Ye', 'lecturer02@tarc.edu.my', @seed_timestamp, '$2y$12$LmvVkFds4CL9bRcyJ.xcheqlxOLKfjeCTlBHIzQxL1fdJjsNXUJo6', NULL, @seed_timestamp, @seed_timestamp, 'lecturer', 'active', 'P0002', '0122000002', NULL, NULL, @seed_timestamp, 1, NULL, NULL),
    (12, 'Chong Kai Leong', 'lecturer03@tarc.edu.my', @seed_timestamp, '$2y$12$cyO8Q31T6und3MXEWzvcJe9NlNd29224.BxMupgXMGH9hP6cKck2m', NULL, @seed_timestamp, @seed_timestamp, 'lecturer', 'active', 'P0003', '0122000003', NULL, NULL, @seed_timestamp, 1, NULL, NULL),
    (13, 'Tan Wei Ming', 'lecturer04@tarc.edu.my', @seed_timestamp, '$2y$12$Dv9DR4eKm/Rdfltoq/l8B.9wqa.2xAREg0EChTkE1d4dkWVgeYAaG', NULL, @seed_timestamp, @seed_timestamp, 'lecturer', 'active', 'P0004', '0122000004', NULL, NULL, @seed_timestamp, 1, NULL, NULL),
    (14, 'Lim Mei Ling', 'lecturer05@tarc.edu.my', @seed_timestamp, '$2y$12$mwVU8nM91wYs3rgrOxtjW.4snQW10c7Dp5F/ningUJCXCnh9KPuEi', NULL, @seed_timestamp, @seed_timestamp, 'lecturer', 'active', 'P0005', '0122000005', NULL, NULL, @seed_timestamp, 1, NULL, NULL),
    (15, 'Arun Kumar', 'lecturer06@tarc.edu.my', @seed_timestamp, '$2y$12$XkYHw1vxJ/lw8h7ucQW96u.yNFXYEGwi3pOMgSqfs911tlWenzXH2', NULL, @seed_timestamp, @seed_timestamp, 'lecturer', 'active', 'P0006', '0122000006', NULL, NULL, @seed_timestamp, 1, NULL, NULL),
    (16, 'Nur Aisyah', 'lecturer07@tarc.edu.my', @seed_timestamp, '$2y$12$.1GAKJ5AiZfj2oHnn26I1uhnsoTp5gwHw3psTe8Mdb2uer08yAN9C', NULL, @seed_timestamp, @seed_timestamp, 'lecturer', 'active', 'P0007', '0122000007', NULL, NULL, @seed_timestamp, 1, NULL, NULL);

INSERT INTO `courses` (`course_id`, `course_code`, `course_name`, `course_type`, `credit_hour`, `year`, `semester`) VALUES
    (1, 'BMCS2003', 'IT Basic', 'Main Course', 4, 'Y1', 'S1'),
    (2, 'BMIT2233', 'Web Design', 'Main Course', 4, 'Y1', 'S1'),
    (3, 'BMIT3325', 'Hardware and Software', 'Main Course', 3, 'Y1', 'S1'),
    (4, 'BMCS4431', 'Programming 1', 'Main Course', 3, 'Y1', 'S1'),
    (5, 'MPU4421', 'English', 'Elective', 2, 'Y1', 'S1'),
    (6, 'COCU4492', 'Swimming', 'Elective', 3, 'Y1', 'S1'),
    (7, 'MPU1221', 'Japanese', 'Elective', 3, 'Y1', 'S1');

INSERT INTO `classes` (`class_id`, `course_id`, `section`, `class_group`, `capacity`, `lecturer_id`, `status`) VALUES
    (1, 1, 'Lecture', 'L1', 80, 10, 'Active'),
    (2, 1, 'Lecture', 'L2', 80, 10, 'Active'),
    (3, 1, 'Practical', 'P1', 25, 10, 'Active'),
    (4, 1, 'Practical', 'P2', 25, 10, 'Active'),
    (5, 1, 'Tutorial', 'T1', 25, 10, 'Active'),
    (6, 1, 'Tutorial', 'T2', 25, 10, 'Active'),
    (7, 2, 'Lecture', 'L1', 80, 11, 'Active'),
    (8, 2, 'Lecture', 'L2', 80, 11, 'Active'),
    (9, 2, 'Practical', 'P1', 25, 11, 'Active'),
    (10, 2, 'Practical', 'P2', 25, 11, 'Active'),
    (11, 2, 'Tutorial', 'T1', 25, 11, 'Active'),
    (12, 2, 'Tutorial', 'T2', 25, 11, 'Active'),
    (13, 3, 'Lecture', 'L1', 80, 12, 'Active'),
    (14, 3, 'Lecture', 'L2', 80, 12, 'Active'),
    (15, 3, 'Practical', 'P1', 25, 12, 'Active'),
    (16, 3, 'Practical', 'P2', 25, 12, 'Active'),
    (17, 3, 'Tutorial', 'T1', 25, 12, 'Active'),
    (18, 3, 'Tutorial', 'T2', 25, 12, 'Active'),
    (19, 4, 'Lecture', 'L1', 80, 13, 'Active'),
    (20, 4, 'Lecture', 'L2', 80, 13, 'Active'),
    (21, 4, 'Practical', 'P1', 25, 13, 'Active'),
    (22, 4, 'Practical', 'P2', 25, 13, 'Active'),
    (23, 4, 'Tutorial', 'T1', 25, 13, 'Active'),
    (24, 4, 'Tutorial', 'T2', 25, 13, 'Active'),
    (25, 5, 'Lecture', 'L1', 80, 14, 'Active'),
    (26, 5, 'Lecture', 'L2', 80, 14, 'Active'),
    (27, 5, 'Tutorial', 'T1', 25, 14, 'Active'),
    (28, 5, 'Tutorial', 'T2', 25, 14, 'Active'),
    (29, 6, 'Practical', 'P1', 25, 15, 'Active'),
    (30, 6, 'Practical', 'P2', 25, 15, 'Active'),
    (31, 6, 'Tutorial', 'T1', 25, 15, 'Active'),
    (32, 6, 'Tutorial', 'T2', 25, 15, 'Active'),
    (33, 7, 'Lecture', 'L1', 80, 16, 'Active'),
    (34, 7, 'Lecture', 'L2', 80, 16, 'Active'),
    (35, 7, 'Tutorial', 'T1', 25, 16, 'Active'),
    (36, 7, 'Tutorial', 'T2', 25, 16, 'Active'),
    (37, 4, 'Lecture', 'L3', 1, 13, 'Active');

INSERT INTO `class_schedules` (`schedule_id`, `class_id`, `start_date`, `day`, `start_time`, `classroom`, `status`) VALUES
    (1, 1, '2026-12-14', 'Monday', '08:00:00', 'LT1', 'Active'),
    (2, 2, '2026-12-14', 'Monday', '10:00:00', 'LT1', 'Active'),
    (3, 3, '2026-12-15', 'Tuesday', '08:00:00', 'LAB1', 'Active'),
    (4, 4, '2026-12-15', 'Tuesday', '10:00:00', 'LAB1', 'Active'),
    (5, 5, '2026-12-16', 'Wednesday', '08:00:00', 'TR1', 'Active'),
    (6, 6, '2026-12-16', 'Wednesday', '09:00:00', 'TR1', 'Active'),
    (7, 7, '2026-12-14', 'Monday', '13:00:00', 'LT2', 'Active'),
    (8, 8, '2026-12-14', 'Monday', '15:00:00', 'LT2', 'Active'),
    (9, 9, '2026-12-15', 'Tuesday', '13:00:00', 'LAB2', 'Active'),
    (10, 10, '2026-12-15', 'Tuesday', '15:00:00', 'LAB2', 'Active'),
    (11, 11, '2026-12-16', 'Wednesday', '10:00:00', 'TR2', 'Active'),
    (12, 12, '2026-12-16', 'Wednesday', '11:00:00', 'TR2', 'Active'),
    (13, 13, '2026-12-17', 'Thursday', '08:00:00', 'LT3', 'Active'),
    (14, 14, '2026-12-17', 'Thursday', '10:00:00', 'LT3', 'Active'),
    (15, 15, '2026-12-18', 'Friday', '08:00:00', 'LAB3', 'Active'),
    (16, 16, '2026-12-18', 'Friday', '10:00:00', 'LAB3', 'Active'),
    (17, 17, '2026-12-16', 'Wednesday', '12:00:00', 'TR3', 'Active'),
    (18, 18, '2026-12-16', 'Wednesday', '13:00:00', 'TR3', 'Active'),
    (19, 19, '2026-12-17', 'Thursday', '13:00:00', 'LT4', 'Active'),
    (20, 20, '2026-12-17', 'Thursday', '15:00:00', 'LT4', 'Active'),
    (21, 21, '2026-12-18', 'Friday', '13:00:00', 'LAB4', 'Active'),
    (22, 22, '2026-12-18', 'Friday', '15:00:00', 'LAB4', 'Active'),
    (23, 23, '2026-12-16', 'Wednesday', '14:00:00', 'TR4', 'Active'),
    (24, 24, '2026-12-16', 'Wednesday', '15:00:00', 'TR4', 'Active'),
    (25, 25, '2026-12-14', 'Monday', '10:00:00', 'LT5', 'Active'),
    (26, 26, '2026-12-14', 'Monday', '08:00:00', 'LT5', 'Active'),
    (27, 27, '2026-12-16', 'Wednesday', '09:00:00', 'TR5', 'Active'),
    (28, 28, '2026-12-16', 'Wednesday', '08:00:00', 'TR5', 'Active'),
    (29, 29, '2026-12-19', 'Saturday', '08:00:00', 'POOL1', 'Active'),
    (30, 30, '2026-12-19', 'Saturday', '13:00:00', 'POOL1', 'Active'),
    (31, 31, '2026-12-19', 'Saturday', '10:00:00', 'TR6', 'Active'),
    (32, 32, '2026-12-19', 'Saturday', '15:00:00', 'TR6', 'Active'),
    (33, 33, '2026-12-15', 'Tuesday', '10:00:00', 'LT7', 'Active'),
    (34, 34, '2026-12-15', 'Tuesday', '08:00:00', 'LT7', 'Active'),
    (35, 35, '2026-12-16', 'Wednesday', '11:00:00', 'TR7', 'Active'),
    (36, 36, '2026-12-16', 'Wednesday', '10:00:00', 'TR7', 'Active'),
    (37, 37, '2026-12-19', 'Saturday', '10:00:00', 'LT4', 'Active');

COMMIT;

SELECT 'users' AS table_name, COUNT(*) AS row_count FROM `users`
UNION ALL SELECT 'courses', COUNT(*) FROM `courses`
UNION ALL SELECT 'classes', COUNT(*) FROM `classes`
UNION ALL SELECT 'class_schedules', COUNT(*) FROM `class_schedules`
UNION ALL SELECT 'enrollment_plans', COUNT(*) FROM `enrollment_plans`
UNION ALL SELECT 'enrollment_selections', COUNT(*) FROM `enrollment_selections`;

