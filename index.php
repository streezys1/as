<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Автоматизированное составление расписания</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        h1 { color: #333; }
        table { border-collapse: collapse; width: 100%; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #4CAF50; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .btn { display: inline-block; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 4px; margin: 10px 0; }
        .btn:hover { background: #45a049; }
    </style>
</head>
<body>
    <h1>📚 Автоматизированное составление расписания</h1>
    <a href="scheduler.php" class="btn">🚀 Запустить алгоритм расписания</a>
    <a href="view_schedule.php" class="btn">📅 Посмотреть расписание</a>

    <h2>📋 Заявки кафедр</h2>
    <?php
    try {
        $sql = "
            SELECT cr.request_id, d.discipline_name, g.group_name, cr.class_type,
                   cr.total_academic_hours, cr.session_duration_pairs, cr.required_week_type,
                   t.full_name AS teacher_name, dep.department_name
            FROM course_requests cr
            JOIN disciplines d ON cr.discipline_id = d.discipline_id
            JOIN `groups` g ON cr.group_id = g.group_id
            LEFT JOIN teachers t ON cr.preferred_teacher_id = t.teacher_id
            JOIN departments dep ON cr.requesting_department_id = dep.department_id
            ORDER BY cr.request_id
        ";
        $stmt = $pdo->query($sql);
        $requests = $stmt->fetchAll();
        
        if (count($requests) > 0) {
            echo '<table><tr><th>ID</th><th>Дисциплина</th><th>Группа</th><th>Тип</th><th>Часов</th><th>Пар</th><th>Неделя</th><th>Преподаватель</th><th>Кафедра</th></tr>';
            foreach ($requests as $row) {
                $class_type_ru = ['lecture'=>'Лекция','seminar'=>'Семинар','lab'=>'Лаб.работа'][$row['class_type']] ?? $row['class_type'];
                $week_type_ru = ['all'=>'Все','odd'=>'Числитель','even'=>'Знаменатель'][$row['required_week_type']] ?? $row['required_week_type'];
                echo '<tr>';
                echo '<td>'.$row['request_id'].'</td>';
                echo '<td>'.htmlspecialchars($row['discipline_name']).'</td>';
                echo '<td>'.htmlspecialchars($row['group_name']).'</td>';
                echo '<td>'.$class_type_ru.'</td>';
                echo '<td>'.$row['total_academic_hours'].'</td>';
                echo '<td>'.$row['session_duration_pairs'].'</td>';
                echo '<td>'.$week_type_ru.'</td>';
                echo '<td>'.htmlspecialchars($row['teacher_name'] ?? '—').'</td>';
                echo '<td>'.htmlspecialchars($row['department_name']).'</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p>⚠️ Заявки не найдены.</p>';
        }
    } catch (PDOException $e) {
        echo '<p style="color:red;">Ошибка: '.htmlspecialchars($e->getMessage()).'</p>';
    }
    ?>
    
    <h2>👨‍🏫 Преподаватели</h2>
    <?php
    try {
        $sql = "
            SELECT t.teacher_id, t.full_name, d.department_name, COUNT(td.discipline_id) AS disciplines_count
            FROM teachers t
            JOIN departments d ON t.department_id = d.department_id
            LEFT JOIN teacher_disciplines td ON t.teacher_id = td.teacher_id
            GROUP BY t.teacher_id
            ORDER BY t.full_name
        ";
        $stmt = $pdo->query($sql);
        $teachers = $stmt->fetchAll();
        
        echo '<table><tr><th>ID</th><th>ФИО</th><th>Кафедра</th><th>Дисциплин</th></tr>';
        foreach ($teachers as $row) {
            echo '<tr>';
            echo '<td>'.$row['teacher_id'].'</td>';
            echo '<td>'.htmlspecialchars($row['full_name']).'</td>';
            echo '<td>'.htmlspecialchars($row['department_name']).'</td>';
            echo '<td>'.$row['disciplines_count'].'</td>';
            echo '</tr>';
        }
        echo '</table>';
    } catch (PDOException $e) {
        echo '<p style="color:red;">Ошибка: '.htmlspecialchars($e->getMessage()).'</p>';
    }
    ?>
</body>
</html>