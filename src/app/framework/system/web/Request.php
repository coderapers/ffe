<?php
namespace app\framework\system\web;

use app\framework\system\common\RequestMethod;
use ArrayAccess;

/**
 * Объект HTTP-запроса
 * 
 * @method bool isGET() - Проверить что метод HTTP-запроса является GET
 * @method bool isPOST() - Проверить что метод HTTP-запроса является POST
 * @method bool isPUT() - Проверить что метод HTTP-запроса является PUT
 * @method bool isPATCH() - Проверить что метод HTTP-запроса является PATCH
 * @method bool isDELETE() - Проверить что метод HTTP-запроса является DELETE
 * @method bool isHEAD() - Проверить что метод HTTP-запроса является HEAD
 * @method bool isOPTIONS() - Проверить что метод HTTP-запроса является OPTIONS
 * @method bool isCONNECT() - Проверить что метод HTTP-запроса является CONNECT
 * @method bool isTRACE() - Проверить что метод HTTP-запроса является TRACE
 */
class Request implements ArrayAccess {
    /**
     * Текущий метод запроса
     * @var RequestMethod
     */
    public RequestMethod $method = RequestMethod::GET;

    /**
     * Текущий URI запроса: то, что идет после `/`
     * @var string
     */
    public string $uri = '';

    /**
     * Значение PHP_SELF
     * @var string
     */
    public string $phpSelf = '';

    /**
     * Реально переданный клиентом метод HTTP-запроса
     * @var string
     */
    public readonly string $realHttpMethod;

    /**
     * Является ли запрос HTTPs?
     * @var bool
     */
    public readonly bool $isHTTPS;

    /**
     * Ассоциативный массив заголовков
     * @var array
     */
    public readonly array $headers;

    /**
     * Ассоциативный массив переданных Cookies
     * @var array
     */
    public readonly array $cookies;

    /**
     * Получить Cookies: все или по имени
     * @param mixed $name
     * @return array|Cookie|null
     */
    public function getCookies(?string $name = null): array|Cookie|null {
        return $name === null ? $this->cookies : ($this->cookies[$name] ?? null);
    }

    /**
     * Защищенный конструктор
     */
    protected final function __construct() {
        $this->realHttpMethod = strtoupper(trim($_SERVER['REQUEST_METHOD']));
        $this->isHTTPS = (isset($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] === 'https') || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $this->method = enum_instance_by_name(RequestMethod::class, $this->realHttpMethod);
        $this->uri = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
        $this->headers = getallheaders();
        $this->cookies = $_COOKIE;
        $this->phpSelf = $_SERVER['PHP_SELF'];
    }

    /**
     * Получить текущий объект HTTP-запроса
     * @return static
     */
    public final static function getCurrent(): static {
        static $cached;
        if (!isset($cached)) {
            $cached = new static();
        }
        return $cached;
    }

    /**
     * Получить данные запроса в зависимости от метода запроса
     * @return string[]
     */
    public function data(): array {
        return $this->method == RequestMethod::POST ? $_POST : $_GET;
    }

    /**
     * Получить текущую схему запроса: `http` или `https`.
     * @return string
     */
    public function getRequestScheme(): string {
        return $this->isHTTPS ? 'https' : 'http';
    }

    /**
     * Получить входящие данные кукис
     * @return string[]
     */
    public function getCookiesData(): array {
        return $_COOKIE;
    }

    /**
     * Сравнить, подходит ли метод под переданный в запросе
     * @param string $httpMethod Метод для сравнения
     * @return bool
     */
    public function isMethodEquals(string $httpMethod): bool {
        return strtoupper($this->method->name) == strtoupper(trim($httpMethod));
    }

    /**
     * Магический метод для проверки условий запроса
     * @param mixed $method
     * @param mixed $args
     * @throws \BadMethodCallException Выбрасывает исключение `\BadMethodCallException` если не один магический метод не подошел
     * @return bool
     */
    public function __call($method, $args) {
        if (str_starts_with($method, 'is')) {
            return $this->isMethodEquals(substr($method, 2));
        }
        $class = static::class;
        throw new \BadMethodCallException("Method '$class::$method()' not found");
    }

    /**
     * Проверяет, имеются ли данные в запросе с данным ключом
     * @param mixed $key
     * @return bool
     */
    public function offsetExists(mixed $key): bool {
        return isset($this->data()["$key"]);
    }

    /**
     * Получить данные из запроса по ключу
     * @param mixed $key
     * @return string|null
     */
    public function offsetGet(mixed $key): mixed {
        return $this->data()["$key"] ?? null;
    }

    /**
     * Установить данные в запросе. Не используется.
     * @param mixed $key
     * @param mixed $value
     * @return void
     */
    public function offsetSet(mixed $key, mixed $value): void {}

    /**
     * Удалить данные из запроса. Не используется.
     * @param mixed $key
     * @return void
     */
    public function offsetUnset(mixed $key): void {}

}