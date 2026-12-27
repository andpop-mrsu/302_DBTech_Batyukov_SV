<?php

require_once __DIR__ . '/../includes/db.php';

// Получаем ID результата
$gradeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$gradeId || $gradeId < 1) {
    http_response_code(400);
    die('Некорректный ID результата.');
}

// Загружаем результат вместе с данными студента и дисциплины
$stmt = $pdo->prepare("
    SELECT
        grade.*,
        student.last_name,
        student.first_name,
        student.middle_name,
        study_group.number AS group_number,
        discipline.name AS discipline_name,
        curriculum.semester
    FROM grade
    JOIN student ON grade.student_id = student.id
    JOIN study_group ON student.group_id = study_group.id
    JOIN curriculum ON grade.curriculum_id = curriculum.id
    JOIN discipline ON curriculum.discipline_id = discipline.id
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

$errors = [];

$semesterScore = $grade['semester_score'] ?? '';
$examScore = $grade['exam_score'] ?? '';
$passResult = $grade['pass'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $semesterScore = $_POST['semester_score'] ?? '';
    $examScore = $_POST['exam_score'] ?? '';
    $passResult = $_POST['pass'] ?? '';

    if ($grade['control_type'] === 'exam') {

        // Проверяем баллы за семестр
        $semesterScoreValue = filter_var(
            $semesterScore,
            FILTER_VALIDATE_INT
        );

        if (
            $semesterScoreValue === false ||
            $semesterScoreValue < 0 ||
            $semesterScoreValue > 70
        ) {
            $errors[] = 'Баллы за семестр должны быть от 0 до 70.';
        }

        // Проверяем баллы за экзамен
        $examScoreValue = filter_var(
            $examScore,
            FILTER_VALIDATE_INT
        );

        if (
            $examScoreValue === false ||
            $examScoreValue < 0 ||
            $examScoreValue > 30
        ) {
            $errors[] = 'Баллы за экзамен должны быть от 0 до 30.';
        }

        if (!$errors) {

            // Рассчитываем итоговую оценку
            $totalScore = $semesterScoreValue + $examScoreValue;

            if ($examScoreValue < 16 || $semesterScoreValue < 35) {
                $finalGrade = 2;
            } elseif ($totalScore >= 86) {
                $finalGrade = 5;
            } elseif ($totalScore >= 71) {
                $finalGrade = 4;
            } else {
                $finalGrade = 3;
            }

            $updateStmt = $pdo->prepare("
                UPDATE grade
                SET
                    semester_score = :semester_score,
                    exam_score = :exam_score,
                    final_grade = :final_grade
                WHERE id = :id
            ");

            $updateStmt->execute([
                'semester_score' => $semesterScoreValue,
                'exam_score' => $examScoreValue,
                'final_grade' => $finalGrade,
                'id' => $gradeId
            ]);

            header(
                'Location: index.php?student_id=' . $grade['student_id']
            );
            exit;
        }

    } elseif ($grade['control_type'] === 'credit') {

        if (!in_array($passResult, ['зачтено', 'не зачтено'], true)) {
            $errors[] = 'Необходимо выбрать результат зачёта.';
        }

        if (!$errors) {

            $updateStmt = $pdo->prepare("
                UPDATE grade
                SET pass = :pass
                WHERE id = :id
            ");

            $updateStmt->execute([
                'pass' => $passResult,
                'id' => $gradeId
            ]);

            header(
                'Location: index.php?student_id=' . $grade['student_id']
            );
            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование результата</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <h1>Редактирование результата</h1>

    <p>
        <strong>Студент:</strong>
        <?= htmlspecialchars(
            $grade['last_name'] . ' ' .
            $grade['first_name'] . ' ' .
            ($grade['middle_name'] ?? '')
        ) ?>
    </p>

    <p>
        <strong>Группа:</strong>
        <?= htmlspecialchars((string)$grade['group_number']) ?>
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

    <?php if ($errors): ?>
        <div>
            <strong>Обнаружены ошибки:</strong>

            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST">

        <?php if ($grade['control_type'] === 'exam'): ?>

            <h2>Результаты экзамена</h2>

            <p>
                <label for="semester_score">
                    Баллы за семестр (0–70):
                </label>

                <input
                    type="number"
                    name="semester_score"
                    id="semester_score"
                    min="0"
                    max="70"
                    required
                    value="<?= htmlspecialchars((string)$semesterScore) ?>"
                >
            </p>

            <p>
                <label for="exam_score">
                    Баллы за экзамен (0–30):
                </label>

                <input
                    type="number"
                    name="exam_score"
                    id="exam_score"
                    min="0"
                    max="30"
                    required
                    value="<?= htmlspecialchars((string)$examScore) ?>"
                >
            </p>

            <p>
                Итоговая оценка будет пересчитана автоматически.
            </p>

        <?php else: ?>

            <h2>Результат зачёта</h2>

            <p>
                <label for="pass">Результат:</label>

                <select name="pass" id="pass" required>

                    <option value="">Выберите результат</option>

                    <option
                        value="зачтено"
                        <?= $passResult === 'зачтено' ? 'selected' : '' ?>
                    >
                        Зачтено
                    </option>

                    <option
                        value="не зачтено"
                        <?= $passResult === 'не зачтено' ? 'selected' : '' ?>
                    >
                        Не зачтено
                    </option>

                </select>
            </p>

        <?php endif; ?>

        <button type="submit">Сохранить изменения</button>

    </form>

    <p>
        <a href="index.php?student_id=<?= $grade['student_id'] ?>">
            Вернуться к результатам студента
        </a>
    </p>

</body>
</html>