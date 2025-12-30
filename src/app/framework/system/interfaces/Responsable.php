<?php
namespace app\framework\system\interfaces;

interface Responsable extends Renderable {
    public function render(): void;
}