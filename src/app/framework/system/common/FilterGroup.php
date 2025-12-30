<?php
namespace app\framework\system\common;

use app\framework\system\interfaces\CanProcessFilterGroup;
use app\framework\system\interfaces\FilterPredicate;

/**
 * Класс группового фильтра
 */
class FilterGroup extends AbstractFilterGroup implements FilterPredicate {

    public function getRepresentation(CanProcessFilterGroup $filterProcessor): string {
        return $filterProcessor->getFilterGroupRepresentation(trim("$this->operator"), $this->filters);
    }
    
}