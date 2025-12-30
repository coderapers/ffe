<?php
namespace app\framework\db\parsers\doccomment;

use app\framework\db\Model;
use app\framework\system\common\DocCommentParser;
use app\framework\system\exceptions\DocCommentParserException;

/**
 * Парсер виртуальных методов PHPDoc
 */
class MethodParser extends DocCommentParser {

    /**
     * Аргументы метода
     * @var ArgumentDefinition[]
     */
    public array $arguments = [];

    private ?string $usedModel = null;
    private ?bool $arrayUsed = null;

    /**
     * Возвращаемые типы
     * @var string[]
     */
    public array $returnTypes = [];

    /**
     * Метод для парсинга директивы `@param ...`
     * @param string $line
     * @return void
     */
    public function parse_param(string $line) {
        $line = preg_split('/\\s(?:\\.\\.\\.)?\\$/', $line, 2);
        $type = $line[0];
        if (count($line) < 2) {
            DocCommentParserException::throwDecodingError($this, "Malformed @param...: not variable name specified");
        }
        $line = explode(' ', $line[1], 2);
        $name = $line[0];
        $comment = $line[1] ?? '';
        $this->arguments[$name] = ArgumentDefinition::from($type, $name, $comment);
    }

    /**
     * Метод для парсинга директивы `@param-out...`
     * @param string $line
     * @return void
     */
    public function parse_param_out(string $line) {
        $this->parse_param($line);
    }

    /**
     * Метод для парсинга директивы `@return ...`
     * @param string $line
     * @return void
     */
    public function parse_return(string $line) {
        $matches = preg_matches('/(\\w[\\w\\|\\d]*(?:\\[\\])?)[\\s\\{<]/', "$line ");
        if (empty($matches)) {
            DocCommentParserException::throwDecodingError($this, "Malformed @return: can't recornize return type");
        }
        $this->returnTypes = explode('|', $matches[0]);
    }

    /**
     * Получить имя класса модели
     * @return ?class-string<Model>
     */
    public function getUsedModelClass(): ?string {
        if ($this->usedModel !== null) {
            return $this->usedModel ?? null;
        }
        $modelNamespace = \APP->getModelsNamespace();
        foreach ($this->returnTypes as $returnType) {
            if (str_ends_with($returnType, '[]')) {
                $this->arrayUsed = true;
                $returnType = substr($returnType, 0, -2);
            }
            if (str_is_capitalized($returnType) && class_exists("$modelNamespace\\$returnType")) {
                return $this->usedModel = "$modelNamespace\\$returnType";
            }
        }
        $this->usedModel = false;
        return null;
    }

    /**
     * Признак того, что в возращаемом значении используется массив
     * @return bool
     */
    public function isArrayUsed(): bool {
        if ($this->arrayUsed !== null) {
            return $this->arrayUsed ?? null;
        }
        $this->arrayUsed = in_array('array', $this->returnTypes);
        return $this->arrayUsed;
    }
    
}