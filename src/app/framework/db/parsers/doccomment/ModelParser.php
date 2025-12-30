<?php
namespace app\framework\db\parsers\doccomment;

use app\framework\system\common\DocCommentParser;
use app\framework\system\exceptions\DocCommentParserException;

/**
 * Класс парсера модели
 */
class ModelParser extends DocCommentParser {
    /**
     * Определение свойств
     * @var ModelPropertyDefinition[]
     */
    public array $properties = [];

    /**
     * Определение индексов
     * @var ModelIndexDefinition[]
     */
    public array $indexes = [];

    /**
     * Имя первичного ключа
     * @var string
     */
    public string $primaryKey = '';

    /**
     * Определения вируальных методов для связанных данных
     * @var ModelMethodDefinition[]
     */
    public array $relationMethods = [];

    /**
     * Имя таблицы
     * @var string
     */
    public string $name = '';

    /**
     * Метод для парсинга директивы `@name ...`
     * @param string $line
     * @return void
     */
    public function parse_name(string $line) {
        $this->name = trim($line);
    }

    /**
     * Метод для парсинга директивы `@primaryKey ...`
     * @param string $line
     * @return void
     */
    public function parse_primaryKey(string $line) {
        $this->primaryKey = trim($line);
    }

    /**
     * Метод для парсинга директивы `@property ...`
     * @param string $line
     * @return void
     */
    public function parse_property(string $line) {
        $chunks = explode('$', $line, 2);
        $type = trim($chunks[0]);
        $chunks = explode(' ', $chunks[1], 2);
        $propertyName = $chunks[0];
        if (count($chunks) > 1) {
            $chunks = preg_split('/\s+<br>\s+/', $chunks[1], 2);
            if ((count($chunks) == 1) && (strtoupper(trim($chunks[0])) == 'ID')) {
                $chunks []= 'ID';
            }
            if (count($chunks) > 1) {
                $this->properties[$propertyName] = ModelPropertyDefinition::from($type, $chunks[0], $chunks[1]);
                $modifiers = $this->properties[$propertyName]->getModifiers();
                if (isset($modifiers['primaryKey'])) {
                    $this->primaryKey = $propertyName;
                }
            }
        }
    }

    /**
     * Метод для парсинга директивы `@index ...`
     * @param string $line
     * @return void
     */
    public function parse_index(string $line) {
        $chunks = explode(' (', $line, 2);
        if (count($chunks) == 1) {
            DocCommentParserException::throwDecodingError($this, "Can't parse malformed @index directive");
        }
        $chunks[1] = '(' . rtrim($chunks[1]);
        $instance = ModelIndexDefinition::from($chunks[0], $chunks[1]);
        if (trim($instance->name) != '') {
            $this->indexes[$instance->name] = $instance;
        } else {
            $this->indexes []= $instance;
        }
    }

    /**
     * Метод для парсинга директивы `@method ...`
     * @param string $line
     * @return void
     */
    public function parse_method(string $line) {
        $chunks = explode('(', $line, 2);
        $chunks = explode(' ', $chunks[0], 2);
        if (count($chunks) > 1) {
            $chunks[1] = trim($chunks[1]);
            $this->relationMethods[$chunks[1]] = ModelMethodDefinition::from(trim($chunks[0]), $chunks[1], $this);
        }
    }
}