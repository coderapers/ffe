<?php
namespace app\framework\db\engines\mysql;

use app\framework\db\AbstractDB;
use app\framework\db\AbstractRecord;
use app\framework\db\Model;

/**
 * Класс записи в базе данных MySQL
 */
class Record extends AbstractRecord {
    
    /**
     * Выполнить SQL-запрос `INSERT ...`
     * @param bool $orUpdate Использовать `INSERT OR UPDATE ...`
     * @return int|string|bool|float Возвращает ID добавленной записи
     */
    private function executeInsert(bool $orUpdate): int|string|bool|float {
        /**
         * @var DB
         */
        $db = $this->getConnection();

        $table = $db->quoteIdentifier($this->getCurrentTableName());
        $draftData = $this->getDraftData();
        
        /**
         * @var class-string<Model|Record>
         */
        $class = get_called_model_class();

        $class::castDataToDatabase($draftData);
        $columns = array_keys($draftData);
        $primaryKey = $this->getCurrentPrimaryKeyOfTable();
        $columns = array_diff($columns, [$primaryKey]);
        foreach ($columns as &$column) {
            $column = $db->quoteIdentifier($column);
        }
        $args = $mesh = [];
        foreach (array_values($draftData) as &$value) {
            if (is_bool($value)) {
                $value = $value ? 1 : 0;
                $mesh [] = "$value";
            } else {
                $mesh []= '?';
                $args []= $value;
            }
        }
        $mesh = join(', ', $mesh);
        $columns = join(', ', $columns);
        $operator = $orUpdate ? 'REPLACE' : 'INSERT';
        $sql = "$operator INTO $table ($columns) VALUES ($mesh);";

        $fetcher = $db->query($sql, $args);
        $id = $db->getPDO()->lastInsertId();
        $id = static::normalizeValue($primaryKey, $id);
        $fetcher->close();
        $this->$primaryKey = $id;
        return $id;
    }
    
    public function insert(): int|string|bool|float {
        /**
         * @var class-string<Model>
         */
        $modelClass = get_called_model_class();

        if ($modelClass !== null) {
            $modelClass::onBeforeInsert(...[$this]);
        }
        $result = $this->executeInsert(false);
        return $result;
    }

    public function insertOrUpdate(): int|string|bool|float {
        /**
         * @var class-string<Model>
         */
        $modelClass = get_called_model_class();

        if ($modelClass !== null) {
            $modelClass::onBeforeInsertOrUpdate(...[$this]);
        }
        $result = $this->executeInsert(true);
        return $result;
    }

    /**
     * Создать строковую маску для обновления данных в базе данных MySQL
     * @param AbstractDB $db Объект соединения с базой данных
     * @return string
     */
    private function createUpdateMesh(AbstractDB $db): string {
        $data = $this->toArray();
        $descriptors = $this->getColumnDescriptors();
        $mesh = [];
        $columns = $this->getCurrentColumnNames();
        foreach ($columns as $column) {
            if ($descriptors[$column]->isBool()) {
                $mesh []= "$column = " . ($data[$column] ? 1 : 0);
            } else {
                $column = $db->quoteIdentifier($column);
                $mesh []= "$column = ?";
            }
        }
        $mesh = join(', ', $mesh);
        return $mesh;
    }

    public function update(): static {
        /**
         * @var DB
         */
        $db = $this->getConnection();

        $table = $db->quoteIdentifier($this->getCurrentTableName());
        $mesh = $this->createUpdateMesh($db);
        $args = $this->toArray();

        /**
         * @var class-string<Model|Record>
         */
        $class = get_called_model_class();

        $class::castDataToDatabase($args);
        $columns = $this->getCurrentColumnNames();
        foreach ($columns as $column) {
            if (isset($args[$column])) {
                $args[$column] = $this->normalizeValue($column, $args[$column]);
                if (is_bool($args[$column])) {
                    unset($args[$column]);
                }
            }
        }
        $args = array_remove_keys($args, array_diff(array_keys($args), $columns));
        $args = array_values($args);
        $pkName = $this->getCurrentPrimaryKeyOfTable();
        $primaryKeyName = $db->quoteIdentifier($pkName);
        $id = $this->normalizeValue($pkName, $this->{$pkName});
        $primaryKeyValue = $db->quoteValue($id);
        $sql = "UPDATE $table SET $mesh WHERE $primaryKeyName = $primaryKeyValue;";
        $fetcher = $db->query($sql, $args);
        $fetcher->close();
        $this->reload();
        return $this;
    }

    public function save(): int|string|bool|float {
        if ($this->isNew()) {
            return $this->insert();
        } else {
            $this->update();
            return $this->{$this->getCurrentPrimaryKeyOfTable()};
        }
    }

}