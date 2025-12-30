<?php
namespace app\framework\system\exceptions;

/**
 * Класс исключения: системная ошибка
 */
class SystemException extends \Exception {

    /**
     * Дополнительная информация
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
}