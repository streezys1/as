<?php
require_once 'config.php';
echo "=== Генерация слотов на 2 недели ===\n";

$pdo->exec("DELETE FROM time_slots");
$pdo->exec("DELETE FROM entity_availability");

$weeks = 2; $days = 5; $pairs = 3; $dur = 45;
$times = [['09:00:00','10:30:00'],['10:45:00','12:15:00'],['12:30:00','14:00:00']];

$stmt = $pdo->prepare("INSERT INTO time_slots (day_of_week, week_number, pair_number, start_time, end_time, academic_hour_duration) VALUES (?,?,?,?,?,?)");
$n = 0;
for ($w=1; $w<=$weeks; $w++)
  for ($d=1; $d<=$days; $d++)
    for ($p=1; $p<=$pairs; $p++) {
      $stmt->execute([$d,$w,$p,$times[$p-1][0],$times[$p-1][1],$dur]);
      $n++;
    }
echo "Создано слотов: $n\n";

$pdo->exec("INSERT INTO entity_availability (entity_type, entity_id, slot_id, is_available) SELECT 'teacher',1,slot_id,0 FROM time_slots WHERE day_of_week IN (4,5)");
$pdo->exec("INSERT INTO entity_availability (entity_type, entity_id, slot_id, is_available) SELECT 'teacher',2,slot_id,0 FROM time_slots WHERE day_of_week IN (4,5)");
$pdo->exec("INSERT INTO entity_availability (entity_type, entity_id, slot_id, is_available) SELECT 'teacher',5,slot_id,0 FROM time_slots WHERE day_of_week=3");
$pdo->exec("INSERT INTO entity_availability (entity_type, entity_id, slot_id, is_available) SELECT 'teacher',6,slot_id,0 FROM time_slots WHERE day_of_week=3");
echo "Выходы заданы.\n=== Готово ===\n";
?>