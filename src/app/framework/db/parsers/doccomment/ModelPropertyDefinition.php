<?php
namespace app\framework\db\parsers\doccomment;

use app\framework\system\interfaces\HasModifiers;

/**
 * Класс определения описания свойства модели
 * 
 * @property string $comment Комментарий пользователя
 * @property string $sqlColumnDefinition SQL-код для передачи в `CREATE TABLE ()`
 * @property string $originalColumnDefinition Оригинальный код определения, если используется короткая нотация. Например `ID` будет преобразовано в `INT NOT NULL AUTO_INREMENT` с переопределением директивы `@primaryKey`.
 * @property string $type Тип данных PHP
 */
class ModelPropertyDefinition extends \stdClass implements HasModifiers {
    private array $modifiers = [];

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

        $modifiers = [];
        if (preg_match('/PRIMARY KEY\s(?:(?:DEFAULT\s)|(?:COMMENT\s))?/', $result->sqlColumnDefinition) === 1) {
            $modifiers['primaryKey'] = true;
        }
        $result->setModifiers($modifiers);
        return $result;
    }

    /**
     * Установить значения определения
     * @param string $type Тип данных PHP
     * @param string $comment Комментарий пользователя
     * @param string $originalColumnDefinition Оригинальный код определения, если используется короткая нотация. Например `ID` будет преобразовано в `INT NOT NULL AUTO_INREMENT` с переопределением директивы `@primaryKey`.
     * @return static
     */
    public static function from(string $type, string $comment, string $originalColumnDefinition) {
        return static::fromArray(['type' => $type, 'comment' => $comment, 'originalColumnDefinition' => $originalColumnDefinition, 'sqlColumnDefinition' => static::parseSqlDefinitionAliases($originalColumnDefinition)]);
    }

    /**
     * Получить ассоциативный массив преобразований коротких нотаций
     * @return string
     */
    public static function getSqlDefinitionAliases(): array {
        return [
            'ID' => 'INT NOT NULL PRIMARY KEY AUTO_INCREMENT',
            'USERNAME' => 'VARCHAR(255) NOT NULL UNIQUE',
        ];
    }

    /**
     * Произвести преобразование используя массив коротких нотаций
     * @param string $originalColumnDefinition
     * @return string
     */
    public static function parseSqlDefinitionAliases(string $originalColumnDefinition): string {
        return static::getSqlDefinitionAliases()[$originalColumnDefinition] ?? $originalColumnDefinition;
    }

    /**
     * Установить модификаторы
     * @param array $modifiers Массив модификаторов
     * @return void
     */
    public function setModifiers(array $modifiers): void {
        $this->modifiers = $modifiers;
    }

    /**
     * Получить массив модификаторов
     * @return array
     */
    public function getModifiers(): array {
        return $this->modifiers;
    }

    /**
     * Получить SQL-тип
     * @return string
     */
    public function getSqlType(): string {
        $result = strtolower(explode('(', explode(' ', $this->sqlColumnDefinition, 2)[0], 2)[0]);
        return $result;
    }

    /**
     * Проверить, что тип является чувствительным (пароли и .т.п)
     * @return bool
     */
    public function isSensetiveValue(): bool {
        return str_starts_with(str_replace('?', '', $this->type), 'SensitiveParameterValue<');
    }

    /**
     * Получить имя чувствительного типа, если он есть
     * @return ?string
     */
    public function getSensetiveType(): ?string {
        if ($this->isSensetiveValue()) {
            $type = explode('>', explode('<', str_replace('?', '', $this->type), 2)[1], 2)[0];
            if (is_scalar_type($type)) {
                return $type;
            }
        }
        return null;
    }
}