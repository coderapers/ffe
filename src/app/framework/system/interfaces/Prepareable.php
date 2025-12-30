<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс, указывающий на то, что объект имеет методы для подготовки
 */
interface Prepareable {

    /**
     * Подготовить объект
     * @return void
     */
    public function prepare(): void;
}