<?php
namespace app\framework\forms\fields;

/**
 * Поле ввода текста в несколько строк
 */
class TextArea extends Text {
    public function __construct() {
        $this->setTagName('textarea');
    }

    public function getInnerHtmlBeforeContent(): string {
        return $this->getValue();
    }

    public function isHtmlElementUnclosable(): bool {
        return false;
    }
}