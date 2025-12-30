<?php
namespace app\framework\system\common;

use app\framework\system\interfaces\Renderable;

/**
 * Выводимый HTML
 */
class HTML implements Renderable {

    public function __construct(public $content) {}

    public function render(): void {
        if (is_callable($this->content)) {
            ($this->content)();
        } elseif (is_scalar_type($this->content)) {
            echo $this->content;
        } elseif (is_object($this->content) && is_subclass_of($this->content, Renderable::class)) {
            render($this->content);
        }
    }
}