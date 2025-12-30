<?php
namespace app\framework\system\common;

use app\framework\ClassLoader;
use app\framework\system\Application;
use app\framework\system\exceptions\ClassNotFoundException;
use app\framework\system\interfaces\{Closeable, LogInterface};

/**
 * Класс-одиночка для делегирования сообщений каналам логирования
 */
class Log implements LogInterface, Closeable {

    /**
     * Тип сообщения: простой текст
     * @var int
     */
    const TEXT = 0;

    /**
     * Тип сообщения: информационное
     * @var int
     */
    const INFO = 1;

    /**
     * Тип сообщения: предупреждение
     * @var int
     */
    const WARNING = 2;

    /**
     * Тип сообщения: ошибка
     * @var int
     */
    const ERROR = 3;

    /**
     * Тип сообщения: начало вложенной группы
     * @var int
     */
    const GROUP = 4;

    /**
     * Тип сообщения: конец вложенной группы
     * @var int
     */
    const GROUP_END = 5;

    /**
     * Тип сообщения: отладочное
     * @var int
     */
    const DEBUG = 6;

    /**
     * Экземпляр канала логирования
     * @var LogInterface
     */
    private static ?LogInterface $instance;

    /**
     * Получить экземпляр логгера
     * @return LogInterface
     */
    public static function getInstance(): LogInterface {
        return self::$instance ?? self::$instance = self::loadInstance();
    }

    private static function loadInstance(): LogInterface {
        $app = Application::get();
        $driver = trim($app->config->logsDriverClass ?? 'Log');
        $source = trim($app->config->logsSource ?? '');
        $class = ClassLoader::getFrameworkNamespace() . '\\loggers\\' . $driver;

        /**
         * @var LogInterface
         */
        $instance = null;

        try {
            if (class_exists($class)) {
                $instance = new $class($source);
            } else {
                throw new ClassNotFoundException("Class '$class' not found");
            }
        } catch (\Throwable $ex) {
            $instance = new self('');
        }
        return $instance;
    }

    /**
     * Вспомогательная функция, которая возвращает отформатированное текущее время по формату `Y-m-d-H.i.s.`
     * @return string
     */
    public static function peekTime(): string {
        return (new \DateTime())->format("Y-m-d-H.i.s.u");
    }

    /**
     * Вспомогательная функция, которая возвращает отформатированное текущее время по формату `Y-m-d-H.i.s.`
     * @return string
     */
    public static function peekDay(): string {
        return (new \DateTime())->format("Y-m-d");
    }

    /**
     * Получить текстовое представление по номеру кода сообщения
     * @param int $code Код сообщения
     * @return string
     */
    public static function getMessageCode(int $code): string {
        return ["TEXT", "INFO", "WARNING", "ERROR", "GROUP"][$code];
    }

    /**
     * Инспектирование переменной в лог
     * @param mixed $val Значение переменной
     * @param int $printGlobals Режим дампа стандартных глобальных массивов:
     *   `1` - выводятся массивы $_SERVER, $argv
     *   `2` - выводятся массивы $_ENV, $_SERVER, $argv 
     *   `3` - выводятся все доступные глобальные переменные (не рекомендуется)
     *   Иначе - глобальные массивы не выводятся
     */
    public static function inspect($val, int $printGlobals = 0) {
        $array = [var_export($val, true)];
        if ($printGlobals == 3) $array []= var_export(["GLOBALS" => $GLOBALS], true);
        if ($printGlobals == 2) $array []= var_export(["_ENV" => $_ENV, "_SERVER" => $_SERVER, "argv" => $GLOBALS["argv"] ?? null], true);
        if ($printGlobals == 1) $array []= var_export(["_SERVER" => $_SERVER, "argv" => $GLOBALS["argv"] ?? null], true);
        self::getInstance()->write(0, $array);
        return $val;
    }

    /**
     * Вывод текстового сообщения в лог
     * @param array $data Данные
     * @return void
     */
    public static function out(...$data): void {
        self::getInstance()->write(self::TEXT, get_representations($data));
    }

    /**
     * Вывод информационного сообщения в лог
     * @param array $data Данные
     * @return void
     */
    public static function info(...$data): void {
        self::getInstance()->write(self::INFO, get_representations($data));
    }

    /**
     * Вывод сообщения с предупреждением в лог
     * @param array $data Данные
     * @return void
     */
    public static function warning(...$data): void {
        self::getInstance()->write(self::WARNING, get_representations($data));
    }

    /**
     * Вывод сообщения с ошибкой в лог
     * @param array $data Данные
     * @return void
     */
    public static function error(...$data): void {
        self::getInstance()->write(self::ERROR, get_representations($data));
    }

    /**
     * Вывод сообщения в лог и начало группировки сообщений
     * @param array $data Данные
     * @return void
     */
    public static function group(...$data): void {
        self::getInstance()->write(self::GROUP, get_representations($data));
    }

    /**
     * Завершение группировки сообщений
     * @return void
     */
    public static function groupEnd(): void {
        self::getInstance()->write(self::GROUP_END, []);
    }

    /**
     * Вывод отладочного сообщения в лог
     * @param array $data Данные
     * @return void
     */
    public static function debug(...$data): void {
        self::getInstance()->write(self::DEBUG, get_representations($data));
    }

    /**
     * Вывод информации об ислючении в лог
     * @param \Throwable $exception Экземпляр исключения
     * @param int $printGlobals Режим дампа стандартных глобальных массивов:
     *   `1` - выводятся массивы $_SERVER, $argv
     *   `2` - выводятся массивы $_ENV, $_SERVER, $argv 
     *   `3` - выводятся все доступные глобальные переменные (не рекомендуется)
     *   Иначе - глобальные массивы не выводятся
     */
    public static function exception(\Throwable $exception, int $printGlobals = 0): void {
        $array = ["$exception"];
        if ($printGlobals == 3) $array []= var_export(["GLOBALS" => $GLOBALS], true);
        if ($printGlobals == 2) $array []= var_export(["_ENV" => $_ENV, "_SERVER" => $_SERVER, "argv" => $GLOBALS["argv"]], true);
        if ($printGlobals == 1) $array []= var_export(["_SERVER" => $_SERVER, "argv" => $GLOBALS["argv"]], true);
        self::getInstance()->write(self::ERROR, $array);
    }

    /**
     * Текущий источник для лога
     * @var string
     */
    public string $source;

    /**
     * Значение сущности источника лога
     * @var string
     */
    public string $entity;

    /**
     * Текущий уровень вложенности
     * @var int
     */
    private int $groupLevel = 0;

    /**
     * Ссылка на файл
     * @var 
     */
    private $file;

    /**
     * Имя текущего открытого файла
     * @var string
     */
    public readonly string $filename;

    /**
     * Конструктор простого файлового канала логирования
     * @param string $source Путь к файлу на диске.
     */
    public function __construct(string $source = "") {
        $this->source = $source;
        $this->entity = self::peekDay();
        $this->filename = normalize_file_path(FRAMEWORK_DIR_REALPATH . "/{$this->source}/{$this->entity}.log");
        $this->file = fopen($this->filename, "a");
        \APP->registerCloseable($this);
    }

    /**
     * Получить источник логирования
     * @return string
     */
    public function getSource(): string {
        return $this->source;
    }

    /**
     * Получить сущность источника логирования
     * @return string
     */
    public function getSourceEntity(): string {
        return $this->source;
    }

    /**
     * Признак доступности канала логирования. Для файлов - всегда `true`
     * @return bool
     */
    public function isAvailable(): bool {
        return true;
    }

    /**
     * Признак того, что канал логирования успешно подключен и работает. Для файлов - проверка того, что файл открыт
     * @return bool
     */
    public function isWork(): bool {
        return ($this->file);
    }

    /**
     * Получить текущее значение вложенности лога
     * @return int
     */
    public function getGroupLevel(): int {
        return $this->groupLevel;
    }

    /**
     * @inheritDoc
     */
    public function write(int $code, array $data): bool {
        if ($code == self::GROUP_END) {
            if ($this->groupLevel > 0) $this->groupLevel--;
            return (bool) $this->file;
        }
        if (!is_positive_constant("DEBUG_VERBOSE") && ($code == self::DEBUG)) {
            return (bool) $this->file;
        }
        fwrite($this->file, "[" . self::peekTime() .  "][" . self::getMessageCode($code) . "]" . str_repeat("\t", $this->groupLevel) . ' ' . @implode(" ", $data) . "\n");
        if ($code == self::GROUP) $this->groupLevel++;
        return (bool) $this->file;
    }

    /**
     * Закрыть экземпляр лога
     * @return void
     */
    public function close(): void {
        fclose($this->file);
    }
}