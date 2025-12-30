<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс объекта с заполняемым списком
 */
interface FillableList {

    /**
     * Получить заполняемые элементы списка
     * @return void
     */
    public function getFillableListItems(): array;
}