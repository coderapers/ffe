<?php
namespace app\framework\db\parsers\doccomment;

/**
 * Класс определения описания индекса модели
 * 
 * @property string $type Тип индекса
 * @property string $name Имя индекса
 * @property string $arguments Агрументы индекса
 */
class ModelIndexDefinition extends \stdClass {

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
        
        if (trim($result->type) == '') {
            $result->type = 'INDEX';
        }
        return $result;
    }

    /**
     * Установить значения определения
     * @param string $type Тип индекса
     * @param string $arguments Агрументы индекса
     * @return static
     */
    public static function from(string $type, string $arguments) {
        $type = explode(' ', $type, 2);
        if (count($type) == 1) {
            $name = $type[0];
            $type = '';
        } else {
            $name = $type[1] ?? '';
            $type = $type[0];
        }
        return static::fromArray(['type' => $type, 'name' => $name, 'arguments' => $arguments]);
    }
}