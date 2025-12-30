<?php
namespace app\framework\system\common;

/**
 * Трейт предоставления доступа к элементами массива только для чтения в виде магических свойств.
 */
trait ReadOnlyMagicArrayAccess {

    /**
     * Получить массив только для чтения
     * @return array
     */
    abstract public function getReadOnlyArray(): array;

    /**
     * Получить элемент массива
     * @param mixed $name
     */
    public function __get($name) {
        return $this->getReadOnlyArray()[$name];
    }
}