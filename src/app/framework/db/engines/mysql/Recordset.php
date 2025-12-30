<?php
namespace app\framework\db\engines\mysql;

use app\framework\db\AbstractDB;
use app\framework\db\AbstractFetcher;
use app\framework\db\AbstractRecordset;
use app\framework\db\Model;
use app\framework\db\QueryBuilder;
use app\framework\LazyObject;

/**
 * @inheritDoc
 * @template T of Model
 */
class Recordset extends AbstractRecordset {

    private QueryBuilder $__builder;

    public function __construct(AbstractDB $db, LazyObject|string $table) {
        parent::__construct($db, $table);
        $lazyClass = LazyObject::class;
        $baseClassForModel = Model::class;
        if (is_a($this->table, $lazyClass) && is_subclass_of($this->table->className, $baseClassForModel)) {
            /**
             * @var class-string<Model>
             */
            $table = $this->table->className;

            $modelClass = $table;
            $table = $table::getTableName();
        } else {
            $modelClass = null;
            $table = "$this->table";
        }
        $this->__builder = new QueryBuilder($table, modelClass: $modelClass, db: $db);
    }

    public function buildQuery(): QueryBuilder {
        return $this->__builder;
    }

    /**
     * @inheritDoc
     */
    public function getIterator(): Fetcher {
        return $this->__builder->executeSelect();
    }

}