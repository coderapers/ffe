<?php
namespace app\framework\db;

use app\framework\LazyObject;
use IteratorAggregate;

/**
 * Абстрактный класс набора записей таблицы
 * 
 * @template T of AbstractRecord|array
 * @implements IteratorAggregate<T>
 */
abstract class AbstractRecordset implements IteratorAggregate {

    /**
     * Объект соединения с базой данных
     * @var AbstractDB
     */
    public readonly AbstractDB $db;

    /**
     * Указатель на имя таблицы или имя класса модели
     * @var LazyObject<T>|string
     */
    public readonly LazyObject|string $table;

    /**
     * Конструктор набора записей
     * @param AbstractDB $db Объект соединения с базой данных
     * @param LazyObject|string $table Имя таблицы, или имя класса модели, запакованное в ленивый объект
     */
    public function __construct(AbstractDB $db, LazyObject|string $table) {
        $this->db = $db;
        $this->table = $table;
    }

    /**
     * Создать конструктор запроса
     * @return QueryBuilder
     */
    abstract public function buildQuery(): QueryBuilder;

    /**
     * Получить итератор
     * @return AbstractFetcher<T>
     */
    abstract public function getIterator(): AbstractFetcher;

}