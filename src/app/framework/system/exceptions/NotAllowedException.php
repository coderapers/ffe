<?php
namespace app\framework\system\exceptions;

use app\framework\db\Model;

/**
 * Класс исключения: действие не разрешено
 */
class NotAllowedException extends SecurityException {

    /**
     * Установить причину отказа
     * @param Model $requestedObject Запрашиваемый объект модели
     * @param string $method Запрашиваемый метод
     * @param Model $initiator Объект модели - инициатора запроса
     * @return static
     */
    public function setReason(Model $requestedObject, string $method, Model $initiator): static {
        $this->setInformation((object) [
            'requestedObject' => $requestedObject, 'method' => $method, 'initiator' => $initiator
        ]);
        return $this;
    }

    /**
     * Получить причину отказа
     */
    public function getReason(): ?object {
        return $this->information;
    }
}