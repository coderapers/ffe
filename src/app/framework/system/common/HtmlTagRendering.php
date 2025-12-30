<?php
namespace app\framework\system\common;

use app\framework\system\exceptions\NotFoundException;
use app\framework\system\view\View;

/**
 * Трейт рендеринга HTML-элементов
 */
trait HtmlTagRendering {

    /**
     * Имя тега
     * @var string
     */
    private string $tagName = 'div';

    /**
     * HTML-атрибуты
     * @var array
     */
    private array $attributes = [];

    /**
     * Признак того, что HTML-объект не имеет закрывающего тега
     * @var bool
     */
    private bool $unclosableHtmlElement = false;

    public function renderBefore(): void {
        $tag = trim($this->getTagName());
        $attributes = trim($this->buildAttributesHTML());
        if ($attributes != '') {
            $attributes = " $attributes";
        }
        $content = _e($this->getInnerHtmlBeforeContent());
        echo "<$tag$attributes>$content";
    }

    /**
     * Получить внутренний HTML перед выводом основного контента
     * @return string
     */
    public function getInnerHtmlBeforeContent(): string {
        return '';
    }

    /**
     * Установить HTML-атрибут
     * @param string $name
     * @param mixed $value
     */
    public function setHtmlAttribute(string $name, $value = ''): static {
        $this->attributes[strtolower(trim($name))] = "$value";
        return $this;
    }

    /**
     * Проверить наличие HTML-атрибута
     * @param string $name
     * @return bool
     */
    public function hasHtmlAttribute(string $name): bool {
        return isset($this->attributes[$name]);
    }

    /**
     * Удалить HTML-атрибут
     * @param string $name
     * @param bool $ignoreNotExists Игнорировать отсуствие атрибута, иначе будет выброшено исключение `NotFoundException`.
     * @throws NotFoundException Выбрасывает исключение `NotFoundException`, если HTML-атрибут не найден и параметр `$ignoreNotExists` установлен в значение `false`.
     */
    public function removeHtmlAttribute(string $name, bool $ignoreNotExists = false): static {
        $name = strtolower(trim($name));
        if (!isset($this->attributes[$name]) && !$ignoreNotExists) {
            throw new NotFoundException("Can't remove HTML attribute: key '$name' not found");
        }
        unset($this->attributes[$name]);
        return $this;
    }

    /**
     * Получить значение HTML-атрибута
     * @param string $name
     * @return ?string Возвращает значение HTML-атрибута или `null`, при его отсутствии.
     */
    public function getHtmlAttribute(string $name): ?string {
        return $this->attributes[$name] ?? null;
    }

    /**
     * Получить массив HTML-атрибутов
     * @return string[]
     */
    public function getHtmlAttributes(): array {
        return $this->attributes;
    }

    /**
     * Получить массив переопределенных HTML-атрибутов конкретным элементом.
     * @return string[]
     */
    public function overridedHtmlAttributes(): array {
        return $this->getHtmlAttributes();
    }

    /**
     * Собрать HTML-атрибуты для вывода в HTML-тег
     * @return string
     */
    public function buildAttributesHTML(): string {
        return View::arrayToAttributesHTML($this->overridedHtmlAttributes());
    }

    public function renderAfter(): void {
        if (!$this->isHtmlElementUnclosable()) {
            $tag = trim($this->getTagName());
            echo "</$tag>" . PHP_EOL;
        }
    }

    /**
     * Проверить, что HTML-элемент не имеет закрывающего тега
     * @return bool
     */
    public function isHtmlElementUnclosable(): bool {
        return $this->unclosableHtmlElement;
    }

    /**
     * Установить признак, что HTML-элемент не имеет закрывающего тега
     * @param bool $value
     * @return bool
     */
    public function setHtmlElementUnclosable(bool $value): bool {
        return $this->unclosableHtmlElement = $value;
    }

    /**
     * Получить имя HTML-тега
     * @return string
     */
    public function getTagName(): string {
        return trim($this->tagName);
    }

    /**
     * Установить имя HTML-тега
     * @param string $htmlTagName
     * @return static
     */
    public function setTagName(string $htmlTagName): static {
        $this->tagName = trim($htmlTagName);
        return $this;
    }
}