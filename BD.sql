-- ============================================
-- БАЗА ДАННЫХ: Автоматизированное составление расписания
-- ============================================

-- Включаем поддержку внешних ключей (для MySQL)
SET foreign_key_checks = 0;

-- ============================================
-- 1. КАФЕДРЫ (departments)
-- ============================================
CREATE TABLE departments (
    department_id INT AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(255) NOT NULL,

    INDEX idx_department_name (department_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. ДИСЦИПЛИНЫ (disciplines)
-- ============================================
CREATE TABLE disciplines (
    discipline_id INT AUTO_INCREMENT PRIMARY KEY,
    discipline_name VARCHAR(255) NOT NULL,
    department_id INT NOT NULL,

    FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE RESTRICT,
    INDEX idx_discipline_name (discipline_name),
    INDEX idx_department_id (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. ПРЕПОДАВАТЕЛИ (teachers)
-- ============================================
CREATE TABLE teachers (
    teacher_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    department_id INT NOT NULL,

    FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE RESTRICT,
    INDEX idx_teacher_name (full_name),
    INDEX idx_teacher_department (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. УЧЕБНЫЕ ГРУППЫ И ПОТОКИ (groups)
-- ============================================
CREATE TABLE `groups` (
    group_id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(100) NOT NULL,
    student_count INT NOT NULL,
    is_stream BOOLEAN DEFAULT FALSE COMMENT 'TRUE = поток, FALSE = группа',

    INDEX idx_group_name (group_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. АУДИТОРНЫЙ ФОНД (rooms)
-- ============================================
CREATE TABLE rooms (
    room_id INT AUTO_INCREMENT PRIMARY KEY,
    room_name VARCHAR(100) NOT NULL,
    capacity INT NOT NULL,
    equipment JSON NULL COMMENT 'Например: ["projector", "computers", "whiteboard"]',

    INDEX idx_room_name (room_name),
    INDEX idx_room_capacity (capacity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. ВРЕМЕННАЯ СЕТКА / КАЛЕНДАРЬ (time_slots)
-- ============================================
CREATE TABLE time_slots (
    slot_id INT AUTO_INCREMENT PRIMARY KEY,
    day_of_week TINYINT NOT NULL COMMENT '1=Пн, 2=Вт, ..., 6=Сб, 7=Вс',
    week_number INT NOT NULL COMMENT 'Номер учебной недели (1-16), 0 = любая неделя',
    pair_number TINYINT NOT NULL COMMENT 'Номер пары (1, 2, 3...)',
    start_time TIME NOT NULL COMMENT 'Время начала (например, 08:30:00)',
    end_time TIME NOT NULL COMMENT 'Время окончания (например, 10:00:00)',
    academic_hour_duration INT DEFAULT 45 COMMENT 'Длительность академ. часа в минутах',

    INDEX idx_day_week (day_of_week, week_number),
    INDEX idx_pair_number (pair_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. ДОПУСТИМЫЕ ДИСЦИПЛИНЫ ПРЕПОДАВАТЕЛЯ (teacher_disciplines)
-- ============================================
CREATE TABLE teacher_disciplines (
    teacher_id INT NOT NULL,
    discipline_id INT NOT NULL,

    PRIMARY KEY (teacher_id, discipline_id),
    FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id) ON DELETE CASCADE,
    FOREIGN KEY (discipline_id) REFERENCES disciplines(discipline_id) ON DELETE CASCADE,
    INDEX idx_discipline_id (discipline_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 8. УЧЕБНЫЙ ПЛАН И ЗАЯВКИ КАФЕДР (course_requests)
-- ============================================
CREATE TABLE course_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    discipline_id INT NOT NULL,
    group_id INT NOT NULL,
    class_type ENUM('lecture', 'seminar', 'lab') NOT NULL COMMENT 'Вид занятия',
    total_academic_hours INT NOT NULL COMMENT 'Общий объем часов',
    session_duration_pairs TINYINT DEFAULT 1 COMMENT 'Длительность 1 занятия в парах (1 или 2)',
    required_week_type ENUM('all', 'odd', 'even') DEFAULT 'all' COMMENT 'Требуемая неделя',
    preferred_teacher_id INT NULL COMMENT 'Предпочтительный преподаватель',
    requesting_department_id INT NOT NULL COMMENT 'Кафедра, подавшая заявку',
    time_preference_note VARCHAR(255) NULL COMMENT 'Предложения кафедры по времени',

    FOREIGN KEY (discipline_id) REFERENCES disciplines(discipline_id) ON DELETE RESTRICT,
    FOREIGN KEY (group_id) REFERENCES `groups`(group_id) ON DELETE RESTRICT,
    FOREIGN KEY (preferred_teacher_id) REFERENCES teachers(teacher_id) ON DELETE SET NULL,
    FOREIGN KEY (requesting_department_id) REFERENCES departments(department_id) ON DELETE RESTRICT,

    INDEX idx_discipline_group (discipline_id, group_id),
    INDEX idx_class_type (class_type),
    INDEX idx_department_request (requesting_department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 9. ДОСТУПНОСТЬ И ЗАНЯТОСТЬ (entity_availability)
-- ============================================
CREATE TABLE entity_availability (
    availability_id INT AUTO_INCREMENT PRIMARY KEY,
    entity_type ENUM('teacher', 'group', 'room') NOT NULL COMMENT 'Тип сущности',
    entity_id INT NOT NULL COMMENT 'ID преподавателя, группы или аудитории',
    slot_id INT NOT NULL COMMENT 'Ссылка на временной слот',
    is_available BOOLEAN DEFAULT TRUE COMMENT 'TRUE = доступно, FALSE = занято/недоступно',

    FOREIGN KEY (slot_id) REFERENCES time_slots(slot_id) ON DELETE CASCADE,

    -- Уникальный индекс: одна сущность не может иметь дубликатов в одном слоте
    UNIQUE KEY uk_entity_slot (entity_type, entity_id, slot_id),
    INDEX idx_entity_lookup (entity_type, entity_id, is_available),
    INDEX idx_slot_availability (slot_id, is_available)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 10. ПРОЕКТ РАСПИСАНИЯ (schedule)
-- ============================================
CREATE TABLE schedule (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL COMMENT 'Связь с исходной заявкой',
    teacher_id INT NOT NULL,
    room_id INT NOT NULL,
    slot_id INT NOT NULL,
    status ENUM('draft', 'approved', 'conflict') DEFAULT 'draft' COMMENT 'Статус записи',

    FOREIGN KEY (request_id) REFERENCES course_requests(request_id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id) ON DELETE RESTRICT,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE RESTRICT,
    FOREIGN KEY (slot_id) REFERENCES time_slots(slot_id) ON DELETE RESTRICT,

    -- Уникальные индексы для предотвращения коллизий
    UNIQUE KEY uk_teacher_slot (teacher_id, slot_id),
    UNIQUE KEY uk_group_slot (request_id, slot_id),
    UNIQUE KEY uk_room_slot (room_id, slot_id),

    INDEX idx_schedule_status (status),
    INDEX idx_schedule_slot (slot_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Включаем обратно проверку внешних ключей
SET foreign_key_checks = 1;
