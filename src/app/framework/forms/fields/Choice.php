<?php
namespace app\framework\forms\fields;

use app\framework\forms\AbstractField;

/**
 * Элемент выбора
 */
class Choice extends AbstractField {
    /**
     * Ассоциативный массив с описанием опций выпадающего списка: в ключе хранится `value` для HTML, а в значении - отображаемый текст.
     * @var string[]
     */
    public array $options = [];

    public function __construct() {
        $this->setTagName('select');
        $this->setHtmlAttribute('size', 1);
    }

    /**
     * Установить возможность множественного выбора
     * @param bool $value Значение режима множественного выбора. По умолчанию `true`.
     * @return static
     */
    public function setMultiple(bool $value = true): static {
        if ($value) {
            $this->setHtmlAttribute('multiple');
        } else {
            $this->removeHtmlAttribute('multiple');
        }
        return $this;
    }

    /**
     * Проверить возможность множественного выбора
     * @return bool
     */
    public function isMultiple(): bool {
        return $this->hasHtmlAttribute('multiple');
    }

    public function overridedHtmlAttributes(): array {
        $attrs = $this->getHtmlAttributes();
        $injection = [];
        $injection['name'] = $this->name;
        return array_merge($attrs, $injection);
    }

    /**
     * Установить опции для `<select>`
     * @param array<?string> $options Ассоциативный массив с описанием опций выпадающего списка: в ключе хранится `value` для HTML, а в значении - отображаемый текст.
     * @return static
     */
    public function setOptions(array $options): static {
        foreach ($options as $key => $value) {
            if ($value === null) {
                if (isset($this->options[$key])) {
                    unset($this->options[$key]);
                }
            } else {
                $this->options[$key] = "$value";
            }
        }
        return $this;
    }

    /**
     * Получить размер поля множественного выбора в количестве выводимых элементов
     * @return int
     */
    public function getDisplayingSize(): int {
        $htmlSize = $this->getHtmlAttribute('size') ?? 1;
        $htmlSize = is_numeric($htmlSize) ? intval($htmlSize) : 1;
        return $htmlSize;
    }

    /**
     * Установить размер поля множественного выбора в количестве выводимых элементов
     * @param int $htmlSizeAttribute
     * @return static
     */
    public function setDisplayingSize(int $htmlSizeAttribute): static {
        $this->setHtmlAttribute('size', "$htmlSizeAttribute");
        return $this;
    }

    public function render(): void {
        $value = $this->getValue();
        $value = "$value";
        foreach ($this->options as $key => $text) {
            $key = "$key";
            $isSelected = $key == $value;
            ?>
            <option value="<?=_e($key)?>"<?= $isSelected ? ' selected': '' ?>><?=_e("$text")?></option>
            <?php
        }
    }
}