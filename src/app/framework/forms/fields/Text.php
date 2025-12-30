<?php
namespace app\framework\forms\fields;

use app\framework\forms\AbstractField;
use app\framework\system\interfaces\CanHide;

/**
 * Поле ввода текста
 */
class Text extends AbstractField implements CanHide {

    public function __construct() {
        $this->setTagName('input');
        $this->setHtmlAttribute('type', 'text');
    }

    public function overridedHtmlAttributes(): array {
        $attrs = $this->getHtmlAttributes();
        $injection = [];
        if ($this->isHidden()) {
            $injection['type'] = 'hidden';
        }
        $injection['name'] = $this->name;
        $injection['value'] = $this->getValue();
        return array_merge($attrs, $injection);
    }

    /**
     * Установить текущее поле как скрытое
     * @return static
     */
    public function asHidden(): static {
        $this->toggleHidden(true);
        return $this;
    }

    public function isHtmlElementUnclosable(): bool {
        return true;
    }
}