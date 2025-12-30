<?php
namespace app\framework\system\view;

use app\framework\system\exceptions\ViewNotFoundException;
use app\framework\system\interfaces\Renderable;
use Serializable;

/**
 * Класс представления
 */
class View implements Renderable, Serializable {

    /**
     * Путь до представления
     * @var string
     */
    public readonly string $__viewPath;

    /**
     * Переменные, которые будут отображены внутрь представления
     * @var array
     */
    public readonly array $__variables;
    
    /**
     * Имя файла представления. Если задано как `null` - имя файла ещё не разрешалось из пути представления
     * @var 
     */
    private ?string $__viewFileName = null;

    /**
     * Ассоциативный массив в котором в именах содержатся имена видов, а в значении виды, которые будут вызваны из расширяемого представления функцией `content()`
     * @var View[]
     */
    private array $extendedViews = [];

    /**
     * Массив, который хранит пути включеных файлов стилей
     * @var array<string, mixed>
     */
    private static array $stylesheets = [];

    /**
     * Массив, который хранит пути включеных файлов скриптов
     * @var array<string, mixed>
     */
    private static array $scripts = [];

    /**
     * Текущий заголовок страницы, который выводится в теге `<title>`
     * @var string
     */
    private static string $pageTitle = '';

    /**
     * Конструктор объекта представления
     * @param string $viewPath Путь до представления
     * @param array $variables Ассоциативный массив переменных, которые будут отражены внутри представления
     */
    public function __construct(string $viewPath, array $variables = []) {
        $this->__viewPath = $viewPath;
        $this->__variables = $variables;
    }

    /**
     * Получить имя файла, которое предполагается при разрешении пути до представления
     * @return string
     */
    public function getUnresolvedViewCodeFilename(): string {
        if ($this->__viewFileName !== null) {
            return $this->__viewFileName;
        }
        $viewPath = str_replace('//', '/', trim($this->__viewPath));
        if ($viewPath[0] != '/') {
            $self = static::getViewStack('renderWithVariables')[1] ?? null;
            if ($self !== null) {
                $lastViewDir = dirname($self->getUnresolvedViewCodeFilename());
                $result = normalize_file_path("$lastViewDir/$viewPath.php");
            } else {
                $viewPath = "/$viewPath";
            }
        }
        if ($viewPath[0] == '/') {
            $result = str_replace('/', DIRECTORY_SEPARATOR, trim(\APP->getTemplatesRoot() . "$viewPath.php"));
        }
        $this->__viewFileName = $result;
        return $result;
    }

    /**
     * Разрешить путь до представления в имя файла PHP
     * @param bool $throwOnFileNotFound Выбрасывать ли исключение `ViewNotFoundException`, если представление не найдено
     * @throws ViewNotFoundException Выбрасывает исключение `ViewNotFoundException`, если представление не найдено и аргумент `$throwOnFileNotFound` передан как `true`.
     * @return bool|string Возвращает имя PHP файла представления, или `false`, если представление не найдено и аргумент `$throwOnFileNotFound` передан как `false`.
     */
    public function resolveViewCodeFilename(bool $throwOnFileNotFound = true): string|bool {
        $file = realpath($this->getUnresolvedViewCodeFilename());
        $file = is_file($file) ? $file : false;
        if ((!$file) && $throwOnFileNotFound) {
            $unresolvedPath = $this->getUnresolvedViewCodeFilename();
            throw (new ViewNotFoundException("View '$this->__viewPath' not found by path '$unresolvedPath'"))->setInformation($this); 
        }
        return $file;
    }

    /**
     * Получить объект внутреннего представления, если представление было расширено методом `extend()`.
     * @param string $viewPath Путь расширенного представления
     * @return ?View
     */
    public function getExtendedViewInternalContent(string $viewPath): ?View {
        return $this->extendedViews[$viewPath] ?? null;
    }

    /**
     * Установить объект внутреннего представления, если представление было расширено методом `extend()`.
     * @param string $viewPath Путь расширенного представления
     * @param ?View $content Объект внутреннего представления
     * @return bool Возращает признак того, что требуется повторно включить элементы внутреннего представления для отрисовки
     */
    public function setExtendedViewInternalContent(string $viewPath, ?View $content): bool {
        if ($content !== null) {
            $result = !isset($this->extendedViews[$viewPath]);
            $this->extendedViews[$viewPath] = $content;
            return $result;
        } elseif (isset($this->extendedViews[$viewPath])) {
            unset($this->extendedViews[$viewPath]);
            return false;
        }
    }

    /**
     * Получает объект представления из стека по имени метода
     * @param string $method
     */
    private static function getSelf(string $method): ?static {
        $self = debug_backtrace_lookup(['class' => static::class, 'type' => '->', 'function' => $method])['object'] ?? null;
        return $self;
    }

    /**
     * Получить стек представлений
     * @param string $method
     * @return static[]
     */
    private static function getViewStack(string $method): array {
        $result = [];
        $stack = debug_backtrace_lookup_array(['class' => static::class, 'type' => '->', 'function' => $method]);
        foreach ($stack as $item) {
            if (isset($item['object'])) {
                $result []= $item['object'];
            }
        }
        return $result;
    }

    /**
     * Отрисовать текущее представление, отразив переменные, переданные первым агрументом
     * @param array $
     */
    private function renderWithVariables() {
        extract(func_get_arg(0));
        return include $this->resolveViewCodeFilename();
    }

    /**
     * Отрисовать расширенное представление
     * @param View $view
     * @return void
     */
    private function renderExtendable(View $view): void {
        render($view);
    }

    public function render(): void {
        try {
            $this->renderWithVariables($this->__variables);
        } catch (ViewExtendThrowable $ex) {
            $this->renderExtendable($ex->view);
        }
    }

    /**
     * Расширить текущее представление - обернуть во внутрь расширенного представления.
     * @param string $viewPath Путь до представления
     * @param array $variables Ассоциативный массив переменных, которые будут отражены внутри представления
     * @return void
     */
    public static function extend(string $viewPath, array $variables = []): void {
        $self = static::getSelf('renderWithVariables');
        if ($self->setExtendedViewInternalContent($viewPath, $self)) {
            throw (new ViewExtendThrowable())->setView(view($viewPath, $variables));
        }
    }

    /**
     * Отрисовать представление, которое было вызывало расширение представления
     * @return void
     */
    public static function content(): void {
        $self = static::getSelf('renderExtendable');
        if ($self !== null) {
            render($self);
        } else {
            $self = static::getSelf('renderWithVariables');
            throw (new ViewInternalContentEmptyException(_tr("Internal content is not set. Calling from '<<0>>'", [$self->__viewPath])))->setInformation($self);
        }
    }

    /**
     * Подключить URL-адреса стилей
     * @param string[] $urls Массив URL стилей
     * @return void
     */
    public static function includeCSS(array $urls): void {
        foreach ($urls as $url) {
            static::$stylesheets["$url"] = true;
        }
    }

    /**
     * Подключить URL-адреса скриптов
     * @param string[] $urls Массив URL скриптов
     * @return void
     */
    public static function includeJS(array $urls): void {
        foreach ($urls as $url) {
            static::$scripts["$url"] = true;
        }
    }

    /**
     * Получить URL-ы всех подключенных CSS-стилей
     * @return string[]
     */
    public static function getIncludedStylesheetsURLs(): array {
        return array_keys(static::$stylesheets);
    }

    /**
     * Получить URL-ы всех подключенных скриптов JavaScript
     * @return string[]
     */
    public static function getIncludedScriptsURLs(): array {
        return array_keys(static::$scripts);
    }

    /**
     * Установить заголовок страницы, который должен выводиться в теге `<title>`
     * @param string $title
     * @return void
     */
    public static function setPageTitle(string $title): void {
        static::$pageTitle = $title;
    }

    /**
     * Получить заголовок страницы, который должен выводиться в теге `<title>`
     * @return string
     */
    public static function getPageTitle(): string {
        return static::$pageTitle;
    }

    /**
     * Получить заголовок сайта, который должен выводиться в теге `<title>`
     * @return string
     */
    public static function getSiteTitle(): string {
        return \APP->getSiteTitle();
    }

    /**
     * Метод-хелпер для перевода массива атрибутов в HTML-код
     * @param array $assocAttributes Ассоциативный массив HTML-атрибутов
     * @return string
     */
    public static function arrayToAttributesHTML(array $assocAttributes): string {
        $result = [];
        foreach ($assocAttributes as $name => $value) {
            if ("$value" != '') {
                $result []= htmlspecialchars($name) . '="' . htmlspecialchars($value) . '"';
            } else {
                $result []= htmlspecialchars($name);
            }
        }
        return join(' ', $result);
    }

    public function serialize(): ?string {
        return serialize($this->__serialize());
    }

    public function unserialize(string $data) {
        $data = unserialize($data);
        $this->__viewPath = $data->viewPath;
        $this->__variables = $data->variables;
    }

    /**
     * Вернуть данные для сериализации объекта
     * @return array{variables: array, viewPath: string}
     */
    public function __serialize() {
        return ['viewPath' => $this->__viewPath, 'variables' => $this->__variables];
    }

    /**
     * Установить данные для десериализации объекта
     * @param array $data
     * @return void
     */
    public function __unserialize(array $data) {
        $this->__viewPath = $data['viewPath'];
        $this->__variables = $data['variables'];
    }

}