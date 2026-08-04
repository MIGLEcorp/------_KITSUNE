<?php
/* ============================================================
   api.php — программный интерфейс приложения (REST API).
   Отдаёт данные меню в формате JSON: их использует
   мобильное приложение KITSUNE и динамическая подгрузка
   карточек блюд на главной странице сайта.

   Поддерживаемые методы:
     GET api.php?action=categories        — список категорий
     GET api.php?action=menu&category=1   — блюда категории
     GET api.php?action=dish&id=5         — одно блюдо
     GET api.php?action=search&q=ролл     — поиск по меню
   ============================================================ */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$db     = Database::getInstance();
$action = (string) ($_GET['action'] ?? '');

/**
 * Формирует единообразный ответ интерфейса.
 * Поле ok позволяет клиенту отличить успех от ошибки
 * без разбора HTTP-кода.
 */
function respond(bool $ok, $data = null, string $error = '', int $code = 200): void
{
    http_response_code($code);

    echo json_encode(
        ['ok' => $ok, 'data' => $data, 'error' => $error],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

/* Интерфейс доступен только для чтения */
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(false, null, 'Метод не поддерживается.', 405);
}

switch ($action) {

    case 'categories':
        $rows = $db->query('SELECT id_category, name FROM category ORDER BY sort_order');
        respond(true, $rows);
        break;

    case 'menu':
        $category = (int) ($_GET['category'] ?? 0);

        if ($category > 0) {
            $rows = $db->query(
                'SELECT id_dishes, dish_name, description, price, weight, badge, category_name
                 FROM v_menu WHERE id_category = :category ORDER BY dish_name',
                [':category' => $category]
            );
        } else {
            $rows = $db->query(
                'SELECT id_dishes, dish_name, description, price, weight, badge, category_name
                 FROM v_menu ORDER BY category_name, dish_name'
            );
        }

        respond(true, $rows);
        break;

    case 'dish':
        $id = (int) ($_GET['id'] ?? 0);

        if ($id <= 0) {
            respond(false, null, 'Не указан идентификатор блюда.', 400);
        }

        $dish = $db->queryOne('SELECT * FROM v_menu WHERE id_dishes = :id', [':id' => $id]);

        if ($dish === null) {
            respond(false, null, 'Блюдо не найдено.', 404);
        }

        respond(true, $dish);
        break;

    case 'search':
        $query = trim((string) ($_GET['q'] ?? ''));

        /* Пустой запрос не возвращает всё меню целиком */
        if (mb_strlen($query) < 2) {
            respond(false, null, 'Поисковый запрос должен содержать не менее двух символов.', 400);
        }

        $rows = $db->query(
            'SELECT id_dishes, dish_name, description, price, category_name
             FROM v_menu WHERE dish_name LIKE :q ORDER BY dish_name LIMIT 40',
            [':q' => '%' . $query . '%']
        );

        respond(true, $rows);
        break;

    default:
        respond(false, null, 'Неизвестное действие интерфейса.', 400);
}
