<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс объекта, который имеет статусы черновика
 */
interface HasDraft {

    /**
     * Установить признак того, что объект имеет статус черновика
     * @param bool $isDraft Признак статуса черновика
     * @return void
     */
    public function setDraftFlag(bool $isDraft): void;

    /**
     * Проверить статус черновика для объекта
     * @return void
     */
    public function hasDraftFlag(): bool;
}