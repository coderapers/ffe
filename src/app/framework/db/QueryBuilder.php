<?php
namespace app\framework\db;

use app\framework\system\common\AbstractFilter;
use app\framework\system\common\AbstractFilterGroup;
use app\framework\system\interfaces\FilterPredicate;

/**
 * Класс построителя запросов
 * 
 * @template T
 */
class QueryBuilder {

    /**
     * Имя таблицы
     * @var string
     */
    public string $table;

    /**
     * Объект соединения с базой данных
     * @var AbstractDB
     */
    public readonly AbstractDB $db;

    /**
     * Используемое имя класса модели, если требуется извлекать результаты в виде объектов модели
     * @var ?class-string<Model>
     */
    public readonly ?string $modelClass;
    public int $offset;
    public int $limit;
    public array $columns = [];
    public array $args = [];
    public array $condition = [];
    public array $sorting = [];

    /**
     * Массив JOIN
     * @var Join[]
     */
    public array $joins = [];

    /**
     * Конструктор запроса
     * @param string $table Имя таблицы
     * @param array $condition Критерии поиска
     * @param int $offset Установка смещения выборки для `SELECT`
     * @param int $limit Установка лимита выборки для `SELECT`
     * @param ?class-string<Model> $modelClass Имя класса модели, если нужно получать не ассоциативный массив из итератора, а объекты модели.
     * @param ?AbstractDB $db Объект подключения к базе данных
     */
    public function __construct(string $table, array $condition = [], int $offset = 0, int $limit = PHP_INT_MAX, ?string $modelClass = null, ?AbstractDB $db = null) {
        $this->db = $db ?? \APP->db;
        $this->table = $table;
        $this->condition = $condition;
        $this->offset = $offset;
        $this->limit = $limit;
        $this->modelClass = $modelClass;
    }

    /**
     * Задать условия отбора `WHERE ...`
     * @param array $condition
     * @return static
     */
    public function where(array $condition): static {
        $this->condition = $condition;
        return $this;
    }

    /**
     * Очистить условия отбора `WHERE ...`
     * @return static
     */
    public function clearWhere(): static {
        $this->condition = [];
        return $this;
    }

    /**
     * Задать колонки для отбора
     * @param array $columns Массив имен колонок. Если нужно обозначить псевдоним колонки (`column AS alias`), то данные можно передать в паре ключ-значение
     * @return static
     */
    public function columns(array $columns): static {
        $this->columns = $columns;
        return $this;
    }

    /**
     * Очистить колонки для отбора
     * @return static
     */
    public function clearColumns(): static {
        $this->columns = [];
        return $this;
    }

    /**
     * Добавить объединение к запросу
     * @param Join|array $joins Объект объединения или массив объектов объединения
     * @return static
     */
    public function join(Join|array $joins): static {
        if (is_a($joins, Join::class)) {
            $this->joins []= $joins;
        } else {
            foreach ($joins as $join) {
                if (is_a($join, Join::class)) {
                    $this->joins []= $join;
                }
            }
        }
        return $this;
    }

    /**
     * Установить критерии сортировки
     * @param array $assocSorting Ассоциативный массив критериев сортировки `ORDER BY` в формате `['поле' => 'ASC' | 'DESC', ...]`
     * @return static
     */
    public function orderBy(array $assocSorting): static {
        foreach ($assocSorting as $column => $value) {
            if (is_int($column)) {
                $this->sorting["$value"] = 'ASC';
            } else {
                $this->sorting[$column] = strtoupper(trim($value));
            }
        }
        return $this;
    }

    /**
     * Очистить критерии сортировки
     * @return static
     */
    public function clearSorting(): static {
        $this->sorting = [];
        return $this;
    }

    /**
     * Метод-хелпер для создания подзапроса
     * @param string $table Имя таблицы
     * @param mixed $condition Критерии отбора
     * @param int $offset Смещение для отбора результатов
     * @param int $limit Лимит количества отбора результатов. Если передано `PHP_INT_MAX` - лимита нету.
     * @return static<T>
     */
    public function subQuery(string $table, ?array $condition = null, int $offset = 0, int $limit = PHP_INT_MAX): static {
        return new static($table, $condition, $offset, $limit, null, $this->db);
    }

    /**
     * Установить аргументы подстановки
     * @param ?array $args Если передано `null` - аргументы подстановки будут очищены. Если передан массив, то они будут добавлены.
     * @return static
     */
    public function setArgs(?array $args): static {
        if ($args === null) {
            $this->args = [];
        } else {
            $this->args = $args;
        }
        return $this;
    }

    /**
     * Установить лимит количества отбора результатов. Если передано `PHP_INT_MAX` - лимита нету.
     * @param int $limit
     * @return static
     */
    public function setLimit(int $limit): static {
        $this->limit = $limit;
        return $this;
    }

    /**
     * Очистить лимит количества отбора результатов.
     * @return static
     */
    public function clearLimit(): static {
        $this->limit = PHP_INT_MAX;
        return $this;
    }

    /**
     * Установить смещение для отбора результатов
     * @param int $offset
     * @return static
     */
    public function setOffset(int $offset): static {
        $this->offset = $offset;
        return $this;
    }

    /**
     * Выполнить SQL-запрос `SELECT`
     * @return AbstractFetcher<T>
     */
    public function executeSelect(): AbstractFetcher {
        $sql = $this->db->buildSelectSQL($this);
        $fetcher = $this->db->query($sql, $this->args, $this->modelClass);
        return $fetcher;
    }

    private function buildQuery(string $sqlOperator, ?array $condition = null, int $offset = 0, int $limit = PHP_INT_MAX): string {
        $table = $this->db->quoteIdentifier(mb_strtolower(trim($this->table)));
        $where = $this->db->buildWhereSQL($condition);
        if ($where != '') {
            $where = " WHERE $where";
        }
        $sql = "$sqlOperator FROM $table$where";
        return $sql;
    }

    /**
     * Удалить данные по критериям (DELETE)
     * @param array|FilterPredicate[]|AbstractFilter[]|AbstractFilterGroup[] $condition
     * @return int Возвращает сколько строк было удалено
     */
    public function executeDelete(?array $condition = null, int $offset = 0, int $limit = PHP_INT_MAX): int {
        $sql = $this->buildQuery("DELETE", $condition, $offset, $limit);
        $fetcher = $this->db->query($sql, []);
        return $fetcher->affectedRows();
    }
}