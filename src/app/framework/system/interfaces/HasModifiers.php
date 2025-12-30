<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс, указывающий на то, что объект имеет модификаторы
 */
interface HasModifiers {

    /**
     * Установить массив модификаторов для объекта
     * @param array $modifiers
     * @return void
     */
    public function setModifiers(array $modifiers): void;

    /**
     * Получить массив модификаторов для объекта
     * @return void
     */
    public function getModifiers(): array;
}