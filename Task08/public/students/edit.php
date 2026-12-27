
<?php
require_once __DIR__ . '/../includes/db.php';

// Получаем ID студента из адресной строки
$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$studentId || $studentId <= 0) {
    http_response_code(400);
    die('Некорректный ID студента.');
}

// Загружаем данные студента
$studentStmt = $pdo->prepare("
    SELECT *
    FROM student
    WHERE id = :id
");

$studentStmt->execute(['id' => $studentId]);
$student = $studentStmt->fetch();

if (!$student) {
    http_response_code(404);
    die('Студент не найден.');
}

// Получаем список учебных групп
$groupsStmt = $pdo->query("
    SELECT id, number
    FROM study_group
    ORDER BY number
");

$groups = $groupsStmt->fetchAll();

$errors = [];

// Заполняем поля текущими значениями из БД
$lastName = $student['last_name'];
$firstName = $student['first_name'];
$middleName = $student['middle_name'] ?? '';
$birthDateInput = '';
$gender = $student['gender'];
$groupId = (string)$student['group_id'];

// Преобразуем дату из формата БД ДД.ММ.ГГГГ
// в формат для HTML-поля ГГГГ-ММ-ДД
$storedDate = DateTimeImmutable::createFromFormat(
    '!d.m.Y',
    $student['birth_date']
);

if ($storedDate) {
    $birthDateInput = $storedDate->format('Y-m-d');
}

// Обработка отправленной формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lastName = trim($_POST['last_name'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $birthDateInput = trim($_POST['birth_date'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $groupId = $_POST['group_id'] ?? '';

    // Проверяем фамилию и имя
    if ($lastName === '') {
        $errors[] = 'Введите фамилию студента.';
    }

    if ($firstName === '') {
        $errors[] = 'Введите имя студента.';
    }

    // Проверяем дату рождения
    $birthDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $birthDateInput
    );

    $dateErrors = DateTimeImmutable::getLastErrors();

    if (
        !$birthDate ||
        $birthDate->format('Y-m-d') !== $birthDateInput ||
        (
            $dateErrors !== false &&
            (
                $dateErrors['warning_count'] > 0 ||
                $dateErrors['error_count'] > 0
            )
        )
    ) {
        $errors[] = 'Укажите корректную дату рождения.';
    }

    // Проверяем пол
    if (!in_array($gender, ['мужской', 'женский'], true)) {
        $errors[] = 'Выберите пол студента.';
    }

    // Проверяем существование выбранной группы
    $groupStmt = $pdo->prepare("
        SELECT id
        FROM study_group
        WHERE id = :group_id
    ");

    $groupStmt->execute(['group_id' => $groupId]);

    if ($groupId === '' || !$groupStmt->fetch()) {
        $errors[] = 'Выберите существующую учебную группу.';
    }

    // Если ошибок нет, обновляем запись
    if (count($errors) === 0) {
        $birthDateFormatted = $birthDate->format('d.m.Y');

        $updateStmt = $pdo->prepare("
            UPDATE student
            SET
                last_name = :last_name,
                first_name = :first_name,
                middle_name = :middle_name,
                birth_date = :birth_date,
                gender = :gender,
                group_id = :group_id
            WHERE id = :id
        ");

        $updateStmt->execute([
            'last_name' => $lastName,
            'first_name' => $firstName,
            'middle_name' => $middleName !== '' ? $middleName : null,
            'birth_date' => $birthDateFormatted,
            'gender' => $gender,
            'group_id' => $groupId,
            'id' => $studentId
        ]);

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
    <title>Редактирование студента</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <h1>Редактирование студента</h1>

    <?php if (count($errors) > 0): ?>
        <div>
            <h3>Пожалуйста, исправьте ошибки:</h3>

            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit.php?id=<?= (int)$studentId ?>">

        <p>
            <label for="last_name">Фамилия:</label><br>
            <input
                type="text"
                id="last_name"
                name="last_name"
                value="<?= htmlspecialchars($lastName) ?>"
                required
            >
        </p>

        <p>
            <label for="first_name">Имя:</label><br>
            <input
                type="text"
                id="first_name"
                name="first_name"
                value="<?= htmlspecialchars($firstName) ?>"
                required
            >
        </p>

        <p>
            <label for="middle_name">Отчество:</label><br>
            <input
                type="text"
                id="middle_name"
                name="middle_name"
                value="<?= htmlspecialchars($middleName) ?>"
            >
        </p>

        <p>
            <label for="birth_date">Дата рождения:</label><br>
            <input
                type="date"
                id="birth_date"
                name="birth_date"
                value="<?= htmlspecialchars($birthDateInput) ?>"
                required
            >
        </p>

        <p>Пол:</p>

        <label>
            <input
                type="radio"
                name="gender"
                value="мужской"
                <?= $gender === 'мужской' ? 'checked' : '' ?>
                required
            >
            Мужской
        </label>

        <label>
            <input
                type="radio"
                name="gender"
                value="женский"
                <?= $gender === 'женский' ? 'checked' : '' ?>
            >
            Женский
        </label>

        <p>
            <label for="group_id">Учебная группа:</label><br>

            <select name="group_id" id="group_id" required>
                <option value="">Выберите группу</option>

                <?php foreach ($groups as $group): ?>
                    <option
                        value="<?= (int)$group['id'] ?>"
                        <?= (string)$groupId === (string)$group['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars((string)$group['number']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <button type="submit">Сохранить изменения</button>

    </form>

    <p>
        <a href="../index.php">Вернуться к списку студентов</a>
    </p>

</body>
</html>
