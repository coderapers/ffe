<?php
namespace app\framework\system\common;

use app\framework\system\interfaces\CanProcessFilterGroup;
use app\framework\system\interfaces\FilterPredicate;

/**
 * Абстрактная группа фильтров
 */
abstract class AbstractFilterGroup implements FilterPredicate {

    /**
     * Оператор сравнения
     * @var string
     */
    public $operator = '';

    /**
     * Массив фильтров
     * @var array
     */
    public array $filters = [];

    /**
     * Установить условия
     * @param string $operator
     * @param array<bool|int|float|double|string|FilterPredicate|AbstractFilter|AbstractFilterGroup> $filters
     * @return AbstractFilterGroup
     */
    public function setFilter(string $operator, $filters): static {
        $this->operator = trim("$operator");
        $this->filters = $filters;
        return $this;
    }

    /**
     * Получить строковое представление группаового фильтра
     * @param CanProcessFilterGroup $filterProcessor Обработчик групповых фильтров
     * @return string
     */
    abstract public function getRepresentation(CanProcessFilterGroup $filterProcessor): string;
}