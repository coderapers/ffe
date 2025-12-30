<?php
namespace app\framework\models;

use app\framework\db\AbstractDB;
use app\framework\db\AbstractFetcher;
use app\framework\db\AbstractRecordset;
use app\framework\db\Model;
use app\framework\db\parsers\doccomment\ModelParser;
use app\framework\system\exceptions\NotFoundException;
use ReflectionClass;

/**
 * Абстрактная модель для связи данных таблиц
 * 
 * @property int $linkId ID
 * @property string $tableA Таблица А                       <br> VARCHAR(50) NOT NULL KEY
 * @property int $idA ID в таблице A                        <br> INT NOT NULL KEY
 * @property string $tableB Таблица B                       <br> VARCHAR(50) NOT NULL KEY
 * @property int $idB ID в таблице B                        <br> INT NOT NULL KEY
 * @property string $tagName Имя тэга                       <br> VARCHAR(50) NOT NULL KEY
 * @property string $tagData Значение тэга                  <br> TEXT
 * @index UNIQUE `tags_index` (tableA, idA, tableB, idB, tagName)
 */
abstract class Tags extends Model {

    public static function parseDocComment(bool $reload = false): ModelParser {
        $refl = new ReflectionClass(static::class);
        try {
            $definitions = ModelParser::parse($refl, $reload);
        } catch (NotFoundException) {
            $definitions = ModelParser::parse($refl, $reload);
        }
    }

    /**
     * Нормализовать данные перед обработкой другими методами
     * @param string $tableA По ссылке. Имя таблицы A.
     * @param int $idA По ссылке. ID объекта A.
     * @param string $tableB По ссылке. Имя таблицы B.
     * @param int $idB По ссылке. ID объекта B.
     * @param string $tagName По ссылке. Имя тега.
     * @return void
     */
    private static function normalizeData(string &$tableA, int &$idA, string &$tableB, int &$idB, string &$tagName): void {
        $tableA = strtolower(trim($tableA));
        $tableB = strtolower(trim($tableB));
        $tagName = mb_strtolower(trim($tagName));
        if ($tableA > $tableB) {
            value_swap($tableA, $tableB);
            value_swap($idA, $idB);
        }
    }

    /**
     * Ввести тег
     * @param string $tableA По ссылке. Имя таблицы A.
     * @param int $idA По ссылке. ID объекта A.
     * @param string $tableB По ссылке. Имя таблицы B.
     * @param int $idB По ссылке. ID объекта B.
     * @param string $tagName Имя тега.
     * @param ?string $tagData Данные тега.
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @param mixed $db
     * @return Tags
     */
    public static function tag(string $tableA, int $idA, string $tableB, int $idB, string $tagName, ?string $tagData = null, ?AbstractDB $db = null): static {
        /**
         * @var AbstractDB
         */
        $db ??= \APP->db;

        self::normalizeData($tableA, $idA, $tableB, $idB, $tagName);
        $record = static::create();
        $record->tableA = $tableA;
        $record->idA = $idA;
        $record->tableB = $tableB;
        $record->idB = $idB;
        $record->tagName = $tagName;
        $record->tagData = $tagData;
        $record->insertOrUpdate();
        return $record;
    }

    /**
     * Удалить тег
     * @param string $tableA По ссылке. Имя таблицы A.
     * @param int $idA По ссылке. ID объекта A.
     * @param string $tableB По ссылке. Имя таблицы B.
     * @param int $idB По ссылке. ID объекта B.
     * @param ?string $tagName Имя тега.
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @return void
     */
    public static function untag(string $tableA, int $idA, string $tableB, int $idB, ?string $tagName = null, ?AbstractDB $db = null): void {
        $isAllTags = $tagName === null;
        $tagName ??= '';
        self::normalizeData($tableA, $idA, $tableB, $idB, $tagName);
        $condition = ['tableA' => $tableA, 'idA' => $idA, 'tableB' => $tableB, 'idB' => $idB];
        if (!$isAllTags) {
            $condition['tagName'] = $tagName;
        }
        static::deleteByCondition($condition, $db);
    }

    /**
     * Получить все связи по таблице
     * @param string $tableA
     * @param int $idA
     * @param string $tableB
     * @param ?AbstractDB $db
     * @return AbstractFetcher<static>
     */
    public static function get(string $tableA, int $idA, string $tableB, string $tagName = '', ?AbstractDB $db = null): AbstractFetcher {
        /**
         * @var AbstractDB
         */
        $db ??= \APP->db;

        $idB = 0;
        self::normalizeData($tableA, $idA, $tableB, $idB, $tagName);
        return static::find(['tableA' => $tableA, 'idA' => $idA, 'tableB' => $tableB, 'tagName' => $tagName], null, $db);
    }
}