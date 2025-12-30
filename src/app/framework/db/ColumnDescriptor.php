<?php
namespace app\framework\db;

/**
 * Класс описателя колонки
 */
class ColumnDescriptor {

    /**
     * Имя колонки
     * @var string
     */
    public readonly string $name;

    /**
     * SQL-тип значения колонки
     * @var string
     */
    public readonly string $sqlType;

    /**
     * PHP-тип значения колонки
     * @var string
     */
    public readonly string $nativeType;

    /**
     * Признак того, что значение не обязательно для заполнения
     * @var bool
     */
    public readonly bool $isOptional;

    /**
     * Признак того, что значение колонки является первичным ключом
     * @var bool
     */
    public readonly bool $isPrimaryKey;

    protected function __construct() {}

    /**
     * Создать описатель по SQL-типу
     * @param AbstractDB $db Объект соединения с базой данных
     * @param string $name Имя колонки
     * @param string $sqlType SQL-тип
     * @param bool $isOptional Признак того, что значение не обязательно для заполнения
     * @param bool $isPrimaryKey Признак того, что значение колонки является первичным ключом
     * @return static
     */
    public static function createBySqlType(AbstractDB $db, string $name, string $sqlType, bool $isOptional, bool $isPrimaryKey = false): static {
        $instance = new static();
        $instance->name = trim($name);
        $instance->sqlType = strtolower(trim($sqlType));
        $instance->isOptional = $isOptional;
        $instance->isPrimaryKey = $isPrimaryKey;
        $instance->nativeType = $db->getTypeMapping()->convertSqlTypeToNative($sqlType);
        return $instance;
    }

    /**
     * Создать описатель по PHP-типу
     * @param AbstractDB $db Объект соединения с базой данных
     * @param string $name Имя колонки
     * @param string $phpType PHP-тип
     * @param bool $isOptional Признак того, что значение не обязательно для заполнения
     * @param bool $isPrimaryKey Признак того, что значение колонки является первичным ключом
     * @return static
     */
    public static function createByNativeType(AbstractDB $db, string $name, string $phpType, bool $isOptional, bool $isPrimaryKey = false): static {
        $instance = new static();
        $instance->name = trim($name);
        $instance->nativeType = strtolower(trim($phpType));
        $instance->isOptional = $isOptional;
        $instance->isPrimaryKey = $isPrimaryKey;
        $instance->sqlType = $db->getTypeMapping()->convertNativeTypeToSQL($phpType);
        return $instance;
    }

    /**
     * Проверить, является ли значение колонки логическим типом
     * @return bool
     */
    public function isBool(): bool {
        return $this->nativeType == 'bool';
    }

    /**
     * Проверить, является ли значение колонки числовым типом
     * @return bool
     */
    public function isNumeric(): bool {
        return in_array($this->nativeType, ['int', 'float']);
    }

    /**
     * Проверить, является ли значение колонки строковым типом
     * @return bool
     */
    public function isString(): bool {
        return $this->nativeType == 'string';
    }

    /**
     * Нормализовать значение
     * @param mixed $value Исходное значение
     * @return mixed
     */
    public function normalizeValue($value) {
        try {
            settype($value, $this->nativeType);
        } catch (\Throwable $ex) {
            _w("$ex");
        }
        return $value;
    }
}