<?php

require_once __DIR__ . '/../includes/db.php';

// Получаем ID студента из адресной строки
$studentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);

if (!$studentId || $studentId < 1) {
    http_response_code(400);
    die('Некорректный ID студента.');
}

// Получаем информацию о студенте
$studentStmt = $pdo->prepare("
    SELECT
        student.id,
        student.last_name,
        student.first_name,
        student.middle_name,
        study_group.number AS group_number,
        direction.name AS direction_name
    FROM student
    JOIN study_group ON student.group_id = study_group.id
    JOIN direction ON study_group.direction_id = direction.id
    WHERE student.id = :student_id
");

$studentStmt->execute([
    'student_id' => $studentId
]);

$student = $studentStmt->fetch();

if (!$student) {
    http_response_code(404);
    die('Студент не найден.');
}

// Получаем результаты студента
$gradesStmt = $pdo->prepare("
    SELECT
        grade.id,
        grade.control_type,
        grade.semester_score,
        grade.exam_score,
        grade.final_grade,
        grade.pass,
        curriculum.semester,
        discipline.name AS discipline_name
    FROM grade
    JOIN curriculum ON grade.curriculum_id = curriculum.id
    JOIN discipline ON curriculum.discipline_id = discipline.id
    WHERE grade.student_id = :student_id
    ORDER BY curriculum.semester ASC, discipline.name ASC
");

$gradesStmt->execute([
    'student_id' => $studentId
]);

$grades = $gradesStmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Результаты студента</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <h1>Результаты студента</h1>

    <p>
        <strong>ФИО:</strong>
        <?= htmlspecialchars(
            $student['last_name'] . ' ' .
            $student['first_name'] . ' ' .
            ($student['middle_name'] ?? '')
        ) ?>
    </p>

    <p>
        <strong>Группа:</strong>
        <?= htmlspecialchars((string)$student['group_number']) ?>
    </p>

    <p>
        <strong>Направление:</strong>
        <?= htmlspecialchars($student['direction_name']) ?>
    </p>

    <h2>Список результатов</h2>

    <?php if (count($grades) > 0): ?>

        <table border="1" cellpadding="8">
            <thead>
                <tr>
                    <th>Семестр</th>
                    <th>Дисциплина</th>
                    <th>Вид контроля</th>
                    <th>Баллы за семестр</th>
                    <th>Баллы за экзамен</th>
                    <th>Итоговая оценка</th>
                    <th>Результат зачёта</th>
                    <th>Действия</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($grades as $grade): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars((string)$grade['semester']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['discipline_name']) ?>
                        </td>

                        <td>
                            <?= $grade['control_type'] === 'exam'
                                ? 'Экзамен'
                                : 'Зачёт' ?>
                        </td>

                        <?php if ($grade['control_type'] === 'exam'): ?>

                            <td>
                                <?= htmlspecialchars((string)$grade['semester_score']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars((string)$grade['exam_score']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars((string)$grade['final_grade']) ?>
                            </td>

                            <td>—</td>

                        <?php else: ?>

                            <td>—</td>
                            <td>—</td>
                            <td>—</td>

                            <td>
                                <?= htmlspecialchars($grade['pass'] ?? '') ?>
                            </td>

                        <?php endif; ?>

                        <td>
                            <a href="edit.php?id=<?= $grade['id'] ?>">
                                Редактировать
                            </a>

                            <br>

                            <a href="delete.php?id=<?= $grade['id'] ?>">
                                Удалить
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>

        <p>У этого студента пока нет результатов экзаменов и зачётов.</p>

    <?php endif; ?>

    <p>
        <a href="create.php?student_id=<?= $student['id'] ?>">
            Добавить результат
        </a>
    </p>

    <p>
        <a href="../index.php">Вернуться к списку студентов</a>
    </p>

</body>
</html>