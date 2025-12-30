<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс объекта, который может обрабатывать предикаты поиска
 */
interface CanProcessFilters {

    /**
     * Получить строковое представление фильтра
     * @param string $operator Оператор сравнения
     * @param mixed $args Аргументы сравнения
     * @return string
     */
    public function getFilterOperatorRepresentation(string $operator, $args): string;
}