<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс, указывающий на то, что объект имеет значение-подсказку
 */
interface HasSuggestion {

    /**
     * Получить значение-подсказку для объекта
     * @return void
     */
    public function getSuggestion();
}