<?php
namespace app\framework\system\common;

use app\framework\system\interfaces\CanProcessFilters;

/**
 * Класс-обертки указывающий на хранение строки как она есть
 */
class RawString {

    /**
     * Конструктор обертки
     * @param string $raw Строка
     */
    public function __construct(public string $raw) {}

    /**
     * Получить строковое представление фильтра
     * @param CanProcessFilters $filterProcessor Обработчик групповых фильтров. Не используется.
     * @return string
     */
    public function getRepresentation(CanProcessFilters $filterProcessor): string {
        return $this->raw;
    }
}