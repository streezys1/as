<?php
$host = 'localhost';
$dbname = 'academy_schedule';
$username = 'root';
$password = '';

// На Linux XAMPP использует сокет, на Windows — обычный TCP
$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
if (PHP_OS_FAMILY === 'Linux') {
    $dsn .= ';unix_socket=/opt/lampp/var/mysql/mysql.sock';
}

try {
    $pdo = new PDO(
        $dsn,
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}
?>