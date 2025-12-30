<?php
namespace app\framework\forms\fields;

/**
 * Элемент чекбокса
 */
class Checkbox extends Text {
    public function __construct() {
        $this->setTagName('input');
        $this->setHtmlAttribute('type', 'checkbox');
    }

    /**
     * Проверить, что элемент отмечен
     * @return bool
     */
    public function isChecked(): bool {
        return request($this->name) !== null;
    }
    
    /**
     * Установить статус отметки элемента
     * @param bool $value Статус отметки. По умолчанию `true`
     * @return static
     */
    public function setChecked(bool $value = true): static {
        if ($value) {
            $this->setHtmlAttribute('checked');
        } else {
            $this->removeHtmlAttribute('checked', true);
        }
        return $this;
    }

    public function processValue(): void {
        $this->setChecked($this->isChecked());
    }

}