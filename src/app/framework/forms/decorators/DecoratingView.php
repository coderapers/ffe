<?php
namespace app\framework\forms\decorators;

use app\framework\system\exceptions\RenderingException;
use app\framework\system\interfaces\HasRenderingDecorator;
use \app\framework\system\interfaces\Renderable;

/**
 * Класс-декоратор, для вывода полей
 */
class DecoratingView implements HasRenderingDecorator {
    private Renderable $__origin;
    private array $__args;

    public function __construct(Renderable $origin, array $args = []) {
        $this->__origin = $origin;
        $this->__args = $args;
    }

    public function getDecorationArgs(): array {
        return $this->__args;
    }

    public function getOriginObject(): Renderable {
        return $this->__origin;
    }
    
    public function render(): void {
        if (!isset($this->__args['file'])) {
            throw (new RenderingException("Calling rendering of DecoratingView without specified decorator argument 'file'"))->setInformation($this);
        }
        $variables = array_merge($this->__args['variables'] ?? [], ['origin' => $this->__origin]);
        render(view($this->__args['file'], $variables));
    }
}