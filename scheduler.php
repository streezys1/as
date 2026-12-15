<?php
require_once 'config.php';
echo "<h1>🚀 Составление расписания</h1>";

/* ---------- 1. Загружаем справочники в память ---------- */

// Все слоты, сгруппированные по (неделя, день) -> [пара => slot_id]
$slots = $pdo->query("SELECT slot_id, day_of_week, week_number, pair_number FROM time_slots ORDER BY week_number, day_of_week, pair_number")->fetchAll();
$days = [];          // $days[неделя][день] = [1=>slot, 2=>slot, 3=>slot]
$slotInfo = [];      // $slotInfo[slot_id] = ['week'=>, 'day'=>, 'pair'=>]
foreach ($slots as $s) {
    $days[$s['week_number']][$s['day_of_week']][$s['pair_number']] = (int)$s['slot_id'];
    $slotInfo[$s['slot_id']] = $s;
}

// Аудитории: вместимость и оборудование
$rooms = $pdo->query("SELECT room_id, capacity, equipment FROM rooms")->fetchAll();

// Кто какие дисциплины ведёт
$canTeach = [];
foreach ($pdo->query("SELECT teacher_id, discipline_id FROM teacher_disciplines") as $r) {
    $canTeach[$r['discipline_id']][] = (int)$r['teacher_id'];
}

/* ---------- 2. Собираем ВСЮ занятость в множества ---------- */
// busy_teacher[slot_id], busy_group[slot_id], busy_room[slot_id]
$busyT = $busyG = $busyR = [];

// Занятость из уже существующего расписания (если перезапускаем)
foreach ($pdo->query("SELECT s.slot_id, s.teacher_id, s.room_id, cr.group_id FROM schedule s JOIN course_requests cr ON s.request_id=cr.request_id") as $r) {
    $busyT[$r['slot_id']] = true; $busyR[$r['slot_id']] = true; $busyG[$r['group_id']][$r['slot_id']] = true;
}
// Выходные/недоступность из entity_availability
foreach ($pdo->query("SELECT entity_type, entity_id, slot_id FROM entity_availability WHERE is_available=0") as $r) {
    if ($r['entity_type']=='teacher') $busyT[$r['slot_id']] = true; // упрощённо: слот помечен занятым глобально для проверки ниже
    if ($r['entity_type']=='group')   $busyG[$r['entity_id']][$r['slot_id']] = true;
    if ($r['entity_type']=='room')    $busyR[$r['slot_id']] = true;
}
// Но выходные конкретного преподавателя надо хранить отдельно, иначе слот станет занят для всех.
// Поэтому пересчитаем корректно:
$busyT = $busyR = $busyG = [];
foreach ($pdo->query("SELECT s.slot_id, s.teacher_id, s.room_id, cr.group_id FROM schedule s JOIN course_requests cr ON s.request_id=cr.request_id") as $r) {
    $busyT[$r['teacher_id']][$r['slot_id']] = true;
    $busyR[$r['room_id']][$r['slot_id']] = true;
    $busyG[$r['group_id']][$r['slot_id']] = true;
}
foreach ($pdo->query("SELECT entity_type, entity_id, slot_id FROM entity_availability WHERE is_available=0") as $r) {
    if ($r['entity_type']=='teacher') $busyT[$r['entity_id']][$r['slot_id']] = true;
    if ($r['entity_type']=='group')   $busyG[$r['entity_id']][$r['slot_id']] = true;
    if ($r['entity_type']=='room')    $busyR[$r['entity_id']][$r['slot_id']] = true;
}

/* ---------- 3. Вспомогательные функции ---------- */
function isFree($map, $id, $slot) { return !isset($map[$id][$slot]); }

// Подходящая свободная аудитория для набора слотов
function pickRoom($rooms, $busyR, $slotIds, $need, $students) {
    foreach ($rooms as $rm) {
        if ($rm['capacity'] < $students) continue;
        $eq = json_decode($rm['equipment'] ?? '[]', true) ?: [];
        if ($need === 'computers' && !in_array('computers', $eq)) continue;
        $ok = true;
        foreach ($slotIds as $s) if (isset($busyR[$rm['room_id']][$s])) { $ok=false; break; }
        if ($ok) return $rm['room_id'];
    }
    return null;
}

/* ---------- 4. Основной цикл по заявкам ---------- */
$requests = $pdo->query("SELECT * FROM course_requests ORDER BY request_id")->fetchAll();
$groupSize = [];
foreach ($pdo->query("SELECT group_id, student_count FROM `groups`") as $g) $groupSize[$g['group_id']] = (int)$g['student_count'];

$pdo->exec("DELETE FROM schedule"); // чистим старое расписание (для чистого запуска)
$busyT = $busyR = $busyG = []; // сброс после очистки

$ins = $pdo->prepare("INSERT INTO schedule (request_id, teacher_id, room_id, slot_id, status) VALUES (?,?,?,?, 'draft')");
$report = [];

foreach ($requests as $req) {
    $gid = (int)$req['group_id'];
    $did = (int)$req['discipline_id'];
    $dur = max(1, (int)$req['session_duration_pairs']);
    $numSessions = (int)round($req['total_academic_hours'] / ($dur * 2)); // 1 пара = 2 акад часа
    $needEq = ($req['class_type'] === 'lab') ? 'computers' : null;

    // Кандидаты-преподаватели
    $teachers = [];
    if ($req['preferred_teacher_id']) $teachers[] = (int)$req['preferred_teacher_id'];
    foreach (($canTeach[$did] ?? []) as $t) if (!in_array($t, $teachers)) $teachers[] = $t;
    if (!$teachers) { $report[] = "Заявка {$req['request_id']}: нет преподавателя по дисциплине"; continue; }

    $placed = 0;
    // Перебираем недели и дни
    for ($w = 1; $w <= 2 && $placed < $numSessions; $w++) {
        for ($d = 1; $d <= 5 && $placed < $numSessions; $d++) {
            if (empty($days[$w][$d])) continue;
            $pairsOfDay = $days[$w][$d];
            // Стартовые пары для занятия длительностью $dur
            for ($start = 1; $start <= 3 && $placed < $numSessions; $start++) {
                $slotIds = [];
                $valid = true;
                for ($k = 0; $k < $dur; $k++) {
                    $p = $start + $k;
                    if ($p > 3 || empty($pairsOfDay[$p])) { $valid = false; break; }
                    $slotIds[] = $pairsOfDay[$p];
                }
                if (!$valid) continue;

                // Ищем преподавателя, свободного во всех слотах
                $chosenT = null;
                foreach ($teachers as $t) {
                    $free = true;
                    foreach ($slotIds as $s) if (isset($busyT[$t][$s])) { $free=false; break; }
                    if ($free) { $chosenT = $t; break; }
                }
                if (!$chosenT) continue;

                // Группа свободна во всех слотах?
                $gFree = true;
                foreach ($slotIds as $s) if (isset($busyG[$gid][$s])) { $gFree=false; break; }
                if (!$gFree) continue;

                // Аудитория
                $room = pickRoom($rooms, $busyR, $slotIds, $needEq, $groupSize[$gid]);
                if (!$room) continue;

                // Всё ок — фиксируем
                foreach ($slotIds as $s) {
                    $ins->execute([$req['request_id'], $chosenT, $room, $s]);
                    $busyT[$chosenT][$s] = true;
                    $busyR[$room][$s] = true;
                    $busyG[$gid][$s] = true;
                }
                $placed++;
            }
        }
    }

    if ($placed < $numSessions) {
        $report[] = "Заявка {$req['request_id']} (группа $gid, {$req['class_type']}): размещено $placed из $numSessions занятий";
    }
}

/* ---------- 5. Отчёт ---------- */
echo "<h2>✅ Готово</h2>";
echo "<p>Всего заявок: <b>" . count($requests) . "</b></p>";
if ($report) {
    echo "<p style='color:#b00'>⚠️ Проблемные заявки (" . count($report) . "):</p><ul>";
    foreach ($report as $line) echo "<li>$line</li>";
    echo "</ul>";
} else {
    echo "<p style='color:green'>Все заявки размещены полностью!</p>";
}
$count = $pdo->query("SELECT COUNT(*) c FROM schedule")->fetch()['c'];
echo "<p>Записей в расписании: <b>$count</b></p>";
echo "<p><a href='index.php'>← Назад</a></p>";
?>