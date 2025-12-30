<?php
namespace app\framework\db;

use AllowDynamicProperties;
use app\framework\db\exceptions\ColumnNotFoundException;
use app\framework\system\exceptions\EmptyException;
use app\framework\system\interfaces\{FilterPredicate, HasDraft};
use app\framework\system\common\{AbstractFilter, AbstractFilterGroup};

#[AllowDynamicProperties]
/**
 * Абстракный класс записи
 */
abstract class AbstractRecord implements HasDraft {
    private AbstractDB $__db;
    private bool $__isDraft = false;
    private array $__initialData = [];
    private array $__draftData = [];
    private string $__primaryKeyColumn = '';
    private string $__table;
    private array $__columns;

    /**
     * Ассоциативный массив со структурой `['имя таблицы' => ['имя поля' => 'тип данных PHP']]`
     * @var string[][]
     */
    private static $__types = [];

    /**
     * Ассоциативный массив соответствий имен таблиц к именам колонок первичных ключей
     * @var string[]
     */
    private static $__primaryKeys = [];

    /**
     * Конструктор объекта записи
     * @param AbstractDB $db Объект соединения
     * @param string $table Имя таблицы
     * @param ?array $initialData Данные для записи в изначальное состояние записи
     */
    public function __construct(AbstractDB $db, string $table, ?array $initialData = null) {
        $this->__db = $db;
        $this->__table = $table;
        $this->reloadAllColumnNames();
        if ($initialData !== null) {
            $columns = array_flip($this->__columns);
            foreach ($initialData as $column => $value) {
                $this->__initialData[$column] = $value;
            }
        }
    }

    /**
     * Получить имена текущих колонок
     * @return string[]
     */
    public function getCurrentColumnNames(): array {
        return $this->__columns;
    }

    /**
     * Перезагрузить имена всех колонок
     * @return static
     */
    public function reloadAllColumnNames(): static {
        $this->__columns = array_keys($this->getColumnDescriptors());
        return $this;
    }

    /**
     * Найти записи по условию
     * @param array|FilterPredicate[]|AbstractFilter[]|AbstractFilterGroup[] $condition
     * @param ?AbstractDB $db Объект подключения к базе данных, в котором проводится поиск
     * @return AbstractRecordset<static>
     */
    public function loadByCondition(array $condition, ?AbstractDB $db = null): AbstractRecordset {
        /**
         * @var AbstractDB
         */
        $db ??= \APP->db;

        $table = $this->getCurrentTableName();
        return $db->findRecords($table, $condition);
    }

    /**
     * Преобразовать объект записи в ассоциативный массив
     * @param bool $primitives Признак того, что нужно преобразовывать значения в примитивы
     * @return array
     */
    public function toArray(bool $primitives = false): array {
        $result = array_merge($this->__initialData, $this->__draftData);
        if ($primitives) {
            /**
             * @var class-string<Model> $class
             */
            $class = get_called_model_class();

            $class::castDataToDatabase($result);
        }
        return $result;
    }

    /**
     * Получить изначальные данные записи
     * @return array
     */
    public function getInitialData(): array {
        return $this->__initialData;
    }

    /**
     * Получить черновые данные записи
     * @return array
     */
    public function getDraftData(): array {
        return $this->__draftData;
    }

    /**
     * Проверить, является ли запись новой в таблице
     * @return bool
     */
    public function isNew(): bool {
        $result = !isset($this->__draftData[$this->__primaryKeyColumn]) && !isset($this->__initialData[$this->__primaryKeyColumn]);
        return $result;
    }

    /**
     * Преобразовать данные ассоциативного массива, считанного из базы данных
     * @param array $data По ссылке. Ассоциатиный массив данных записи
     * @return void
     */
    public static function castDataFromDatabase(array &$data): void {}

    /**
     * Преобразовать данные ассоциативного массива для записи в базу данных
     * @param array $data По ссылке. Ассоциатиный массив данных записи
     * @return void
     */
    public static function castDataToDatabase(array &$data): void {}

    /**
     * Загрузить объект записи по критериям
     * @param array $criteria
     * @return static
     */
    private function loadByCriteria(array $criteria): static {
        $db = $this->getConnection();
        $table = $this->getCurrentTableName();
        $this->__primaryKeyColumn = $this->__primaryKeyColumn != '' ? $this->__primaryKeyColumn : $db->getPrimaryKeyOfTable($table);
        $fetcher = $db->findRecords($table, $criteria, 0, 1);
        foreach ($fetcher as $row) {
            break;
        }
        $this->__columns = $this->getColumnDescriptors();
        $this->__initialData = $row;
        $this->__draftData = [];

        /**
         * @var class-string<static>
         */
        $class = get_called_model_class();

        $class::castDataFromDatabase($this->__initialData);

        return $this;
    }

    /**
     * Привести значение в нормализованный вид по имени колонки
     * @param string $columnName
     * @param mixed $value
     * @return mixed
     */
    public function normalizeValue(string $columnName, $value) {
        $columnName = trim($columnName);
        $descriptor = $this->getColumnDescriptor($columnName);
        $value = $descriptor->normalizeValue($value);
        return $value;
    }

    /**
     * Загрузить данные записи по ID записи в таблице
     * @param int|string|bool|float $id
     * @return static
     */
    public function loadById(int|string|bool|float $id): static {
        $this->__primaryKeyColumn = $this->getConnection()->getPrimaryKeyOfTable($this->getCurrentTableName());
        $id = $this->normalizeValue($this->__primaryKeyColumn, $id);
        return $this->loadByCriteria([$this->__primaryKeyColumn => $id]);
    }

    /**
     * Перезагрузить данные текущей записи из таблицы
     * @return static
     */
    public function reload(): static {
        $id = $this->getPrimaryKeyValue();
        if ($id !== null) {
            return $this->loadById($id);
        } else {
            throw (new EmptyException(_tr("Primary key not set")))->setInformation($this);
        }
    }

    /**
     * Загрузить первую запись из связанной таблицы
     * @return static
     */
    public function loadFirst() {
        $this->__primaryKeyColumn = $this->getConnection()->getPrimaryKeyOfTable($this->getCurrentTableName());
        return $this->loadByCriteria([]);
    }

    /**
     * Получить имя первичного ключа для текущей таблицы
     * @return string
     */
    public function getCurrentPrimaryKeyOfTable(): string {
        return $this->__primaryKeyColumn;
    }

    /**
     * Получить значение первичного ключа текущей записи
     * @return int|string|bool|float|null
     */
    public function getPrimaryKeyValue(): int|string|bool|float|null {
        return $this->{$this->__primaryKeyColumn} ?? null;
    }

    /**
     * Получить значение первичного ключа текущей записи. Псевдоним для `getPrimaryKeyValue()`
     * @return bool|float|int|string|null
     */
    public function getId(): int|string|bool|float|null {
        return $this->getPrimaryKeyValue();
    }

    /**
     * Получить имена колонок
     * @param bool $reload Требуется ли перезагрузить информацию о колонках из БД
     * @return ColumnDescriptor[]
     */
    public function getColumnDescriptors(bool $reload = false): array {
        $table = mb_strtolower(trim($this->getCurrentTableName()));
        if ($reload || !isset(self::$__types[$table])) {
            self::$__types[$table] = $this->__db->getTableColumnsDescribe($table, true);
            foreach (self::$__types[$table] as $desc) {
                if ($desc->isPrimaryKey) {
                    self::$__primaryKeys[$table] = $desc->name;
                }
            }
        }
        $this->__primaryKeyColumn = self::$__primaryKeys[$table];
        return self::$__types[$table];
    }

    /**
     * Получить описатель колонки по имени
     * @param string $columnName
     * @return ColumnDescriptor
     */
    public function getColumnDescriptor(string $columnName): ColumnDescriptor {
        $columnName = trim($columnName);
        $columns = $this->getColumnDescriptors();
        if (isset($columns[$columnName])) {
            return $columns[$columnName];
        } else {
            $table = $this->__table;
            throw (new ColumnNotFoundException("Column '$columnName' not found in '$table'"))->setInformation($this);
        }
    }

    /**
     * Получить объект соединения
     * @return AbstractDB
     */
    public function getConnection(): AbstractDB {
        return $this->__db;
    }

    /**
     * Вставить объект в таблицу
     * @return int|string|bool|float Возвращает ID вставленной записи
     */
    abstract public function insert(): int|string|bool|float;

    /**
     * Вставить или обновить объект в таблице
     * @return int|string|bool|float Возвращает ID вставленной записи
     */
    abstract public function insertOrUpdate(): int|string|bool|float;

    /**
     * Обновить объект в таблице
     * @return static
     */
    abstract public function update(): static;

    /**
     * Сохранить объект в таблице
     * @return int|string|bool|float Возвращает ID вставленной или обновленной записи
     */
    abstract public function save(): int|string|bool|float;

    /**
     * Получить имя текущей таблицы
     * @return string
     */
    public function getCurrentTableName(): string {
        return $this->__table;
    }

    /**
     * Установить флаг черновика
     * @param bool $isDraft
     * @return void
     */
    public function setDraftFlag(bool $isDraft): void {
        $this->__isDraft = $isDraft;
        if (!$this->__isDraft) {
            $this->__initialData = $this->toArray();
        }
    }

    /**
     * Проверить, есть ли флаг черновика
     * @return bool
     */
    public function hasDraftFlag(): bool {
        return count($this->__draftData) > 0;
    }

    /**
     * Получить значение по имени поля
     * @param mixed $name
     */
    public function __get($name) {
        try {
            return isset($this->__draftData[$name]) ? $this->__draftData[$name] : $this->__initialData[$name];
        } catch (\ErrorException $ex) {
            throw $ex;
        }
    }

    /**
     * Установить значение в поле
     * @param mixed $name Имя поля
     * @param mixed $value Значение
     * @return void
     */
    public function __set($name, $value) {
        $this->__draftData[$name] = $value; // FIXME: $this->normalizeValue($name, $value);
    }

    /**
     * Проверить, установлено ли поле по имени
     * @param mixed $name
     * @return bool
     */
    public function __isset($name) {
        return isset($this->__draftData[$name]) || isset($this->__initialData[$name]);
    }

    /**
     * Удалить значение по имени поля
     * @param mixed $name
     * @return void
     */
    public function __unset($name) {
        if (isset($this->__draftData[$name])) {
            unset($this->__draftData[$name]);
        }
    }

    /**
     * "Забыть" колонку по имени - не учитывать при чтении/записи
     * @param mixed $name Имя колонки, которую требуется "забыть" - не учитывать при чтении/записи
     * @return static
     */
    public function forgetColumn($name): static {
        if (isset($this->__draftData[$name])) {
            unset($this->__draftData[$name]);
        }
        if (isset($this->__initialData[$name])) {
            unset($this->__initialData[$name]);
        }
        $columns = array_flip($this->__columns);
        if (isset($columns[$name])) {
            unset($columns[$name]);
        }
        $this->__columns = array_flip($columns);
        return $this;
    }
}