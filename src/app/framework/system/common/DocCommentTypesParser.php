<?php
namespace app\framework\system\common;

use app\framework\system\exceptions\DocCommentParserException;

/**
 * Класс разбора виртуальных типов PHPStan / Psalm
 */
class DocCommentTypesParser extends DocCommentParser {

    /**
     * Ассоциативный массив маппинга виртуальных типов к реальным
     * @var class-string[]
     */
    private array $types = [];

    /**
     * Разобрать дериктиву `@phpstan-type ...`
     * @param string $line
     * @return void
     */
    public function parse_phpstan_type(string $line) {
        $data = explode(' ', str_replace('  ', ' ', str_replace('?', '', $line)), 3);
        if ($data[1][0] != '\\') {
            DocCommentParserException::throwDecodingError($this, "Real type of virtual mapping must starts with \\ symbol");
        }
        $this->types[$data[0]] = $data[1];
    }

    /**
     * Разобрать дериктиву `@phpstan-import-type ...`
     * @param string $line
     * @return void
     */
    public function parse_psalm_import_type(string $line) {
        $this->parse_phpstan_type(str_replace('=', ' ', $line));
    }

    /**
     * Получить ассоциативный массив маппинга виртуальных типов к реальным
     * @return class-string[]
     */
    public function getTypesMapping(): array {
        return $this->types;
    }
}