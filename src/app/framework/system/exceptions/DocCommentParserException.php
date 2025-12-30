<?php
namespace app\framework\system\exceptions;

use app\framework\system\common\DocCommentParser;

/**
 * Класс исключения: ошибка разбора PHPDoc-комментария
 */
class DocCommentParserException extends Exception {

    /**
     * Выбросить исключение `\ParseError` с пояснением ошибки
     * @param DocCommentParser $parser Парсер PHPDoc-комментариев
     * @param string $message Сообщение об ошибке
     * @throws \ParseError
     * @return never
     */
    public static function throwDecodingError(DocCommentParser $parser, string $message): void {
        $refl = $parser->parseCurrentModelClassReflection;
        $message = trim("$message");
        throw new \ParseError("$message. Model class '" . $refl->getName() . "' defined on " . $refl->getFileName() . ':' . $refl->getStartLine());
    }
}