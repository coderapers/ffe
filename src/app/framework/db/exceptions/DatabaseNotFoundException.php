<?php
namespace app\framework\db\exceptions;

/**
 * Класс исключения: база данных не найдена
 */
class DatabaseNotFoundException extends DatabaseException {
    const DEFAULT_ERROR_TEXT = 'Database not found';
}