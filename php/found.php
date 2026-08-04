<?php
/* ============================================================
   found.php — страница результатов поиска блюда.
   Поиск выполняется по представлению v_menu.
   Пустой запрос не выполняется: раньше он возвращал
   всё меню целиком, что было зафиксировано как ошибка
   на этапе тестирования.
   ============================================================ */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$db = Database::getInstance();

/* Очистка пользовательского ввода */
$query   = trim((string) ($_GET['q'] ?? ''));
$results = [];
$notice  = '';

if ($query === '') {
    $notice = 'Введите название блюда — поисковый запрос не может быть пустым.';
} elseif (mb_strlen($query) < 2) {
    $notice = 'Слишком короткий запрос: введите минимум два символа.';
} else {
    $results = $db->query(
        'SELECT id_dishes, dish_name, description, price, category_name
         FROM v_menu
         WHERE dish_name LIKE :q OR description LIKE :q2
         ORDER BY dish_name
         LIMIT 40',
        [':q' => '%' . $query . '%', ':q2' => '%' . $query . '%']
    );

    if (count($results) === 0) {
        $notice = 'По запросу «' . $query . '» ничего не найдено. Попробуйте изменить формулировку.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результаты поиска — KITSUNE</title>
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
        <p class="breadcrumbs">Главная — Поиск</p>
        <h1>Результаты поиска</h1>

        <form class="search-form" action="found.php" method="get">
            <input type="text" name="q"
                   value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="Введите название блюда" aria-label="Поиск блюда">
            <button class="btn btn-solid" type="submit">Найти</button>
        </form>
    </div>
</section>

<main>
<section class="section">
    <div class="container">

        <?php if ($notice !== ''): ?>
            <p><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>

            <p class="tag">Найдено позиций: <?= count($results) ?></p>

            <div class="dishes">
                <?php foreach ($results as $dish): ?>
                    <article class="dish">
                        <div class="dish-photo">🍣</div>
                        <div class="dish-body">
                            <h3><?= htmlspecialchars($dish['dish_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars((string) $dish['description'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="dish-foot">
                                <span class="dish-price"><?= number_format((float) $dish['price'], 0, '.', ' ') ?> ₽</span>

                                <form action="cart.php" method="post">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="id_dishes" value="<?= (int) $dish['id_dishes'] ?>">
                                    <input type="hidden" name="count" value="1">
                                    <button class="btn btn-sm btn-solid" type="submit">В корзину</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

    </div>
</section>
</main>

</body>
</html>
