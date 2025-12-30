<?php
namespace app\framework\db;

use app\framework\acl\annotations\PermissionDefinition;
use app\framework\db\parsers\doccomment\{ModelParser, ModelPropertyDefinition};
use app\framework\forms\{AbstractField, Form};
use app\framework\forms\fields\{Checkbox, Choice, Text};
use app\framework\LazyObject;
use app\framework\system\common\{AbstractFilter, AbstractFilterGroup, FormStateEnum};
use app\framework\system\exceptions\{ClassNotFoundException, NotAllowedException, NotFoundException};
use app\framework\system\interfaces\FilterPredicate;
use BackedEnum;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;

/**
 * Абстрактный класс модели
 * @mixin AbstractRecord
 */
abstract class Model {
    /**
     * Ассоциативный массив с именами таблиц назначенных классам моделей
     * @var array<class-string<Model>, string>
     */
    private static array $__definitions = [];

    /**
     * Ассоциативный массив с сопоставлениями перечислений назначенных классам моделей
     * @var array<class-string<Model>, mixed[]>
     */
    private static array $__enumCases = [];

    /**
     * Ассоциативный массив с описаниями значений перечислений назначенных классам моделей
     * @var array<class-string<Model>, string[]>
     */
    private static array $__enumDescriptions = [];

    private AbstractRecord $__record;

    protected function __construct(?array $initialData = null) {
        /**
         * @var AbstractDB
         */
        $db = \APP->db;

        static::createTable(true, $db);
        $table = static::getTableName();
        $recordClass = $db->getRecordClassName();
        $this->__record = new $recordClass($db, $table, $initialData);
    }

    /**
     * Получить количество записей в связанной с моделью таблице
     * @return int
     */
    public static function getRecordsCount(): int {
        /**
         * @var AbstractDB
         */
        $db = \APP->db;

        $table = $db->quoteIdentifier(static::getTableName());
        $result = $db->queryOnce("SELECT COUNT(*) FROM $table;");
        return $result;
    }

    /**
     * Получить объект текущего соединения с базой данных
     * @return AbstractDB
     */
    public function getConnection(): AbstractDB {
        return $this->__record->getConnection();
    }

    /**
     * Получить описание сущности модели
     * @return string
     */
    public static function getModelDescription(): string {
        $table = static::getTableName();
        return _tr("Entity of '<<0>>'", [$table]);
    }

    /**
     * Получить ассоциативный массив с контролируемыми методами доступа, в котором в ключе хранится имя метода, а в значении описание разрешения
     * @return string[]
     */
    public static function getPermitableMethods(): array {
        $class = static::class;
        $modelDescription = static::getModelDescription();
        $result = [
            "$class::find" => _tr("Search or open") . ' ' . $modelDescription,
            "$class::insert" => _tr("Create") . ' ' . $modelDescription,
            "$class::update" => _tr("Update") . ' ' . $modelDescription,
            "$class::delete" => _tr("Delete") . ' ' . $modelDescription,
        ];

        $userColumn = static::getLinkedUserColumnName();
        if ($userColumn !== null) {
            $result = array_merge($result, [
                "$class::updateOwn" => _tr("Update only own") . ' ' . $modelDescription,
                "$class::deleteOwn" => _tr("Delete only own") . ' ' . $modelDescription,
            ]);
        }

        /**
         * @var ReflectionMethod[]
         */
        $methods = (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC);

        foreach ($methods as $method) {
            $methodName = $method->getName();
            /**
             * @var ?ReflectionAttribute
             */
            $permissionDefinition = $method->getAttributes(PermissionDefinition::class)[0] ?? null;
            if ($permissionDefinition !== null) {
                $title = _tr($permissionDefinition->newInstance()->title);
                $result["$class::$methodName"] = $title;
            }
        }
        return $result;
    }

    /**
     * Получить функции преобразования данных в примитивы для загрузки из базы данных
     * @return callable[]
     */
    public static function getCastFromDatabaseFunctions(): array {
        return [];
    }

    /**
     * Получить функции преобразования данных в примитивы для записи в базу данных
     * @return callable[]
     */
    public static function getCastToDatabaseFunctions(): array {
        return [];
    }

    /**
     * Получить имя поля, если объекты модели имеют ссылку на модель пользователя
     * @return null
     */
    public static function getLinkedUserColumnName(): ?string {
        return null;
    }

    /**
     * Преобразовать данные полученные из базы данных
     * @param array $data По ссылке. Ассоциативный массив записи
     * @return void
     */
    public static function castDataFromDatabase(array &$data): void {
        /**
         * @var class-string<static>
         */
        $class = static::class;

        $properties = $class::parseDocComment()->properties;
        $converters = $class::getCastToDatabaseFunctions();
        foreach ($properties as $column => $property) {
            if (isset($data[$column])) {
                if (isset($converters[$column])) {
                    $primitive = $converters[$column]($data[$column]);
                    $data[$column] = $primitive;
                } else {
                    $type = str_replace('?', '', $property->type);
                    if (is_scalar_type($property->type)) {
                        settype($data[$column], $type);
                    } elseif (($sensetiveType = $property->getSensetiveType()) !== null) {
                        settype($data[$column], $sensetiveType);
                    } else {
                        $data[$column] = new $type($data[$column]);
                    }
                }
            }
        }
    }

    /**
     * Преобразовать данные для записи в базу данных
     * @param array $data По ссылке. Ассоциативный массив записи
     * @return void
     */
    public static function castDataToDatabase(array &$data): void {
        /**
         * @var class-string<static>
         */
        $class = static::class;

        $properties = $class::parseDocComment()->properties;
        $converters = $class::getCastToDatabaseFunctions();
        foreach ($properties as $column => $property) {
            if (isset($data[$column]) && isset($converters[$column])) {
                $primitive = $converters[$column]($data[$column]);
                $data[$column] = $primitive;
            }
        }
    }

    /**
     * Метод-событие, который вызывается при создании таблицы в базе данных
     * @return void
     */
    public static function onTableCreated(): void {}

    /**
     * Метод события, который вызывается при каждой итерации записи при извлечении
     * @param static $record
     * @return void
     */
    public static function onFetchIteration($record): void {}

    /**
     * Установить значения полей модели из ассоциативного массива
     * @param array $associative
     * @return Model
     */
    public function setFromArray(array $associative): static {
        $columns = array_flip($this->getCurrentColumnNames());
        foreach ($associative as $column => $value) {
            if (isset($columns[$column])) {
                $this->$column = $value;
            }
        }
        return $this;
    }

    /**
     * Получить текстовое представление значения по имени поля
     * @param string $column
     * @return string
     */
    public function getTextValue(string $column): string {
        $result = $this->$column;
        $cases = static::getEnumColumnValueCases($column);
        if (!isset($cases)) {
            return $result !== null ? "$result" : _tr("(None)");
        }
        $cases = array_flip($cases);
        $descriptions = static::getEnumsDescriptions();
        if (isset($descriptions[$column]) && isset($cases) && isset($cases[$result]) && isset($descriptions[$column][$cases[$result]])) {
            $result = $descriptions[$column][$cases[$result]];
        }
        return $result !== null ? "$result" : _tr("(None)");
    }

    /**
     * Получить данные модели в виде ассоциативного массива
     * @return string[]
     */
    public function getAssociativeData(): array {
        $properties = static::parseDocComment()->properties;
        $data = $this->toArray();
        $result = [];
        foreach ($data as $key => $value) {
            $result[$properties[$key]->comment] = $this->getTextValue($key);
        }
        return $result;
    }

    /**
     * Создать объект модели
     * @param ?array $fillByData Если передан массив, то установить значения полей модели из ассоциативного массива
     * @return static
     */
    public static function create(?array $fillByData = null): static {
        $result = new static();
        if ($fillByData !== null) {
            $result->setFromArray($fillByData);
        }
        return $result;
    }

    /**
     * Создать объект модели с инициализацией данными в качестве изначальных значений
     * @param array $initialData Ассоциативный массив изначальных значений
     * @return Model
     */
    public static function createWithInitialData(array $initialData): static {
        $result = new static($initialData);
        return $result;
    }

    /**
     * Проверить, разрешена ли запись в таблицу модели
     * @return bool
     */
    public function isStorePermitted(): bool {
        return true;
    }

    /**
     * Метод-событие который вызывается перед вставкой записи в таблицу модели
     * @param self|Model $record
     * @return void
     */
    public static function onBeforeInsert(AbstractRecord $record): void {}

    /**
     * Метод-событие который вызывается перед вставкой или заменой записи в таблицу модели
     * @param self|Model $record
     * @return void
     */
    public static function onBeforeInsertOrUpdate(AbstractRecord $record): void {}

    /**
     * Вставить объект в таблицу
     * @return int|string|bool|float Возвращает ID вставленной записи
     */
    public function insert(): int|string|bool|float {
        $result = $this->isStorePermitted() ? $this->__record->insert() : 0;
        return $result;
    }

    /**
     * Вставить или обновить объект в таблице
     * @return int|string|bool|float Возвращает ID вставленной записи
     */
    public function insertOrUpdate(): int|string|bool|float {
        $result = $this->isStorePermitted() ? $this->__record->insertOrUpdate() : 0;
        return $result;
    }

    /**
     * Обновить объект в таблице
     * @return static
     */
    public function update(): static {
        if ($this->isStorePermitted()) {
            $this->__record->update();
        }
        return $this;
    }

    /**
     * Обновить объект в таблице, если он закреплен за пользователем
     * @throws NotAllowedException Выбрасывает исключение `NotAllowedException`, если объект модели не пренадлежит пользователю
     * @return static
     */
    public function updateOwn(): static {
        $userColumn = static::getLinkedUserColumnName();
        if ($userColumn !== null) {
            if ($this->createdByUser != current_user_id()) {
                throw (new NotAllowedException(_tr("You can't update record that doesn't belong to you")))->setInformation($this);
            }
        }
        return $this->update();
    }

    /**
     * Сохранить объект в таблице
     * @return int|string|bool|float Возвращает ID вставленной или обновленной записи
     */
    public function save(): int|string|bool|float {
        return $this->isStorePermitted() ? $this->__record->save() : 0;
    }

    /**
     * Получить значение по имени поля
     * @param mixed $name
     */
    public function __get($name) {
        return $this->__record->__get($name);
    }

    /**
     * Установить значение в поле
     * @param mixed $name Имя поля
     * @param mixed $value Значение
     * @return void
     */
    public function __set($name, $value) {
        $this->__record->__set($name, $value);
    }

    /**
     * Проверить, установлено ли поле по имени
     * @param mixed $name
     * @return bool
     */
    public function __isset($name) {
        return $this->__record->__isset($name);
    }

    /**
     * Удалить значение по имени поля
     * @param mixed $name
     * @return void
     */
    public function __unset($name) {
        $this->__record->__unset($name);
    }

    /**
     * Вызов магических методов. Допустимы виртуальные методы с названиями:
     *   - `bound<ИмяПоля>()` - для получения объекта, связанного с текущим объектом по имени поля.
     *   - `find<ИмяПоля>([])` - для получения объекта, связанного с текущим объектом по имени поля и критериям.
     * @param mixed $method
     * @param mixed $args
     */
    public function __call($method, $args) {
        $methods = static::getDefinition()->relationMethods;
        if (isset($methods[$method])) {
            $modelsNamespace = \APP->getModelsNamespace();
            $f = function($lookupType) use ($modelsNamespace) {
                $class = $lookupType;
                return $class[0] == '\\' ? $class : (class_exists("$modelsNamespace\\$class") ? "$modelsNamespace\\$class" : (class_exists($class) ? $class : null));
            };
            $property = $methods[$method]->usingProperty;

            /**
             * @var class-string<Model>
             */
            $class = $f(str_replace('?', '', $methods[$method]->returningType)) ?? $f(substr($property, 0, 1) . substr($property, 1));
            
            if ($class === null) {
                throw (new ClassNotFoundException(_tr("Returning class not defined for virtual method '<<0>>'", [$method])))->setInformation($this);
            } elseif (class_exists($class)) {
                if ($methods[$method]->returningArray) {
                    $condition = $args[0] ?? [];
                    return $class::find($condition);
                } else {
                    $primaryKey = $class::getPrimaryKeyForModel();
                    try {
                        $condition = [$primaryKey => $this->$property];
                        return $class::findOne($condition);
                    } catch (\Throwable $ex) {
                        throw $ex;
                    }
                }
            } else {
                throw (new ClassNotFoundException(_tr("Returning class '<<0>>' not found for model virtual method '<<1>>' mapping", [$class, $method])))->setInformation($this);
            }
        } else {
            $result = [$this->__record, $method](...$args);
            if ($result === $this->__record) {
                return $this;
            }
            return $result;
        }
    }

    /**
     * Получить имя текущей таблицы
     * @return string
     */
    public function getCurrentTableName(): string {
        return static::getTableName();
    }

    /**
     * Разобрать PHPDoc комментарии модели, для воссоздания таблицы в базе данных, по требованию.
     * @param bool $reload Признак что данные требуется перезагрузить
     * @return ModelParser
     */
    public static function parseDocComment(bool $reload = false): ModelParser {
        return ModelParser::parse(new ReflectionClass(static::class), $reload);
    }

    /**
     * Получить определение таблицы модели. Если таблица не обнаружена в базе данных - она будет воссоздана.
     * @return ModelParser
     */
    public static function getDefinition(): ModelParser {
        $definition = static::parseDocComment();
        static::createTable();
        return $definition;
    }

    /**
     * Получить имя текущей таблицы
     * @return string
     */
    public static function getTableName(): string {
        if (isset(self::$__definitions[static::class])) {
            return self::$__definitions[static::class];
        }
        $definition = static::getDefinition();
        $result = self::$__definitions[static::class] = $definition->name != '' ? $definition->name : mb_strtolower(class_name(static::class));
        return $result;
    }

    /**
     * Получить имя первичного ключа для текущей таблицы
     * @return string
     */
    public static function getPrimaryKeyForModel(): string {
        $definition = static::parseDocComment();
        return $definition->primaryKey;
    }

    /**
     * Удалить данные по ID записи
     * @param int|string|bool|float $id
     * @return void
     */
    public static function deleteById(int|string|bool|float $id): void {
        $primaryKey = static::getPrimaryKeyForModel();
        $db = \APP->db;
        static::createTable(true, $db);
        $table = static::getTableName();
        $db->createRecordset($table)->buildQuery()->executeDelete([$primaryKey => $id]);
    }

    /**
     * Удалить текущую запись
     * @return static
     */
    public function delete(): static {
        $this->reloadAllColumnNames()->reload();
        static::deleteById($this->getId());
        return $this;
    }

    /**
     * Удалить текущую запись, если она связанна с текущим пользователем
     * @throws NotAllowedException Выбрасывает исключение `NotAllowedException`, если объект модели не пренадлежит пользователю
     * @return static
     */
    public function deleteOwn(): static {
        $userColumn = static::getLinkedUserColumnName();
        if ($userColumn !== null) {
            if ($this->createdByUser != current_user_id()) {
                throw (new NotAllowedException(_tr("You can't update record that doesn't belong to you")))->setInformation($this);
            }
        }
        return $this->delete();
    }

    /**
     * Создать построитель запросов
     * @return QueryBuilder<static>
     */
    public static function buildQuery(): QueryBuilder {
        $db = \APP->db;
        static::createTable(true, $db);
        $recordset = $db->createRecordset(new LazyObject(static::class));
        $query = $recordset->buildQuery();
        return $query;
    }

    /**
     * Получить результат запроса поиска сущностей модели по критериям
     * @param array $condition Критерии поиска
     * @param array $assocSorting Поля для сортировки
     * @param ?AbstractDB $db
     * @return AbstractFetcher<static>
     */
    public static function find(array $condition = [], ?array $assocSorting = null, ?AbstractDB $db = null): AbstractFetcher {
        $query = static::buildQuery()->where($condition);
        if ($assocSorting !== null) {
            $query->orderBy($assocSorting);
        }
        $fetcher = $query->executeSelect();
        return $fetcher;
    }

    /**
     * Получить одну сущность модели по критериям
     * @param array $condition Критерии поиска
     * @param array $assocSorting Поля для сортировки
     * @param ?AbstractDB $db
     * @return ?static
     */
    public static function findOne(array $condition, ?array $assocSorting = null, ?AbstractDB $db = null): ?static {
        $query = static::find($condition, $assocSorting, $db);
        foreach ($query as $record) {
            return $record;
        }
        return null;
    }

    /**
     * Получить объект модели по ID
     * @param int|string|bool|float $id
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @return ?static
     */
    public static function byId(int|string|bool|float $id, ?AbstractDB $db = null): ?static {
        return static::findOne([static::getPrimaryKeyForModel() => $id], null, $db);
    }

    /**
     * Получить объект модели по ID. Если запись не найдена, выбрасывается исключение `NotFoundException`.
     * @param int|string|bool|float $id
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @throws NotFoundException Если запись не найдена, выбрасывается исключение `NotFoundException`.
     * @return static
     */
    public static function byIdOrFail(int|string|bool|float $id, ?AbstractDB $db = null): static {
        $record = static::findOne([static::getPrimaryKeyForModel() => $id], null, $db);
        if ($record === null) {
            $model = static::getModelDescription();
            throw (new NotFoundException(_tr("'<<0>>' model doesn't contain record with ID '<<1>>'", [$model, $id])))->setInformation($id);
        }
        return $record;
    }

    /**
     * Воссоздать таблицу модели в базе данных
     * @param bool $ifNotExists Воссоздавать таблицу только если она не найдена в базе данных.
     * @param ?AbstractDB $db Объект соединения с базой данных. Если не задан - используется текущее соединение с базой данных.
     * @return bool Возвращает признак, создалась ли таблица или процесс создания был проигнорирован.
     */
    public static function createTable(bool $ifNotExists = true, ?AbstractDB $db = null): bool {
        /**
         * @var AbstractDB
         */
        $db ??= \APP->db;

        $class = static::class;
        $isCreated = $db->createTableFromModel($class, $ifNotExists);
        if ($isCreated) {
            static::onTableCreated();
        }
        return $isCreated;
    }

    /**
     * Удалить данные по условию
     * @param array|FilterPredicate[]|AbstractFilter[]|AbstractFilterGroup[] $condition
     * @param ?AbstractDB $db
     * @return void
     */
    public static function deleteByCondition(array $condition, ?AbstractDB $db = null): int {
        /**
         * @var AbstractDB
         */
        $db ??= \APP->db;

        $table = static::getTableName();
        $countOfDeleted =  $db->createRecordset($table)->buildQuery()->executeDelete($condition);
        return $countOfDeleted;
    }

    /**
     * Получить переопределенное значение модели по имени поля.
     * @param string $column Имя поля
     * @param mixed $value Изначальное значение
     * @param FormStateEnum $formState Состояние действия формы
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     */
    public function overrideValue(string $column, $value, FormStateEnum $formState = FormStateEnum::CREATE, ?string $stage = null) {
        return $value;
    }

    /**
     * Получить массив всех свойств модели
     * @return ModelPropertyDefinition[]
     */
    public static function getModelProperties(): array {
        return static::parseDocComment()->properties;
    }

    /**
     * Получить массив имен всех свойств модели
     * @return string[]
     */
    public static function getModelPropertiesNames(): array {
        return array_keys(static::parseDocComment()->properties);
    }

    /**
     * Получить форму для модели
     * @param FormStateEnum $formState Состояние действия формы
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return Form
     */
    public function getForm(FormStateEnum $formState = FormStateEnum::CREATE, ?string $stage = null): Form {
        $allProperties = static::parseDocComment()->properties;
        $result = new Form();
        $customization = $this->getFormCustomization($formState, $stage);
        $captions = $this->getFieldsCaptions();
        $columns = $this->getFormColumnsForStateEnum($formState, $stage);
        $enumCases = $this->getEnumModelValuesCases();
        $enumDescriptions = $this->getEnumsDescriptions();

        /**
         * @var ModelPropertyDefinition[]
         */
        $properties = [];

        if ($columns !== null) {
            foreach ($columns as $column) {
                $properties[$column] = $allProperties[$column];
            }
        } else {
            $properties = $allProperties;
        }

        $injection = static::getFormFieldsBefore($formState, $stage);
        foreach ($injection as $column => $field) {
            $result->appendChild($field, $column);
        }

        foreach ($properties as $column => $definition) {
            if (isset($customization[$column])) {
                $field = $customization[$column];
            } elseif (isset($enumCases[$column])) {
                $fieldClass = Choice::class;
                $choices = [];
                foreach ($enumCases[$column] as $constName => $constValue) {
                    $choices[$constValue] = $enumDescriptions[$column][$constName] ?? $constName;
                }
                $field = (new Choice())->setOptions($choices);
            } else {
                $fieldClass = AbstractField::getFieldClassesForNativeType($definition->type);
                $field = new $fieldClass();
            }
            
            /**
             * @var AbstractField $field
             */
            
            if ($captions !== null) {
                $caption = $captions[$column] ?? $column;
                if ($caption == '') {
                    $caption = $column;
                }
                $field->caption = $caption;
            }
            if (isset($this->{$column})) {
                $overridedValue = $this->overrideValue($column, $this->{$column}, $formState, $stage);
                if (is_a($field, Checkbox::class)) {
                    $field->setChecked((bool) $overridedValue);
                } else {
                    $field->setValue($overridedValue);
                }
            }
            $result->appendChild($field, $column);
        }

        $injection = static::getFormFieldsAfter($formState, $stage);
        foreach ($injection as $column => $field) {
            $result->appendChild($field, $column);
        }
        return $result->setFormState($formState, $stage);
    }

    /**
     * Получить массив имен колонок, которые должны использоваться при создании сущности
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return string[]|null Возвращает массив со списком имен колонок, или `null` - если нужно отобразить все колонки модели.
     */
    public static function getFormColumnsForCreate(?string $stage = null): ?array {
        return null;
    }

    /**
     * Получить массив имен колонок, которые должны использоваться при редактировании сущности
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return string[]|null Возвращает массив со списком имен колонок, или `null` - если нужно отобразить все колонки модели.
     */
    public static function getFormColumnsForEdit(?string $stage = null): ?array {
        return null;
    }

    /**
     * Получить массив имен колонок, которые должны использоваться при перемещении сущности
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return string[]|null Возвращает массив со списком имен колонок, или `null` - если нужно отобразить все колонки модели.
     */
    public static function getFormColumnsForMove(?string $stage = null): ?array {
        return null;
    }

    /**
     * Получить массив имен колонок, которые должны использоваться при клонировании сущности
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return string[]|null Возвращает массив со списком имен колонок, или `null` - если нужно отобразить все колонки модели.
     */
    public static function getFormColumnsForClone(?string $stage = null): ?array {
        return null;
    }

    /**
     * Получить массив имен колонок, которые должны использоваться при фильтрации сущности
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return string[]|null Возвращает массив со списком имен колонок, или `null` - если нужно отобразить все колонки модели.
     */
    public static function getFormColumnsForFilter(?string $stage = null): ?array {
        return null;
    }

    /**
     * Получить массив имен колонок, которые должны использоваться при использовании сущности в качестве модели контроля доступа (ACL)
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return string[]|null Возвращает массив со списком имен колонок, или `null` - если нужно отобразить все колонки модели.
     */
    public static function getFormColumnsForAccessControl(?string $stage = null): ?array {
        return null;
    }

    /**
     * Получить массив имен колонок, которые должны использоваться при удалении сущности
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return string[]|null Возвращает массив со списком имен колонок, или `null` - если нужно отобразить все колонки модели.
     */
    public static function getFormColumnsForAccessDelete(?string $stage = null): ?array {
        return null;
    }

    /**
     * Получить массив имен колонок, которые должны использоваться при определенном действии над сущностью
     * @param FormStateEnum $formState Состояние действия формы
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     */
    public static function getFormColumnsForStateEnum(FormStateEnum $formState, ?string $stage = null): ?array {
        $method = ucfirst(str_camel_case(strtolower($formState->name)));
        $method = "getFormColumnsFor$method";
        $result = static::$method($stage);
        if ($result === null) {
            $result = static::getModelPropertiesNames();
        }
        if ($formState == FormStateEnum::CREATE) {
            $primaryKeyColumn = static::getPrimaryKeyForModel();
            if (in_array($primaryKeyColumn, $result)) {
                $result = array_remove_value($result, $primaryKeyColumn);
            }
        }
        return $result;
    }

    /**
     * Получить поля для вывода до основных полей моделей
     * @param FormStateEnum $formState Состояние действия формы
     * @param ?string $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return AbstractField[]
     */
    public static function getFormFieldsBefore(FormStateEnum $formState, ?string $stage = null): array {
        return [];
    }

    /**
     * Получить поля для вывода после основных полей моделей
     * @param FormStateEnum $formState Состояние действия формы
     * @param mixed $stage Имя этапа действия, если процесс взаимодействия разделяется на несколько этапов.
     * @return AbstractField[]
     */
    public static function getFormFieldsAfter(FormStateEnum $formState, ?string $stage = null): array {
        return [];
    }

    /**
     * Получить перечисления для колонок
     * @return mixed[][]
     */
    public static function getEnumsForColumns(): array {
        if (isset(self::$__enumCases[static::class])) {
            return self::$__enumCases[static::class];
        }
        $result = [];
        $consts = (new ReflectionClass(static::class))->getConstants();
        $properties = static::parseDocComment()->properties;
        foreach (array_keys($properties) as $propertyName) {
            $constantCase = str_to_constant_case($propertyName);
            $detectedConstants = array_keys_starts_with($consts, $constantCase . '_');
            foreach ($detectedConstants as $constName => $value) {
                $result[$propertyName][$constName] = $value;
            }
        }
        self::$__enumCases[static::class] = $result;
        return $result;
    }

    /**
     * Получить описания перечислений для колонок
     * @return ?string[][]
     */
    public static function getEnumsDescriptions(bool $valuesInKey = false): array {
        if (isset(self::$__enumDescriptions[static::class])) {
            return self::$__enumDescriptions[static::class];
        }
        $result = [];
        $consts = (new ReflectionClass(static::class))->getConstants();
        $properties = static::parseDocComment()->properties;
        foreach (array_keys($properties) as $propertyName) {
            $constantCase = str_to_constant_case($propertyName);
            $detectedConstants = array_keys_starts_with($consts, $constantCase . '_');
            foreach ($detectedConstants as $constName => $value) {
                $refl = new ReflectionClassConstant(static::class, $constName);
                $docComment = $refl->getDocComment();
                if (is_string($docComment)) {
                    $result[$propertyName][$valuesInKey ? $value : $constName] = explode(PHP_EOL, str_strip_doccomment($docComment), 2)[0] ?? null;
                }
            }
        }
        self::$__enumDescriptions[static::class] = $result;
        return $result;
    }

    /**
     * Получить ассоциативный массив для описания перечисления колонки, если оно есть.
     * @param string $column
     * @return string[]|null
     */
    public static function getEnumDescriptionForColumn(string $column): ?array {
        $descriptions = static::getEnumsDescriptions();
        $result = $descriptions[$column] ?? null;
        return $result;
    }

    private static function getEnumCases(array|string|null $enum): ?array {
        if ($enum === null) {
            return null;
        } elseif (is_subclass_of($enum, BackedEnum::class)) {
            return $enum::cases();
        }
        return $enum;
    }

    /**
     * Получить значения из перечисления поля по имени колонки
     * @param string $columnName
     * @return ?array
     */
    public static function getEnumColumnValueCases(string $columnName): ?array {
        $enum = static::getEnumsForColumns()[trim($columnName)] ?? null;
        return self::getEnumCases($enum);
    }

    /**
     * Получить ассоциативный массив с колонками и значениями перечислений для тех колонок, в которых есть
     * @return array<array|null>
     */
    public static function getEnumModelValuesCases(): array {
        $enums = static::getEnumsForColumns();
        $result = [];
        foreach ($enums as $column => $enum) {
            $result[$column] = self::getEnumCases($enum);
        }
        return $result;
    }

    /**
     * Получить кастомизацию полей для состояния редактирования формы и этапа ввода данных
     * @param FormStateEnum $formState Состояние редактирования формы
     * @param ?string $stage Название этапа ввода данных
     * @return array<?AbstractField> Метод должен возвращать ассоциативный массив в котором в ключе стоит имя поля таблицы, а в значении экземпляр класса `AbstractField`, или `null` - если поле нужно скрыть.
     */
    public function getFormCustomization(FormStateEnum $formState, ?string $stage = null): array {
        $primaryKeyName = $this->getPrimaryKeyForModel();
        if ($formState == FormStateEnum::EDIT) {
            $idField = new Text();
            $idField->toggleReadonly(true);
            return [$primaryKeyName => $idField];
        }
        return [];
    }

    /**
     * Получить описание полей.
     * @return ?array Возвращает ассоциативный массив с описанием полей, или `null` - если описание нужно скрыть.
     */
    public function getFieldsCaptions(): ?array {
        return static::getFieldsCaptionsFromDefinition();
    }

    public static function getFieldsCaptionsFromDefinition(): array {
        $result = [];
        $definition = static::getDefinition();
        foreach ($definition->properties as $columnName => $info) {
            $result[$columnName] = $info->comment;
        }
        return $result;
    }

    /**
     * Получить имя класса модели
     * @return class-string<static>
     */
    public function getClass(): string {
        return static::class;
    }

    /**
     * Получить список колонок с чувствительными данными (пароли, итд.)
     * @return string[]
     */
    public static function getSensetiveColumns(): array {
        $properties = static::getDefinition()->properties;
        $result = [];
        foreach ($properties as $column => $property) {
            if ($property->isSensetiveValue()) {
                $result[] = $column;
            }
        }
        return $result;
    }

    /**
     * Создать объект модели из необработанных данных формы
     * @param array $dirtyFormData
     * @return Model
     */
    public static function sanitize(array $dirtyFormData): static {
        $record = static::create($dirtyFormData);
        return $record;
    }

    /**
     * Очистить необработанные данные формы, основываясь на объекте модели
     * @param array $dirtyFormData
     * @return array
     */
    public static function sanitizeData(array $dirtyFormData): array {
        return static::sanitize($dirtyFormData)->toArray(true);
    }

    /**
     * Подготовить массив моделей для отправки в JSON
     * @param Model[] $modelsData
     * @return mixed[]
     */
    public static function prepareModelsArrayToJSON(array $modelsData): array {
        foreach ($modelsData as &$modelData) {
            static::castDataToDatabase($modelData);
        }
        return $modelsData;
    }

    /**
     * Метод контроллера, который позволяет искать данные в таблице модели и возвращать результат в виде JSON
     * @param array $data Данные запроса
     * @return array Возвращает массив с найденными записями, подготовленными для отправки по JSON.
     */
    public static function findAndJSON(?array $data = null): array {
        $class = static::class;
        require_permission("$class::find");
        $data ??= \APP->request->data();
        $data = static::sanitizeData($data);
        $result = static::find($data)->toArray();
        $result = static::prepareModelsArrayToJSON($result);
        return $result;
    }

    /**
     * Метод контроллера, который позволяет добавлять данные в таблицу модели и возвращать результат в виде JSON
     * @param array $data Данные запроса
     * @return array Возвращает массив с данными записи, подготовленными для отправки по JSON.
     */
    public static function insertAndJSON(?array $data = null): array {
        $class = static::class;
        require_permission("$class::insert");
        $data ??= \APP->request->data();
        $record = static::sanitize($data);
        $record->insert();
        $record->reload();
        $result = $record->toArray();
        $class::castDataToDatabase($result);
        return $result;
    }

    /**
     * Метод контроллера, который позволяет обновлять данные в таблице модели и возвращать результат в виде JSON
     * @param array $data Данные запроса
     * @return array Возвращает массив с данными записи, подготовленными для отправки по JSON.
     */
    public static function updateAndJSON(?array $data = null): array {
        $class = static::class;
        require_permission("$class::update");
        $data ??= \APP->request->data();
        $record = static::sanitize($data);
        $record->update();
        $result = $record->toArray();
        $result = $class::castDataToDatabase($result);
        return $result;
    }

    /**
     * Метод контроллера, который позволяет удалять данные в таблице модели и возвращать результат в виде JSON
     * @param array $data Данные запроса
     * @return array Возвращает массив с данными записи, подготовленными для отправки по JSON.
     */
    public static function deleteAndJSON(array $data): array {
        $class = static::class;
        require_permission("$class::update");
        $record = static::sanitize($data);
        $record->delete();
        $result = $record->toArray();
        $result = $class::castDataToDatabase($result);
        return $result;
    }
}