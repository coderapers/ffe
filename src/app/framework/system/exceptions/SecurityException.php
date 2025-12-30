<?php
namespace app\framework\system\exceptions;

/**
 * Класс исключения: ошибка безопасности
 */
class SecurityException extends Exception {

    public function getHttpCode(): int {
        return 403;
    }

}