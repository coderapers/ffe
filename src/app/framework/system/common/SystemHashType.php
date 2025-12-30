<?php
namespace app\framework\system\common;

/**
 * Перечисление типов системных хешей
 */
enum SystemHashType {

    /**
     * Тип хеша для разрешения
     */
    case PERMISSION;

    /**
     * Получить имя типа
     * @return string
     */
    public function get(): string {
        return "@$this->name";
    }

    /**
     * Распознать тип из значения
     * @param mixed $value
     * @return ?static
     */
    public static function tryFrom($value): ?static {
        return enum_instance_by_name(static::class, $value);
    }
}