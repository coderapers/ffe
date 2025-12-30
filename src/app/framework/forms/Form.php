<?php
namespace app\framework\forms;

use app\framework\forms\decorators\DecoratingView;
use app\framework\forms\fields\Button;
use app\framework\forms\fields\Checkbox;
use app\framework\forms\fields\Text;
use app\framework\system\common\{AccessControlStage, DecorateRendering, FormStateEnum, HtmlTagRendering, IterableRendering, RequestMethod};
use app\framework\system\exceptions\NotFoundException;
use app\framework\system\exceptions\SecurityException;
use app\framework\system\interfaces\{HasIteratorDecorating, Renderable, RenderableAfter, RenderableBefore, HasRenderingDecorator, Prepareable};
use app\framework\system\web\Request;
use ArrayIterator;
use IteratorAggregate;

class Form implements IteratorAggregate, Prepareable, Renderable, RenderableBefore, RenderableAfter, HasIteratorDecorating {
    use IterableRendering, HtmlTagRendering, DecorateRendering;

    public function __construct() {
        $this->tagName = 'form';
        $this->setHtmlAttribute('method', 'POST');
        $this->setDecoratorClass(DecoratingView::class, ['file' => '/fields/decorator']);
    }

    /**
     * Поля в форме
     * @var AbstractField[]
     */
    private array $__fields = [];

    /**
     * Ассоциативный массив для поиска полей формы по SPL Object ID
     * @var array
     */
    private array $fieldsSplIds = [];

    /**
     * Текущее состояние формы
     * @var FormStateEnum
     */
    private FormStateEnum $__formState = FormStateEnum::CREATE;

    /**
     * Текущий этап формы
     * @var 
     */
    private ?string $__formStage = null;

    /**
     * Результат обработки данных формы
     * @var mixed
     */
    private mixed $__result = null;

    /**
     * Признак того, что рельзультат обработки данных формы успешен. Если задано `null` - то форма не обрабатывалась
     * @var ?bool
     */
    private ?bool $__resultSuccessful = null;

    /**
     * Признак того, что данные формы из HTTP-запроса были обработаны
     * @var bool
     */
    private bool $__isRequestDataProcessed = false;

    /**
     * Получить результат обработки формы
     * @return mixed
     */
    public function getResult() {
        return $this->__result;
    }

    /**
     * Получить результат обработки формы при успешности, во всех остальных случаях возвращает `null`
     * @return mixed
     */
    public function getSuccessResult() {
        return $this->isResultSuccessful() ? $this->__result : null;
    }

    /**
     * Получить результат обработки формы при неудаче, во всех остальных случаях возвращает `null`
     * @return mixed
     */
    public function getFailedResult() {
        return !$this->isResultSuccessful() ? $this->__result : null;
    }

    /**
     * Признак того, что рельзультат обработки данных формы успешен. Если задано `null` - то форма не обрабатывалась
     * @return ?bool
     */
    public function isResultSuccessful(): ?bool {
        return $this->__resultSuccessful;
    }

    /**
     * Установить результат обработки формы
     * @param mixed $result Значение результата обработки
     * @param mixed $isSuccessful Признак успешности результата обработки. По умолчанию `true`.
     * @return static
     */
    public function setResult($result, ?bool $isSuccessful = true): static {
        $this->__result = $result;
        $this->__resultSuccessful = $isSuccessful;
        return $this;
    }

    /**
     * Установить значение состояния формы
     * @param FormStateEnum $formState Состояние формы
     * @param ?string $stage Этап обработки формы
     * @return static
     */
    public function setFormState(FormStateEnum $formState, ?string $stage = null): static {
        $this->__formState = $formState;
        $this->__formStage = $stage;
        return $this;
    }

    /**
     * Получить значение состояния формы
     * @return FormStateEnum
     */
    public function getFormState(): FormStateEnum {
        return $this->__formState;
    }

    /**
     * Получить название текущего этапа обработки формы
     * @return ?string
     */
    public function getFormStage(): ?string {
        return $this->__formStage;
    }

    /**
     * Получить значение состояния формы контроля доступа
     * @return ?string
     */
    public function getAccessControlFormStage(): string|bool {
        return $this->__formState == FormStateEnum::ACCESS_CONTROL ? ($this->__formStage ?? AccessControlStage::LOGIN->value) : false;
    }

    /**
     * Добавить дочерний элемент формы (Поле / Отображаемый элемент)
     * @param AbstractField|Renderable $field
     * @param mixed $name
     * @return static
     */
    public function appendChild(AbstractField|Renderable $field, $name = null): static {
        if ($name === null) {
            $intKeys = array_keys(array_only_int_keys($this->__fields));
            if (count($intKeys) > 0) {
                $name = max($intKeys) + 1;
            } else {
                $name = 0;
            }
        }
        if (isset($this->__fields[$name])) {
            $this->__fields[$name]->name = null;
        }
        if (is_subclass_of($field, AbstractField::class)) {
            $field->name = is_int($name) ? '' : "$name";
            $field->form = $this;
        }
        $this->__fields[$name] = $field;
        $this->fieldsSplIds[spl_object_id($field)] = $name;
        return $this;
    }

    /**
     * Переименовать дочерний элемент формы (Поле / Отображаемый элемент)
     * @param mixed $oldName Старое имя / индекс
     * @param mixed $newName Новое имя / индекс
     * @return static
     */
    public function renameChild($oldName, $newName): static {
        $splId = spl_object_id($this->__fields[$oldName]);
        array_rename_key($this->__fields, $oldName, $newName);
        $this->fieldsSplIds[$splId] = $newName;
        return $this;
    }

    /**
     * Удалить дочерний элемент формы (Поле / Отображаемый элемент)
     * @param mixed $nameOrObject Имя дочернего элемента / объект
     * @throws NotFoundException Выбрасывает исключение `NotFoundException`, если дочерний элемент не найден
     * @return AbstractField|Renderable Возвращает найденный и удаленный элемент
     */
    public function removeChild($nameOrObject): AbstractField|Renderable {
        $name = is_object($nameOrObject) ? $this->getChildName($nameOrObject) : $nameOrObject;
        if (!isset($this->__fields[$name])) {
            throw new NotFoundException("Can't remove child field: field '$name' not found");
        }
        $result = $this->__fields[$name];
        $splId = spl_object_id($result);
        unset($this->fieldsSplIds[$splId]);
        unset($this->__fields[$name]);
        $result->form = null;
        return $result;
    }

    /**
     * Получить имя / индекс объекта
     * @param AbstractField|Renderable $object Объект для поиска
     * @throws \UnexpectedValueException Выбрасывает исключение `\UnexpectedValueException`, если объект не найден
     * @return mixed
     */
    public function getChildName(AbstractField|Renderable $object): mixed {
        $splId = spl_object_id($object);
        if (isset($this->fieldsSplIds[$splId])) {
            return $this->fieldsSplIds[$splId];
        } else {
            throw new \UnexpectedValueException("Object not found in form child collection");
        }
    }

    /**
     * Генерирует поля CSRF-защиты
     * @return Text|Text[]
     */
    private static function generateFieldsOfCSRF(): array {
        static $cached;
        if (isset($cached)) {
            return $cached;
        }
        $cached = new Text();
        $cached->name = \APP->csrfToken();
        $cached->toggleHidden(true);
        return $cached = [$cached->name => $cached];
    }

    /**
     * Получить поля, которые будут отправлены в вывод формой
     * @return AbstractField[]
     */
    public function getDisplayingFields(): array {
        $csrfFields = \APP->isEnabledCSRF() ? self::generateFieldsOfCSRF() : [];
        return array_merge($csrfFields, $this->__fields);
    }

    /**
     * Получить данные из формы в виде ассоциативного массива
     * @return array
     */
    public function getData(): array {
        $result = [];
        foreach (array_keys($this->__fields) as $name) {
            $field = $this->$name;
            if (is_a($field, Checkbox::class)) {
                $value = $field->isChecked();
            } elseif (is_subclass_of($field, AbstractField::class)) {
                $value = $field->getValue();
            }
            $result[$name] = $value;
        }
        return $result;
    }

    /**
     * Получить поля, которые будут отправлены в вывод формой
     * @return HasRenderingDecorator<AbstractField|Renderable>[]
     */
    public function getDecoratedFields(): array {
        $csrfFields = \APP->isEnabledCSRF() ? self::generateFieldsOfCSRF() : [];
        $result = array_merge($csrfFields, $this->__fields);
        $decoratorClass = $this->getDecoratorClass();
        if ($decoratorClass !== null) {
            $decoratorArgs = $this->getDecoratorArguments();
            foreach ($result as &$field) {
                if (is_subclass_of($field, AbstractField::class)) {
                    $field = new $decoratorClass($field, $decoratorArgs);
                }
            }
        }
        return $result;
    }

    /**
     * Получить итератор дочерних элементов
     * @return ArrayIterator
     */
    public function getIterator(): \Traversable {
        return new ArrayIterator($this->getDisplayingFields());
    }

    /**
     * Получить итератор задекорированных дочерних элементов
     * @return ArrayIterator
     */
    public function getDecoratedIterator(): \Traversable {
        return new ArrayIterator($this->getDecoratedFields());
    }

    /**
     * Получить кнопку отправки, если она добавлена в дочерние элементы
     * @return ?Button
     */
    public function getSubmitButton(): ?Button {
        foreach ($this->__fields as $field) {
            if (is_a($field, Button::class) && $field->isSubmit()) {
                return $field;
            }
        }
        return null;
    }

    /**
     * Проверить, что данные HTTP-запроса были обработаны
     * @return bool
     */
    public function isRequestDataProcessed(): bool {
        return $this->__isRequestDataProcessed;
    }

    /**
     * Обработать данные HTTP-запроса или пользовательские данные
     * @param ?array $assocRequestData Пользовательские данные для обработки. Если передано `null`, то данные для обработки будут взяты из HTTP-запроса
     * @param bool $reprocess
     * @return Form
     */
    public function processRequestData(?array $assocRequestData = null, bool $reprocess = false): static {
        if ($this->__isRequestDataProcessed && !$reprocess) {
            return $this;
        }
        $this->__isRequestDataProcessed = true;
        if ($assocRequestData === null) {
            $assocRequestData = Request::getCurrent()->data();
        }
        $csrfToken = \APP->csrfToken();
        if (\APP->config->useCSRF) {
            if (!array_key_exists($csrfToken, $assocRequestData)) {
                throw (new SecurityException("CSRF Token not valid"))->setInformation($this);
            }
        }
        foreach ($assocRequestData as $key => $value) {
            if ($key != $csrfToken) {
                /**
                 * @var AbstractField
                 */
                $field = $this->$key;

                if (is_subclass_of($field, AbstractField::class)) {
                    $field->setValue($value)->processValue();
                }   
            }
        }
        $submitButton = $this->getSubmitButton();
        if ($submitButton !== null) {
            $submitButton->processValue();
        }
        return $this;
    }

    /**
     * Обработать данные из POST-запроса
     * @return bool
     */
    public function processPostData(): bool {
        $request = Request::getCurrent();
        if ($request->method == RequestMethod::POST) {
            $assocRequestData = $request->data();
            $this->processRequestData($assocRequestData);
            return true;
        }
        return false;
    }

    public function prepare(): void {
        if ($this->__isRequestDataProcessed) {
            return;
        }
        $this->processPostData();
    }

    /**
     * Магический метод доступа к полям формы
     * @param mixed $name
     * @throws NotFoundException
     * @return AbstractField|Renderable
     */
    public function __get($name) {
        if (!isset($this->__fields[$name])) {
            throw new NotFoundException("Can't get child field: field '$name' not found");
        }
        return $this->__fields[$name];
    }

    /**
     * Проверить, что форма имеет дочеркий элемент по имени
     * @param mixed $name
     * @return bool
     */
    public function hasField($name) {
        return isset($this->__fields[$name]);
    }
}