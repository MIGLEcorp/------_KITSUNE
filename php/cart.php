<?php
/* ============================================================
   cart.php — управление корзиной покупателя.
   Обрабатывает добавление блюда, изменение количества и
   удаление позиции. Количество одной позиции ограничено
   диапазоном от 1 до 20 (константы MIN_COUNT и MAX_COUNT).
   ============================================================ */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/db.php';

const MIN_COUNT = 1;
const MAX_COUNT = 20;

$db     = Database::getInstance();
$userId = (int) ($_SESSION['id_users'] ?? 0);

/* В корзину может добавлять только авторизованный пользователь */
if ($userId === 0) {
    header('Location: login.php?redirect=cart');
    exit;
}

/**
 * Приводит количество к допустимому диапазону.
 * Именно отсутствие этой проверки давало ошибку,
 * выявленную тест-кейсом «Максимальное количество товара».
 */
function normalizeCount(int $count): int
{
    if ($count < MIN_COUNT) {
        return MIN_COUNT;
    }

    if ($count > MAX_COUNT) {
        return MAX_COUNT;
    }

    return $count;
}

$message = '';
$action  = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $dishId = (int) ($_POST['id_dishes'] ?? 0);

    if ($action === 'add' && $dishId > 0) {
        $count = normalizeCount((int) ($_POST['count'] ?? 1));

        /* Если позиция уже в корзине — увеличиваем количество,
           но не выше установленного максимума. */
        $db->execute(
            'INSERT INTO shopping_cart (id_users, id_dishes, count)
             VALUES (:user, :dish, :count)
             ON DUPLICATE KEY UPDATE count = LEAST(count + :count2, ' . MAX_COUNT . ')',
            [':user' => $userId, ':dish' => $dishId, ':count' => $count, ':count2' => $count]
        );

        $message = 'Блюдо добавлено в корзину.';
    }

    if ($action === 'update' && $dishId > 0) {
        $requested = (int) ($_POST['count'] ?? 1);
        $count     = normalizeCount($requested);

        if ($requested > MAX_COUNT) {
            $message = 'Максимальное количество одной позиции — ' . MAX_COUNT . ' шт.';
        }

        $db->execute(
            'UPDATE shopping_cart SET count = :count
             WHERE id_users = :user AND id_dishes = :dish',
            [':count' => $count, ':user' => $userId, ':dish' => $dishId]
        );
    }

    if ($action === 'delete' && $dishId > 0) {
        $db->execute(
            'DELETE FROM shopping_cart WHERE id_users = :user AND id_dishes = :dish',
            [':user' => $userId, ':dish' => $dishId]
        );

        $message = 'Позиция удалена из корзины.';
    }
}

/* Чтение корзины через представление v_cart */
$items = $db->query(
    'SELECT * FROM v_cart WHERE id_users = :user ORDER BY dish_name',
    [':user' => $userId]
);

$total = 0.0;

foreach ($items as $item) {
    $total += (float) $item['sum'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корзина — KITSUNE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header class="header">
    <div class="container">
        <a class="logo" href="../index.html"><span class="logo-mark">🦊</span>KITSUNE</a>
        <nav class="nav">
            <a href="../index.html">Меню</a>
            <a href="../about_us.html">О нас</a>
            <a href="../promotions.html">Акции</a>
            <a href="../news.html">Новости</a>
            <a href="../contact.html">Контакты</a>
        </nav>
    </div>
</header>

<section class="page-head">
    <div class="container">
        <p class="breadcrumbs">Главная — Корзина</p>
        <h1>Ваш заказ</h1>
    </div>
</section>

<main>
<section class="section">
    <div class="container">

        <?php if ($message !== ''): ?>
            <p class="promo-term"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if (count($items) === 0): ?>
            <p>Корзина пуста. <a href="../index.html">Перейти к меню</a>.</p>
        <?php else: ?>

            <?php foreach ($items as $item): ?>
                <div class="contact-row">
                    <div style="flex:1">
                        <b><?= htmlspecialchars($item['dish_name'], ENT_QUOTES, 'UTF-8') ?></b>
                        <span><?= number_format((float) $item['price'], 0, '.', ' ') ?> ₽ за шт.</span>
                    </div>

                    <form action="cart.php" method="post">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_dishes" value="<?= (int) $item['id_dishes'] ?>">
                        <input type="number" name="count"
                               value="<?= (int) $item['count'] ?>"
                               min="<?= MIN_COUNT ?>" max="<?= MAX_COUNT ?>"
                               aria-label="Количество">
                        <button class="btn btn-sm" type="submit">Пересчитать</button>
                    </form>

                    <form action="cart.php" method="post">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_dishes" value="<?= (int) $item['id_dishes'] ?>">
                        <button class="btn btn-sm" type="submit">Удалить</button>
                    </form>

                    <b><?= number_format((float) $item['sum'], 0, '.', ' ') ?> ₽</b>
                </div>
            <?php endforeach; ?>

            <h2>Итого: <?= number_format($total, 0, '.', ' ') ?> ₽</h2>
            <p><a class="btn btn-solid" href="order.php">Оформить заказ</a></p>

        <?php endif; ?>

    </div>
</section>
</main>

</body>
</html>
