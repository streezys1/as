# Система автоматизированного составления расписания

## Требования
- Windows 10/11
- XAMPP 8.x (https://www.apachefriends.org/)
- Браузер (Chrome/Firefox/Edge)

## Установка (локально, без интернета)

### 1. Установить XAMPP
Скачать с официального сайта и установить в `C:\xampp`.
Запустить Apache и MySQL через XAMPP Control Panel.

### 2. Развернуть проект
Скопировать папку `academy_schedule` в `C:\xampp\htdocs\`.

### 3. Создать базу данных
Открыть http://localhost/phpmyadmin
- Логин: root, пароль: (пустой)
- Создать БД `academy_schedule` с кодировкой `utf8mb4_unicode_ci`

### 4. Импортировать данные
В phpMyAdmin выбрать БД `academy_schedule` → вкладка "Импорт":
- Импортировать `BD.sql` (создаст таблицы)
- Импортировать `seed1.sql` (заполнит данные)

### 5. Сгенерировать временные слоты
Открыть в браузере: http://localhost/academy_schedule/generate_slots.php

### 6. Запустить алгоритм
Открыть: http://localhost/academy_schedule/scheduler.php

### 7. Открыть приложение
- Главная: http://localhost/academy_schedule/index.php
- Расписание: http://localhost/academy_schedule/view_schedule.php
- API: http://localhost/academy_schedule/api.php?action=schedule

## API Endpoints

Все запросы — GET, ответ в JSON.

- `?action=requests` — заявки кафедр
- `?action=teachers` — преподаватели
- `?action=groups` — группы
- `?action=rooms` — аудитории
- `?action=schedule` — расписание (опционально `&group=1`)
- `?action=generate` — сгенерировать слоты
- `?action=run_scheduler` — запустить алгоритм

## Работа без интернета
После установки XAMPP и импорта БД приложение работает полностью офлайн.
Интернет нужен только для первоначальной установки XAMPP.

## Данные
Все данные в проекте — синтетические, вымышленные.
Реальные персональные данные не используются.