<?php
namespace app\framework\forms;

use app\framework\system\common\HtmlTagRendering;
use app\framework\forms\fields;
use app\framework\system\interfaces\{CanHide, Renderable, RenderableAfter, RenderableBefore};
use app\framework\system\view\View;

/**
 * Абстрактный класс поля формы
 */
abstract class AbstractField implements CanHide, Renderable, RenderableBefore, RenderableAfter {
    use HtmlTagRendering;

    private mixed $__value = '';
    private bool $isHidden = false;
    public ?string $name = null;
    public string $caption = '';
    public ?Form $form = null;
    public array $notifies = [];

    public function setCaption(string $caption): static {
        $this->caption = $caption;
        return $this;
    }

    /**
     * Получить отображения нотификаций
     * @return View[]
     */
    public function getNotifies(): array {
        $result = [];
        foreach ($this->notifies as $key => $notify) {
            if (is_a($notify, Renderable::class)) {
                $result[$key] = $notify;
            }
        }
        return $result;
    }

    /**
     * Установить признак того, что поле только для чтения
     * @param bool $value
     * @return static
     */
    public function toggleReadonly(bool $value): static {
        if ($value) {
            $this->setHtmlAttribute('readonly');
        } else {
            $this->removeHtmlAttribute('readonly');
        }
        return $this;
    }

    /**
     * Проверить, что поле только для чтения
     * @return bool
     */
    public function isReadonly(): bool {
        return $this->hasHtmlAttribute('readonly');
    }

    /**
     * Получить ассоциативный массив имен классов полей для нативных типов PHP
     * @param string $phpType
     * @return class-string<static>[]
     */
    public static function getFieldClassesForNativeTypes(): array {
        return [
            'string' => fields\Text::class,
            'int' => fields\Text::class,
            'float' => fields\Text::class,
            'double' => fields\Text::class,
            'bool' => fields\Checkbox::class,
            'SensitiveParameterValue<string>' => fields\Password::class,
            'SensitiveParameterValue<int>' => fields\Password::class,
            'SensitiveParameterValue<float>' => fields\Password::class,
        ];
    }

    /**
     * Получить имя класса поля по нативному типу PHP
     * @param string $phpType
     * @return class-string<static>[]
     */
    public static function getFieldClassesForNativeType(string $phpType): string {
        return static::getFieldClassesForNativeTypes()[$phpType] ?? fields\Text::class;
    }

    public function isHidden(): bool {
        return $this->isHidden;
    }

    public function toggleHidden(bool $isHidden): void {
        $this->isHidden = $isHidden;
    }

    /**
     * Установить значение поля
     * @param mixed $value
     * @return static
     */
    public function setValue($value): static {
        $this->__value = $value;
        return $this;
    }

    /**
     * Получить значение поля
     */
    public function getValue() {
        return $this->__value;
    }

    /**
     * Обработать поступившие из формы данные
     * @return void
     */
    public function processValue(): void {}
    
    public function render(): void {}
}