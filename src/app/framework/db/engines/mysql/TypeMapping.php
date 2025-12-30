<?php
namespace app\framework\db\engines\mysql;

use app\framework\db\AbstractTypeMapping;

/**
 * Класс объекта сопоставления типов
 */
class TypeMapping extends AbstractTypeMapping {
    public function numericTypes(): array {
        return [
            // Числовые типы
            'tinyint'   => 'int',     // В некоторых конкретных случаях может быть bool
            'smallint'  => 'int',
            'mediumint' => 'int',
            'int'       => 'int',
            'integer'   => 'int',
            'bigint'    => 'string',  // Может превышать целочисленный лимит PHP на 32-битных системах, безопаснее, чем строка
            'float'     => 'float',
            'double'    => 'float',
            'decimal'   => 'string',  // Возможна потеря точности при использовании float, обычно обрабатывается как строка
        ];
    }

    public function booleanTypes(): array {
        return [
            // Логические типы
            'bit'       => 'bool',
        ];
    }

    public function dateTimeTypes(): array {
        return [
            // Типы даты и времени
            'date'      => 'string',  // Можно преобразовать в объекты DateTime
            'datetime'  => 'string',
            'timestamp' => 'string',
            'time'      => 'string',
            'year'      => 'int',
        ];
    }

    public function stringTypes(): array {
        return [
            // Типы строк
            'char'      => 'string',
            'varchar'   => 'string',
            'text'      => 'string',
            'tinytext'  => 'string',
            'mediumtext' => 'string',
            'longtext'  => 'string',
            'enum'      => 'string',
            'set'       => 'string',
            'binary'    => 'string',
            'varbinary' => 'string',
            'blob'      => 'string',
            'tinyblob'  => 'string',
            'mediumblob' => 'string',
            'longblob'  => 'string',
        ];
    }

    public function otherTypes(): array {
        return [
            // Другие типы
            'boolean'   => 'bool',
            'json'      => 'string',  // Часто декодируется в массив или объект PHP после извлечения
            'geometry'  => 'string',
            'point'     => 'string',
        ];
    }

    public function defaultNativeType(): string {
        return 'string';
    }

    public function defaultSqlType(): string {
        return 'longtext';
    }
}