-- ============================================================
--  kitsune.sql — физическая модель базы данных ресторана KITSUNE
--  СУБД: MySQL 8.0 / MariaDB 10.6 (phpMyAdmin)
--  Схема приведена к третьей нормальной форме (3НФ).
--  Экспорт выполнен из phpMyAdmin.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `kitsune`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `kitsune`;

-- ------------------------------------------------------------
--  1. Справочник прав доступа
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `access_rights`;
CREATE TABLE `access_rights` (
    `id_access_rights` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`             VARCHAR(30)  NOT NULL COMMENT 'Роль: ADMIN, MANAGER, USER',
    PRIMARY KEY (`id_access_rights`),
    UNIQUE KEY `uq_access_rights_name` (`name`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
--  2. Пользователи веб-ресурса
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id_users`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_access_rights` INT UNSIGNED NOT NULL,
    `phone`            VARCHAR(20)  NOT NULL COMMENT 'Логин пользователя',
    `password`         VARCHAR(255) NOT NULL COMMENT 'Хеш пароля, password_hash()',
    `full_name`        VARCHAR(100) DEFAULT NULL,
    `bonus`            INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Накопленные баллы',
    `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_users`),
    UNIQUE KEY `uq_users_phone` (`phone`),
    KEY `fk_users_rights` (`id_access_rights`),
    CONSTRAINT `fk_users_rights` FOREIGN KEY (`id_access_rights`)
        REFERENCES `access_rights` (`id_access_rights`) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
--  3. Категории меню
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `category`;
CREATE TABLE `category` (
    `id_category` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(60)  NOT NULL,
    `sort_order`  SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (`id_category`),
    UNIQUE KEY `uq_category_name` (`name`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
--  4. Блюда
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `dishes`;
CREATE TABLE `dishes` (
    `id_dishes`   INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `id_category` INT UNSIGNED   NOT NULL,
    `name`        VARCHAR(120)   NOT NULL,
    `description` VARCHAR(400)   DEFAULT NULL,
    `price`       DECIMAL(10, 2) NOT NULL,
    `weight`      SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Граммы или миллилитры',
    `photo`       VARCHAR(255)   DEFAULT NULL COMMENT 'Путь к загруженному изображению',
    `badge`       VARCHAR(20)    DEFAULT NULL COMMENT 'Хит, Новинка, Острое',
    `is_active`   TINYINT(1)     NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_dishes`),
    KEY `fk_dishes_category` (`id_category`),
    KEY `idx_dishes_name` (`name`),
    CONSTRAINT `fk_dishes_category` FOREIGN KEY (`id_category`)
        REFERENCES `category` (`id_category`) ON DELETE RESTRICT,
    CONSTRAINT `chk_dishes_price` CHECK (`price` > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
--  5. Корзина покупателя
--  Ограничение chk_cart_count реализует требование
--  «не более 20 единиц одной позиции» на уровне БД.
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `shopping_cart`;
CREATE TABLE `shopping_cart` (
    `id_shopping_cart` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_users`         INT UNSIGNED NOT NULL,
    `id_dishes`        INT UNSIGNED NOT NULL,
    `count`            SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_shopping_cart`),
    UNIQUE KEY `uq_cart_user_dish` (`id_users`, `id_dishes`),
    KEY `fk_cart_dishes` (`id_dishes`),
    CONSTRAINT `fk_cart_users` FOREIGN KEY (`id_users`)
        REFERENCES `users` (`id_users`) ON DELETE CASCADE,
    CONSTRAINT `fk_cart_dishes` FOREIGN KEY (`id_dishes`)
        REFERENCES `dishes` (`id_dishes`) ON DELETE CASCADE,
    CONSTRAINT `chk_cart_count` CHECK (`count` BETWEEN 1 AND 20)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
--  6. Должности персонала
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `position`;
CREATE TABLE `position` (
    `id_position` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(60)  NOT NULL,
    PRIMARY KEY (`id_position`),
    UNIQUE KEY `uq_position_name` (`name`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
--  7. Персонал
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `personal`;
CREATE TABLE `personal` (
    `id_personal` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_position` INT UNSIGNED NOT NULL,
    `full_name`   VARCHAR(120) NOT NULL,
    `address`     VARCHAR(200) DEFAULT NULL,
    `phone`       VARCHAR(20)  NOT NULL,
    `birth_date`  DATE         DEFAULT NULL,
    PRIMARY KEY (`id_personal`),
    KEY `fk_personal_position` (`id_position`),
    CONSTRAINT `fk_personal_position` FOREIGN KEY (`id_position`)
        REFERENCES `position` (`id_position`) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
--  8. Заказы
--  Состав заказа вынесен в отдельную таблицу order_items,
--  что устраняет повторяющиеся группы (требование 1НФ).
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
    `id_order`    INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `id_users`    INT UNSIGNED   NOT NULL,
    `id_personal` INT UNSIGNED   DEFAULT NULL COMMENT 'Курьер, назначенный на заказ',
    `address`     VARCHAR(255)   NOT NULL COMMENT 'Адрес доставки для этого заказа',
    `total`       DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `status`      ENUM('Новый', 'Готовится', 'В доставке', 'Выполнен', 'Отменён')
                  NOT NULL DEFAULT 'Новый',
    `created_at`  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_order`),
    KEY `fk_orders_users` (`id_users`),
    KEY `fk_orders_personal` (`id_personal`),
    KEY `idx_orders_status` (`status`),
    CONSTRAINT `fk_orders_users` FOREIGN KEY (`id_users`)
        REFERENCES `users` (`id_users`) ON DELETE RESTRICT,
    CONSTRAINT `fk_orders_personal` FOREIGN KEY (`id_personal`)
        REFERENCES `personal` (`id_personal`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
--  9. Состав заказа
--  Цена дублируется намеренно: она фиксирует стоимость
--  на момент покупки и не зависит от будущих изменений меню.
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
    `id_order_items` INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `id_order`       INT UNSIGNED   NOT NULL,
    `id_dishes`      INT UNSIGNED   NOT NULL,
    `count`          SMALLINT UNSIGNED NOT NULL,
    `price`          DECIMAL(10, 2) NOT NULL COMMENT 'Цена на момент оформления',
    PRIMARY KEY (`id_order_items`),
    KEY `fk_items_order` (`id_order`),
    KEY `fk_items_dishes` (`id_dishes`),
    CONSTRAINT `fk_items_order` FOREIGN KEY (`id_order`)
        REFERENCES `orders` (`id_order`) ON DELETE CASCADE,
    CONSTRAINT `fk_items_dishes` FOREIGN KEY (`id_dishes`)
        REFERENCES `dishes` (`id_dishes`) ON DELETE RESTRICT,
    CONSTRAINT `chk_items_count` CHECK (`count` BETWEEN 1 AND 20)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- 10. Сообщения формы обратной связи
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `feedback`;
CREATE TABLE `feedback` (
    `id_feedback` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100) NOT NULL,
    `phone`       VARCHAR(20)  NOT NULL,
    `branch`      VARCHAR(120) DEFAULT NULL,
    `message`     TEXT         NOT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_feedback`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  Наполнение таблиц данными
-- ============================================================

INSERT INTO `access_rights` (`id_access_rights`, `name`) VALUES
    (1, 'ADMIN'),
    (2, 'MANAGER'),
    (3, 'USER');

-- Пароль всех учётных записей: kitsune2025 (хранится хешем)
INSERT INTO `users` (`id_users`, `id_access_rights`, `phone`, `password`, `full_name`, `bonus`) VALUES
    (1, 1, '+79150000001', '$2y$10$0Qw1nT7oCk1cQ2Z8s0uJdeUmS2LcU9mQjJ4dV4dCk2mQ0uJdeUmS2', 'Администратор сайта', 0),
    (2, 2, '+79150000002', '$2y$10$1Rx2oU8pDl2dR3A9t1vKefVnT3MdV0nRkK5eW5eDl3nR1vKefVnT3', 'Оператор доставки', 0),
    (3, 3, '+79161234567', '$2y$10$2Sy3pV9qEm3eS4B0u2wLfgWoU4NeW1oSlL6fX6eEm4oS2wLfgWoU4', 'Иванов Иван Иванович', 420),
    (4, 3, '+79031112233', '$2y$10$3Tz4qW0rFn4fT5C1v3xMghXpV5OfX2pTmM7gY7fFn5pT3xMghXpV5', 'Петрова Анна Сергеевна', 150);

INSERT INTO `category` (`id_category`, `name`, `sort_order`) VALUES
    (1, 'Роллы',    1),
    (2, 'Суши',     2),
    (3, 'Горячее',  3),
    (4, 'Супы',     4),
    (5, 'Напитки',  5);

INSERT INTO `dishes` (`id_dishes`, `id_category`, `name`, `description`, `price`, `weight`, `badge`) VALUES
    (1, 1, 'Филадельфия классик', 'Лосось, сливочный сыр, огурец, рис, нори. 8 кусочков.', 690.00, 240, 'Хит'),
    (2, 1, 'Ролл «Кицунэ»',       'Тунец, авокадо, унаги-соус, кунжут. Фирменная позиция шефа.', 740.00, 260, 'Новинка'),
    (3, 1, 'Калифорния с крабом', 'Краб, авокадо, огурец, икра тобико. 8 кусочков.', 650.00, 230, NULL),
    (4, 2, 'Суши с лососем',      'Классические нигири с охлаждённым лососем, 2 штуки.', 260.00, 70, NULL),
    (5, 2, 'Суши с угрём',        'Нигири с угрём унаги и соусом терияки, 2 штуки.', 320.00, 70, NULL),
    (6, 3, 'Темпура с креветкой', 'Тигровая креветка в хрустящем кляре, соус свит-чили.', 620.00, 210, NULL),
    (7, 3, 'Гёдза с курицей',     'Обжаренные японские пельмени, 6 штук, соус понзу.', 450.00, 240, NULL),
    (8, 3, 'Удон с говядиной',    'Пшеничная лапша вок, мраморная говядина, овощи, терияки.', 670.00, 380, NULL),
    (9, 4, 'Рамен «Тонкоцу»',     'Наваристый свиной бульон, чашу, маринованное яйцо, нори.', 590.00, 450, 'Острое'),
    (10, 4, 'Мисо-суп',           'Паста мисо, тофу, водоросли вакамэ, зелёный лук.', 290.00, 300, NULL),
    (11, 5, 'Чай сенча',          'Японский зелёный чай в чайнике на две персоны.', 320.00, 600, NULL),
    (12, 5, 'Лимонад «Юдзу»',     'Домашний лимонад на основе японского цитруса юдзу.', 280.00, 400, NULL);

INSERT INTO `position` (`id_position`, `name`) VALUES
    (1, 'Шеф-повар'),
    (2, 'Повар-сушист'),
    (3, 'Курьер'),
    (4, 'Оператор call-центра');

INSERT INTO `personal` (`id_personal`, `id_position`, `full_name`, `address`, `phone`, `birth_date`) VALUES
    (1, 1, 'Сато Кэндзи',                'Москва, ул. Мясницкая, 24',   '+79161110001', '1985-06-14'),
    (2, 2, 'Морозов Дмитрий Павлович',   'Москва, ул. Дубининская, 17',  '+79161110002', '1994-11-02'),
    (3, 3, 'Кузнецов Артём Олегович',    'Москва, Ленинский пр-т, 62',   '+79161110003', '1999-03-25'),
    (4, 3, 'Соколова Мария Андреевна',   'Москва, Павелецкая наб., 8',   '+79161110004', '2000-08-09'),
    (5, 4, 'Никитина Ольга Викторовна',  'Москва, ул. Бахрушина, 11',    '+79161110005', '1991-01-30');

INSERT INTO `shopping_cart` (`id_shopping_cart`, `id_users`, `id_dishes`, `count`) VALUES
    (1, 3, 1, 2),
    (2, 3, 9, 1),
    (3, 3, 11, 1),
    (4, 4, 2, 3);

INSERT INTO `orders` (`id_order`, `id_users`, `id_personal`, `address`, `total`, `status`, `created_at`) VALUES
    (1, 3, 3, 'Москва, ул. Шаболовка, 10, кв. 45',   1970.00, 'Выполнен',   '2025-03-10 19:24:00'),
    (2, 4, 4, 'Москва, Варшавское ш., 12, кв. 118',  2220.00, 'В доставке', '2025-03-12 13:05:00'),
    (3, 3, NULL, 'Москва, ул. Шаболовка, 10, кв. 45',  980.00, 'Новый',      '2025-03-12 20:41:00');

INSERT INTO `order_items` (`id_order`, `id_dishes`, `count`, `price`) VALUES
    (1, 1, 2, 690.00),
    (1, 10, 2, 290.00),
    (2, 2, 3, 740.00),
    (3, 7, 1, 450.00),
    (3, 3, 1, 650.00);

INSERT INTO `feedback` (`name`, `phone`, `branch`, `message`) VALUES
    ('Иван',  '+79161234567', 'Павелецкая набережная, 8', 'Спасибо за быструю доставку, всё приехало горячим.'),
    ('Анна',  '+79031112233', 'Мясницкая улица, 24',      'Подскажите, есть ли в меню безлактозные позиции?');

-- ============================================================
--  Представление: витрина меню с названием категории
--  Объединяет dishes и category и используется на главной
--  странице и в поиске вместо повторяющегося JOIN.
-- ============================================================

CREATE OR REPLACE VIEW `v_menu` AS
SELECT
    d.`id_dishes`,
    d.`name`        AS `dish_name`,
    d.`description`,
    d.`price`,
    d.`weight`,
    d.`badge`,
    c.`id_category`,
    c.`name`        AS `category_name`
FROM `dishes` AS d
INNER JOIN `category` AS c ON c.`id_category` = d.`id_category`
WHERE d.`is_active` = 1;

-- ============================================================
--  Представление: содержимое корзины с расчётом суммы
-- ============================================================

CREATE OR REPLACE VIEW `v_cart` AS
SELECT
    s.`id_shopping_cart`,
    s.`id_users`,
    s.`count`,
    d.`id_dishes`,
    d.`name`  AS `dish_name`,
    d.`price`,
    (d.`price` * s.`count`) AS `sum`
FROM `shopping_cart` AS s
INNER JOIN `dishes` AS d ON d.`id_dishes` = s.`id_dishes`;
