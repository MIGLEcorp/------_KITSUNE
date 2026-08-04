<?php
/* ============================================================
   order.php — оформление заказа.
   Содержимое корзины переносится в таблицы orders и
   order_items внутри транзакции: при любой ошибке
   изменения откатываются и заказ не создаётся частично.
   ============================================================ */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/db.php';

$db     = Database::getInstance();
$userId = (int) ($_SESSION['id_users'] ?? 0);

if ($userId === 0) {
    header('Location: login.php?redirect=cart');
    exit;
}

$errors  = [];
$orderId = 0;
$status  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $address = trim((string) ($_POST['address'] ?? ''));

    /* Проверка корректности адреса доставки */
    if (mb_strlen($address) < 10) {
        $errors['address'] = 'Укажите полный адрес: улица, дом, квартира.';
    }

    $items = $db->query('SELECT * FROM v_cart WHERE id_users = :user', [':user' => $userId]);

    if (count($items) === 0) {
        $errors['cart'] = 'Корзина пуста — оформить заказ невозможно.';
    }

    if (count($errors) === 0) {
        try {
            $db->begin();

            $total = 0.0;

            foreach ($items as $item) {
                $total += (float) $item['sum'];
            }

            /* Назначаем свободного курьера */
            $courier = $db->queryOne(
                'SELECT p.id_personal
                 FROM personal AS p
                 INNER JOIN position AS pos ON pos.id_position = p.id_position
                 LEFT JOIN orders AS o
                        ON o.id_personal = p.id_personal AND o.status = "В доставке"
                 WHERE pos.name = "Курьер" AND o.id_order IS NULL
                 LIMIT 1'
            );

            $db->execute(
                'INSERT INTO orders (id_users, id_personal, address, total, status)
                 VALUES (:user, :courier, :address, :total, "Новый")',
                [
                    ':user'    => $userId,
                    ':courier' => $courier['id_personal'] ?? null,
                    ':address' => $address,
                    ':total'   => $total,
                ]
            );

            $orderId = $db->lastId();

            foreach ($items as $item) {
                $db->execute(
                    'INSERT INTO order_items (id_order, id_dishes, count, price)
                     VALUES (:order, :dish, :count, :price)',
                    [
                        ':order' => $orderId,
                        ':dish'  => (int) $item['id_dishes'],
                        ':count' => (int) $item['count'],
                        ':price' => (float) $item['price'],
                    ]
                );
            }

            /* Начисляем бонусы: 10 % от суммы заказа */
            $db->execute(
                'UPDATE users SET bonus = bonus + :bonus WHERE id_users = :user',
                [':bonus' => (int) round($total * 0.1), ':user' => $userId]
            );

            /* Очищаем корзину — заказ уже зафиксирован */
            $db->execute('DELETE FROM shopping_cart WHERE id_users = :user', [':user' => $userId]);

            $db->commit();
            $status = 'Новый';

        } catch (PDOException $e) {
            $db->rollback();
            error_log('Ошибка оформления заказа: ' . $e->getMessage());
            $errors['form'] = 'Не удалось оформить заказ. Повторите попытку через минуту.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оформление заказа — KITSUNE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header class="header">
    <div class="container">
        <a class="logo" href="../index.html"><span class="logo-mark">🦊</span>KITSUNE</a>
        <nav class="nav">
            <a href="../index.html">Меню</a>
            <a href="cart.php">Корзина</a>
            <a href="../contact.html">Контакты</a>
        </nav>
    </div>
</header>

<section class="page-head">
    <div class="container">
        <p class="breadcrumbs">Главная — Корзина — Оформление</p>
        <h1>Оформление заказа</h1>
    </div>
</section>

<main>
<section class="section">
    <div class="container">

        <?php if ($orderId > 0): ?>

            <h2>Заказ № <?= $orderId ?> принят</h2>
            <p class="promo-term">Статус заказа: <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></p>
            <p>Оператор перезвонит для подтверждения в течение пяти минут. Отследить статус можно в личном кабинете.</p>
            <p><a class="btn btn-solid" href="../index.html">Вернуться в меню</a></p>

        <?php else: ?>

            <form class="feedback" action="order.php" method="post" novalidate>

                <?php if (isset($errors['form']) || isset($errors['cart'])): ?>
                    <p class="promo-term">
                        <?= htmlspecialchars($errors['form'] ?? $errors['cart'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

                <div class="field <?= isset($errors['address']) ? 'is-invalid' : '' ?>">
                    <label for="address">Адрес доставки</label>
                    <input type="text" id="address" name="address" placeholder="Улица, дом, квартира">
                    <span class="error"><?= htmlspecialchars($errors['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <button class="btn btn-solid" type="submit">Подтвердить заказ</button>
            </form>

        <?php endif; ?>

    </div>
</section>
</main>

</body>
</html>
