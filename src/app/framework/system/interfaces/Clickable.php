<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс кликабельных объектов
 */
interface Clickable {

    /**
     * Метод, который вызывается при "клике" на объект
     * @return void
     */
    public function onClick();
}