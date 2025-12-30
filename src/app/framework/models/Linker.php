<?php
namespace app\framework\models;

use app\framework\db\AbstractDB;
use app\framework\db\AbstractFetcher;
use app\framework\db\AbstractRecordset;
use app\framework\db\Model;
use app\framework\db\parsers\doccomment\ModelParser;
use app\framework\system\exceptions\NotFoundException;

/**
 * Абстрактная модель для связи данных таблиц
 * 
 * @property int $linkId ID
 * @property string $tableA Таблица А                       <br> VARCHAR(50) NOT NULL
 * @property int $idA ID в таблице A                        <br> INT NOT NULL
 * @property string $tableB Таблица B                       <br> VARCHAR(50) NOT NULL
 * @property int $idB ID в таблице B                        <br> INT NOT NULL
 * @index `link_tableA` (tableA)
 * @index `link_idA` (idA)
 * @index `link_tableB` (tableB)
 * @index `link_idB` (idB)
 * @index UNIQUE `link_index` (tableA, idA, tableB, idB)
 */
class Linker extends Model {

    public static function parseDocComment(bool $reload = false): ModelParser {
        try {
            $definitions = ModelParser::parse(new \ReflectionClass(static::class), $reload);
        } catch (NotFoundException) {
            $definitions = ModelParser::parse(new \ReflectionClass(self::class), $reload);
        }
        return $definitions;
    }

    /**
     * Нормализовать данные перед обработкой другими методами
     * @param string $tableA По ссылке. Имя таблицы A.
     * @param int $idA По ссылке. ID объекта A.
     * @param string $tableB По ссылке. Имя таблицы B.
     * @param int $idB По ссылке. ID объекта B.
     * @return bool
     */
    private static function normalizeData(string &$tableA, int &$idA, string &$tableB, int &$idB): bool {
        $tableA = strtolower(trim($tableA));
        $tableB = strtolower(trim($tableB));
        if ($tableA > $tableB) {
            value_swap($tableA, $tableB);
            value_swap($idA, $idB);
            return true;
        }
        return false;
    }

    /**
     * Создать связь между двумя объектами
     * @param string $tableA По ссылке. Имя таблицы A.
     * @param int $idA По ссылке. ID объекта A.
     * @param string $tableB По ссылке. Имя таблицы B.
     * @param int $idB По ссылке. ID объекта B.
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @return static
     */
    public static function link(string $tableA, int $idA, string $tableB, int $idB, ?AbstractDB $db = null): static {
        /**
         * @var AbstractDB
         */
        $db ??= \APP->db;

        self::normalizeData($tableA, $idA, $tableB, $idB);
        $record = static::create();
        $record->tableA = $tableA;
        $record->idA = $idA;
        $record->tableB = $tableB;
        $record->idB = $idB;
        $record->insertOrUpdate();
        return $record;
    }

    /**
     * Удалить связь между двумя объектами
     * @param string $tableA По ссылке. Имя таблицы A.
     * @param int $idA По ссылке. ID объекта A.
     * @param string $tableB По ссылке. Имя таблицы B.
     * @param int $idB По ссылке. ID объекта B.
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @return int Возвращает ID удаленной связи.
     */
    public static function unlink(string $tableA, int $idA, string $tableB, int $idB, ?AbstractDB $db = null): int {
        self::normalizeData($tableA, $idA, $tableB, $idB);
        $condition = ['tableA' => $tableA, 'idA' => $idA, 'tableB' => $tableB, 'idB' => $idB];
        return static::deleteByCondition($condition, $db);
    }

    /**
     * Получить все связи по таблице
     * @param string $tableA
     * @param int $idA
     * @param string $tableB
     * @param ?AbstractDB $db
     * @return AbstractFetcher<static>
     */
    public static function get(string $tableA, int $idA, string $tableB, ?AbstractDB $db = null): AbstractFetcher {
        /**
         * @var AbstractDB
         */
        $db ??= \APP->db;

        $idB = $idA;
        $isSwapped = self::normalizeData($tableA, $idA, $tableB, $idB);
        $condition = ['tableA' => $tableA, ($isSwapped ? 'idB' : 'idA') => $idA, 'tableB' => $tableB];
        return static::find($condition, null, $db);
    }

    /**
     * Получить ID связуемого объекта
     * @param string $tableName Имя таблицы
     * @return ?int
     */
    public function getValue(string $tableName): ?int {
        if ($this->tableA == $tableName) {
            return $this->idA;
        } elseif ($this->tableB == $tableName) {
            return $this->idB;
        }
        return null;
    }
}