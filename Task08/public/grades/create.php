<?php

require_once __DIR__ . '/../includes/db.php';

// Загружаем группы
$groupsStmt = $pdo->query("
    SELECT id, number
    FROM study_group
    ORDER BY number
");
$groups = $groupsStmt->fetchAll();

// Загружаем студентов вместе с информацией об их группе и направлении
$studentsStmt = $pdo->query("
    SELECT
        student.id,
        student.last_name,
        student.first_name,
        student.middle_name,
        study_group.id AS group_id,
        study_group.number AS group_number,
        study_group.direction_id
    FROM student
    JOIN study_group ON student.group_id = study_group.id
    ORDER BY student.last_name, student.first_name
");
$students = $studentsStmt->fetchAll();

// Загружаем учебные планы и дисциплины
$curriculumStmt = $pdo->query("
    SELECT
        curriculum.id,
        curriculum.direction_id,
        curriculum.semester,
        curriculum.control_type,
        discipline.name AS discipline_name
    FROM curriculum
    JOIN discipline ON curriculum.discipline_id = discipline.id
    ORDER BY curriculum.semester, discipline.name
");
$curriculums = $curriculumStmt->fetchAll();

$errors = [];

$selectedStudentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);
$selectedGroupId = null;
$selectedCurriculumId = null;

$semesterScore = '';
$examScore = '';
$passResult = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $selectedStudentId = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
    $selectedCurriculumId = filter_input(INPUT_POST, 'curriculum_id', FILTER_VALIDATE_INT);

    $semesterScore = $_POST['semester_score'] ?? '';
    $examScore = $_POST['exam_score'] ?? '';
    $passResult = $_POST['pass'] ?? '';

    // Проверяем существование студента
    $studentStmt = $pdo->prepare("
        SELECT
            student.id,
            study_group.number AS group_number,
            study_group.direction_id
        FROM student
        JOIN study_group ON student.group_id = study_group.id
        WHERE student.id = :student_id
    ");

    $studentStmt->execute([
        'student_id' => $selectedStudentId
    ]);

    $student = $studentStmt->fetch();

    if (!$student) {
        $errors[] = 'Необходимо выбрать существующего студента.';
    }

    // Проверяем существование дисциплины в учебном плане
    $curriculumStmt = $pdo->prepare("
        SELECT
            curriculum.id,
            curriculum.direction_id,
            curriculum.semester,
            curriculum.control_type
        FROM curriculum
        WHERE curriculum.id = :curriculum_id
    ");

    $curriculumStmt->execute([
        'curriculum_id' => $selectedCurriculumId
    ]);

    $curriculum = $curriculumStmt->fetch();

    if (!$curriculum) {
        $errors[] = 'Необходимо выбрать существующую дисциплину.';
    }

    // Проверяем соответствие дисциплины студенту
    if ($student && $curriculum) {

        $course = intdiv((int)$student['group_number'], 100);
        $maxSemester = $course * 2;

        if ($student['direction_id'] != $curriculum['direction_id']) {
            $errors[] = 'Дисциплина не соответствует направлению подготовки студента.';
        }

        if ($curriculum['semester'] > $maxSemester) {
            $errors[] = 'Нельзя добавить результат за ещё не пройденный семестр.';
        }
    }

    // Проверяем данные и сохраняем результат
    if (!$errors && $student && $curriculum) {

        if ($curriculum['control_type'] === 'exam') {

            $semesterScoreValue = filter_var(
                $semesterScore,
                FILTER_VALIDATE_INT
            );

            $examScoreValue = filter_var(
                $examScore,
                FILTER_VALIDATE_INT
            );

            if (
                $semesterScoreValue === false ||
                $semesterScoreValue < 0 ||
                $semesterScoreValue > 70
            ) {
                $errors[] = 'Баллы за семестр должны быть от 0 до 70.';
            }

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

                $insertStmt = $pdo->prepare("
                    INSERT INTO grade (
                        student_id,
                        curriculum_id,
                        control_type,
                        semester_score,
                        exam_score,
                        final_grade,
                        pass
                    )
                    VALUES (
                        :student_id,
                        :curriculum_id,
                        'exam',
                        :semester_score,
                        :exam_score,
                        :final_grade,
                        NULL
                    )
                ");

                try {
                    $insertStmt->execute([
                        'student_id' => $selectedStudentId,
                        'curriculum_id' => $selectedCurriculumId,
                        'semester_score' => $semesterScoreValue,
                        'exam_score' => $examScoreValue,
                        'final_grade' => $finalGrade
                    ]);

                    header(
                        'Location: index.php?student_id=' . $selectedStudentId
                    );
                    exit;

                } catch (PDOException $e) {
                    $errors[] = 'Не удалось добавить результат. Возможно, он уже существует.';
                }
            }

        } elseif ($curriculum['control_type'] === 'credit') {

            if (!in_array($passResult, ['зачтено', 'не зачтено'], true)) {
                $errors[] = 'Необходимо выбрать результат зачёта.';
            }

            if (!$errors) {

                $insertStmt = $pdo->prepare("
                    INSERT INTO grade (
                        student_id,
                        curriculum_id,
                        control_type,
                        semester_score,
                        exam_score,
                        final_grade,
                        pass
                    )
                    VALUES (
                        :student_id,
                        :curriculum_id,
                        'credit',
                        NULL,
                        NULL,
                        NULL,
                        :pass
                    )
                ");

                try {
                    $insertStmt->execute([
                        'student_id' => $selectedStudentId,
                        'curriculum_id' => $selectedCurriculumId,
                        'pass' => $passResult
                    ]);

                    header(
                        'Location: index.php?student_id=' . $selectedStudentId
                    );
                    exit;

                } catch (PDOException $e) {
                    $errors[] = 'Не удалось добавить результат. Возможно, он уже существует.';
                }
            }
        }
    }
}

// Определяем выбранную группу для отображения формы
foreach ($students as $item) {
    if ($item['id'] == $selectedStudentId) {
        $selectedGroupId = $item['group_id'];
        break;
    }
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавление результата</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <h1>Добавление результата</h1>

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

        <p>
            <label for="group_id">Группа:</label>
            <select name="group_id" id="group_id" required>
                <option value="">Выберите группу</option>

                <?php foreach ($groups as $group): ?>
                    <option
                        value="<?= $group['id'] ?>"
                        <?= $selectedGroupId == $group['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars((string)$group['number']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </p>

        <p>
            <label for="student_id">Студент:</label>
            <select name="student_id" id="student_id" required>
                <option value="">Выберите студента</option>

                <?php foreach ($students as $item): ?>
                    <option
                        value="<?= $item['id'] ?>"
                        data-group="<?= $item['group_id'] ?>"
                        data-direction="<?= $item['direction_id'] ?>"
                        data-course="<?= intdiv((int)$item['group_number'], 100) ?>"
                        <?= $selectedStudentId == $item['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $item['last_name'] . ' ' . $item['first_name'] . ' ' .
                            ($item['middle_name'] ?? '')
                        ) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </p>

        <p>
            <label for="curriculum_id">Дисциплина:</label>
            <select name="curriculum_id" id="curriculum_id" required>
                <option value="">Выберите дисциплину</option>

                <?php foreach ($curriculums as $item): ?>
                    <option
                        value="<?= $item['id'] ?>"
                        data-direction="<?= $item['direction_id'] ?>"
                        data-semester="<?= $item['semester'] ?>"
                        data-type="<?= $item['control_type'] ?>"
                        <?= $selectedCurriculumId == $item['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($item['discipline_name']) ?>
                        (<?= $item['semester'] ?> семестр,
                        <?= $item['control_type'] === 'exam' ? 'экзамен' : 'зачёт' ?>)
                    </option>
                <?php endforeach; ?>

            </select>
        </p>

        <div id="exam_fields" hidden>

            <h3>Результаты экзамена</h3>

            <p>
                <label for="semester_score">Баллы за семестр (0–70):</label>
                <input
                    type="number"
                    name="semester_score"
                    id="semester_score"
                    min="0"
                    max="70"
                    value="<?= htmlspecialchars((string)$semesterScore) ?>"
                >
            </p>

            <p>
                <label for="exam_score">Баллы за экзамен (0–30):</label>
                <input
                    type="number"
                    name="exam_score"
                    id="exam_score"
                    min="0"
                    max="30"
                    value="<?= htmlspecialchars((string)$examScore) ?>"
                >
            </p>

            <p>
                Итоговая оценка будет рассчитана автоматически.
            </p>

        </div>

        <div id="credit_fields" hidden>

            <h3>Результат зачёта</h3>

            <p>
                <label for="pass">Результат:</label>
                <select name="pass" id="pass">
                    <option value="">Выберите результат</option>
                    <option value="зачтено"
                        <?= $passResult === 'зачтено' ? 'selected' : '' ?>>
                        Зачтено
                    </option>
                    <option value="не зачтено"
                        <?= $passResult === 'не зачтено' ? 'selected' : '' ?>>
                        Не зачтено
                    </option>
                </select>
            </p>

        </div>

        <button type="submit">Сохранить результат</button>

    </form>

    <p>
        <a href="../index.php">Вернуться к списку студентов</a>
    </p>

    <script>
        const groupSelect = document.getElementById('group_id');
        const studentSelect = document.getElementById('student_id');
        const curriculumSelect = document.getElementById('curriculum_id');

        const examFields = document.getElementById('exam_fields');
        const creditFields = document.getElementById('credit_fields');

        const semesterScore = document.getElementById('semester_score');
        const examScore = document.getElementById('exam_score');
        const passSelect = document.getElementById('pass');

        function updateStudents() {
            const groupId = groupSelect.value;

            for (const option of studentSelect.options) {
                if (option.value === '') {
                    option.hidden = false;
                    continue;
                }

                option.hidden = option.dataset.group !== groupId;
            }

            const selected = studentSelect.selectedOptions[0];

            if (selected && selected.value !== '' &&
                selected.dataset.group !== groupId) {
                studentSelect.value = '';
            }

            updateCurriculums();
        }

        function updateCurriculums() {
            const student = studentSelect.selectedOptions[0];

            const direction = student ? student.dataset.direction : '';
            const maxSemester = student
                ? Number(student.dataset.course) * 2
                : 0;

            for (const option of curriculumSelect.options) {
                if (option.value === '') {
                    option.hidden = false;
                    continue;
                }

                const matches =
                    option.dataset.direction === direction &&
                    Number(option.dataset.semester) <= maxSemester;

                option.hidden = !matches;
            }

            const selected = curriculumSelect.selectedOptions[0];

            if (selected && selected.value !== '' && selected.hidden) {
                curriculumSelect.value = '';
            }

            updateControlFields();
        }

        function updateControlFields() {
            const option = curriculumSelect.selectedOptions[0];
            const type = option ? option.dataset.type : '';

            examFields.hidden = type !== 'exam';
            creditFields.hidden = type !== 'credit';

            semesterScore.required = type === 'exam';
            examScore.required = type === 'exam';
            passSelect.required = type === 'credit';
        }

        groupSelect.addEventListener('change', updateStudents);
        studentSelect.addEventListener('change', updateCurriculums);
        curriculumSelect.addEventListener('change', updateControlFields);

        updateStudents();
    </script>

</body>
</html>