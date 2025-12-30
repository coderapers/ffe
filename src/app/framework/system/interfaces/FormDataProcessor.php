<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс, который указывает, что объект может обрабатывать входящие данные форм
 */
interface FormDataProcessor {

    /**
     * Обработать входящие данные формы
     * @param array $assocFormData Ассоциативный массив данных формы
     * @return void
     */
    public function processFormData(array $assocFormData): void;
}