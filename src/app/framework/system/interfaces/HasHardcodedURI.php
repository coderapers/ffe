<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс объекта, который показывает, что объект имеет жестко прописанный URI
 */
interface HasHardcodedURI {

    /**
     * Получить жестко прописанный URI объекта
     * @return void
     */
    public static function getHardcodedURI(): string;
}