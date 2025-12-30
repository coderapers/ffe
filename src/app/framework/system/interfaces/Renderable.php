<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс отрисовываемых объектов
 */
interface Renderable {

    /**
     * Отрисовать объект
     * @return void
     */
    public function render(): void;
}