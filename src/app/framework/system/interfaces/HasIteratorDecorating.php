<?php
namespace app\framework\system\interfaces;

use IteratorAggregate;

/**
 * Интерфейс объекта, который указывает на то, что объект имеет итератор, который генирирует задекорированные сущности
 */
interface HasIteratorDecorating extends IteratorAggregate {

    /**
     * Получить итератор, который генерирует задекорированные сущности
     * @return \Traversable
     */
    public function getDecoratedIterator(): \Traversable;
}