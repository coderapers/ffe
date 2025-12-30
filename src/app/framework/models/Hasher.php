<?php
namespace app\framework\models;

use app\framework\db\AbstractDB;
use app\framework\db\AbstractFetcher;
use app\framework\db\Model;
use app\framework\db\parsers\doccomment\ModelParser;
use app\framework\system\exceptions\NotFoundException;

/**
 * Абстрактная модель для получения хэшей
 * 
 * @property int $hashId ID
 * @property string $hashType Тип хэша              <br> VARCHAR(50) NOT NULL
 * @property string $hashValue Значение хэша        <br> VARCHAR(255) NOT NULL
 * @index hashType (hashType)
 * @index hashvalue (hashValue)
 * @index UNIQUE `hash_index` (hashType, hashValue)
 */
class Hasher extends Model {

    /**
     * Кэш хешей
     * @var array
     */
    private static array $__cache = [];

    /**
     * Получить имя колонки типа хэша
     * @return string
     */
    public static function columnOfHashType(): string {
        return 'hashType';
    }

    /**
     * Получить имя колонки значения хеша
     * @return string
     */
    public static function columnOfHashValue(): string {
        return 'hashValue';
    }

    public static function parseDocComment(bool $reload = false): ModelParser {
        try {
            $definitions = ModelParser::parse(new \ReflectionClass(static::class), $reload);
        } catch (NotFoundException) {
            $definitions = ModelParser::parse(new \ReflectionClass(self::class), $reload);
        }
        return $definitions;
    }

    /**
     * Получить значения хэшей по их ID
     * @param int[] $hashIds
     * @return string[]
     */
    public static function getHashValuesByIds(array $hashIds): array {
        if (count($hashIds) == 0) {
            return [];
        }
        $primaryKey = static::getPrimaryKeyForModel();
        $hashes = static::buildQuery()->where([$primaryKey => _in($hashIds)])->executeSelect();
        $result = [];
        foreach ($hashes as $hash) {
            $result []= self::cache($hash)->hashValue;
        }
        return $result;
    }

    /**
     * Нормализовать данные перед обработкой другими методами
     * @param string $hashType. По ссылке. Тип хеша.
     * @param string $hashValue По ссылке. Значение хеша.
     * @return void
     */
    private static function normalizeData(string &$hashType, string $hashValue): void {
        $hashType = strtolower(trim($hashType));
        $hashValue = trim($hashValue);
    }

    /**
     * Прекратить действие хеша
     * @param string $hashType Тип хеша
     * @param string $hashValue Значение хеша
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @return void
     */
    public static function unhash(string $hashType, string $hashValue, ?AbstractDB $db = null): void {
        self::normalizeData($hashType, $hashValue);
        static::deleteByCondition(['hashType' => $hashType, 'hashValue' => $hashValue], $db);
    }

    /**
     * Хешировать значение
     * @param string $hashType Тип хеша
     * @param string $hashValue Значение хеша
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @return static
     */
    public static function hash(string $hashType, string $hashValue, ?AbstractDB $db = null): static {
        /**
         * @var AbstractDB
         */
        $db ??= \APP->db;

        self::normalizeData($hashType, $hashValue);
        $record = static::findOne(['hashType' => $hashType, 'hashValue' => $hashValue], null, $db);
        if ($record === null) {
            $record = static::create();
            $record->hashType = $hashType;
            $record->hashValue = $hashValue;
            $record->save();
        }
        return $record;
    }

    /**
     * Получить записи хэшей по типу
     * @param string $hashType Тип хеша
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @return AbstractFetcher<Hasher>
     */
    public static function get(string $hashType, ?AbstractDB $db = null): AbstractFetcher {
        $hashValue = '';
        self::normalizeData($hashType, $hashValue);
        return static::find(['hashType' => $hashType], $db);
    }

    /**
     * Сбросить кеш хешей
     * @return void
     */
    public static function resetCache(): void {
        static::$__cache = [];
    }

    public static function onFetchIteration($record): void {
        static::cache($record);
    }

    /**
     * Метод для кешрования
     * @param static $record Запись подлежащая кешированию
     * @return static Возвращает ту же запись
     */
    private static function cache(self $record): self {
        static::$__cache[$record->hashType][$record->hashValue] = $record->hashId;
        return $record;
    }

    /**
     * Метод извлечения хеша по типу и значению хеша
     * @param string $hashType Тип хеша
     * @param string $hashValue Значение хеша
     * @param bool $reload Требуется ли перезагрузить значение из базы данных
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @return int
     */
    public static function of(string $hashType, string $hashValue, bool $reload = false, ?AbstractDB $db = null): int {
        if ($reload || !isset(static::$__cache[$hashType][$hashValue])) {
            $result = static::cache(static::hash($hashType, $hashValue, $db))->hashId;
        } else {
            $result = static::$__cache[$hashType][$hashValue];
        }
        return $result;
    }
}