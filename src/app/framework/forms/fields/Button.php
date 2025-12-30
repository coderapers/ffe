<?php
namespace app\framework\forms\fields;

use app\framework\forms\AbstractField;
use app\framework\system\interfaces\{Clickable, RenderOnlyOrigin};

/**
 * Класс кнопки
 */
class Button extends AbstractField implements Clickable, RenderOnlyOrigin {
    public $onClick = null;

    public function __construct() {
        $this->setTagName('button');
        $this->asButton();
    }

    public function onClick() {
        if (is_callable($this->onClick)) {
            return call_user_func($this->onClick, $this);
        }
        return null;
    }

    /**
     * Установить обработчик "клика" на элементе
     * @param callable $callable
     * @return static
     */
    public function setOnClick($callable) {
        $this->onClick = $callable;
        return $this;
    }

    /**
     * Установить текущую кнопку как кнопку отправки данных формы
     * @return static
     */
    public function asSubmit(): static {
        $this->setHtmlAttribute('type', 'submit');
        return $this;
    }

    /**
     * Проверить, что текущая кнопка является кнопкой отправки данных формы
     * @return bool
     */
    public function isSubmit(): bool {
        return strtolower(trim($this->getHtmlAttribute('type'))) == 'submit';
    }

    /**
     * Установить текущую кнопку как обычную кнопку
     * @return Button
     */
    public function asButton(): static {
        $this->setHtmlAttribute('type', 'button');
        return $this;
    }

    public function render(): void {
        echo _e($this->caption);
    }

    public function processValue(): void {
        $this->onClick();
    }
}