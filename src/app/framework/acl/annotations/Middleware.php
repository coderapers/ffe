<?php
namespace app\framework\acl\annotations;

use app\framework\system\interfaces\HasAttributeProcessor;
use app\framework\system\interfaces\ReflectionProcessable;

/**
 * Абстрактный класс мидлвари
 */
abstract class Middleware implements ReflectionProcessable, HasAttributeProcessor {

    /**
     * Обработать атрибут
     * @param \ReflectionClass|\ReflectionMethod $refl Объект отражения класса или метода класса
     * @return void
     */
    public static function processAttribute(\ReflectionClass|\ReflectionMethod $refl): void {
        process_attributes($refl, __CLASS__);
    }

}