<?php
namespace app\framework\system\common;

use app\framework\system\interfaces\HasIteratorDecorating;
use app\framework\system\interfaces\Renderable;

/**
 * Трейт отрисовки объектов с помощью итераций
 */
trait IterableRendering {

    /**
     * Положение вывода собственного контента
     * @var RenderPosition
     */
    private RenderPosition $selfContentPosition = RenderPosition::BEFORE;

    /**
     * Получить положение вывода собственного контента
     * @return RenderPosition
     */
    public function getSelfRenderPosition(): RenderPosition {
        return $this->selfContentPosition;
    }

    /**
     * Установить положение вывода собственного контента
     * @param RenderPosition $position
     * @return void
     */
    public function setSelfRenderPosition(RenderPosition $position): void {
        $this->selfContentPosition = $position;
    }

    public function render(): void {
        if ($this->selfContentPosition == RenderPosition::BEFORE) {
            $this->renderInternalContent();
        }
        
        $iterator = is_subclass_of($this, HasIteratorDecorating::class) ? $this->getDecoratedIterator() : $this->getIterator();
        foreach ($iterator as $renderable) {
            if (is_subclass_of($renderable, Renderable::class)) {
                render($renderable);
            }
        }
        if ($this->selfContentPosition == RenderPosition::AFTER) {
            $this->renderInternalContent();
        }
    }

    /**
     * Вывести внутренний контент объекта
     * @return void
     */
    public function renderInternalContent(): void {}
}