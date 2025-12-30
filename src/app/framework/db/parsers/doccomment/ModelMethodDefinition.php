<?php
namespace app\framework\db\parsers\doccomment;

use app\framework\system\exceptions\DocCommentParserException;

/**
 * Класс определения описания свойств виртуального метода модели
 * 
 * @property string $usingProperty Используемое свойство
 * @property string $name Имя метода
 * @property string $returningType Возвращаемый тип
 * @property bool $returningArray Признак того, что возвращается массив
 */
class ModelMethodDefinition extends \stdClass {

    /**
     * Установить значения определения из ассоциативного массива
     * @param array $assoc
     * @return static
     */
    public static function fromArray(array $assoc): static {
        /**
         * @var static
         */
        $result = array_fill_object(new static(), $assoc);

        return $result;
    }

    /**
     * Установить значения определения
     * @param string $returningType Возвращаемый тип
     * @param string $name Имя метода
     * @param ModelParser $parser Объект парсера модели
     * @return static
     */
    public static function from(string $returningType, string $name, ModelParser $parser) {
        $returningArray = false;
        if (substr($returningType, -2) == '[]') {
            $returningArray = true;
            $returningType = substr($returningType, 0, -2);
        }
        if (preg_match('/([A-Z]\w+)/', $name, $matches)) {
            $property = strtolower($matches[0]);
            if ((str_starts_with($name, 'bound')) && (!isset($parser->properties[$property]))) {
                DocCommentParserException::throwDecodingError($parser, "Couldn't find related @property $property for method '$name()'");
            }
            return static::fromArray(['returningType' => $returningType, 'name' => $name, 'returningArray' => $returningArray, 'usingProperty' => $property]);
        } else {
            DocCommentParserException::throwDecodingError($parser, "Malformed camelCase syntax of model method name '$name()'");
        }
    }
}