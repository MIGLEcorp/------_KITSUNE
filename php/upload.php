<?php
/* ============================================================
   upload.php — механизм публикации изображений и файлов.
   Используется администратором при добавлении блюда в меню.
   Проверяются: факт загрузки, размер, реальный MIME-тип
   и расширение. Имя файла генерируется заново, чтобы
   исключить перезапись чужих файлов и запуск скриптов.
   ============================================================ */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/db.php';

$db = Database::getInstance();

/* Публиковать файлы может только администратор */
if (($_SESSION['role'] ?? '') !== 'ADMIN') {
    http_response_code(403);
    exit('Недостаточно прав для загрузки файлов.');
}

/** Каталог публикации изображений */
const UPLOAD_DIR = __DIR__ . '/../img/dishes/';

/** Максимальный размер файла — 3 МБ */
const MAX_SIZE = 3 * 1024 * 1024;

/** Разрешённые типы файлов: MIME-тип => расширение */
const ALLOWED = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

$errors  = [];
$saved   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $dishId = (int) ($_POST['id_dishes'] ?? 0);
    $file   = $_FILES['photo'] ?? null;

    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Файл не выбран.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Файл не был загружен полностью, код ошибки: ' . (int) $file['error'] . '.';
    } elseif ($file['size'] > MAX_SIZE) {
        $errors[] = 'Размер файла превышает 3 МБ.';
    } else {

        /* Тип определяется по содержимому файла, а не по расширению:
           расширение легко подделать. */
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($file['tmp_name']);

        if (!isset(ALLOWED[$mime])) {
            $errors[] = 'Допускаются только изображения JPEG, PNG или WebP.';
        } elseif (getimagesize($file['tmp_name']) === false) {
            $errors[] = 'Файл не является корректным изображением.';
        } else {

            if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
                $errors[] = 'Не удалось создать каталог для изображений.';
            } else {

                /* Собственное имя файла исключает подмену пути */
                $name = 'dish_' . $dishId . '_' . bin2hex(random_bytes(6)) . '.' . ALLOWED[$mime];
                $path = UPLOAD_DIR . $name;

                if (!move_uploaded_file($file['tmp_name'], $path)) {
                    $errors[] = 'Не удалось сохранить файл на сервере.';
                } else {
                    $saved = 'img/dishes/' . $name;

                    /* Путь к изображению записывается в карточку блюда */
                    if ($dishId > 0) {
                        $db->execute(
                            'UPDATE dishes SET photo = :photo WHERE id_dishes = :dish',
                            [':photo' => $saved, ':dish' => $dishId]
                        );
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Публикация изображений — KITSUNE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<section class="page-head">
    <div class="container">
        <p class="breadcrumbs">Администрирование — Изображения</p>
        <h1>Публикация изображения блюда</h1>
    </div>
</section>

<main>
<section class="section">
    <div class="container">

        <?php if ($saved !== ''): ?>
            <p class="promo-term">Изображение опубликовано: <?= htmlspecialchars($saved, ENT_QUOTES, 'UTF-8') ?></p>
            <img src="../<?= htmlspecialchars($saved, ENT_QUOTES, 'UTF-8') ?>" alt="Загруженное изображение блюда" width="320">
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <p class="promo-term"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>

        <form class="feedback" action="upload.php" method="post" enctype="multipart/form-data">
            <div class="field">
                <label for="id_dishes">Идентификатор блюда</label>
                <input type="number" id="id_dishes" name="id_dishes" min="1" required>
            </div>

            <div class="field">
                <label for="photo">Файл изображения (JPEG, PNG, WebP, до 3 МБ)</label>
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" required>
            </div>

            <button class="btn btn-solid" type="submit">Загрузить</button>
        </form>

    </div>
</section>
</main>

</body>
</html>
