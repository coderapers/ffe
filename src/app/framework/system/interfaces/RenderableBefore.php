<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс отрисовываемых объектов, которые имеют методы отрисовки до основного содержимого объекта
 */
interface RenderableBefore extends Renderable {

    /**
     * Отрисовать содержимое до основного содержимого объекта
     * @return void
     */
    public function renderBefore(): void;
}