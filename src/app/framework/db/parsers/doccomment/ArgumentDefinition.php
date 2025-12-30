<?php
namespace app\framework\db\parsers\doccomment;

/**
 * Определение описания аргумента метода
 * 
 * @property string $type Тип аргумента
 * @property string $name Имя аргумента
 * @property string $comment Комментарий
 */
class ArgumentDefinition extends \stdClass {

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
     * @param string $type Тип аргумента
     * @param string $name Имя аргумента
     * @param string $comment Комментарий
     * @return static
     */
    public static function from(string $type, string $name, string $comment) {
        return static::fromArray(['type' => $type, 'name' => $name, 'comment' => $comment]);
    }
}