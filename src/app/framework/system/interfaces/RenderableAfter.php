<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс отрисовываемых объектов, которые имеют методы отрисовки после основного содержимого объекта
 */
interface RenderableAfter extends Renderable {

    /**
     * Отрисовать содержимое после основного содержимого объекта
     * @return void
     */
    public function renderAfter(): void;
}