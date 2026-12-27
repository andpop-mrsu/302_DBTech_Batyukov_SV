
<?php
require_once __DIR__ . '/includes/db.php';

// Получаем список групп для выпадающего списка
$groupsStmt = $pdo->query("
    SELECT id, number
    FROM study_group
    ORDER BY number
");

$groups = $groupsStmt->fetchAll();

// Получаем выбранную группу из адресной строки
$selectedGroup = filter_input(INPUT_GET, 'group_id', FILTER_VALIDATE_INT);

// Формируем запрос студентов
$sql = "
    SELECT
        student.id,
        student.last_name,
        student.first_name,
        student.middle_name,
        study_group.number AS group_number,
        direction.name AS direction_name
    FROM student
    JOIN study_group
        ON student.group_id = study_group.id
    JOIN direction
        ON study_group.direction_id = direction.id
";

$params = [];

if ($selectedGroup !== false && $selectedGroup !== null && $selectedGroup > 0) {
    $sql .= " WHERE study_group.id = :group_id";
    $params['group_id'] = $selectedGroup;
}

$sql .= "
    ORDER BY
        study_group.number,
        student.last_name,
        student.first_name
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Список студентов</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <h1>Список студентов</h1>

    <form method="GET" action="index.php">
        <label for="group_id">Фильтр по группе:</label>

        <select name="group_id" id="group_id">
            <option value="">Все группы</option>

            <?php foreach ($groups as $group): ?>
                <option
                    value="<?= htmlspecialchars((string)$group['id']) ?>"
                    <?= $selectedGroup == $group['id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars((string)$group['number']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Показать</button>
        <a href="index.php">Сбросить</a>
    </form>

    <br>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Группа</th>
                <th>Фамилия</th>
                <th>Имя</th>
                <th>Отчество</th>
                <th>Направление</th>
                <th>Действия</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($students as $student): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$student['group_number']) ?></td>
                    <td><?= htmlspecialchars($student['last_name']) ?></td>
                    <td><?= htmlspecialchars($student['first_name']) ?></td>
                    <td><?= htmlspecialchars($student['middle_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($student['direction_name']) ?></td>
                    <td>
                        <a href="students/edit.php?id=<?= (int)$student['id'] ?>">
                            Редактировать
                        </a>
                        |
                        <a href="students/delete.php?id=<?= (int)$student['id'] ?>">
                            Удалить
                        </a>
                        |
                        <a href="grades/index.php?student_id=<?= (int)$student['id'] ?>">
                            Результаты экзаменов
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($students) === 0): ?>
                <tr>
                    <td colspan="6">Студенты не найдены.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <p>Найдено студентов: <?= count($students) ?></p>

    <p>
        <a href="students/create.php">Добавить студента</a>
    </p>

</body>
</html>
