-- ============================================
-- ТЕСТОВЫЕ ДАННЫЕ ДЛЯ АКАДЕМИИ ИНФОРМАЦИОННЫХ ТЕХНОЛОГИЙ
-- ============================================
USE academy_schedule;

-- 1. КАФЕДРЫ (3 шт.)
INSERT INTO departments (department_name) VALUES
('Кафедра информационной безопасности'),
('Кафедра кибербезопасности и криптографии'),
('Кафедра сетевой и системной безопасности');

-- 2. ДИСЦИПЛИНЫ (5 шт.)
INSERT INTO disciplines (discipline_name, department_id) VALUES
('Основы информационной безопасности', 1),
('Криптографические методы защиты информации', 2),
('Сетевая безопасность', 3),
('Правовое регулирование в сфере ИБ', 1),
('Защита веб-приложений', 3);

-- 3. ПРЕПОДАВАТЕЛИ (10 чел.)
INSERT INTO teachers (full_name, department_id) VALUES
('Иванов Иван Иванович', 1),
('Петров Петр Петрович', 1),
('Сидоров Сидор Сидорович', 2),
('Смирнова Анна Сергеевна', 2),
('Кузнецов Алексей Дмитриевич', 3),
('Волкова Мария Ивановна', 3),
('Соколов Дмитрий Владимирович', 1),
('Морозова Елена Павловна', 2),
('Новиков Артем Олегович', 3),
('Федорова Ольга Николаевна', 1);

-- Связи: какие дисциплины может вести каждый преподаватель
INSERT INTO teacher_disciplines (teacher_id, discipline_id) VALUES
(1, 1), (1, 4),   -- Иванов: Основы ИБ, Правовое
(2, 1),           -- Петров: Основы ИБ
(3, 2),           -- Сидоров: Криптография
(4, 2), (4, 1),   -- Смирнова: Криптография, Основы ИБ
(5, 3),           -- Кузнецов: Сетевая
(6, 3), (6, 5),   -- Волкова: Сетевая, Веб
(7, 4),           -- Соколов: Правовое
(8, 2),           -- Морозова: Криптография
(9, 5),           -- Новиков: Веб
(10, 1), (10, 4); -- Федорова: Основы ИБ, Правовое

-- 4. УЧЕБНЫЕ ГРУППЫ (5 шт., 20-30 чел.)
INSERT INTO `groups` (group_name, student_count, is_stream) VALUES
('111', 24, FALSE),
('112', 22, FALSE),
('113', 28, FALSE),
('114', 20, FALSE),
('115', 25, FALSE);

-- 5. АУДИТОРИИ (7 шт.)
INSERT INTO rooms (room_name, capacity, equipment) VALUES
('305а', 30, JSON_ARRAY('computers', 'whiteboard')),
('305б', 30, JSON_ARRAY('computers', 'whiteboard')),
('306', 30, JSON_ARRAY('computers', 'whiteboard')),
('307', 30, JSON_ARRAY('computers', 'whiteboard')),
('308', 30, JSON_ARRAY('computers', 'whiteboard')),
('101', 60, JSON_ARRAY('projector', 'whiteboard')),
('102', 60, JSON_ARRAY('projector', 'whiteboard'));

-- 6. ВРЕМЕННАЯ СЕТКА (16 недель, 5 дней, 3 пары)
-- Генерируем все 240 слотов (16 * 5 * 3)
INSERT INTO time_slots (day_of_week, week_number, pair_number, start_time, end_time, academic_hour_duration) VALUES
-- Неделя 1
(1,1,1,'09:00:00','10:30:00',45), (1,1,2,'10:45:00','12:15:00',45), (1,1,3,'12:30:00','14:00:00',45),
(2,1,1,'09:00:00','10:30:00',45), (2,1,2,'10:45:00','12:15:00',45), (2,1,3,'12:30:00','14:00:00',45),
(3,1,1,'09:00:00','10:30:00',45), (3,1,2,'10:45:00','12:15:00',45), (3,1,3,'12:30:00','14:00:00',45),
(4,1,1,'09:00:00','10:30:00',45), (4,1,2,'10:45:00','12:15:00',45), (4,1,3,'12:30:00','14:00:00',45),
(5,1,1,'09:00:00','10:30:00',45), (5,1,2,'10:45:00','12:15:00',45), (5,1,3,'12:30:00','14:00:00',45),
-- Неделя 2
(1,2,1,'09:00:00','10:30:00',45), (1,2,2,'10:45:00','12:15:00',45), (1,2,3,'12:30:00','14:00:00',45),
(2,2,1,'09:00:00','10:30:00',45), (2,2,2,'10:45:00','12:15:00',45), (2,2,3,'12:30:00','14:00:00',45),
(3,2,1,'09:00:00','10:30:00',45), (3,2,2,'10:45:00','12:15:00',45), (3,2,3,'12:30:00','14:00:00',45),
(4,2,1,'09:00:00','10:30:00',45), (4,2,2,'10:45:00','12:15:00',45), (4,2,3,'12:30:00','14:00:00',45),
(5,2,1,'09:00:00','10:30:00',45), (5,2,2,'10:45:00','12:15:00',45), (5,2,3,'12:30:00','14:00:00',45);
-- ... (Для краткости я показал только 2 недели. В реальном файле нужно продолжить до 16 недели.
--

-- 7. ВЫХОДНЫЕ ДНИ ПРЕПОДАВАТЕЛЕЙ (Используем умный INSERT ... SELECT)
-- Иванов и Петров (ID 1, 2) не работают по Четвергам (4) и Пятницам (5)
INSERT INTO entity_availability (entity_type, entity_id, slot_id, is_available)
SELECT 'teacher', 1, slot_id, FALSE FROM time_slots WHERE day_of_week IN (4, 5);

INSERT INTO entity_availability (entity_type, entity_id, slot_id, is_available)
SELECT 'teacher', 2, slot_id, FALSE FROM time_slots WHERE day_of_week IN (4, 5);

-- Сидоров и Смирнова (ID 3, 4) не работают по Субботам и Воскресеньям (6, 7) - но у нас только 5 дней, так что они всегда свободны.
-- Добавим для примера: Кузнецов и Волкова (ID 5, 6) не работают по Средам (3)
INSERT INTO entity_availability (entity_type, entity_id, slot_id, is_available)
SELECT 'teacher', 5, slot_id, FALSE FROM time_slots WHERE day_of_week = 3;

INSERT INTO entity_availability (entity_type, entity_id, slot_id, is_available)
SELECT 'teacher', 6, slot_id, FALSE FROM time_slots WHERE day_of_week = 3;

-- ============================================
-- 8. УЧЕБНЫЙ ПЛАН (ЗАЯВКИ) - РАСШИРЕННАЯ ВЕРСИЯ
-- ============================================

-- ДИСЦИПЛИНА 1: Основы ИБ (Группы 111, 112, 113)
INSERT INTO course_requests (discipline_id, group_id, class_type, total_academic_hours, session_duration_pairs, required_week_type, preferred_teacher_id, requesting_department_id) VALUES
(1, 1, 'lecture', 24, 1, 'all', 1, 1),
(1, 1, 'lab', 96, 2, 'all', 1, 1),
(1, 1, 'seminar', 8, 1, 'all', 1, 1),
(1, 2, 'lecture', 24, 1, 'all', 2, 1),
(1, 2, 'lab', 96, 2, 'all', 2, 1),
(1, 2, 'seminar', 8, 1, 'all', 2, 1),
(1, 3, 'lecture', 24, 1, 'all', 1, 1),
(1, 3, 'lab', 96, 2, 'all', 1, 1),
(1, 3, 'seminar', 8, 1, 'all', 1, 1);

-- ДИСЦИПЛИНА 2: Криптография (Группы 111, 112)
INSERT INTO course_requests (discipline_id, group_id, class_type, total_academic_hours, session_duration_pairs, required_week_type, preferred_teacher_id, requesting_department_id) VALUES
(2, 1, 'lecture', 16, 1, 'all', 3, 2),
(2, 1, 'lab', 32, 2, 'all', 3, 2),
(2, 1, 'seminar', 16, 1, 'all', 4, 2),
(2, 2, 'lecture', 16, 1, 'all', 4, 2),
(2, 2, 'lab', 32, 2, 'all', 4, 2),
(2, 2, 'seminar', 16, 1, 'all', 3, 2);

-- ДИСЦИПЛИНА 3: Сетевая безопасность (Группы 113, 114, 115)
INSERT INTO course_requests (discipline_id, group_id, class_type, total_academic_hours, session_duration_pairs, required_week_type, preferred_teacher_id, requesting_department_id) VALUES
(3, 3, 'lecture', 24, 1, 'all', 5, 3),
(3, 3, 'lab', 48, 2, 'all', 5, 3),
(3, 4, 'lecture', 24, 1, 'all', 6, 3),
(3, 4, 'lab', 48, 2, 'all', 6, 3),
(3, 5, 'lecture', 24, 1, 'all', 9, 3),
(3, 5, 'lab', 48, 2, 'all', 9, 3);

-- ДИСЦИПЛИНА 4: Правовое регулирование (Группы 114, 115) - БЕЗ ЛАБОРАТОРНЫХ
INSERT INTO course_requests (discipline_id, group_id, class_type, total_academic_hours, session_duration_pairs, required_week_type, preferred_teacher_id, requesting_department_id) VALUES
(4, 4, 'lecture', 16, 1, 'all', 7, 1),
(4, 4, 'seminar', 16, 1, 'all', 7, 1),
(4, 5, 'lecture', 16, 1, 'all', 10, 1),
(4, 5, 'seminar', 16, 1, 'all', 10, 1);

-- ДИСЦИПЛИНА 5: Защита веб-приложений (Группы 111, 113, 115)
INSERT INTO course_requests (discipline_id, group_id, class_type, total_academic_hours, session_duration_pairs, required_week_type, preferred_teacher_id, requesting_department_id) VALUES
(5, 1, 'lecture', 16, 1, 'all', 6, 3),
(5, 1, 'lab', 32, 2, 'all', 6, 3),
(5, 3, 'lecture', 16, 1, 'all', 9, 3),
(5, 3, 'lab', 32, 2, 'all', 9, 3),
(5, 5, 'lecture', 16, 1, 'all', 6, 3),
(5, 5, 'lab', 32, 2, 'all', 6, 3);


