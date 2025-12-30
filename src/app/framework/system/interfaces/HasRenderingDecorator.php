<?php
namespace app\framework\system\interfaces;

/**
 * Интерферс для декорирования объектов для рендеринга
 * 
 * @template T of Renderable
 */
interface HasRenderingDecorator extends Renderable {

    /**
     * Конструктор декоратора
     * @param Renderable $origin Оригинальный объект для вывода
     * @param array $args Аргументы декоратора
     */
    public function __construct(Renderable $origin, array $args = []);

    /**
     * Получить аргументы декоратора
     * @return array
     */
    public function getDecorationArgs(): array;

    /**
     * Получить оригинальный объект
     * @return T
     */
    public function getOriginObject(): Renderable;
}