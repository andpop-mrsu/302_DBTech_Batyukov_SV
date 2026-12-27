
<?php
require_once __DIR__ . '/../includes/db.php';

// Получаем группы для выпадающего списка
$groupsStmt = $pdo->query("
    SELECT id, number
    FROM study_group
    ORDER BY number
");

$groups = $groupsStmt->fetchAll();

$errors = [];

$lastName = '';
$firstName = '';
$middleName = '';
$birthDateInput = '';
$gender = '';
$groupId = '';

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

    $groupStmt->execute([
        'group_id' => $groupId
    ]);

    if ($groupId === '' || !$groupStmt->fetch()) {
        $errors[] = 'Выберите существующую учебную группу.';
    }

    // Если ошибок нет, сохраняем студента
    if (count($errors) === 0) {
        $birthDateFormatted = $birthDate->format('d.m.Y');

        $insertStmt = $pdo->prepare("
            INSERT INTO student (
                last_name,
                first_name,
                middle_name,
                birth_date,
                gender,
                group_id
            )
            VALUES (
                :last_name,
                :first_name,
                :middle_name,
                :birth_date,
                :gender,
                :group_id
            )
        ");

        $insertStmt->execute([
            'last_name' => $lastName,
            'first_name' => $firstName,
            'middle_name' => $middleName !== '' ? $middleName : null,
            'birth_date' => $birthDateFormatted,
            'gender' => $gender,
            'group_id' => $groupId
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
    <title>Добавление студента</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <h1>Добавление студента</h1>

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

    <form method="POST" action="create.php">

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

        <button type="submit">Сохранить студента</button>

    </form>

    <p>
        <a href="../index.php">Вернуться к списку студентов</a>
    </p>

</body>
</html>
