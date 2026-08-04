<?php
/* ============================================================
   feedback.php — обработка данных формы обратной связи.
   Правила проверки повторяют клиентский сценарий
   js/validation.js: проверка на стороне клиента отвечает
   за удобство, серверная — за безопасность, так как
   JavaScript может быть отключён или обойдён.
   ============================================================ */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$db      = Database::getInstance();
$errors  = [];
$success = false;

/* Значения полей сохраняются, чтобы не заставлять
   пользователя заполнять форму заново */
$values = ['name' => '', 'phone' => '', 'branch' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($values as $field => $ignored) {
        $values[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    /* Обязательное заполнение полей */
    if (mb_strlen($values['name']) < 2) {
        $errors['name'] = 'Укажите имя (не менее двух символов).';
    }

    $digits = preg_replace('/\D/', '', $values['phone']);

    if (!preg_match('/^[78]\d{10}$/', $digits)) {
        $errors['phone'] = 'Введите телефон в формате +7XXXXXXXXXX.';
    }

    if (mb_strlen($values['message']) < 10) {
        $errors['message'] = 'Сообщение должно содержать не менее 10 символов.';
    }

    if (mb_strlen($values['message']) > 2000) {
        $errors['message'] = 'Сообщение слишком длинное: максимум 2000 символов.';
    }

    if (count($errors) === 0) {
        $db->execute(
            'INSERT INTO feedback (name, phone, branch, message)
             VALUES (:name, :phone, :branch, :message)',
            [
                ':name'    => $values['name'],
                ':phone'   => '+7' . substr($digits, 1),
                ':branch'  => $values['branch'],
                ':message' => $values['message'],
            ]
        );

        $success = true;
        $values  = ['name' => '', 'phone' => '', 'branch' => '', 'message' => ''];
    }
}

/** Экранирование вывода защищает от XSS */
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Обратная связь — KITSUNE</title>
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
        <p class="breadcrumbs">Главная — Контакты — Обратная связь</p>
        <h1>Обратная связь</h1>
    </div>
</section>

<main>
<section class="section">
    <div class="container">

        <?php if ($success): ?>

            <h2>Сообщение отправлено</h2>
            <p>Спасибо за обращение. Мы ответим на указанный номер в течение рабочего дня.</p>
            <p><a class="btn btn-solid" href="../contact.html">Вернуться к контактам</a></p>

        <?php else: ?>

            <form class="feedback" action="feedback.php" method="post" novalidate>

                <div class="field <?= isset($errors['name']) ? 'is-invalid' : '' ?>">
                    <label for="name">Имя</label>
                    <input type="text" id="name" name="name" value="<?= e($values['name']) ?>">
                    <span class="error"><?= e($errors['name'] ?? '') ?></span>
                </div>

                <div class="field <?= isset($errors['phone']) ? 'is-invalid' : '' ?>">
                    <label for="phone">Телефон</label>
                    <input type="tel" id="phone" name="phone" value="<?= e($values['phone']) ?>">
                    <span class="error"><?= e($errors['phone'] ?? '') ?></span>
                </div>

                <div class="field">
                    <label for="branch">Филиал</label>
                    <select id="branch" name="branch">
                        <option>Павелецкая набережная, 8</option>
                        <option>Мясницкая улица, 24</option>
                        <option>Ленинский проспект, 62</option>
                    </select>
                </div>

                <div class="field <?= isset($errors['message']) ? 'is-invalid' : '' ?>">
                    <label for="message">Сообщение</label>
                    <textarea id="message" name="message"><?= e($values['message']) ?></textarea>
                    <span class="error"><?= e($errors['message'] ?? '') ?></span>
                </div>

                <button class="btn btn-solid" type="submit">Отправить</button>
            </form>

        <?php endif; ?>

    </div>
</section>
</main>

</body>
</html>
