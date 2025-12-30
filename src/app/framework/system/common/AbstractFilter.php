<?php
namespace app\framework\system\common;

use app\framework\system\interfaces\CanProcessFilters;
use app\framework\system\interfaces\FilterPredicate;

/**
 * Абстрактный фильтп
 */
abstract class AbstractFilter implements FilterPredicate {
    /**
     * Оператор сравнения
     * @var string
     */
    public $operator = '';

    /**
     * Аргумент сравнения
     * @var 
     */
    public $arg;

    /**
     * Установить условие
     * @param string $operator
     * @param bool|int|float|double|string|array<bool|int|float|double|string|FilterPredicate|AbstractFilter|AbstractFilterGroup> $arg
     * @return AbstractFilter
     */
    public function setFilter(string $operator, $arg): static {
        $this->operator = trim("$operator");
        $this->arg = $arg;
        return $this;
    }

    /**
     * Получить строковое представление фильтра
     * @param CanProcessFilters $filterProcessor Обработчик фильтров
     * @return string
     */
    abstract public function getRepresentation(CanProcessFilters $filterProcessor): string;
}