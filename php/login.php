<?php
/* ============================================================
   login.php — авторизация пользователя.
   Логином служит номер телефона, пароль хранится в базе
   в виде хеша и проверяется функцией password_verify().
   Разграничение прав выполняется по таблице access_rights.
   ============================================================ */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/db.php';

$db     = Database::getInstance();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $phone    = preg_replace('/\D/', '', (string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    /* Механизм проверки корректности данных, вводимых пользователем */
    if (!preg_match('/^[78]\d{10}$/', $phone)) {
        $errors['phone'] = 'Введите телефон в формате +7XXXXXXXXXX.';
    }

    if (mb_strlen($password) < 6) {
        $errors['password'] = 'Пароль должен содержать не менее 6 символов.';
    }

    if (count($errors) === 0) {

        /* Приводим номер к формату хранения */
        $phone = '+7' . substr($phone, 1);

        $user = $db->queryOne(
            'SELECT u.id_users, u.password, u.full_name, a.name AS role
             FROM users AS u
             INNER JOIN access_rights AS a ON a.id_access_rights = u.id_access_rights
             WHERE u.phone = :phone',
            [':phone' => $phone]
        );

        if ($user === null || !password_verify($password, $user['password'])) {
            /* Единый текст ошибки не раскрывает, существует ли учётная запись */
            $errors['form'] = 'Пользователя не существует или пароль указан неверно.';
        } else {
            session_regenerate_id(true);

            $_SESSION['id_users']  = (int) $user['id_users'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            $redirect = ($_GET['redirect'] ?? '') === 'cart' ? 'cart.php' : '../index.html';
            header('Location: ' . $redirect);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — KITSUNE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header class="header">
    <div class="container">
        <a class="logo" href="../index.html"><span class="logo-mark">🦊</span>KITSUNE</a>
        <nav class="nav">
            <a href="../index.html">Меню</a>
            <a href="../about_us.html">О нас</a>
            <a href="../contact.html">Контакты</a>
        </nav>
    </div>
</header>

<section class="page-head">
    <div class="container">
        <p class="breadcrumbs">Главная — Личный кабинет</p>
        <h1>Вход в личный кабинет</h1>
    </div>
</section>

<main>
<section class="section">
    <div class="container">
        <form class="feedback" action="login.php" method="post" novalidate>

            <?php if (isset($errors['form'])): ?>
                <p class="promo-term"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <div class="field <?= isset($errors['phone']) ? 'is-invalid' : '' ?>">
                <label for="phone">Телефон</label>
                <input type="tel" id="phone" name="phone" placeholder="+7 (___) ___-__-__">
                <span class="error"><?= htmlspecialchars($errors['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="field <?= isset($errors['password']) ? 'is-invalid' : '' ?>">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" placeholder="Не менее 6 символов">
                <span class="error"><?= htmlspecialchars($errors['password'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <button class="btn btn-solid" type="submit">Войти</button>
        </form>
    </div>
</section>
</main>

</body>
</html>
