<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс логирования
 */
interface LogInterface {

    /**
     * Конструктор логировщика
     * @param string $source Необязательный. Путь или название, для определения куда писать журнал
     */
    public function __construct(string $source = "");

    /**
     * Получить значение исходного пути лога. Например может быть DSN для подключения к базе данных
     * @return string
     */
    public function getSource(): string;

    /**
     * Получить значение сущности пути лога. Например может быть названием базы данных.
     * @return string
     */
    public function getSourceEntity(): string;

    /**
     * Признак того, что канал логирования успешно подключен и работает
     * @return bool
     */
    public function isWork(): bool;

    /**
     * Признак доступности канала логирования. Например, если запрос пришел из браузера, то будет доступен канал `BrowserLog`, но не будет доступен `ConsoleLog`
     * @return bool
     */
    public function isAvailable(): bool;

    /**
     * Получить текущий уровень вложенности сообщений в канале
     * @return int
     */
    public function getGroupLevel(): int;

    /**
     * Точка входа для отправки в канал логирования сообщений
     * @param int $code Тип сообщения. См. Log {@see Log}
     * @param array $data Данные для логирования
     * @return bool Возвращает `true` при успешности
     */
    public function write(int $code, array $data): bool;
}