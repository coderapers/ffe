<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс, который указывает, что объект имеет возможность обрабатывать объекты отражения класса или метода
 */
interface ReflectionProcessable {

    /**
     * Обработать объекты отражения класса или метода класса
     * @param \ReflectionClass|\ReflectionMethod $refl Объект отражения
     * @return mixed
     */
    public function processReflection(\ReflectionClass|\ReflectionMethod $refl);
}