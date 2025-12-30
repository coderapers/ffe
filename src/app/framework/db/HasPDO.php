<?php
namespace app\framework\db;

/**
 * Интерфейс, указывающий на то, что объект соединения содержит объект PDO
 */
interface HasPDO {

    /**
     * Получить объект PDO
     * @return void
     */
    public function getPDO(): \PDO;
}