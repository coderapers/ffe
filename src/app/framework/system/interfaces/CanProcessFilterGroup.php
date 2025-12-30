<?php
namespace app\framework\system\interfaces;

use app\framework\system\common\AbstractFilter;

/**
 * Интерфейс объекта, который может обрабатывать групповые предикаты поиска
 */
interface CanProcessFilterGroup {
    /**
     * Получить представление группы фильтров
     * @param string $operator
     * @param AbstractFilter[] $filters
     * @return string
     */
    public function getFilterGroupRepresentation(string $operator, array $filters): string;
}