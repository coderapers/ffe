<?php
namespace app\framework\db\exceptions;

/**
 * Класс исключения: обнаружены дубликаты данных
 */
class DataDuplicateException extends IntegrityConstraintViolation {

    /**
     * Получить строковое представление о дублирующихся данных
     * @return ?string
     */
    public function getDuplicateValueRepresentation(): ?string {
        return $this->information['value'] ?? null;
    }

    /**
     * Получить название дублирующегося ключа
     */
    public function getDuplicateKey(): ?string {
        return $this->information['key'] ?? null;
    }

    /**
     * Получить имя дублирующейся колонки
     * @return string
     */
    public function getDuplicateColumn(): string {
        $result = explode('.', $this->information['key'] ?? '.', 2)[1];
        return $result;
    }
}