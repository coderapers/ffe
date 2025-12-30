<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс объекта, который может быть скрыт
 */
interface CanHide {

    /**
     * Переключить режим скрытия
     * @param bool $isHidden
     * @return void
     */
    public function toggleHidden(bool $isHidden): void;

    /**
     * Проверить, что объект скрыт
     * @return void
     */
    public function isHidden(): bool;
}