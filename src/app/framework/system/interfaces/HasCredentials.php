<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс объекта, который имеет механизм установки учетных данных
 */
interface HasCredentials {
    /**
     * Получить ассоциативный массив с учетными данными
     * @return string[]
     */
    public function getCredentials(): array;

    /**
     * Установить ассоциативный массив с учетными данными
     * @param string[] $credentials
     * @return void
     */
    public function setCredentials(array $credentials): void;
}