<?php
namespace app\framework\system\exceptions;

/**
 * Базовые класс исключения движка
 */
class Exception extends \Exception {

    /**
     * Дополнительная информация об исключении
     * @var 
     */
    public $information = null;

    /**
     * Установить дополнительную информацию об исключении
     * @param mixed $information
     * @return static
     */
    public function setInformation($information): static {
        $this->information = $information;
        return $this;
    }

    /**
     * Получить HTTP-код для отправки статуса
     * @return int
     */
    public function getHttpCode(): int {
        return 500;
    }
}