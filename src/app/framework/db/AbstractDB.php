<?php
namespace app\framework\db;

use app\framework\LazyObject;
use app\framework\system\exceptions\{ClassNotFoundException, DuplicateException, Exception};
use app\framework\system\interfaces\{CanProcessFilterGroup, CanProcessFilters, FilterPredicate};
use app\framework\system\common\{AbstractFilter, AbstractFilterGroup};
use app\framework\system\interfaces\HasCredentials;

/**
 * Абстрактный класс базы данных
 */
abstract class AbstractDB implements HasCredentials, CanProcessFilters, CanProcessFilterGroup {

    /**
     * Собрать SQL-запрос `SELECT` на основе объекта построителя запросов
     * @param QueryBuilder $builder
     * @return string Возвращает SQL: `SELECT <колонки> FROM <таблица> [JOIN, JOIN ... ] [WHERE ...] [ORDER BY ...] [LIMIT ...]`
     */
    abstract public function buildSelectSQL(QueryBuilder $builder): string;

    /**
     * Собрать SQL-код `JOIN` на основе объекта объединения таблиц Join
     * @param Join $join
     * @return string Возвращает SQL: `[LEFT | INNER | RIGHT | OUTER] JOIN <таблица> [псевдоним] ON (<условие> [, условие])`
     */
    abstract public function buildJoinSQL(Join $join): string;

    /**
     * Собрать SQL-код для блока `WHERE` из условий
     * @param array|FilterPredicate[]|AbstractFilter[]|AbstractFilterGroup[] $criteria
     * @return string Возврашает SQL: `WHERE <условие> [ [AND | OR] условие ] ...`
     */
    abstract public function buildWhereSQL(array $criteria): string;

    /**
     * Собрать SQL-код для блока `ORDER BY` из ассоциативного массива выбора сортировки в формате `['поле' => 'ASC' | 'DESC', ...]`
     * @param array $assocSorting
     * @return string Возврашает SQL: `ORDER BY <поле> [ASC | DESC], ...`
     */
    abstract public function buildOrderBySQL(array $assocSorting): string;

    /**
     * Собрать SQL-код для блока `LIMIT`
     * @param int $offset Смещение выборки
     * @param int $limit Ораничение выборки по количеству
     * @return string
     */
    abstract public function buildLimitSQL(int $offset, int $limit): string;

    /**
     * Создать строку подключения
     * @return string Возвращает строку подключения к источнику данных (DSN)
     */
    abstract public function buildDSN(): string;

    /**
     * Подключиться к базе данных
     * @return static
     * @throws DuplicateException Выбрасывает исключение `DuplicateException`, если подключение уже было выполнено.
     */
    abstract public function connect(): static;

    /**
     * Отключиться от базы данных
     * @return static
     */
    abstract public function disconnect(): static;

    /**
     * Найти набор записей по условию
     * @param string $table Имя таблицы
     * @param mixed[]|AbstractFilter[] $condition Ассоциативный массив для фильтрации
     * @return AbstractRecordset<AbstractRecord|array>
     */
    abstract public function findRecords(string $table, array $condition, int $offset = 0, int $limit = PHP_INT_MAX): AbstractRecordset;

    /**
     * Получить ассоциативный массив с именами колонок и их типами данных
     * @param string $table Имя таблицы
     * @param bool $reload Требуется ли перечитать информацию
     * @return ColumnDescriptor[]
     */
    abstract public function getTableColumnsDescribe(string $table, bool $reload = false): array;

    /**
     * Получить объект ассоциации типов данных SQL к PHP.
     * @return AbstractTypeMapping
     */
    abstract public function getTypeMapping(): AbstractTypeMapping;

    /**
     * Получить экранированное значение
     * @param mixed $value
     * @return string
     */
    abstract public function quoteValue($value): string;

    /**
     * Получить экранированное имя идентификатора (имя поля, таблицы и .т.п)
     * @param string $identifier
     * @return string
     */
    abstract public function quoteIdentifier(string $identifier): string;

    /**
     * Создать объект записи
     * @param string $table Имя таблицы
     * @return AbstractRecord
     */
    abstract public function createRecord(string $table): AbstractRecord;

    /**
     * Получить имя первичного ключа по имени таблицы
     * @param string $table
     * @return string
     */
    abstract public function getPrimaryKeyOfTable(string $table): string;

    /**
     * Создать объект набора записей по имени таблицы
     * @param LazyObject|string $table Имя таблица, или ленывый объект, содержащий в себе имя класса
     * @return void
     */
    abstract public function createRecordset(LazyObject|string $table): AbstractRecordset;

    /**
     * Создать объект запроса для класса модели
     * @template T of Model
     * @param class-string<T> $modelClass
     * @return AbstractRecordset<T>
     */
    public function createRecordsetForModel(string $modelClass): AbstractRecordset {
        return $this->createRecordset(new LazyObject($modelClass));
    }

    /**
     * Создать объект извлечения данных из SQL-запроса
     * @param string $sql SQL-запрос
     * @param array $args Аргументы для подстановки в SQL-запрос
     * @param ?string $modelClass Имя класса модели, если нужно возвращать не ассоциативный массив, а объекты модели
     * @return AbstractFetcher
     */
    abstract public function query(string $sql, array $args = [], ?string $modelClass = null): AbstractFetcher;

    /**
     * Получить объяснение для определенной специфической ошибки
     * @param \Throwable $ex
     * @return ?string
     */
    abstract public function getSpecificExceptionClass(\Throwable $ex): ?string;

    /**
     * Получить информацию для определенной специфической ошибки
     * @param \Throwable $ex
     * @return ?array
     */
    abstract public function getSpecificExceptionInfo(\Throwable $ex): ?array;

    abstract public function getSpecificExceptionExplaination(\Throwable $ex): ?string;
    
    /**
     * Получить имя класса для записи
     * @return class-string<AbstractRecord>
     */
    abstract public function getRecordClassName(): string;

    /**
     * Создать таблицу для определенной модели
     * @param string $modelClass Имя класса модели
     * @param bool $ifNotExists Создавать только если таблицы нету в базе данных
     * @return bool Возвращает признак того, было ли выполнено создание таблицы, или процесс был проигнорирован.
     */
    abstract public function createTableFromModel(string $modelClass, bool $ifNotExists = true): bool;

    /**
     * Получить массив с именами таблиц хранимых в базе данных
     * @return string[]
     */
    abstract public function getStoredTables(): array;

    /**
     * Выполнить SQL-запрос и получить одну строку из ответа сервера базы данных
     * @param string $sql SQL-запрос
     * @param array $args Аргументы подстановки
     * @return ?array Возвращает ассоциативный массив, или `null`, если запрос не подходит не под один критерий
     */
    public function queryRow(string $sql, array $args = []): ?array {
        $fetcher = $this->query($sql, $args);
        if (($data = $fetcher->nextData()) !== null) {
            return (array) $data;
        } else {
            return null;
        }
    }

    /**
     * Выполнить SQL-запрос и получить одно единственное значение из ответа сервера базы данных
     * @param string $sql SQL-запрос
     * @param array $args Аргументы подстановки
     * @return bool|int|float|string|null Возвращает скалярное значение
     */
    public function queryOnce(string $sql, array $args = []): bool|int|float|string|null {
        $row = $this->queryRow($sql, $args);
        if (($row !== null) && count($row)) {
            $slice = array_values(array_slice($row, 0, 1, false));
            if (count($slice) > 0) {
                return $slice[0];
            }
            return NAN;
        } else {
            return NAN;
        }
    }

    /**
     * Получить абсолютный путь до пространства имен движка базы данных
     * @param string $engine
     * @return string
     */
    public static function getEngineAbsPath(string $engine): string {
        return "/engines/" . trim($engine);
    }

    /**
     * Получить имя пространства имен для движка базы данных
     * @param string $engine
     * @return string
     */
    public static function getEngineNamespace(string $engine): string {
        $abspath = str_replace('/', '\\', static::getEngineAbsPath($engine));
        return __NAMESPACE__ . "$abspath";
    }

    /**
     * Получить имя класса движка базы данных
     * @param string $engine
     * @return class-string<AbstractDB>
     */
    public static function getEngineClass(string $engine): string {
        $namespace = static::getEngineNamespace($engine);
        return "$namespace\\DB";
    }

    /**
     * Инициализировать подключение к базе данных из параметров массива `db` в файле /config.php
     * @param array{engine: string, hostname: string, username: string, password: string, database: string, options: array} $dbConfig
     * @return static
     * @throws Exception
     */
    public static function initInstanceFromConfig(array $dbConfig): static {
        $engine = strtolower(trim($dbConfig['engine']));

        /**
         * @var class-string<static>
         */
        $class = static::getEngineClass($engine);

        $abspath = static::getEngineAbsPath($engine);
        if (is_dir(__DIR__ . $abspath) && is_file(__DIR__ . "$abspath/DB.php")) {
            return $class::initInstanceFromConfig($dbConfig);
        } else {
            throw new ClassNotFoundException("Database class '$class' for engine '$engine' not found");
        }
    }
}