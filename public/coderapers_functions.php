<?php
if (file_exists(__DIR__ . '/coderapers.config.php')) require_once __DIR__ . '/coderapers.config.php';

/**
 * Сделать дамп аргументов с помощью вызова функции `var_dump()` и вернуть результат в строку
 * @param array $args
 * @return string
 */
function var_dump_return(...$args): string {
    ob_start();
    var_dump(...$args);
    return ob_get_clean();
}

/**
 * Использовать более говорливую отладку в логах
 * @return bool
 */
function is_verbose_debug(string $mode = "")
{
    $currentTalkativeModes = [
        "classLoader" => false,
        "sql" => false,
        "orm" => false,
        "moodle" => true,
        "prefix_fileline" => true,
    ];
    if ($mode == "") {
        return all($currentTalkativeModes);
    } else {
        return (bool) ($currentTalkativeModes[$mode] ?? false);
    }
}

/**
 * Проверяет, чтобы все элементы массива/итератора были истинны
 * @param \Traversable|array|object $traversable
 * @return bool Возвращает `true` если абсолютно все элементы приводятся к `true`, иначе `false`
 */
function all($traversable)
{
    foreach ($traversable as $value) {
        if (!$value) {
            return false;
        }
    }
    return true;
}

/**
 * Проверяет, чтобы хотя-бы один элемент массива/итератора были истинен
 * @param \Traversable|array|object $traversable
 * @return bool Возвращает `true` если хотя-бы один элемент приводятся к `true`, иначе `false`
 */
function any($traversable)
{
    foreach ($traversable as $value) {
        if ($value) {
            return true;
        }
    }
    return false;
}

/**
 * Дамп переменной в /debug_print.log в корне сайта
 * @param array $args Данные для дампа
 * @return void
 */
function debug_print(...$args)
{
    $result = [];
    $dumpFunction = [
        'var_dump' => 'var_dump_return',
        'var_export' => function($var) {
            return var_export($var, true);
        }
    ][(defined('CODERAPERS_DEBUG_VAR_DUMP') ? constant('CODERAPERS_DEBUG_VAR_DUMP') : 'var_export')] ?? 'var_export';
    foreach ($args as $arg) {
        $result[] = is_scalar($arg) ? print_r($arg, true) : $dumpFunction($arg);
    }
    $caller = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
    $caller = $caller[0];
    $file = $caller['file'] ?? '';
    $line = isset($caller['line']) ? ":$caller[line]" : '';
    $data = join(" ", $result) . (is_verbose_debug("prefix_fileline") ? PHP_EOL . "    >>> $file$line" . PHP_EOL : "") . PHP_EOL;
    $printMode = explode(',', strtolower(defined('CODERAPERS_DEBUG_PRINT_MODE') ? constant('CODERAPERS_DEBUG_PRINT_MODE') : 'file'));
    if (in_array('file', $printMode)) {
        file_put_contents((php_sapi_name() != 'cli' ? $_SERVER['DOCUMENT_ROOT'] : dirname($_SERVER['argv'][0])) . "/debug_print.log", $data, FILE_APPEND);
    }
    if (in_array('console', $printMode)) {
        echo $data;
    }
}

/**
 * Печать в отладочный вывод текущего стека
 * @param bool $return Получить трассировку стека в результат функции, а не выводить в лог. По умолчанию `false`.
 * @return string|null
 */
function debug_print_stack(bool $return = false) {
    ob_start();
    debug_print_backtrace();
    $result = ob_get_contents();
    ob_end_clean();
    if ($return) {
        return $result;
    } else {
        debug_print($result);
        return null;
    }
}

/**
 * Выводит в дамп имя файла класса переданного объекта (или метода класса)
 * @param mixed $objectOrClassName Объект или имя класса
 * @param bool $return Return result or dump it to log file
 * @return string
 */
function debug_class_filename($objectOrClassName, bool $return = false)
{
    if (!(is_object($objectOrClassName) || is_string($objectOrClassName))) {
        $e = new \InvalidArgumentException("Передана откровенная шляпа: " . var_export($objectOrClassName, true));
        debug_print("$e");
    }
    if (is_string($objectOrClassName) && !class_exists($objectOrClassName)) {
        debug_print("Class '$objectOrClassName' filename not found!");
        return "";
    }
    $refl = new \ReflectionClass($objectOrClassName);
    if ($return) {
        return $refl->getFileName() . ':' . $refl->getStartLine();
    } else {
        $class = $refl->getName();
        debug_print("Class '$class' filename: " . $refl->getFileName() . ':' . $refl->getStartLine());
        return "";
    }
}

/**
 * Выводит в дамп имя файла класса переданного объекта (или метода класса) и названия метода
 * @param mixed $objectOrClassName Объект или имя класса
 * @param string $methodName Имя метода
 * @param bool $return Return result or dump it to log file
 * @return string
 */
function debug_method_filename($objectOrClassName, string $methodName, bool $return = false)
{
    if (!(is_object($objectOrClassName) || is_string($objectOrClassName))) {
        $e = new \InvalidArgumentException("Передана откровенная шляпа: " . var_export($objectOrClassName, true));
        debug_print("$e");
    }
    if (is_string($objectOrClassName) && !class_exists($objectOrClassName)) {
        debug_print("Class '$objectOrClassName' filename not found!");
        return "";
    }
    $refl = (new \ReflectionClass($objectOrClassName))->getMethod($methodName);
    if ($return) {
        return $refl->getFileName() . ':' . $refl->getStartLine();
    } else {
        $method = "$refl->class::$refl->name";
        debug_print("Method '$method' filename: " . $refl->getFileName() . ':' . $refl->getStartLine());
        return "";
    }
}

/**
 * Выводит в дамп имя класса переданного объекта
 * @param callable $functionName Function name or callable
 * @param bool $return Return result or dump it to log file
 * @return string Return result or dump it to log file
 */
function debug_function_filename($functionName, bool $return = false)
{
    if (!is_string($functionName) || !function_exists($functionName)) {
        $e = new \InvalidArgumentException("Передана откровенная шляпа: " . var_export($functionName, true));
        debug_print("$e");
    }
    $refl = new \ReflectionFunction($functionName);
    if ($return) {
        return $refl->getFileName() . ':' . $refl->getStartLine();
    } else {
        debug_print("Function filename: " . $refl->getFileName() . ':' . $refl->getStartLine());
        return "";
    }
}

/**
 * Отправка вывода в консоль браузера (DevTools)
 * @param array $args Аргументы для вывода. Обратите внимание, что все аргументы должны нормально кодироваться в JSON.
 * @return void
 */
function debug_print_console(...$args)
{
    if (defined("PRODUCTION") && constant("PRODUCTION")) return;
    ?><script language="javascript" class="self-destruct">
    console.log.apply(console, <?php echo json_encode($args, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>);
    </script><?php
}

/**
 * Получить отформатированную трассировку стека
 * @return bool|string
 */
function get_backtrace(): string
{
    ob_start();
    debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5);
    return ob_get_clean();
}

function check_php_syntax(string $code)
{
    token_get_all("$code", TOKEN_PARSE);
    return true;
}

function microtime_diffs(array $microtimes): array {
    if (count($microtimes) < 2) {
        return [];
    }
    for ($i = 0; $i < count($microtimes) - 1; $i++) {
        $microtimes[$i] = $microtimes[$i + 1] - $microtimes[$i];
    }
    array_pop($microtimes);
    return $microtimes;
}

if (!function_exists('str_starts_with')) {
    /**
     * Проверяет, начинается ли строка с заданной подстроки
     * Выполняет проверку с учётом регистра, указывающую, начинается ли `haystack` с подстроки `needle`.
     *
     * @param string $haystack Строка для поиска.
     * @param string $needle Подстрока для поиска в `haystack`.
     * @return bool Возвращает `true` , если `haystack` начинается с `needle`, `false` в противном случае.
     */
    function str_starts_with(string $haystack, string $needle): bool {
        return mb_substr($haystack, 0, mb_strlen($needle)) == $needle;
    }
}