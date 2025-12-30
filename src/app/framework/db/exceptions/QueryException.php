<?php
namespace app\framework\db\exceptions;

use app\framework\db\AbstractDB;
use app\framework\system\exceptions\Exception;

/**
 * Класс исключения: ошибка выполнения SQL-запроса
 */
class QueryException extends DatabaseException {

    /**
     * Текст ошибки по умолчанию
     * @var string
     */
    const DEFAULT_ERROR_TEXT = 'Query error';

    /**
     * SQL-запрос
     * @var string
     */
    public readonly string $sql;

    /**
     * Аргументы подстановки
     * @var 
     */
    public readonly ?array $args;

    /**
     * Предыдущее исключение
     * @var \Throwable
     */
    public readonly \Throwable $previous;

    /**
     * Объяснить ошибку и выбросить соответствующее исключение
     * @param AbstractDB $db Объект соединения с базой данных
     * @param \Throwable $ex Объект изначальной ошибки
     * @param string $sql SQL-запрос
     * @param mixed $args Аргументы подстановки
     * @return never
     */
    public static function explainAndThrowError(AbstractDB $db, \Throwable $ex, string $sql, ?array $args): void {
        /**
         * @var class-string<static>
         */
        $class = $db->getSpecificExceptionClass($ex) ?? self::class;

        $reason = defined($class . '::DEFAULT_ERROR_TEXT') ? $class::DEFAULT_ERROR_TEXT : self::DEFAULT_ERROR_TEXT;
        $argsExplaination = '(without arguments)';
        if ($args !== null) {
            $argsExplaination = [];
            foreach ($args as $column => &$value) {
                $argsExplaination []= "\t" . var_export($column, true) . ' => ' . (is_sensetive($value) ? '/* sensetive */' : var_export($value, true));
            }
            $argsExplaination = '[' . PHP_EOL . join(PHP_EOL, $argsExplaination) . PHP_EOL . ']';
        }
        $credentials = $db->getCredentials();
        $credentials = 'Engine: ' . $credentials['engine'] . ', database: ' . $credentials['database'];
        $code = $ex->getCode();
        $code = is_int($code) ? $code : (($ex->errorInfo ?? [])[1] ?? 0);
        $exception = new $class("$reason. $credentials. SQL: " . PHP_EOL . PHP_EOL . trim($sql) . PHP_EOL . $argsExplaination . PHP_EOL . PHP_EOL . "Initial error message:" . PHP_EOL . PHP_EOL . $ex->getMessage(), $code);
        $engineExceptionClass = Exception::class;
        if (is_subclass_of($class, $engineExceptionClass)) {
            $exception->setInformation($db->getSpecificExceptionInfo($ex));
        }
        if (is_a($exception, __CLASS__)) {
            $exception->previous = $ex;
        }
        throw $exception;
    }
}