
<?php
require_once __DIR__ . '/../includes/db.php';

// Получаем ID студента
$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$studentId || $studentId <= 0) {
    http_response_code(400);
    die('Некорректный ID студента.');
}

// Получаем информацию о студенте
$studentStmt = $pdo->prepare("
    SELECT id, last_name, first_name, middle_name, group_id
    FROM student
    WHERE id = :id
");

$studentStmt->execute(['id' => $studentId]);
$student = $studentStmt->fetch();

if (!$student) {
    http_response_code(404);
    die('Студент не найден.');
}

// Проверяем, есть ли у студента результаты
$gradesStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM grade
    WHERE student_id = :student_id
");

$gradesStmt->execute(['student_id' => $studentId]);
$gradesCount = (int)$gradesStmt->fetchColumn();

$error = '';

// Удаление выполняется только после подтверждения через POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($gradesCount > 0) {
        $error = 'Нельзя удалить студента: у него есть результаты экзаменов или зачётов.';
    } else {
        $deleteStmt = $pdo->prepare("
            DELETE FROM student
            WHERE id = :id
        ");

        $deleteStmt->execute(['id' => $studentId]);

        header('Location: ../index.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Удаление студента</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <h1>Удаление студента</h1>

    <p>
        Студент:
        <strong>
            <?= htmlspecialchars($student['last_name'] . ' ' .
                $student['first_name'] . ' ' .
                ($student['middle_name'] ?? '')) ?>
        </strong>
    </p>

    <?php if ($error !== ''): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <?php if ($gradesCount > 0): ?>

        <p>
            У этого студента найдено результатов:
            <?= $gradesCount ?>.
        </p>

        <p>
            Сначала необходимо разобраться с его результатами.
            Удаление студента сейчас недоступно.
        </p>

    <?php else: ?>

        <p>Вы действительно хотите удалить этого студента?</p>

        <form method="POST" action="delete.php?id=<?= (int)$studentId ?>">
            <button type="submit">Да, удалить студента</button>
        </form>

    <?php endif; ?>

    <p>
        <a href="../index.php">Вернуться к списку студентов</a>
    </p>

</body>
</html>
