<?php
namespace app\framework\db;

/**
 * Абстрактный класс сопоставления типов SQL к PHP
 */
abstract class AbstractTypeMapping {
    private ?array $cached = null;

    /**
     * Таблица преобразования числовых типов SQL в нативные типы PHP
     * @return string[]
     */
    abstract public function numericTypes(): array;

    /**
     * Таблица преобразования логических типов SQL в нативные типы PHP
     * @return string[]
     */
    abstract public function booleanTypes(): array;

    /**
     * Таблица преобразования типов даты/времени SQL в нативные типы PHP
     * @return string[]
     */
    abstract public function dateTimeTypes(): array;

    /**
     * Таблица преобразования строковых типов SQL в нативные типы PHP
     * @return string[]
     */
    abstract public function stringTypes(): array;

    /**
     * Таблица преобразования остальных типов SQL в нативные типы PHP
     * @return string[]
     */
    abstract public function otherTypes(): array;

    /**
     * Получить имя типа PHP по умолчанию
     * @return string
     */
    abstract public function defaultNativeType(): string;

    /**
     * Получить имя типа SQL по умолчанию
     * @return string
     */
    abstract public function defaultSqlType(): string;

    /**
     * Получить ассоциативный массив сопоставлений всех типов
     * @return string[]
     */
    public function getAll(): array {
        return $this->cached ??= array_merge($this->stringTypes(), $this->numericTypes(), $this->booleanTypes(), $this->dateTimeTypes(), $this->otherTypes());
    }

    /**
     * Преобразовать тип SQL в тип PHP.
     * @param string $sqlType
     * @return string
     */
    public function convertSqlTypeToNative(string $sqlType): string {
        $all = $this->getAll();
        $result = $all[strtolower(trim($sqlType))] ?? $this->defaultNativeType();
        return $result;
    }

    /**
     * Преобразовать нативный тип в тип SQL.
     * @param string $phpType
     * @return string
     */
    public function convertNativeTypeToSQL(string $phpType): string {
        $all = array_flip($this->getAll());
        $result = $all[strtolower(trim($phpType))] ?? $this->defaultSqlType();
        return $result;
    }
}