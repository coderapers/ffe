<?php
namespace app\framework\db\engines\mysql;

use app\framework\db\ColumnDescriptor;
use app\framework\db\exceptions\ConnectionException;
use app\framework\db\HasPDO;
use app\framework\db\Join;
use app\framework\db\Model;
use app\framework\db\exceptions;
use app\framework\db\QueryBuilder;
use app\framework\LazyObject;
use app\framework\system\common\RawString;
use app\framework\system\exceptions\Exception;
use app\framework\system\interfaces\FilterPredicate;
use PDO;
use app\framework\db\AbstractDB;
use app\framework\system\exceptions\InvalidCredentialsException;
use app\framework\system\exceptions\DuplicateException;
use app\framework\system\common\{AbstractFilter, AbstractFilterGroup};

/**
 * Класс подключения к базе данных через MySQL
 */
class DB extends AbstractDB implements HasPDO {

    private ?PDO $pdo = null;
    
    /**
     * Учетные данные для входа на сервер базы данных
     * @var array{engine: string, hostname: string, username: string, password: string, database: string, options: array}
     */
    private array $credentials;

    /**
     * Массив имен классов созданных моделей
     * @var array
     */
    private array $createdModelClasses = [];

    /**
     * Массив имен таблиц, которые уже присуствуют в базе данных
     * @var 
     */
    private ?array $tablesInDb = null;

    /**
     * Объект сопоставления типов MySQL и PHP
     * @var TypeMapping
     */
    private TypeMapping $typeMapping;

    /**
     * Подключиться к базе данных
     * @return static
     * @throws DuplicateException
     */
    public function connect(): static {
        if ($this->pdo !== null) {
            throw new DuplicateException("Database already connected");
        }
        $dsn = $this->buildDSN();
        $credentials = $this->getCredentials();
        $this->typeMapping = new TypeMapping();
        try {
            $this->pdo = new PDO($dsn, $credentials['username'], $credentials['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, 
            ]);
            # $this->pdo->exec("SET @@global.sql_mode= '';");
            return $this;
        } catch (\PDOException $ex) {
            ConnectionException::explainAndThrowError($this, $ex);
        }
    }

    /**
     * Отключиться от базы данных
     * @return static
     */
    public function disconnect(): static {
        return $this;
    }

    public function getPDO(): PDO {
        return $this->pdo;
    }

    /**
     * Получить ассоциативный массив с учетными данными
     * @return array{engine: string, hostname: string, username: string, password: string, database: string, options: array}
     */
    public function getCredentials(): array {
        if (!isset($this->credentials)) {
            throw new InvalidCredentialsException("Credentials not set");
        }
        return $this->credentials;
    }

    /**
     * Установить ассоциативный массив с учетными данными
     * @param array{engine: string, hostname: string, username: string, password: string, database: string, options: array} $credentials
     * @return void
     */
    public function setCredentials(array $credentials): void {
        $this->credentials = $credentials;
        $this->disconnect();
    }

    /**
     * Создать строку подключения
     * @return string
     */
    public function buildDSN(): string {
        /**
         * @var object{engine: string, hostname: string, username: string, password: string, database: string, options: array} $cred
         */
        $credentials = (object) $this->getCredentials();

        $charset = $credentials->options['charset'] ?? 'utf8mb4';
        $dsn = "mysql:host={$credentials->hostname};dbname={$credentials->database};charset=$charset";
        return $dsn;
    }

    /**
     * Инициализировать подключение к базе данных из параметров массива `db` в файле /config.php
     * @param array{engine: string, hostname: string, username: string, password: string, database: string, options: array} $dbConfig
     * @return static
     * @throws InvalidCredentialsException
     */
    public static function initInstanceFromConfig(array $dbConfig): static {
        $instance = new static();
        $instance->setCredentials($dbConfig);
        return $instance->connect();
    }

    public function getFilterOperatorRepresentation(string $operator, $arg): string {
        $operator = strtoupper(trim($operator));
        if ($operator == 'IN') {
            foreach ($arg as &$item) {
                $item = $this->quoteValue($item);
            }
            return $operator . ' (' . join(', ', $arg) . ')';
        } elseif ($operator == 'BETWEEN') {
            return $operator . ' ' . $this->quoteValue($arg[0]) . ' AND ' . $this->quoteValue($arg[1]);
        } elseif ($operator == 'LIKE') {
            return $operator . ' ' . $this->quoteValue($arg[0]) . ' ESCAPE ' . $this->quoteValue("$arg[1]");
        }
        return $operator . ' ' . $this->quoteValue($arg);
    }

    /**
     * Получить представление группы фильтров
     * @param string $operator
     * @param AbstractFilter[] $filters
     * @return string
     */
    public function getFilterGroupRepresentation(string $operator, array $filters): string {
        $result = [];
        foreach ($filters as $column => $filter) {
            $isPredicate = is_object($filter) && is_subclass_of($filter, FilterPredicate::class);
            $isRAW = is_a($filter, RawString::class);
            $result []= $this->quoteIdentifier($column) . ($isPredicate ? (' ' . $this->getFilterOperatorRepresentation($filter->operator, $filter->arg)) : (' = ' . ($isRAW ? $filter->getRepresentation($this) : $this->quoteValue($filter))));
        }
        $result = join(" $operator ", $result);
        return $result;
    }

    public function createRecordset(LazyObject|string $table): Recordset {
        return new Recordset($this, $table);
    }

    public function createRecord(string $table): Record {
        return new Record($this, $table);
    }

    public function quoteIdentifier(string $identifier): string {
        $identifier = explode('.', $identifier);
        $isWildcard = (count($identifier) == 2) && (trim($identifier[1]) == '*');
        foreach ($identifier as &$chunk) {
            $chunk = '`' . substr($this->pdo->quote(trim("$chunk")), 1, -1) . '`';
        }
        if ($isWildcard) {
            $chunk = '*';
        }
        $identifier = join('.', $identifier);
        return $identifier;
    }

    public function quoteValue($value): string {
        return (is_int($value) || is_float($value)) ? "$value" : $this->pdo->quote($value);
    }
    
    public function findRecords(string $table, array $condition, int $offset = 0, int $limit = PHP_INT_MAX): Recordset {
        $query = $this->createRecordset($table);
        $fetcher = $query->buildQuery()->where($condition)->setOffset($offset)->setLimit($limit)->executeSelect();
        return $query;
    }

    private function executeWithErrorCheck(string $sql, ?array $args, ?string $modelClass = null): Fetcher|bool {
        trigger('sql_exec', $sql);
        try {
            if ($args !== null) {
                return new Fetcher($this, $sql, $args, $modelClass);
            } else {
                return $this->pdo->exec($sql);
            }
        } catch (\PDOException $ex) {
            exceptions\QueryException::explainAndThrowError($this, $ex, $sql, $args);
        }
        return false;
    }

    public function query(string $sql, array $args = [], ?string $modelClass = null): Fetcher {
        return $this->executeWithErrorCheck($sql, $args, $modelClass);
    }

    /**
     * Выполнить SQL-запрос
     * @param string $sql
     * @return bool|Fetcher
     */
    public function execute(string $sql) {
        return $this->executeWithErrorCheck($sql, null);
    }

    /**
     * Получить имя класса для записи
     * @return class-string<Record>
     */
    public function getRecordClassName(): string {
        return Record::class;
    }

    public function getPrimaryKeyOfTable(string $table): string {
        $sql = "SELECT COLUMN_NAME
                    FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = ?
                    AND TABLE_NAME = ?
                    AND CONSTRAINT_NAME = 'PRIMARY'";
        return $this->queryOnce($sql, [$this->credentials['database'], $table]);
    }

    /**
     * Собрать SQL-код для блока `WHERE` из условий
     * @param array|FilterPredicate[]|AbstractFilter[]|AbstractFilterGroup[] $criteria
     * @return string
     */
    public function buildWhereSQL(array $criteria): string {
        if (is_subclass_of($criteria, AbstractFilter::class)) {
            return $criteria->getRepresentation($this);
        } elseif (is_array($criteria)) {
            return _and($criteria)->getRepresentation($this);
        } else {
            throw new \ParseError("Provided WHERE criteria is not FilterPredicate[] or array");
        }
    }

    public function buildOrderBySQL(array $assocSorting): string {
        $sql = [];
        foreach ($assocSorting as $column => $direction) {
            $direction = strtoupper(trim($direction)) != 'ASC' ? 'DESC' : 'ASC';
            $sql []= $this->quoteIdentifier($column) . ' ' . $direction;
        }
        $sql = join(', ', $sql);
        return $sql;
    }

    public function buildLimitSQL(int $offset, int $limit): string {
        $sql = [];
        if ($limit < PHP_INT_MAX) {
            $sql []= "LIMIT $limit";
        }
        if ($offset > 0) {
            $sql []= "OFFSET $offset";
        }
        $sql = join(' ', $sql);
        return $sql;
    }

    public function getStoredTables(): array {
        return $this->pdo->query("SHOW TABLES;")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function createTableFromModel(string $modelClass, bool $ifNotExists = true): bool {
        if ($this->createdModelClasses[$modelClass] ?? false) {
            return false;
        }
        $modelClass = trim("$modelClass");
        if (!is_subclass_of($modelClass, Model::class)) {
            throw new \TypeError("Class '$modelClass' is not Model subclass");
        }
        $def = $modelClass::parseDocComment();
        $table = mb_strtolower(trim(trim($def->name) == '' ? mb_strtolower(class_name($modelClass)) : $def->name));
        if ($this->tablesInDb === null) {
            $this->tablesInDb = array_map(fn($v) => array_values($v)[0], $this->query("SHOW TABLES;")->toArray());
        }
        if (in_array($table, $this->tablesInDb)) {
            $this->createdModelClasses[$modelClass] = true;
            return false;
        }
        $table = $this->quoteIdentifier($table);
        $ifNotExists = $ifNotExists ? ' IF NOT EXISTS' : '';
        $mesh = [];
        foreach ($def->properties as $propertyName => $property) {
            $mesh []= $this->quoteIdentifier($propertyName) . ' ' . trim($property->sqlColumnDefinition);
        }
        foreach ($def->indexes as $index) {
            $name = trim("$index->name");
            $name = $name != '' ? " $name" : '';
            $mesh []= trim("$index->type") . $name . ' ' . trim("$index->arguments");
        }
        $mesh = PHP_EOL . "\t" . join(', ' . PHP_EOL . "\t", $mesh);
        $sql = "CREATE TABLE$ifNotExists $table ($mesh" . PHP_EOL . ");";
        $tablesBefore = $this->getStoredTables();
        $this->execute($sql);
        $tablesAfter = $this->getStoredTables();
        $this->createdModelClasses[$modelClass] = true;
        $result = count(array_diff($tablesAfter, $tablesBefore)) > 0;
        return $result;  
    }

    /**
     * Получить специфическое имя класса по ошибке
     * @param \PDOException $ex
     * @return string|null
     */
    public function getSpecificExceptionClass(\Throwable $ex): ?string {
        $specificCode = isset($ex->errorInfo) ? ($ex->errorInfo[1] ?? null) : null;
        $errorCode = $ex->getCode();
        $errorCode = is_numeric($errorCode) ? intval($errorCode) : $errorCode;
        return match ($errorCode) {
            23000 => match ($specificCode) {
                1062 => exceptions\DataDuplicateException::class,
                default => exceptions\IntegrityConstraintViolation::class,
            },
            1049 => exceptions\DatabaseNotFoundException::class,
            default => match ($specificCode) {
                1364 => exceptions\ValueRequiredException::class,
                default => null
            },
        };
    }

    public function getSpecificExceptionInfo(\Throwable $ex): ?array {
        $specificCode = isset($ex->errorInfo) ? ($ex->errorInfo[1] ?? null) : null;
        $errorCode = $ex->getCode();
        $errorCode = is_numeric($errorCode) ? intval($errorCode) : $errorCode;
        $errorMessage = $ex->getMessage();
        $matches = match ($errorCode) {
            23000 => match ($specificCode) {
                1062 => array_drop_numeric_keys(preg_matches("/.+\\'(?P<value>.*)\\'.+'(?P<key>.*)\\'/", $errorMessage)),
                default => null,
            },
            default => match ($specificCode) {
                1364 => array_drop_numeric_keys(preg_matches("/.+\\'(?P<key>[\\w\\d]+)\\'/", $errorMessage)),
                default => null
            },
        };
        return $matches;
    }

    /**
     * Получить подробное описание ошибки для исключения
     * @param \Exception $ex
     * @return ?string
     */
    public function getSpecificExceptionExplaination(\Throwable $ex): ?string {
        $specificCode = isset($ex->errorInfo) ? ($ex->errorInfo[1] ?? null) : null;
        return match ($ex->getCode()) {
            1049 => $this->getCredentials()['database'],
            default => null,
        };
    }

    public function buildJoinSQL(Join $join): string {
        $sql = $join->type->name . ' JOIN ' . (is_a($join->table, QueryBuilder::class) ? ('(' . $this->buildSelectSQL($join->table) . ')') : $this->quoteIdentifier($join->table));
        if (trim($join->tableAlias) != '') {
            $sql .= ' ' . $this->quoteIdentifier($join->tableAlias);
        }
        $sql .= ' ON (' . $this->buildWhereSQL($join->condition) . ')';
        return $sql;
    }

    public function buildSelectSQL(QueryBuilder $builder): string {
        $eol = PHP_EOL;
        $from = mb_strtolower(trim($builder->table));
        if ($from != '') {
            $from = 'FROM ' . $this->quoteIdentifier($from);
        }
        if (!count($builder->columns)) {
            $columns = '*';
        } else {
            $columns = $builder->columns;
            foreach ($columns as $sourceColumn => &$column) {
                if (is_int($sourceColumn)) {
                    $column = $this->quoteIdentifier($column);
                } else {
                    $column = $this->quoteIdentifier($sourceColumn) . ' AS ' . $this->quoteIdentifier($column);
                }
            }
            $columns = join(', ', $columns);
        }
        if ($columns != '') {
            $columns = " $columns ";
        }
        $joins = [];
        foreach ($builder->joins as $join) {
            $joins []= $this->buildJoinSQL($join);
        }
        $joins = join(" $eol\t", $joins);
        if ($joins != '') {
            $joins = " $eol $joins";
        }
        $where = $this->buildWhereSQL($builder->condition);
        if ($where != '') {
            $where = " $eol WHERE $where";
        }
        $orderBy = $this->buildOrderBySQL($builder->sorting);
        if ($orderBy != '') {
            $orderBy = " $eol ORDER BY $orderBy";
        }
        $limit = $this->buildLimitSQL($builder->offset, $builder->limit);
        if ($limit != '') {
            $limit = " $eol $limit";
        }
        $sql = "SELECT$columns$from$joins$where$orderBy$limit";
        return $sql;
    }

    public function getTableColumnsDescribe(string $table, bool $reload = false): array {
        $table = $this->quoteIdentifier($table);
        $result = [];
        $fetcher = $this->query("DESCRIBE $table;", []);
        foreach ($fetcher as $record) {
            $result[$record['Field']] = $record;
        }
        $fetcher->close();
        foreach ($result as &$record) {
            $record = ColumnDescriptor::createBySqlType($this, $record['Field'], explode('(', $record['Type'], 2)[0], $record['Null'] != 'NO', $record['Key'] == 'PRI');
        }
        return $result;
    }

    public function getTypeMapping(): TypeMapping {
        return $this->typeMapping;
    }
}