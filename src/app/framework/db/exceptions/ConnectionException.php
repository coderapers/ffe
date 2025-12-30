<?php
namespace app\framework\db\exceptions;
use app\framework\db\AbstractDB;
use app\framework\system\exceptions\Exception;

/**
 * Класс исключения: ошибка соединения
 */
class ConnectionException extends Exception {

    /**
     * Текст ошибки по умолчанию
     * @var string
     */
    const DEFAULT_ERROR_TEXT = 'Connection error';

    /**
     * Объяснить ошибку и выбросить соответствующее исключение
     * @param AbstractDB $db Объект соединения с базой данных
     * @param \Exception $ex Объект изначальной ошибки
     * @return never
     */
    public static function explainAndThrowError(AbstractDB $db, \Exception $ex): void {
        /**
         * @var class-string<static>
         */
        $class = $db->getSpecificExceptionClass($ex) ?? self::class;

        $reason = defined($class . '::DEFAULT_ERROR_TEXT') ? $class::DEFAULT_ERROR_TEXT : self::DEFAULT_ERROR_TEXT;
        $explaination = $db->getSpecificExceptionExplaination($ex);
        $exception = $reason . ($explaination !== null ? ": $explaination" : '');
        $exception = new $class($exception, $ex->getCode(), $ex);
        throw $exception;
    }
}