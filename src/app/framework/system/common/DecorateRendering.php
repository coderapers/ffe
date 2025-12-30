<?php
namespace app\framework\system\common;
use app\framework\system\interfaces\HasRenderingDecorator;

/**
 * Трейт для рендеринга декораторов
 */
trait DecorateRendering {

    /**
     * Имя класса декоратора
     * @var ?class-string<HasRenderingDecorator>
     */
    private ?string $__decoratorClass = null;

    /**
     * Аргументы декорирования
     * @var array
     */
    private array $__decoratorArguments = [];

    /**
     * Установить имя класса-декоратора
     * @param class-string<HasRenderingDecorator> $decoratorClass
     * @param ?array $args
     * @return static
     */
    public function setDecoratorClass(?string $decoratorClass, ?array $args = null): static {
        if (($decoratorClass !== null) && (!is_subclass_of($decoratorClass, HasRenderingDecorator::class))) {
            throw new \TypeError("Class '$decoratorClass' is not RenderingDecorator");
        }
        $this->__decoratorClass = $decoratorClass;
        if ($args !== null) {
            $this->setDecoratorArguments($args);
        }
        return $this;
    }

    /**
     * Получить имя класса-декоратора
     * @return class-string<HasRenderingDecorator>
     */
    public function getDecoratorClass(): ?string {
        return $this->__decoratorClass;
    }

    /**
     * Получить аргументы для декорирования
     * @return array
     */
    public function getDecoratorArguments(): array {
        return $this->__decoratorArguments;
    }

    /**
     * Установить аргументы для декорированияы
     * @param array $args
     */
    public function setDecoratorArguments(array $args): static {
        $this->__decoratorArguments = $args;
        return $this;
    }
}