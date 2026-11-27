
<?php

$host = '127.0.0.1';
$dbname = 'booknest';
$username = 'root';
$password = '';

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {

    error_log($e->getMessage());

    die('Không thể kết nối database BookNest. Hãy kiểm tra MySQL và db.php.');
}
