<?php
/* ============================================================
   db.php — организация поддержки базы данных в PHP.
   Класс Database инкапсулирует соединение через PDO и
   предоставляет методы для выполнения подготовленных запросов.
   Подготовленные выражения защищают от SQL-инъекций.
   ============================================================ */

declare(strict_types=1);

class Database
{
    /** Параметры авторизации на сервере базы данных */
    private const HOST     = 'localhost';
    private const DBNAME   = 'kitsune';
    private const USER     = 'root';
    private const PASSWORD = '';
    private const CHARSET  = 'utf8mb4';

    /** @var PDO дескриптор соединения */
    private PDO $pdo;

    /** @var Database|null единственный экземпляр класса */
    private static ?Database $instance = null;

    /**
     * Функция-конструктор выполняет соединение с базой данных.
     * При ошибке подключения работа скрипта прекращается.
     */
    private function __construct()
    {
        $dsn = 'mysql:host=' . self::HOST . ';dbname=' . self::DBNAME . ';charset=' . self::CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO($dsn, self::USER, self::PASSWORD, $options);
        } catch (PDOException $e) {
            /* Текст системной ошибки пользователю не показывается */
            error_log('Ошибка подключения к БД: ' . $e->getMessage());
            exit('Сервис временно недоступен. Попробуйте обновить страницу позже.');
        }
    }

    /** Возвращает единственный экземпляр соединения */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }

        return self::$instance;
    }

    /**
     * Выполняет SQL-запрос и возвращает все строки
     * в виде ассоциативного массива.
     *
     * @param string $sql    запрос с именованными параметрами
     * @param array  $params значения параметров
     */
    public function query(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /** Возвращает одну строку результата или null */
    public function queryOne(string $sql, array $params = []): ?array
    {
        $rows = $this->query($sql, $params);

        return $rows[0] ?? null;
    }

    /**
     * Выполняет запрос без выборки (INSERT, UPDATE, DELETE)
     * и возвращает число затронутых строк.
     */
    public function execute(string $sql, array $params = []): int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->rowCount();
    }

    /** Возвращает идентификатор последней добавленной записи */
    public function lastId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    /** Транзакции нужны при оформлении заказа */
    public function begin(): void    { $this->pdo->beginTransaction(); }
    public function commit(): void   { $this->pdo->commit(); }
    public function rollback(): void { $this->pdo->rollBack(); }
}

/* Проверка подключения при подключении файла */
$db = Database::getInstance();
