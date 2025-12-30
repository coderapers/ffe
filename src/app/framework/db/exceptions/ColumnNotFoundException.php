<?php
namespace app\framework\db\exceptions;

/**
 * Класс исключения: колонка не найдена
 */
class ColumnNotFoundException extends DatabaseException {

    /**
     * Текст ошибки по умолчанию
     * @var string
     */
    const DEFAULT_ERROR_TEXT = 'Column not found';
}