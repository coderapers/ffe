<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс объекта, который может обрабатывать атрибуты
 */
interface HasAttributeProcessor {

    /**
     * Обработать атрибуты объекта
     * @param \ReflectionClass|\ReflectionMethod $refl Объект отражения обрабатываемого класса/метода
     * @return void
     */
    public static function processAttribute(\ReflectionClass|\ReflectionMethod $refl): void;
}