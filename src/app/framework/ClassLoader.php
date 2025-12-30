<?php
namespace app\framework;

/**
 * Класс ленивого объекта
 * 
 * @template T of object
 */
class LazyObject {

    /**
     * Конструктор типа
     * @param class-string<T> $className Имя класса
     * @param array $constructArgs Аргументы конструктора
     */
    public function __construct(public string $className, public array $constructArgs = []) {}

    /**
     * Создать экземпляр из данных о конструкторе ленивого объекта
     * @return T
     */
    public function create(): object {
        return new $this->className(...$this->constructArgs);
    }
}

/**
 * Автозагрузчик классов
 */
class ClassLoader {
    /**
     * Путь до сканирования классов
     */
    const PATH = __DIR__ . '/..';

    /**
     * Ассоциативный массив назначенных пространства имен к путям на диске
     * @var array
     */
    private static array $namespaces = [];

    /**
     * Загрузить класс из файла
     * @param class-string $class
     * @return bool Возвращает `true` - если класс загружен, иначе возвращает `false`.
     */
    public static function loadClass(string $class): bool {
        $namespace = get_class_namespace($class);
        if (isset(self::$namespaces[$namespace])) {
            $filename = FRAMEWORK_DIR_REALPATH . '/' . self::$namespaces[$namespace] . '/' . str_replace('\\', '/', $class) .  ".php";
        } else {
            $filename = FRAMEWORK_DIR_REALPATH . '/' . str_replace('\\', '/', $class) .  ".php";
        }
        $filename = str_replace(DIRECTORY_SEPARATOR . DIRECTORY_SEPARATOR, DIRECTORY_SEPARATOR, str_replace('/', DIRECTORY_SEPARATOR, $filename));
        if (is_file($filename)) {
            try {
                require_once $filename;
            } catch (\ParseError $ex) {
                fatal_error_render($ex);
                exit;
            }
            if (class_exists($class, false) || enum_exists($class, false) || interface_exists($class, false) || trait_exists($class, false)) {
                return true;
            }
        }
        $ex = new \Exception("Coundn't load class '$class' by file '$filename'");
        debug_print("$ex");
        return false;
    }

    /**
     * Установить путь для определенного пространства имен
     * @param string $namespace Пространство имен PHP
     * @param ?string $path Путь до папки. Если передана строка, то будет назначен новый путь, если передано `null` - привязка будет удалена
     * @return void
     */
    public static function setNamespacePath(string $namespace, ?string $path): void {
        $namespace = trim($namespace);
        if ($path !== null) {
            self::$namespaces[$namespace] = "$path";
        } elseif (isset(self::$namespaces[$namespace])) {
            unset(self::$namespaces[$namespace]);
        }
    }

    /**
     * Установить пути для определенных пространств имен
     * @param array $assocNamespacePathes Ассоциативный массив в котором в ключе задано пространство имен, а в значении путь до папки на диске.
     * @return void
     */
    public static function setNamespacePathes(array $assocNamespacePathes): void {
        foreach ($assocNamespacePathes as $namespace => $path) {
            static::setNamespacePath($namespace, $path);
        }
    }

    /**
     * Получить путь до пространства имен, если он назначен.
     * @param string $namespace Пространство имен PHP.
     * @return ?string Возвращает путь до папки пространства имен. Если связь не настроена, то возвращается `null`.
     */
    public static function getNamespacePath(string $namespace): ?string {
        return self::$namespaces[trim($namespace)] ?? null;
    }

    /**
     * Получить имя пространства имен движка
     * @return string
     */
    public static function getFrameworkNamespace(): string {
        return __NAMESPACE__;
    }
}