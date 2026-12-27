<?php

require_once __DIR__ . '/../includes/db.php';

// Получаем ID результата
$gradeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$gradeId || $gradeId < 1) {
    http_response_code(400);
    die('Некорректный ID результата.');
}

// Получаем информацию о результате
$stmt = $pdo->prepare("
    SELECT
        grade.id,
        grade.student_id,
        grade.control_type,
        discipline.name AS discipline_name,
        curriculum.semester,
        student.last_name,
        student.first_name,
        student.middle_name
    FROM grade
    JOIN curriculum ON grade.curriculum_id = curriculum.id
    JOIN discipline ON curriculum.discipline_id = discipline.id
    JOIN student ON grade.student_id = student.id
    WHERE grade.id = :id
");

$stmt->execute([
    'id' => $gradeId
]);

$grade = $stmt->fetch();

if (!$grade) {
    http_response_code(404);
    die('Результат не найден.');
}

// Обрабатываем подтверждение удаления
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $deleteStmt = $pdo->prepare("
        DELETE FROM grade
        WHERE id = :id
    ");

    $deleteStmt->execute([
        'id' => $gradeId
    ]);

    header(
        'Location: index.php?student_id=' . $grade['student_id']
    );
    exit;
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление результата</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <h1>Удаление результата</h1>

    <p>Вы действительно хотите удалить этот результат?</p>

    <p>
        <strong>Студент:</strong>
        <?= htmlspecialchars(
            $grade['last_name'] . ' ' .
            $grade['first_name'] . ' ' .
            ($grade['middle_name'] ?? '')
        ) ?>
    </p>

    <p>
        <strong>Дисциплина:</strong>
        <?= htmlspecialchars($grade['discipline_name']) ?>
    </p>

    <p>
        <strong>Семестр:</strong>
        <?= htmlspecialchars((string)$grade['semester']) ?>
    </p>

    <p>
        <strong>Вид контроля:</strong>
        <?= $grade['control_type'] === 'exam' ? 'Экзамен' : 'Зачёт' ?>
    </p>

    <form method="POST">
        <button type="submit">Да, удалить результат</button>
    </form>

    <p>
        <a href="index.php?student_id=<?= $grade['student_id'] ?>">
            Отмена
        </a>
    </p>

</body>
</html>