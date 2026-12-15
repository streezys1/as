<?php
require_once 'config.php';

// Получаем все группы
$groups = $pdo->query("SELECT group_id, group_name FROM `groups` ORDER BY group_name")->fetchAll();

// Если выбрана конкретная группа — показываем только её, иначе все
$selectedGroup = isset($_GET['group']) ? (int)$_GET['group'] : null;

$dayNames = [1=>'Понедельник', 2=>'Вторник', 3=>'Среда', 4=>'Четверг', 5=>'Пятница'];
$pairTimes = [1=>'09:00–10:30', 2=>'10:45–12:15', 3=>'12:30–14:00'];
$typeColors = ['lecture'=>'#e3f2fd','lab'=>'#fff3e0','seminar'=>'#e8f5e9'];
$typeNames = ['lecture'=>'Лек','lab'=>'Лаб','seminar'=>'Сем'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Расписание учебных занятий</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background: #f5f5f5; }
        h1 { color: #333; }
        .controls { margin-bottom: 20px; }
        .controls select, .controls button { padding: 8px 12px; font-size: 14px; }
        .controls button { background: #4CAF50; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .controls button:hover { background: #45a049; }
        .group-block { background: white; padding: 20px; margin-bottom: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .group-block h2 { margin-top: 0; color: #1976d2; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: center; vertical-align: top; }
        th { background: #1976d2; color: white; }
        .pair-cell { background: #f0f0f0; font-weight: bold; width: 120px; }
        .lesson { padding: 6px; margin: 2px 0; border-radius: 4px; font-size: 13px; text-align: left; }
        .lesson .disc { font-weight: bold; }
        .lesson .meta { font-size: 11px; color: #666; }
        .empty { color: #bbb; font-style: italic; }
        a.btn { display: inline-block; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 4px; margin-right: 10px; }
        a.btn:hover { background: #45a049; }
    </style>
</head>
<body>
    <h1>📅 Расписание учебных занятий</h1>
    <a href="index.php" class="btn">← К заявкам</a>
    <a href="scheduler.php" class="btn">🔄 Пересоставить</a>
    
    <div class="controls">
        <form method="get">
            <label><b>Показать группу:</b></label>
            <select name="group">
                <option value="">— Все группы —</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= $g['group_id'] ?>" <?= $selectedGroup==$g['group_id']?'selected':'' ?>>
                        <?= htmlspecialchars($g['group_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Показать</button>
        </form>
    </div>
    
    <?php
    // Загружаем расписание с JOIN-ами
    $sql = "
        SELECT s.slot_id, s.request_id, s.teacher_id, s.room_id,
               ts.week_number, ts.day_of_week, ts.pair_number,
               cr.group_id, cr.class_type,
               d.discipline_name,
               t.full_name AS teacher_name,
               r.room_name
        FROM schedule s
        JOIN time_slots ts ON s.slot_id = ts.slot_id
        JOIN course_requests cr ON s.request_id = cr.request_id
        JOIN disciplines d ON cr.discipline_id = d.discipline_id
        JOIN teachers t ON s.teacher_id = t.teacher_id
        JOIN rooms r ON s.room_id = r.room_id
        ORDER BY cr.group_id, ts.week_number, ts.day_of_week, ts.pair_number
    ";
    $rows = $pdo->query($sql)->fetchAll();
    
    // Группируем данные: $schedule[группа][неделя][день][пара] = [массив занятий]
    $schedule = [];
    foreach ($rows as $r) {
        $gid = $r['group_id'];
        $w = $r['week_number'];
        $d = $r['day_of_week'];
        $p = $r['pair_number'];
        $schedule[$gid][$w][$d][$p][] = $r;
    }
    
    // Определяем, какие группы показывать
    $groupsToShow = $selectedGroup ? array_filter($groups, fn($g)=>$g['group_id']==$selectedGroup) : $groups;
    
    foreach ($groupsToShow as $grp):
        $gid = $grp['group_id'];
        $gname = htmlspecialchars($grp['group_name']);
        if (empty($schedule[$gid])) {
            echo "<div class='group-block'><h2>Группа $gname</h2><p class='empty'>Расписание не составлено</p></div>";
            continue;
        }
        ?>
        <div class="group-block">
            <h2>👥 Группа <?= $gname ?></h2>
            <?php foreach ([1,2] as $week): // показываем 2 недели ?>
                <h3>📆 Неделя <?= $week ?></h3>
                <table>
                    <tr>
                        <th>Пара / Время</th>
                        <?php foreach ($dayNames as $dn): ?><th><?= $dn ?></th><?php endforeach; ?>
                    </tr>
                    <?php foreach ($pairTimes as $pnum => $ptime): ?>
                        <tr>
                            <td class="pair-cell">
                                <div><b><?= $pnum ?> пара</b></div>
                                <div style="font-size:11px;color:#666"><?= $ptime ?></div>
                            </td>
                            <?php foreach ([1,2,3,4,5] as $day): 
                                $lessons = $schedule[$gid][$week][$day][$pnum] ?? [];
                            ?>
                                <td>
                                    <?php if ($lessons): 
                                        foreach ($lessons as $les): 
                                            $bg = $typeColors[$les['class_type']] ?? '#fff';
                                    ?>
                                        <div class="lesson" style="background:<?= $bg ?>">
                                            <div class="disc"><?= htmlspecialchars($les['discipline_name']) ?></div>
                                            <div class="meta">
                                                👤 <?= htmlspecialchars($les['teacher_name']) ?><br>
                                                🚪 ауд. <?= htmlspecialchars($les['room_name']) ?><br>
                                                <b><?= $typeNames[$les['class_type']] ?? $les['class_type'] ?></b>
                                            </div>
                                        </div>
                                    <?php endforeach;
                                    else: ?>
                                        <span class="empty">—</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endforeach; ?>
        </div>
        <?php
    endforeach;
    ?>
</body>
</html>