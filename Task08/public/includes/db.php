
<?php
$dbPath = __DIR__ . '/../../data/students.db';
try {
    $pdo = new PDO('sqlite:' . $dbPath);
    // Включаем обработку ошибок через исключения
    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );
    // Результаты запросов будут возвращаться как ассоциативные массивы
    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );
    // Включаем проверку внешних ключей SQLite
    $pdo->exec('PRAGMA foreign_keys = ON');
} catch (PDOException $e) {
    die('Ошибка подключения к базе данных: ' . $e->getMessage());
}
