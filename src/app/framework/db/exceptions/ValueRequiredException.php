<?php
namespace app\framework\db\exceptions;

/**
 * Класс исключения: требуется значение
 */
class ValueRequiredException extends DatabaseException {

    /**
     * Текст ошибки по умолчанию
     * @var string
     */
    const DEFAULT_ERROR_TEXT = 'Value required';

    /**
     * Получить имя колонки, в которое требуется внести значение
     * @return ?string
     */
    public function getRequiredColumn(): ?string {
        return $this->information['key'] ?? null;
    }
}