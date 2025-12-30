<?php
namespace app\framework\db\engines\mysql;

use app\framework\db\AbstractFetcher;
use app\framework\db\exceptions\QueryException;
use PDOStatement;

/**
 * Класс извлечения данных из базы данных MySQL
 */
class Fetcher extends AbstractFetcher {

    /**
     * Объект запроса PDO
     * @var PDOStatement
     */
    private PDOStatement $statement;

    /**
     * Текущее значение
     * @var 
     */
    private $__current;

    /**
     * Текущее смещение в объекте запроса PDO
     * @var int
     */
    private int $position = 0;

    public function reload(): void {
        /**
         * @var DB
         */
        $db = $this->db;

        $this->statement = $db->getPDO()->prepare($this->sql, [\PDO::ATTR_CURSOR => \PDO::CURSOR_SCROLL]);
        try {
            $this->statement->execute($this->args);
        } catch (\Error $ex) {
            QueryException::explainAndThrowError($db, $ex, $this->sql, $this->args);
        }
        $this->position = $this->statement->rowCount() - 1;
    }

    public function rewind(): void {
        $this->__current = $this->statement->fetch(\PDO::FETCH_ASSOC, \PDO::FETCH_ORI_FIRST);
        $this->position = 0;
    }

    public function key(): mixed {
        return $this->position;
    }

    public function previous() {
        $this->__current = $this->statement->fetch(\PDO::FETCH_ASSOC, \PDO::FETCH_ORI_PRIOR);
        if ($this->position > 0) {
            $this->position = 0;
        }
        return $this->current();
    }

    public function current(): mixed {
        $result = $this->__current !== false ? $this->__current : null;
        if ($result !== null) {
            if ($this->modelClass !== null) {
                $this->modelClass::castDataFromDatabase($result);
                $result = $this->modelClass::createWithInitialData($result);
                $this->modelClass::onFetchIteration($result);
            }
        }
        return $result;
    }
    
    public function next(): void {
        $this->__current = $this->statement->fetch(\PDO::FETCH_ASSOC, \PDO::FETCH_ORI_NEXT);
        if ($this->__current !== false) {
            $this->position++;
        }
    }

    public function nextData() {
        $this->next();
        return $this->current();
    }

    public function last() {
        $this->position = $this->statement->rowCount() - 1;
        $this->__current = $this->statement->fetch(\PDO::FETCH_ASSOC, \PDO::FETCH_ORI_LAST);
        return $this->current();
    }

    public function move(int $offset) {
        $this->position = $offset;
        $this->__current = $this->statement->fetch(\PDO::FETCH_ASSOC, \PDO::FETCH_ORI_REL, $offset);
        return $this->current();
    }

    public function goto(int $position) {
        $this->position = $position;
        $this->__current = $this->statement->fetch(\PDO::FETCH_ASSOC, \PDO::FETCH_ORI_ABS, $position);
        return $this->current();
    }

    public function close(): void {
        $this->statement->closeCursor();
        $this->__current = false;
    }

    public function valid(): bool {
        return $this->__current !== false;
    }

    public function affectedRows(): int {
        return $this->statement->rowCount();
    }

    public function count(): int {
        return $this->affectedRows();
    }

}