<?php
namespace app\framework\db;

/**
 * Класс-помощник построителя запросов для описания объединений
 */
class Join {

    /**
     * Тип объединения
     * @var JoinType
     */
    public JoinType $type;

    /**
     * Имя таблицы или экземпляр подзапроса
     * @var QueryBuilder|string
     */
    public QueryBuilder|string $table;

    /**
     * Имя псевдонима таблицы для объединения
     * @var string
     */
    public string $tableAlias;

    /**
     * Условие объединения
     * @var array
     */
    public array $condition;

    /**
     * Конструктор объекта объединения
     * @param JoinType $type Тип объединения
     * @param QueryBuilder|string $table Имя таблицы или экземпляр подзапроса
     * @param array $condition Условие объединения
     * @param string $tableAlias Имя псевдонима таблицы для объединения
     */
    public function __construct(JoinType $type, QueryBuilder|string $table, array $condition, string $tableAlias = '') {
        $this->type = $type;
        $this->table = $table;
        $this->tableAlias = $tableAlias;
        $this->condition = $condition;
    }
}