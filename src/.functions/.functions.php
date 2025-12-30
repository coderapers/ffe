<?php
use app\framework\acl\UserModel;
use app\framework\db\AbstractDB;
use app\framework\acl\UserController;
use app\framework\db\Model;
use app\framework\system\common\{ValueFilter, FilterGroup, AbstractFilter, AbstractFilterGroup, Log, RawString, Translator};
use app\framework\system\exceptions\{DuplicateException, HttpException, NotFoundException, TypeCastException, UndefinedArgumentException};
use app\framework\system\interfaces\{CanHide, FilterPredicate, Prepareable, Renderable, RenderableAfter, RenderableBefore, RenderOnlyOrigin, ReflectionProcessable};
use app\framework\system\web\{Controller, FileRenderer, Request, Response, ResponseMessage};
use app\models\User;

/**
 * Глобальный массив событий
 * @global callable[][] $_EVENTS
 */
global $_EVENTS;
$_EVENTS = [];

/**
 * Класс-пустышка
 */
class None {}

/**
 * Ничего
 */
define("NONE", new None());

/**
 * Сигнал для остановки обработки события
 */
define("EVENT_STOP", new None());

/**
 * Вывод в консоль разработчика IDE, если активно расширение xdebug
 * @param mixed $message Сообщение для вывода
 * @return void
 */
function server_debug_console($message) {
    if (function_exists('xdebug_notify')) {
        'xdebug_notify'("$message");
    }
}

/**
 * Перевести фразу на текущий язык
 * @param mixed $text Фраза для перевода. Допускаются подстановки в формате `<<0>>`, `<<1>>`, где цифра - это индекс значения в массиве `$substitutions`
 * @param array $substitutions Список для подстановки
 * @return string
 */
function _tr($text, array $substitutions = []): string {
    return Translator::translate($text, $substitutions);
}

/**
 * Условие `<`
 * @param bool|int|float|double|string $value
 * @return AbstractFilter
 */
function _lt($value): ValueFilter {
    return (new ValueFilter())->setFilter('<', $value);
}

/**
 * Условие `<=`
 * @param bool|int|float|double|string $value
 * @return AbstractFilter
 */
function _le($value): ValueFilter {
    return (new ValueFilter())->setFilter('<=', $value);
}

/**
 * Условие `>`
 * @param bool|int|float|double|string $value
 * @return AbstractFilter
 */
function _gt($value): ValueFilter {
    return (new ValueFilter())->setFilter('>', $value);
}

/**
 * Условие `>=`
 * @param bool|int|float|double|string $value
 * @return AbstractFilter
 */
function _ge($value): ValueFilter {
    return (new ValueFilter())->setFilter('>=', $value);
}

/**
 * Условие `IS ...`
 * @param bool|int|float|double|string $value
 * @return AbstractFilter
 */
function _is($value): ValueFilter {
    return (new ValueFilter())->setFilter('IS', $value);
}

/**
 * Условие `LIKE ...`
 * @param bool|int|float|double|string $value
 * @param string $escapeChar Символ экранирования. По умолчанию `\`.
 * @return AbstractFilter
 */
function _like($value, string $escapeChar = '\\'): ValueFilter {
    return (new ValueFilter())->setFilter('LIKE', [$value, $escapeChar]);
}

/**
 * Условие `IN (...)`
 * @param bool|int|float|double|string $value
 * @return AbstractFilter
 */
function _in(array $list): ValueFilter {
    return (new ValueFilter())->setFilter('IN', $list);
}

/**
 * Условие `NOT IN (...)`
 * @param bool|int|float|double|string $value
 * @return AbstractFilter
 */
function _notIn(array $list): ValueFilter {
    return (new ValueFilter())->setFilter('NOT IN', $list);
}

/**
 * Оператор для добавления имени колонки
 * @param bool|int|float|double|string $value
 * @return AbstractFilter
 */
function _column(string $column): RawString {
    return new RawString($column);
}

/**
 * Условие `BETWEEN $from AND $to`
 * @param bool|int|float|double|string $value
 * @return AbstractFilter
 */
function _between($from, $to): ValueFilter {
    return (new ValueFilter())->setFilter('BETWEEN', [$from, $to]);
}

/**
 * Объединение условий через `(...) AND (...)`
 * @param array|FilterPredicate[]|AbstractFilter[]|AbstractFilterGroup[] $filters
 * @return FilterGroup
 */
function _and(array $filters): FilterGroup {
    return (new FilterGroup())->setFilter(strtoupper(substr(__FUNCTION__, 1)), $filters);
}

/**
 * Объединение условий через `(...) OR (...)`
 * @param array|FilterPredicate[]|AbstractFilter[]|AbstractFilterGroup[] $filters
 * @return FilterGroup
 */
function _or(array $filters): FilterGroup {
    return (new FilterGroup())->setFilter(strtoupper(substr(__FUNCTION__, 1)), $filters);
}

/**
 * Заполнить свойства объекта из ключей и значений ассоциативного массива
 * @template T
 * @param T $object Объект для установки свойств.
 * @param array $assoc Ассоциативный массив откуда брать свойства.
 * @return T Возвращает тот же объект
 */
function array_fill_object(object $object, array $assoc): object {
    foreach ($assoc as $property => $value) {
        $object->$property = $value;
    }
    return $object;
}

/**
 * Удалить значение из массива
 * @param array $array Исходный массив
 * @param mixed $value Значение для удаления
 * @return array Возвращает новый массив
 */
function array_remove_value(array $array, $value): array {
    return array_diff($array, [$value]);
}

/**
 * Удалить ключи из ассоциативного массива
 * @param array $array Исходный массив
 * @param array $keys Список ключей для удаления
 * @return array Возвращает новый ассоциативный массив
 */
function array_remove_keys(array $array, array $keys): array {
    $diff = array_flip(array_diff(array_keys($array), $keys));
    return array_intersect_key($array, $diff);
}

/**
 * Сделать значение чувствительным (паролем, данными которые нужно скрыть)
 * @param mixed $value
 * @return SensitiveParameterValue
 */
function sensetive($value): \SensitiveParameterValue {
    return new \SensitiveParameterValue($value);
}

/**
 * Проверить, что значение является чувствительным (паролем, данными которые нужно скрыть)
 * @param mixed $value
 * @return bool
 */
function is_sensetive($value): bool {
    if (!is_object($value)) {
        return false;
    }
    return is_a($value, \SensitiveParameterValue::class) || is_subclass_of($value, \SensitiveParameterValue::class);
}

/**
 * Переименовать ключ в массиве
 * @param array $array По ссылке. Массив для обработке.
 * @param mixed $oldKey Старый ключ
 * @param mixed $newKey Новый ключ
 * @throws NotFoundException Выбрасывает исключение `NotFoundException` если ключ для переименования не найден.
 * @throws DuplicateException Выбрасывает исключение `DuplicateException` если новый ключ уже существует в массиве
 * @return void
 */
function array_rename_key(array &$array, $oldKey, $newKey): void {
    if (!isset($array[$oldKey])) {
        throw new NotFoundException("Can't rename key: provided key " . var_export($oldKey, true) . ' not found');
    }
    if (isset($array[$newKey])) {
        throw new DuplicateException("Can't rename key: provided key " . var_export($oldKey, true) . ' already exists');
    }
}

/**
 * Отрисовать объект на странице
 * @param Renderable $renderable
 * @return void
 */
function render(Renderable $renderable) {
    if (is_subclass_of($renderable, Prepareable::class)) {
        $renderable->prepare();
    }
    if (is_subclass_of($renderable, RenderableBefore::class)) {
        $renderable->renderBefore();
    }
    $renderable->render();
    if (is_subclass_of($renderable, RenderableAfter::class)) {
        $renderable->renderAfter();
    }
}

/**
 * Получить содержимое для отрисовки объекта
 * @param Renderable $renderable
 * @return string
 */
function get_renderable_content(Renderable $renderable): string {
    ob_start();
    render($renderable);
    $result = ob_get_contents();
    ob_end_clean();
    return $result;
}

/**
 * Вызвать колбэк используя ассоциативный массив в качестве параметров с именованными аргументами
 * @param mixed $callable Колбэк для вызова
 * @param array $assocArgs Ассоциативный массив с именованными аргументами
 * @throws UndefinedArgumentException Выбрасывает исключение `UndefinedArgumentException` если не удается сопоставить один или несколько переданных аргументов с аргументами колбэка
 * @throws TypeCastException Выбрасывает исключение `TypeCastException` если не удалось выполнить преобразование переданного аргумента в тип принимающего аргумента колбэка
 */
function call_user_func_assoc($callable, array $assocArgs) {
    $refl = (is_array($callable) && count($callable) == 2) ? (new \ReflectionClass($callable[0]))->getMethod($callable[1]) : new \ReflectionMethod($callable);
    $args = [];
    foreach ($refl->getParameters() as $parameter) {
        $argName = $parameter->getName();
        $position = $parameter->getPosition();
        $value = $assocArgs[$argName] ?? null;
        if (!$parameter->isVariadic()) {
            if (!isset($assocArgs[$argName]) && !$parameter->allowsNull()) {
                throw (new UndefinedArgumentException(_tr("Argument '<<0>>' not defined", [$argName])))->setInformation($argName);
            }
            $args[$position] = $parameter->allowsNull() ? $value : ($parameter->isOptional() ? $assocArgs[$argName] ?? $parameter->getDefaultValue() : $assocArgs[$argName]);
            unset($assocArgs[$argName]);
        } else {
            $args[$position] = array_merge(isset($assocArgs[$argName]) ? [$assocArgs[$argName]] : [], array_values($assocArgs[$argName]));
        }
        if ($args[$position] !== null) {
            $type = str_replace('?', '', $parameter->getType()->__tostring());
            if (is_scalar_type($type)) {
                if (!settype($args[$position], $type)) {
                    throw (new TypeCastException(_tr("Query parameter '<<0>>' couldn't cast to type '<<1>>', trying cast value: <<2>>", [$argName, $type, var_export($value, true)])))->setInformation([$argName, $type, $value]);
                }
            }
        }
    }
    return call_user_func_array($callable, $args);
}

/**
 * Преобразовать строку в стиль camelCase
 * @param string $string Строка для преобразования
 * @param bool $capitalizeFirstCharacter Признак того, требуется ли озаглавливать первый символ
 * @return string
 */
function str_camel_case(string $string, bool $capitalizeFirstCharacter = false): string {
    $string = str_replace(['-', '_'], ' ', $string);
    $string = ucwords($string);
    $string = str_replace(' ', '', $string);
    if ($capitalizeFirstCharacter) {
        return $string;
    }
    return lcfirst($string);
}

/**
 * Преобразовать строку из стиля camelCase в kebab-case
 * @param string $camelCaseString Строка для преобразования
 * @return string
 */
function str_camelCase_to_kebab(string $camelCaseString): string {
    $kebabCaseString = preg_replace_callback('/([A-ZА-Я])/', function ($matches) {
        return '-' . strtolower($matches[1]);
    }, str_replace(' ', '', lcfirst($camelCaseString)));
    if (!empty($kebabCaseString) && ctype_upper($kebabCaseString[0])) {
        $kebabCaseString[0] = strtolower($kebabCaseString[0]);
    }
    $result = str_replace('_', '-', $kebabCaseString);
    return $result;
}

/**
 * Преобразовать строку из стиля camelCase в snake_case
 * @param string $camelCaseString Строка для преобразования
 * @return string
 */
function str_camelCase_to_snake(string $camelCaseString): string {
    return str_replace('-', '_', str_camelCase_to_kebab($camelCaseString));
}

/**
 * Преобразовать строку в стиль CONSTANT_CASE
 * @param string $string Строка для преобразования
 * @return string
 */
function str_to_constant_case(string $string): string {
    $string = preg_replace('/([^a-z0-9]+)/', '_$1', $string);
    $string = strtoupper($string);
    $string = trim($string, '_');
    return $string;
}

/**
 * Очистить строку, содержащую PHPDoc-комментарий от мусора
 * @param string $docComment
 * @return string
 */
function str_strip_doccomment(string $docComment): string {
    $docComment = explode(PHP_EOL, $docComment);
    $docComment[0] = preg_matches('/\*+(.*)/', $docComment[0])[0];
    if (str_ends_with($docComment[count($docComment) - 1], '*/')) {
        $docComment[count($docComment) - 1] = substr($docComment[count($docComment) - 1], 0, -2);
    }
    foreach ($docComment as &$line) {
        $line = trim(preg_matches('/\\s+\\*+\\s*(.*)/', $line)[0] ?? '');
    }
    $docComment = trim(join(PHP_EOL, $docComment));
    return $docComment;
}

/**
 * Обрезать строку со вставкой троеточия в конце, или строки указанной в параметре `$ellipsis`
 * @param string $string Исподная строка
 * @param int $length Длина
 * @param string $ellipsis Символы троеточия. По умолчанию `...`
 * @return string
 */
function str_trim_ellipsis(string $string, int $length, string $ellipsis = '...'): string {
    if (strlen($string) > $length) {
        $string = mb_substr($string, 0, $length) . $ellipsis;
    }
    return $string;
}

/**
 * Обрезать строку не ломая слова в ней со вставкой троеточия в конце, или строки указанной в параметре `$ellipsis`
 * @param string $string Исподная строка
 * @param int $length Длина
 * @param string $ellipsis Символы троеточия. По умолчанию `...`
 * @return string
 */
function str_trim_ellipsis_wordsafe(string $string, int $length, string $ellipsis = '...') {
    if (strlen($string) <= $length) {
        return $string;
    }
    $truncated_string = mb_substr($string, 0, $length);
    $last_space = strrpos($truncated_string, ' ');
    if ($last_space !== false) {
        $truncated_string = mb_substr($truncated_string, 0, $last_space);
    }
    return $truncated_string . $ellipsis;
}

/**
 * Добавить отступы в строку, если она не пустая
 * @param string $string Исходная строка
 * @param int $spaces Количество пробелов
 * @return string
 */
function str_indent_nonempty(string $string, int $spaces = 1): string {
    if ($string != '') {
        return str_repeat(' ', $spaces) . $string;
    }
    return $string;
}

/**
 * Получить ассоциативный массив из входного ассоциативного массива, ключи которого начинаются на `$key`
 * @param array $array Входной массив
 * @param string $key Значение ключа для проверки
 * @return array
 */
function array_keys_starts_with(array $array, string $key): array {
    $result = array_filter($array, fn($haystack) => str_starts_with($haystack, $key), ARRAY_FILTER_USE_KEY);
    return $result;
}

/**
 * Получить ассоциативный массив из входного ассоциативного массива, ключи которого заканчиваются на `$key`
 * @param array $array Входной массив
 * @param string $key Значение ключа для проверки
 * @return array
 */
function array_keys_ends_with(array $array, string $key): array {
    $result = array_filter($array, fn($haystack) => str_ends_with($haystack, $key), ARRAY_FILTER_USE_KEY);
    return $result;
}

/**
 * Создать HTTP-сообщение для редиректа
 * @param array|string $urlOrControllerMethod Колбэк контроллера в нотации массива-колбэека или URL
 * @param array $parameters Параметры для добавления к URL
 * @param int $httpCode Код HTTP-сообщения. По умолчанию 302.
 * @return ResponseMessage
 */
function redirect(array|string $urlOrControllerMethod, array $parameters = [], int $httpCode = 302): ResponseMessage {
    $urlOrControllerMethod = Controller::methodURL($urlOrControllerMethod);
    $parameters = http_build_parameters($parameters);
    return (new ResponseMessage())->setHeader('Location', "$urlOrControllerMethod$parameters")->setHttpCode($httpCode);
}

/**
 * Создать HTTP-сообщение для вывода файла
 * @param string $filename Имя файла на сервере
 * @param bool $send404 Если параметр установлен в true, то будет отправлено сообщение `HTTP 404 Not Found` если файл не найден, иначе выброшено исключение `NotFoundException`
 * @throws NotFoundException Выбрасывает исключение `NotFoundException` если файл не найден и параметр `$send404` утсановлен в `false`.
 * @return ResponseMessage
 */
function output_file(string $filename, bool $send404 = false): ResponseMessage {
    $filename = normalize_file_path($filename);
    if (!is_file($filename)) {
        $class = $send404 ? HttpException::class : NotFoundException::class;
        throw (new $class(_tr("File '<<0>>' not found", [$filename]), 404))->setInformation($filename);
    }
    return (new ResponseMessage())->setContentType(mime_content_type($filename) ?? 'application/octet-stream')->setContent(new FileRenderer($filename));
}

/**
 * Проверить, что переданная строка начинается с большой буквы
 * @param string $string
 * @return bool
 */
function str_is_capitalized(string $string): bool {
    if (empty($string)) {
        return false;
    }
    return $string === ucfirst(strtolower($string));
}

/**
 * Создать HTTP-сообщение для редиректа на контроллер профиля пользователя
 * @return ResponseMessage
 */
function redirect_to_profile(): ResponseMessage {
    return \APP->response->redirectToProfile();
}

/**
 * Получить данные из запроса по имени параметра, или объект запроса.
 * @param ?string $key
 * @param mixed $default
 * @return ($key is (!null) ? string : Request)
 */
function request(?string $key = null, $default = null) {
    $request = \APP->request;
    if ($key !== null) {
        return $request[$key] ?? $default;
    }
    return $request;
}

/**
 * Получить объект HTTP-ответа
 * @return Response
 */
function response(): Response {
    return \APP->response;
}

/**
 * Добавить в ассоциативный массив новое значение с объединением значений в подмассив
 * @param array $array По ссылке. Обрабатываемый ассоциативный массив
 * @param mixed $key Ключ, в который надо добавить значение
 * @param mixed $value Значение для добавления. Если значение уже занято этим ключом, то будет создан подмассив и значение будет добавлено в его конец.
 * @return void
 */
function array_inject_multivalue_ref(array &$array, $key, $value): void {
    if (!isset($array[$key])) {
        $array[$key] = $value;
    } elseif (!is_array($array[$key])) {
        $array[$key] = [$array[$key], $value];
    } else {
        $array[$key] []= $value;
    }
}

/**
 * Добавить в ассоциативный массив новое значение с объединением значений в подмассив
 * @param array $array Входящий ассоциативный массив
 * @param mixed $key Ключ, в который надо добавить значение
 * @param mixed $value Значение для добавления. Если значение уже занято этим ключом, то будет создан подмассив и значение будет добавлено в его конец.
 * @return array Возвращает новый массив
 */
function array_inject_multivalue(array $array, $key, $value): array {
    array_inject_multivalue_ref($array, $key, $value);
    return $array;
}

/**
 * Проверяет наличие авторизации пользователя. Если её нет, то перенаправляет на страницу входа.
 * @return void
 */
function require_login(): void {
    UserController::requireLogin();
}

/**
 * Возвращает текущий CSRF-токен
 * @return string
 */
function csrf(): string {
    return \APP->csrfToken();
}

/**
 * Преобразовывает URI (локальный адрес содержимого) в полный URL
 * @param string $uri
 * @return string
 */
function full_url(string $uri): string {
    $uri = explode('/', (explode('://', $uri, 2)[1] ?? ''), 2)[1] ?? $uri;
    if ($uri[0] == '/') {
        $uri = substr($uri, 1);
    }
    $result = \APP->request->getRequestScheme() . '://' . \APP->getDomainName() . '/' . $uri;
    return $result;
}

/**
 * Проверяет, что отрисовываемый объект может быть скрытым
 * @param object $object
 * @return bool
 */
function is_hidden(object $object): bool {
    if (is_subclass_of($object, CanHide::class)) {
        return $object->isHidden();
    } else {
        return false;
    }
}

/**
 * Проверяет, что отрисовываемый объект должен выводить только внутренние данные, без декорации
 * @param Renderable $renderable
 * @return bool
 */
function must_render_only_origin(Renderable $renderable): bool {
    return is_subclass_of($renderable, RenderOnlyOrigin::class);
}

/**
 * Получить элементы ассоциативного массива, которые имеют только цифровые ключи
 * @param array $assoc
 * @return array Возвращает новый массив
 */
function array_only_int_keys(array $assoc): array {
    return array_filter($assoc, function ($key) {
        return is_int($key);
    }, ARRAY_FILTER_USE_KEY);
}

/**
 * Получить экемпляр перечисления по имени класса
 * @template T of UnitEnum
 * @param class-string<T> $enumClass Имя класса перечисления
 * @param string $name Имя константы в перечислении
 * @throws TypeError
 * @return T
 */
function enum_instance_by_name(string $enumClass, string $name) {
    if (!enum_exists($enumClass)) {
        throw new \TypeError("Enum class '$enumClass' not found");
    }
    $refl = new \ReflectionEnum($enumClass);
    return $refl->getCase($name)->getValue();
}


/**
 * Синоним функции scandir(), возвращающий только папки
 * @param string $path Путь для сканирования
 * @param int $sorting_order Сортировка результата. По умолчанию: `SCANDIR_SORT_ASCENDING`
 * @param ?mixed $context Файловый контекст
 * @param bool $drop_dots Исключить папки `.` и `..` из результата
 * @return array|false Возвращает массив из имен папок, или `false` при ошибке
 */
function scandirs(string $path, int $sorting_order = SCANDIR_SORT_ASCENDING, $context = null, bool $drop_dots = true): array|false {
	return array_diff(array_map(fn(string $item) => (is_dir("$path/$item") ? $item : false), scandir($path, $sorting_order, $context)), array_merge([false], $drop_dots ? [".", ".."] : []));
}

/**
 * Синоним функции scandir(), возвращающий только файлы
 * @param string $path Путь для сканирования
 * @param int $sorting_order Сортировка результата. По умолчанию: `SCANDIR_SORT_ASCENDING`
 * @param ?mixed $context Файловый контекст
 * @return array|false Возвращает массив из имен файлов, или `false` при ошибке
 */
function scanfiles(string $path, int $sorting_order = SCANDIR_SORT_ASCENDING, $context = null): array|false {
	return array_map(fn(string $item) => (is_file("$path/$item") ? $item : null), scandir($path, $sorting_order, $context));
}

/**
 * Провести древовидный поиск файлов, которые совпадают с шаблоном
 * @param string $path Путь для поиска
 * @param string $files_filter Шаблон. Параметр не раскрывает символы тильды и не подставляет параметры. Специальные символы:
 *                        - `*` — Соответствует нулю или большему количеству символов.
 *                       
 *                        - `?` — Соответствует ровно одному символу (любому символу).
 *                       
 *                        - `[...]` — Соответствует одному символу из группы символов. Символ соответствует символу, который не входит в группу, если первый символ `!`.
 *                       
 *                        - `{a,b,c}` — Соответствует одной строке из группы строк, разделённых запятой, если указали флаг `GLOB_BRACE` .
 *                       
 *                        - `\` — Экранирует следующий символ, если только не указали флаг `GLOB_NOESCAPE` .
 * @return string[]
 */
function glob_tree_search(string $path, string $files_filter = "*"): array {
	$out = [];
	foreach (glob($path . '/' . $files_filter, GLOB_BRACE) as $file) $out[] = $file;
	foreach (glob($path . '/*', GLOB_ONLYDIR) as $file) $out = array_merge($out, glob_tree_search($file, $files_filter));
	return $out;
}

function glob_pcre_search(string $path, string|null $pcre = null, string $files_filter = "*"): array|bool {
	$path = str_replace("\\", "/", str_replace('\/', "/", $path));
	while (substr($path, -1) == "/") $path = substr($path, 0, -1);
	$len = strlen($path);
	$tree = glob_tree_search($path, $files_filter);
	$map = array_map(fn(string $value) => substr($value, $len + 1), $tree);
	return $pcre !== null ? preg_grep(':' . $pcre . ':i', $map) : $map;
}

/**
 * Сконвертировать переданный путь в нормализованный путь для текущей операционной системы.
 * @param string $path Путь до файла
 * @return string Возвращает путь с замененными разделителями путей: `/` для Unix-подобных систем и `\` для Windows-систем
 */
function normalize_file_path(?string $path): ?string {
	if ($path === null) return null;
	$path = explode("/", str_replace(["/./", "//"], "/", str_replace('\\', "/", $path)));
	for ($i = 0; $i < count($path); $i++) if ($path[$i] == "..") {
		array_splice($path, $i - 1, 2);
		$i -= 2;
	}
	return implode(DIRECTORY_SEPARATOR, $path);
}

/**
 * Нормализовать имя класса
 * @param class-string $className
 * @return string|null Возвращает имя класса, где заменены и убраны дублирующуеся слеши, заменены слеши `/` на `\`.
 */
function normalize_class_name(?string $className): ?string {
	if ($className === null) return null;
	$className = str_replace('\\\\', '\\', str_replace('/', '\\', $className));
	return $className;
}

/**
 * Проверить, существует ли папка
 * @param string $path
 * @return bool
 */
function folder_exists(string $path): bool {
	return file_exists($path) && is_dir($path);
}

/**
 * Получает имя файла из переданного пути
 * @param string $path
 * @return string
 */
function filename(string $path): string {
	$path = str_replace("/", DIRECTORY_SEPARATOR, $path);
	return substr($path, strrpos($path, DIRECTORY_SEPARATOR) + 1);
}

/**
 * Получает имя класса из полного имени класса PHP
 * @param string $fullClassName
 * @return string
 */
function classname(string $fullClassName): string {
	$path = str_replace("/", '\\', $fullClassName);
	return substr($fullClassName, strrpos($path, '\\') + 1);
}

/**
 * Получает имя файла без расширения из переданного пути
 * @param string $path
 * @return string
 */
function filename_without_extension(string $path): string {
	$return = filename($path);
	return substr($return, 0, strrpos($return, "."));
}

/**
 * Извлечь аргументы, переданные в функцию, сопоставленные по именам параметров
 * @return array Возвращает ассоциативный массив
 */
function func_extract_params(): array {
	$result = [];
	$trace = debug_backtrace(1, 0)[1];
	if (isset($trace["class"])) {
		$method = (new \ReflectionClass($trace["class"]))->getMethod($trace["function"]);
	} else $method = new \ReflectionFunction($trace["function"]);
	if (!$method->getParameters()[0]->isVariadic()) {
		foreach ($method->getParameters() as $param) $result[$param->getName()] = $trace["args"][$param->getPosition()];
	} else return $trace["args"];
	return $result;
}

/**
 * Отладочная функция, для форматирования ссылок на файлы для открытия в IDE
 * @param string $filename Имя файла
 * @param int $line Номер строки в файле
 * @param mixed $IDE Название IDE
 * @param string $format Формат ссылки. Предполагает подстановки `?f` - имя файла и `?l` - номер строки. По умолчанию `?f:?l`.
 * @return string
 */
function debug_link_to_file_in_ide(string $filename, int $line = 0, ?string $IDE = null, string $format = "?f:?l"): string {
	$path = str_replace("\\", "/", $filename);
	$format = strtolower($format);
	$withoutLine = str_replace(":?l", "", str_replace("(?l)", "", $format));
	$format = str_replace(["?f", "?l"], [$filename, "$line"], $format);
	$withoutLine = str_replace(["?f", "?l"], [$filename, "$line"], $withoutLine);
	switch (strtoupper($IDE ?? "")) {
		case "VSCODE": return $line > 0 ? "<a href='vscode://file/$path:$line:1'>$format</a>" : "$withoutLine";
		default: return $line > 0 ? "$format" : "$withoutLine";
	}
}


/**
 * Применить функцию аггрегирования к ассоциативному массиву и вернуть подходящий ключ
 * @param array $array Массив для поиска
 * @param callable|string $func Функция аггрегирования
 * @param mixed $defaultValue Значение по умолчанию, если ключ не найден
 * @return mixed Возвращает ключ массива
 */
function aggrerate_key(array $array, callable|string $func, $defaultValue = null): mixed {
	return array_keys($array, $func($array))[0] ?? $defaultValue;
}

/**
 * Найти в ассоциативном массиве ключ с минимальным значением
 * @param array $array Массив для поиска
 * @param mixed $defaultValue Значение по умолчанию, если ключ не найден
 * @return mixed Возвращает ключ массива
 */
function min_key(array $array, $defaultValue = null): mixed {
	return aggrerate_key($array, 'min', $defaultValue);
}

/**
 * Найти в ассоциативном массиве ключ с максимальным значением
 * @param array $array Массив для поиска
 * @param mixed $defaultValue Значение по умолчанию, если ключ не найден
 * @return mixed Возвращает ключ массива
 */
function max_key(array $array, $defaultValue = null): mixed {
	return aggrerate_key($array, 'max', $defaultValue);
}

/**
 * Ищет имя константы в объекте/классе по заданному значению и префиксу
 * @param object|class-string $objectOrClass Объект для поиска или имя класса
 * @param mixed $value Значение для поиска
 * @param string $prefix Префикс для поиска
 * @param mixed $default Значение, которое будет возвращено, если константа не найдена
 * @return mixed
 */
function const_value(object|string $objectOrClass, $value, string $prefix = "", $default = null): mixed {
    $refl = new \ReflectionClass($objectOrClass);
    $consts = $refl->getConstants(\ReflectionClassConstant::IS_PUBLIC);
	if ($prefix == '') {
		return array_flip($consts)[$value] ?? $default;
	}
	$prefixLength = strlen($prefix);
	foreach ($consts as $key => $constValue) {
		if ((substr($key, 0, $prefixLength) == $prefix) && ($constValue === $value)) {
			return $key;
		}
	}
	return $default;
}

/**
 * Проверяет, является ли переданное значение обходимым
 * @param mixed $value
 * @return bool
 */
function is_traversable($value): bool {
	return is_array($value) || is_a($value, \Traversable::class) || is_subclass_of($value, \Traversable::class);
}

/** 
 * Получить текущую метку времени UNIX-timestamp
 * @return int Временная метка UNIX-timestamp. По сути - значение от умножения результата вызова `microtime(true) * 1000`
 */
function now(): int {
	return ceil(microtime(true) * 1000);
}

/**
 * Сконвертировать метку времени UNIX-timestamp в объект `\DateTime`
 * @param int $unixtime Временная метка UNIX-timestamp. По сути - значение от умножения результата вызова `microtime(true) * 1000`
 * @return DateTime
 */
function date_from_unixtime(int $unixtime): \DateTime {
	return new \DateTime("@" . $unixtime / 1000);
}

/**
 * Проверяет, что константа установлена и положительна
 * @param string $name Имя константы
 * @return bool
 */
function is_positive_constant(string $const): bool {
	if (defined($const)) if (constant($const)) return true;
	return false;
}

/**
 * Установить обработчик глобального события
 * @param string $event Имя события
 * @param callback $handler Колбэк
 * @return string $handler_name Имя обработчика. Если не передано, будет взято из предыдущего элемента стека в формате \Namespace\Class[::|->]method
 * @return string Возвращает имя обработчика, переданное в параметре `$handler_name` или сгенерированное имя обработчика
 */
function on(string $event, callable $handler, string $handler_name = ""): string {
	global $_EVENTS;
	$event = strtolower(trim($event));
	if (!isset($_EVENTS[$event])) $_EVENTS[$event] = [];
	$_EVENTS[$event][$handler_name = $handler_name != "" ? trim($handler_name) : generate_handler_name(1)] = $handler;
	return $handler_name;
}

/**
 * Сгенерировать имя для обработчика
 * @param int $skip Сколько уровней вложенности стека нужно пропустить для корректной генерации
 * @return string Возвращает имя обработчика или пустую строку
 */
function generate_handler_name(int $skip = 0): string {
	$d = debug_backtrace(3);
	for ($i = 0; $i < $skip; $i++) if (count($d)) array_shift($d);
	if (count($d) == 1) {
		$p = $d[0];
		return "$p[file]:$p[line]";
	} else {
		$p = $d[1];
		$class = $p["class"] ?? "";
		$type = $p["type"] ?? "$p[file]:$p[line]:";
		return "$class$type$p[function]";
	}
}

/**
 * Назначить однозначную функцию по имени обработчику с таким же именем
 * @param string $function Имя функции
 * @return string Возвращает это же имя функции
 */
function set_event_to_function(string $function): string {
	return on($function, $function, $function);
}

/**
 * Собрать имя метода по элементу стека
 * @param array $parsedMethod Разобранный элемент стека
 * @return string Возвращает имя метода в формате \Namespace\Class[::|->]method
 */
function build_method_const(array $parsedMethod): string {
	$p = $parsedMethod;
	return "$p[class]$p[type]$p[function]";
}

/**
 * Поиск в резутатах функции debug_backtrace()
 * @param array $source Параметры для поиска. Принимает ключи `class` - имя класса, `type` - тип вызова (`::` для статического метода, `->` для метода класса) и `function` - имя функции
 * @param int $skip Сколько элементов стека пропустить
 * @return array{file: string, line: int, class: string, type: string, function: string, object: object, args: array} Возвращает массив элемента стека, если результат найден
 * @return false Возвращает `false`, если условия не подошли
 */
function debug_backtrace_lookup(array $source, int $skip = 0): array|false {
	$trace = debug_backtrace();
	do {
		array_shift($trace);
	} while (($skip-- > 0) && count($trace));
	foreach ($trace as $item) {
        if (array_intersect_assoc($source, $item) == $source) {
            return $item;
        }
    }
	return false;
}

/**
 * Поиск в резутатах функции debug_backtrace()
 * @param array $source Параметры для поиска. Принимает ключи `class` - имя класса, `type` - тип вызова (`::` для статического метода, `->` для метода класса) и `function` - имя функции
 * @param int $skip Сколько элементов стека пропустить
 * @return array{file: string, line: int, class: string, type: string, function: string, object: object, args: array}[] Возвращает массив элемента стека, если результат найден
 */
function debug_backtrace_lookup_array(array $source, int $skip = 0): array|false {
	$trace = debug_backtrace();
	do {
		array_shift($trace);
	} while (($skip-- > 0) && count($trace));
    $result = [];
	foreach ($trace as $item) {
        if (array_intersect_assoc($source, $item) == $source) {
            $result []= $item;
        }
    }
	return $result;
}

/**
 * Получить имя текущего выполняемого теста PHPUnit
 * @return ?string
 */
function phpunit_test_name(): ?string {
    $trace = debug_backtrace_lookup(['class' => 'PHPUnit\Framework\TestCase', 'type' => '->', 'function' => 'runTest']);
    if ($trace !== false) {
        return $trace['object']->name();
    }
    return null;
}

/**
 * Получить элемент стека, который может подойти, например, для проверки прав доступа
 * @param int $skip
 * @return string
 */
function backtrace_item(int $skip = 0): string {
	$source = debug_backtrace(3, 2 + $skip);
	return build_method_const(["class" => "", "type" => ""] + array_pop($source));
}

/**
 * Получить имя обработчика события, запущенный функцией trigger()
 * @return string
 */
function get_event_name(): string {
	return defined("EVENT_HANDLER_LINE") ? debug_backtrace_lookup(["file" => __FILE__, "line" => EVENT_HANDLER_LINE])["args"][0] : "";
}

/**
 * Получить имя обработчика события, запущенный функцией on(), если он был изначально сгенерирован или присвоен
 * @return string
 */
function get_event_handler_name(): string {
	return defined("EVENT_HANDLER_LINE") ? debug_backtrace_lookup(["file" => __FILE__, "line" => EVENT_HANDLER_LINE])["args"][1] : "";
}

/**
 * Запуск обработки глобального события
 * @param string $event Имя глобального события
 * @param array $args Аргументы для передачи
 * @return mixed Возвращает данные, если любой из обработчиков события вернул эти данные
 * @return None Возвращает константу `EVENT_STOP`, если обработчик события потребовал прекратить выволнение события
 */
function trigger_array(string $event, array $args = []) {
	global $_EVENTS;
	$event = strtolower(trim($event));
	if (isset($_EVENTS[$event])) foreach ($_EVENTS[$event] as $handler_name => $handler) if ($return = (function(string $event, string $handler_name, $handler, array $args) use (&$result) {
		return $result = call_user_func_array($handler, $args);
	})($event, $handler_name, $handler, $args) === EVENT_STOP) return EVENT_STOP;
	if (!defined("EVENT_HANDLER_LINE")) define("EVENT_HANDLER_LINE", __LINE__ - 1);
	/** @suppress PHP0408 */
	if (isset($result)) return $result;
}

/**
 * Запуск обработки глобального события
 * @param string $event Имя глобального события
 * @param array $args Аргументы для передачи
 * @return mixed Возвращает данные, если любой из обработчиков события вернул эти данные
 * @return None|mixed Возвращает константу `EVENT_STOP`, если обработчик события потребовал прекратить выволнение события
 */
function trigger(string $event, ...$args) {
	return trigger_array($event, $args);
}

/**
 * Удалить обработчик глобального события
 * @param string $event Имя глобального события
 * @param string $handler_name Имя обработчика события
 * @return true Возвращает `true`, если обработчик успешно удален
 * @return false Возвращает `false`, если обработчик не был найден
 */
function unset_event_handler(string $event, string $handler_name): bool {
	global $_EVENTS;
	$event = strtolower(trim($event));
	if (!isset($_EVENTS[$event])) return false;
	if ($return = isset($_EVENTS[$event][$handler_name])) unset($_EVENTS[$event][$handler_name]);
	return $return;
}

/**
 * Удалить все числовые ключи из массива
 * @param array $array
 * @return array
 */
function array_drop_numeric_keys(array $array): array {
    foreach ($array as $key => $value) if (is_int($key)) unset($array[$key]);
    return $array;
}

if (!function_exists("_i")) {
	/**
     * Вывод информационного сообщения в лог
	 * Синоним для метода Log::info()
     * @param array $data Данные
     * @return void
     */
    function _i(...$data): void {
        Log::info(...$data);
    }
}

if (!function_exists("_w")) {
	/**
     * Вывод сообщения с предупреждением в лог
	 * Синоним для метода Log::warning()
     * @param array $data Данные
     * @return void
     */
    function _w(...$data): void {
        Log::warning(...$data);
    }
}

if (!function_exists("_inspect")) {
	/**
     * Инспектирование переменной в лог
	 * Синоним для метода Log::inspect()
     * @param mixed $val Значение переменной
     * @param int $printGlobals Режим дампа стандартных глобальных массивов:
     *   `1` - выводятся массивы $_SERVER, $argv
     *   `2` - выводятся массивы $_ENV, $_SERVER, $argv 
     *   `3` - выводятся все доступные глобальные переменные (не рекомендуется)
     *   Иначе - глобальные массивы не выводятся
     */
    function _inspect($val, int $printGlobals = 0) {
        Log::inspect($val, $printGlobals);
    }
}
if (!function_exists("_err")) {
	/**
     * Вывод информации об ислючении в лог
	 * Синоним для метода Log::exception()
     * @param \Throwable $exception Экземпляр исключения
     * @param int $printGlobals Режим дампа стандартных глобальных массивов:
     *   `1` - выводятся массивы $_SERVER, $argv
     *   `2` - выводятся массивы $_ENV, $_SERVER, $argv 
     *   `3` - выводятся все доступные глобальные переменные (не рекомендуется)
     *   Иначе - глобальные массивы не выводятся
     */
    function _err(\Throwable $exception, int $printGlobals = 0) {
        Log::exception($exception, $printGlobals);
    }
}
if (!function_exists("_o")) {
	/**
	 * Вывод текстового сообщения в лог
	 * Синоним для метода Log::out()
	 * @param array $data Данные
     * @return void
     */
    function _o(...$vals) {
        Log::out(...$vals);
    }
}

/**
 * Получить строковые представления объектов из массива
 * @param array $array
 * @return array
 */
function get_representations(array &$array): array {
    $result = [];
    foreach ($array as $key => &$value) {
        if (is_object($value) && method_exists($value, '__toRepresentation')) {
            $repr = $value->__toRepresentation();
            if (is_scalar($repr) || is_array($repr)) {
                $result[$key] = $repr;
            } else {
                $result[$key] =& $value;
            }
        } else {
            $result[$key] =& $value;
        }
    }
    return $result;
}

/**
 * Получить имя пространства имен по имени класса
 * @param class-string $class
 * @return string
 */
function get_class_namespace(string $class): string {
    if (($position = strrpos($class, '\\')) === false) {
        return '';
    }
    return substr($class, 0, $position);
}

/**
 * Обменять значения переменных
 * @param mixed $sourceVariable Переменная источник
 * @param mixed $destinationVariable Переменная назначения
 * @return void
 */
function value_swap(&$sourceVariable, &$destinationVariable): void {
    $temp = $destinationVariable;
    $destinationVariable = $sourceVariable;
    $sourceVariable = $temp;
}

/**
 * Задействовать атрибуты, в которых есть возможность обработки.
 * @param ReflectionClass|ReflectionMethod $refl Объект отражения класса или метода.
 * @param string $attributeClass Имя класса атрибута
 * @return array Возвращает список с результатами работы обработанных атрибутов
 */
function process_attributes(ReflectionClass|ReflectionMethod $refl, ?string $attributeClass = null): array {
    /**
     * @var \ReflectionAttribute[]
     */
    $processables = $refl->getAttributes($attributeClass);

    $result = [];
    foreach ($processables as $processable) {
        $class = $processable->getName();
        if (is_subclass_of($class, ReflectionProcessable::class)) {
            /**
             * @var ReflectionProcessable
             */
            $instance = $processable->newInstance();

            $result []= $instance->processReflection($refl);
        }
    }
    return $result;
}

/**
 * Генерирует URL-кодированную строку запроса из предоставленного ассоциативного (или индексированного) массива с предваряющим `?` в начале
 * @param array|object $data Может быть массив или объект, содержащий свойства. Если `data` массив, то он может быть простой одномерной структурой или массивом массивов (который, в свою очередь, может содержать другие массивы). Если `data` объект, тогда только общедоступные свойства будут включены в результат.
 * @param string $numeric_prefix Если числовые индексы используются в базовом массиве и этот параметр указан, то он будет добавлен к числовому индексу для элементов только в базовом массиве. Это позволяет обеспечить допустимые имена переменных, в которые позже данные будут декодированы PHP или другим CGI-приложением.
 * @param string|null $arg_separator Разделитель аргументов. Если не задан или `null` , то для разделения аргументов используется arg_separator.output .
 * @param int $encoding_type По умолчанию `PHP_QUERY_RFC1738` . Если `encoding_type` равен `PHP_QUERY_RFC1738` , тогда кодирование осуществляется по » RFC 1738 и типу контента `application/x-www-form-urlencoded`, что подразумевает, что пробелы кодируются как символы "плюс" (`+`). Если `enc_type` равен `PHP_QUERY_RFC3986` , тогда кодирование осуществляется в соответствии с » RFC 3986 , а пробелы будут закодированы в процентах (`%20`).
 * @return string Возвращает URL-кодированную строку с предваряющим `?` в начале, если переданный объект или массив не были пустыми.
 */
function http_build_parameters(array|object $data, string $numeric_prefix = "", ?string $arg_separator = null, int $encoding_type = PHP_QUERY_RFC1738): string {
    $query = http_build_query($data, $numeric_prefix, $arg_separator, $encoding_type);
    if ($query != '') {
        $query = "?$query";
    }
    return $query;
}

/**
 * Выполняет проверку на соответствие регулярному выражению
 * Функция ищет в строке `subject` совпадения с шаблоном регулярного выражения `pattern`.
 *
 * @param string $pattern Искомый шаблон в виде строки.
 * @param string $subject Входная строка.
 * @param array|null $matches Функция заполнит параметр `matches` результатами поиска, если в функцию передали аргумент для этого параметра. Элемент $matches[0] будет содержать текст, который соответствует вхождению полного шаблона, элемент $matches[1] будет содержать текст, который соответствует первому подшаблону, который захватили круглые скобки, и так далее.
 * @param int $flags Параметр `flags` принимает комбинацию следующих флагов:
 *                   `PREG_OFFSET_CAPTURE` Если этот флаг указали, для каждой найденной подстроки будет указана её позиция (в байтах) в исходной строке. Необходимо помнить, что этот флаг меняет формат возвращаемого массива `matches` на массив, каждый элемент которого содержит массив, который содержит в индексе с номером `0` найденную подстроку, а смещение этой подстроки в параметре `subject` — в индексе `1`. `<?php
 *                  
 *                   preg_match('/(foo)(bar)(baz)/', 'foobarbaz', $matches, PREG_OFFSET_CAPTURE);
 *                   print_r($matches);
 *                  
 *                   ?>` Результат выполнения приведённого примера: `Array
 *                   (
 *                     [0] => Array
 *                       (
 *                         [0] => foobarbaz
 *                         [1] => 0
 *                       )
 *                  
 *                     [1] => Array
 *                       (
 *                         [0] => foo
 *                         [1] => 0
 *                       )
 *                  
 *                     [2] => Array
 *                       (
 *                         [0] => bar
 *                         [1] => 3
 *                       )
 *                  
 *                     [3] => Array
 *                       (
 *                         [0] => baz
 *                         [1] => 6
 *                       )
 *                  
 *                   )`
 *                   `PREG_UNMATCHED_AS_NULL` Если этот флаг установили, функция заполнит несовпадающие подшаблоны значениями `null` ; в противном случае они отображаются как пустые строки (`string`). `<?php
 *                  
 *                   preg_match('/(a)(b)*(c)/', 'ac', $matches);
 *                   var_dump($matches);
 *                  
 *                   preg_match('/(a)(b)*(c)/', 'ac', $matches, PREG_UNMATCHED_AS_NULL);
 *                   var_dump($matches);
 *                  
 *                   ?>` Результат выполнения приведённого примера: `array(4) {
 *                    [0]=>
 *                    string(2) "ac"
 *                    [1]=>
 *                    string(1) "a"
 *                    [2]=>
 *                    string(0) ""
 *                    [3]=>
 *                    string(1) "c"
 *                   }
 *                   array(4) {
 *                    [0]=>
 *                    string(2) "ac"
 *                    [1]=>
 *                    string(1) "a"
 *                    [2]=>
 *                    NULL
 *                    [3]=>
 *                    string(1) "c"
 *                   }`
 * @param int $offset Обычно поиск идёт с начала строки слева направо. Можно установить дополнительный параметр `offset`, чтобы указать альтернативную начальную позиции для поиска (в байтах). Замечание : Поведение параметра `offset` не эквивалентно замене сопоставляемой строки выражением `substr($subject, $offset)` при вызове функции preg_match(), поскольку шаблон `pattern` может содержать условия наподобие ^ , $ или (?<=x) . Сравните: `<?php
 *                   
 *                    $subject = "abcdef";
 *                    $pattern = '/^def/';
 *                    preg_match($pattern, $subject, $matches, PREG_OFFSET_CAPTURE, 3);
 *                    print_r($matches);
 *                   
 *                    ?>` Результат выполнения приведённого примера: `
 *                    Array
 *                    (
 *                    )` Тогда как этот пример `<?php
 *                   
 *                    $subject = "abcdef";
 *                    $pattern = '/^def/';
 *                    preg_match($pattern, substr($subject,3), $matches, PREG_OFFSET_CAPTURE);
 *                    print_r($matches);
 *                   
 *                    ?>` выведет следующее: `
 *                    Array
 *                    (
 *                      [0] => Array
 *                        (
 *                          [0] => def
 *                          [1] => 0
 *                        )
 *                   
 *                    )` В качестве альтернативы функции substr()() вместо якоря `^` записывают утверждение `\G` или модификатор `A`. Они оба работают с параметром `offset`.
 * @return bool|int Функция preg_match() возвращает 1, если параметр `pattern` соответствует переданному параметру `subject`, 0, если не соответствует, или `false` , если возникла ошибка.
 */
function preg_matches(string $pattern, string $subject, int $flags = 0, int $offset = 0): array|bool|null {
    $matches = null;
    $result = preg_match($pattern, $subject, $matches, $flags, $offset);
    if ($result === false) {
        return false;
    } elseif ($result === 0) {
        return 0;
    }
    $result = [];
    foreach (array_slice($matches, 1) as $property => $match) {
        $result[$property] = $match;
    }
    return $result;
}

/**
 * Получить ссылку на страницу входа
 * @return string
 */
function url_of_login(): string {
    return \APP->getUserModelClass()::getUserContollerClass()::urlOfLogin();
}

/**
 * Получить ссылку на страницу выхода
 * @return string
 */
function url_of_logout(): string {
    return \APP->getUserModelClass()::getUserContollerClass()::urlOfLogout();
}

/**
 * Получить ссылку на страницу регистрации
 * @return string
 */
function url_of_registration(): string {
    return \APP->getUserModelClass()::getUserContollerClass()::urlOfRegistration();
}

/**
 * Получить ссылку на домашний контроллер
 * @return string
 */
function url_of_home(): string {
    $uri = trigger('home_url');
    if ($uri !== null) {
        if (is_array($uri) && (count($uri) > 0) && (count($uri) < 3)) {
            /**
             * @var class-string<Controller>
             */
            $class = $uri[0];

            return $class::methodURL($class::getControllerHomeMethod());
        } elseif (is_string($uri)) {
            return $uri;
        }
    }
    return '/';
}

/**
 * Получить содержимое выведенное колбэком
 * @param callable $callable Колбэк для перехвата
 * @return string
 */
function capture($callable): string {
    ob_start();
    $callable();
    $result = ob_get_contents();
    ob_end_clean();
    return $result;
}

/**
 * Проверить что пользователь произвел авторизацию
 * @return bool
 */
function is_logged_in(): bool {
    return \APP->user !== null;
}

/**
 * Получить ссылку на текущий URI
 * @return string
 */
function current_url(): string {
    return \APP->request->uri;
}

/**
 * Конвертировать имя метода в нотации массива PHP в URL
 * @param array $controllerMethod Метод контроллера в нотации массива PHP `[имяКласса, имяМетода]`
 * @param array $parameters Ассоциативный массив параметров URL
 * @return string
 */
function method_url(array $controllerMethod, array $parameters = []): string {
    return Controller::methodURL($controllerMethod, $parameters);
}

/**
 * Проверяет, что пользователь авторизован с правами разработчика
 * @return bool
 */
function user_is_developer(): bool {
    $user = current_user();
    if ($user !== null) {
        if ($user->getId() === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Получить ID текущего пользователя
 * @return bool|float|int|string|null
 */
function current_user_id() {
    return User::getCurrentUserId();
}

/**
 * Проверить, что пользователь имеет право выполнять определенный метод
 * @param string $methodConst Нотация проверяемого метода в формате константы (см. `__METHOD__`)
 * @param bool $throwOnAccessDenied Выбрасывать исключение `SecurityException` если пользователь не имеет право выполнять данный метод. По умолчанию `false`.
 * @return bool
 */
function user_can(string $methodConst, bool $throwOnAccessDenied = false): bool {
    $user = current_user();
    if ($user === null) {
        return false;
    }
    return $user->can($methodConst, $throwOnAccessDenied);
}

/**
 * Проверить, что пользователь имеет право выполнять определенный метод
 * @param string $methodConst Нотация проверяемого метода в формате константы (см. `__METHOD__`)
 * @return bool Возвращает `true`, если пользователь имеет право выполнять данный метод. Если пользователь не имеет права выполнять метод, будет выброшено исключение `SecurityException`.
 */
function require_permission(string $methodConst): bool {
    return user_can($methodConst, true);
}

/**
 * Получить модель пользователя по ID
 * @phpstan-import-type TUserModel from \app\framework\system\Typing
 * @param int|string|bool|float $id ID пользователя
 * @param ?AbstractDB $db
 * @return ?TUserModel
 */
function get_user_by_id(int|string|bool|float $id, ?AbstractDB $db = null) {
    return \APP->getUserModelClass()::byId($id, $db);
}

/**
 * Получить имя класса модели пользователя
 * @return class-string<UserModel>
 */
function user_model_class(): string {
    return \APP->getUserModelClass();
}

/**
 * Получить базовое имя класса
 * @param class-string $class
 * @return string
 */
function class_name(string $class): string {
    $position = strrpos($class, '\\');
    $result = $position === false ? $class : substr($class, $position + 1);
    return $result;
}

/**
 * Сгенерировать пароль
 * @param int $length Длина пароля. По умолчанию: 10
 * @param bool $add_dashes Добавлять спец.символы.
 * @param string $available_sets Используемые наборы символов: `l` - буквы нижнего регистра, `u` - буквы верхнего регистра, `d` - цифры, `s` - специальные символы.
 * @return string
 */
function generate_password(int $length = 10, bool $add_dashes = false, string $available_sets = 'luds') {
	$sets = [];
    $available_sets = strtolower(trim($available_sets));
	if (strpos($available_sets, 'l') !== false) $sets[] = 'abcdefghjkmnpqrstuvwxyz';
	if (strpos($available_sets, 'u') !== false) $sets[] = 'ABCDEFGHJKMNPQRSTUVWXYZ';
	if (strpos($available_sets, 'd') !== false) $sets[] = '123456789';
	if (strpos($available_sets, 's') !== false) $sets[] = '!@#$%&*?';

	$all = '';
	$password = '';
	foreach ($sets as $set) {
		$password .= $set[array_rand(str_split($set))];
		$all .= $set;
	}

	$all = str_split($all);
	for ($i = 0; $i < $length - count($sets); $i++) {
		$password .= $all[array_rand($all)];
    }
	$password = str_shuffle($password);
	if (!$add_dashes) {
		return $password;
    }
	$dash_len = floor(sqrt($length));
	$dash_str = '';
	while (strlen($password) > $dash_len) {
		$dash_str .= substr($password, 0, $dash_len) . '-';
		$password = substr($password, $dash_len);
	}
	$dash_str .= $password;
	return $dash_str;
}

/**
 * Проверить название типа PHP на пренадлежность к скалярным типам
 * @param string $phpType
 * @return bool
 */
function is_scalar_type(string $phpType): bool {
    $phpType = str_replace('?', '', trim($phpType));
    if ($phpType[0] == '\\') {
        return false;
    }
    $phpType = strtolower($phpType);
    $result = in_array($phpType, ['bool', 'int', 'float', 'double', 'string']);
    return $result;
}

/**
 * Функция-хелпер для преобразования объектов `DateTime` в unix-timestamp и обратно.
 * @param DateTime|int|string $value
 * @return DateTime|int
 */
function timestamp_date(\DateTime|int|string $value): \DateTime|int {
    if (is_object($value) && (is_a($value, \DateTime::class))) {
        $result = $value->setTimezone(new \DateTimeZone(date_default_timezone_get()))->getTimestamp();
    } else {
        $value = trim("$value");
        $result = new \DateTime("@$value");
    }
    return $result;
}

/**
 * Получить имя вызывающего класса модели
 * @return ?string
 */
function get_called_model_class(): ?string {
    $modelClass = Model::class;
    $object = debug_backtrace_lookup(['class' => $modelClass])['object'] ?? null;
    if ($object !== null) {
        $result = get_class($object);
    } else {
        $result = null;
    }
    return $result;
}

include_once __DIR__ . '/.frontend_functions.php';