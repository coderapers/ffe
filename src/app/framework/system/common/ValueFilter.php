<?php
namespace app\framework\system\common;

use app\framework\system\interfaces\CanProcessFilters;

/**
 * Класс фильтра поиска
 */
class ValueFilter extends AbstractFilter {
    public function getRepresentation(CanProcessFilters $filterProcessor): string {
        return $filterProcessor->getFilterOperatorRepresentation(trim("$this->operator"), $this->arg);
    }
}