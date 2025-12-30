<?php
namespace app\framework\db;

use Countable;
use Iterator;

/**
 * Абстрактный класс для извлечения данных из базы данных
 * @template T of Model|array
 */
abstract class AbstractFetcher implements Iterator, Countable {

    /**
     * Объект соединения
     * @var AbstractDB
     */
    public readonly AbstractDB $db;

    /**
     * SQL-код запроса
     * @var string
     */
    public readonly string $sql;

    /**
     * Аргументы подставновки
     * @var array
     */
    public readonly array $args;

    /**
     * Класс модели
     * @var class-string<Model>
     */
    public readonly ?string $modelClass;

    /**
     * Конструктор для извлекателя данных
     * @param AbstractDB $db Объект базы данных
     * @param string $sql SQL-запрос
     * @param array $args Аргументы подстановки для SQL-запроса
     * @param ?class-string<Model> $modelClass Класс модели, если нужно возвращать объекты модели
     */
    public function __construct(AbstractDB $db, string $sql, array $args, ?string $modelClass = null) {
        $this->db = $db;
        $this->sql = $sql;
        $this->args = $args;
        $this->modelClass = $modelClass;
        $this->reload();
    }

    /**
     * Перезагрузить данные из запроса
     * @return void
     */
    abstract public function reload(): void;

    /**
     * Перейти к предыдущей записи
     * @return void
     */
    abstract public function previous();

    /**
     * Перейти к следующей записи
     * @return void
     */
    abstract public function last();

    /**
     * Перейти к записи по смещению
     * @param int $offset
     * @return void
     */
    abstract public function move(int $offset);

    /**
     * Перейти к записи по порядковому номеру
     * @param int $index
     * @return void
     */
    abstract public function goto(int $index);

    /**
     * Закрыть объект чтения данных
     * @return void
     */
    abstract public function close(): void;

    /**
     * Получить количество затронутых строк
     * @return int
     */
    abstract public function affectedRows(): int;

    /**
     * Получить ключ текущей записи
     * @return mixed
     */
    abstract public function key(): mixed;

    /**
     * Перемотать объект чтения данных в начало
     * @return void
     */
    abstract public function rewind(): void;

    /**
     * Проверить возможность чтения текущих данных
     * @return bool
     */
    abstract public function valid(): bool;

    /**
     * Перейти к следующий записи
     * @return void
     */
    abstract public function next(): void;

    /**
     * Подсчитать количество записей
     * @return int
     */
    abstract public function count(): int;

    /**
     * Получить массив данных следующей записи
     * @return array
     */
    abstract public function nextData();

    /**
     * Получить текущий элемент
     * @return T
     */
    abstract public function current(): mixed;

    public function __destruct() {
        $this->close();
    }

    /**
     * Получить массив с данными/сущностями
     * @return T[]
     */
    public function getData(): array {
        $result = iterator_to_array($this);
        return $result;
    }

    /**
     * Получить массив с данными/сущностями, разложенными по ключам объекта
     * @param array|string|bool $asPrimitive Сконвертировать строки данных в массивы. Если в пареметре указан массив или строка, то результирующие массив будут содержать только эти самые ключи, которые указаны в данном параметре.
     * @return T[]
     */
    public function getAssocByKeyData(array|string|bool $asPrimitive = false): array {
        $data = $this->getData();
        if ($this->modelClass !== null) {
            $primaryKey = $this->modelClass::getPrimaryKeyForModel();
        } elseif (count($data) > 0) {
            $primaryKey = array_key_first($data);
        } else {
            return [];
        }
        $result = [];
        $onceValue = null;
        if (is_string($asPrimitive)) {
            $onceValue = $asPrimitive;
            $asPrimitive = [$asPrimitive];
        }
        if (is_array($asPrimitive)) {
            $asPrimitive = array_flip($asPrimitive);
        }
        foreach ($data as $row) {
            $id = $this->modelClass !== null ? $row->$primaryKey : $row[$primaryKey];
            if (($this->modelClass !== null) && ($asPrimitive !== false)) {
                $result[$id] = $row->toArray();
            } else {
                $result[$id] = $row;
            }
            if (is_array($asPrimitive)) {
                $result[$id] = array_intersect_key($result[$id], $asPrimitive);
            }
            if ($onceValue !== null) {
                $result[$id] = $result[$id][$onceValue];
            }
        }
        return $result;
    }
    
    /**
     * Преобразовать данные из объекта чтения запроса в массив моделей или массив ассоциативных массивов
     * @param bool $primitive Выводить примитивы
     * @return T[]
     */
    public function toArray(bool $primitive = false): array {
        $result = $this->getData();
        $modelClass = Model::class;
        foreach ($result as &$value) {
            if (is_object($value) && is_subclass_of($value, $modelClass)) {
                /**
                 * @var Model $value
                 */

                $value = $value->toArray($primitive);
            }
        }
        return $result;
    }
}