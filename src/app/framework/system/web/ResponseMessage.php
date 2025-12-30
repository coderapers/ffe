<?php
namespace app\framework\system\web;

use app\framework\system\exceptions\AlreadyProcessedException;
use app\framework\system\interfaces\Prepareable;
use app\framework\system\interfaces\Renderable;

/**
 * Класс HTTP-сообщения
 */
class ResponseMessage implements Renderable {

    /**
     * Отправленный HTTP-код ответа
     * @var 
     */
    private ?int $sendedHttpCode = null;

    /**
     * Отправленный HTTP-статус ответа
     * @var string
     */
    private string $sendedHttpStatus = '';

    /**
     * Отправленный объект отрисовки
     * @var
     */
    private ?Renderable $sendedRenderable = null;

    /**
     * Текущий HTTP-код ответа
     * @var 
     */
    public ?int $httpCode = null;

    /**
     * Текущее содержимое для отправки
     * @var 
     */
    public $content = null;

    /**
     * Отправить содержимое как есть
     * @var bool
     */
    public bool $isRaw = false;

    /**
     * HTTP-заголовки ответа
     * @var array<string, string|string[]|null>
     */
    public array $headers = [];

    /**
     * Исходящие кукис
     * @var array<Cookie|null>
     */
    private array $cookies = [];

    /**
     * Получить Cookies: все или по имени
     * @param mixed $name
     * @return array|Cookie|null
     */
    public function getCookies(?string $name = null): array|Cookie|null {
        return $name === null ? $this->cookies : ($this->cookies[$name] ?? null);
    }

    /**
     * Установить Cookie по имени
     * @param string $name Имя Cookie
     * @param Cookie $cookie Объект Cookie
     * @return static
     */
    public function setCookies(string $name, Cookie $cookie): static {
        $this->cookies[$name] = $cookie;
        return $this;
    }

    /**
     * Установить признак того, что требуется отправить содержимое как есть
     * @param bool $rawMode
     * @return static
     */
    public function sendRawBody(bool $rawMode = true): static {
        $this->isRaw = $rawMode;
        return $this;
    }

    /**
     * Удалить Cookies по имени
     * @param string $name
     * @return static
     */
    public function removeCookies(string $name): static {
        if (isset($this->cookies[$name])) {
            unset($this->cookies[$name]);
        }
        return $this;
    }

    /**
     * Уничтожить Cookies на клиенте
     * @param string $name
     * @return static
     */
    public function purgeCookies(string $name): static {
        $this->cookies[$name] = null;
        return $this;
    }

    /**
     * Уничтожить все Cookies на клиенте
     * @return static
     */
    public function purgeAllCookies(): static {
        foreach (array_keys(request()->getCookies()) as $name) {
            $this->cookies[$name] = null;
        }
        return $this;
    }

    /**
     * Установить содержимое
     * @param mixed $content
     * @return static
     */
    public function setContent($content): static {
        $this->content = $content;
        return $this;
    }

    /**
     * Получить отправленный MIME-тип (тип контента)
     * @return string
     */
    public function getSendedContentType(): string {
        $contentType = $this->headers['Content-Type'];
        if (is_array($contentType)) {
            $contentType = array_slice($contentType, -1, 1);
            $contentType = "$contentType";
        }
        $contentType = strtolower(explode(';', trim($contentType), 2)[0]);
        return $contentType;
    }

    /**
     * Получить отправленный HTTP-код ответа
     * @return int
     */
    public function getSendedHttpCode(): int {
        $content = $this->content;
        if (($content !== null) && is_a($content, self::class)) {
            /**
             * @var static $content
             */

            $result = $content->getSendedHttpCode();
        } else {
            $result = $this->sendedHttpCode ?? 200;
        }
        return $result;
    }

    /**
     * Получить отправленный текст статуса HTTP-ответа
     * @return string
     */
    public function getSendedHttpStatusText(): string {
        $content = $this->content;
        if (($content !== null) && is_a($content, self::class)) {
            /**
             * @var static $content
             */

            $result = $content->getSendedHttpStatusText();
        } else {
            $result = $this->sendedHttpStatus ?? Response::getHttpStatusMessage($this->getSendedHttpCode());
        }
        return $result;
    }

    /**
     * Установить HTTP-заголовок ответа
     * @param string $httpHeader Название заголовка
     * @param string $value Значение
     * @return static
     */
    public function setHeader(string $httpHeader, string $value): static {
        $this->headers[$httpHeader] = $value;
        return $this;
    }

    /**
     * Установить тип контента для отправки
     * @param string $mimeType
     * @param mixed $charset
     * @return static
     */
    public function setContentType(string $mimeType, ?string $charset = 'utf-8'): static {
        $mimeType = trim($mimeType);
        $contentType = explode('/', $mimeType, 2);
        if (($contentType[0] == 'text') && ($charset !== null)) {
            $mimeType .= '; charset=' . trim($charset);
        }
        $this->setHeader('Content-Type', $mimeType);
        return $this;
    }

    /**
     * Установить HTTP-код для отправки
     * @param int $httpCode
     * @return static
     */
    public function setHttpCode(int $httpCode): static {
        $this->httpCode = $httpCode;
        return $this;
    }

    /**
     * Удалить установленный код HTTP-ответа
     * @return static
     */
    public function unsetHttpCode(): static {
        $this->httpCode = null;
        return $this;
    }

    /**
     * Удалить заголовок HTTP
     * @param string $httpHeader
     * @return static
     */
    public function removeHeader(string $httpHeader): static {
        if (isset($this->headers[$httpHeader])) {
            unset($this->headers[$httpHeader]);
        }
        return $this;
    }

    /**
     * Добавить заголовок HTTP
     * @param string $httpHeader
     * @param string $value
     * @return static
     */
    public function addHeader(string $httpHeader, string $value): static {
        if (!isset($this->headers[$httpHeader])) {
            $this->headers[$httpHeader] = $value;
        } elseif (is_array($this->headers[$httpHeader])) {
            $this->headers[$httpHeader] []= $value;
        } else {
            $this->headers[$httpHeader] = [$this->headers[$httpHeader], $value];
        }
        return $this;
    }

    /**
     * Получить стандартные HTTP-заголовки
     * @return string[]
     */
    public static function getDefaultHttpHeaders(): array {
        return ['Content-Type' => 'text/html; charset=utf-8'];
    }

    /**
     * Отправить HTTP-сообщение на клиент
     * @throws AlreadyProcessedException Выбрасывает исключение `AlreadyProcessedException`, если заголовки уже были отправлены.
     * @return void
     */
    public function render(): void {
        if (($this->content !== null) && is_a($this->content, self::class)) {
            $this->content->render();
            return;
        }
        if (headers_sent()) {
            throw new AlreadyProcessedException("Headers already sent");
        }
        $sendingRenderable = ($this->isRaw ? $this->content : static::wrapValueToView($this->content === null ? '' : $this->content));
        if (is_subclass_of($sendingRenderable, Prepareable::class)) {
            $sendingRenderable->prepare();
        }
        $httpCode = $this->httpCode ?? 200;
        $httpStatus = trim(Response::getHttpStatusMessage($httpCode));
        $sendedHttpCode = $httpCode;
        $sendedHttpStatus = $httpStatus;
        header("Status: $httpCode $httpStatus");
        $headers = static::injectSetCookieHeaders($this->cookies, array_merge(static::getDefaultHttpHeaders(), $this->headers));
        $headers = static::buildHttpHeaders($headers);
        foreach ($headers as $header) {
            header("$header");
        }
        if ($this->isRaw) {
            echo $sendingRenderable;
            $this->sendedRenderable = null;
        } else {
            render($sendingRenderable);
            $this->sendedRenderable = $sendingRenderable;
        }
        $this->sendedHttpCode = $sendedHttpCode;
        $this->sendedHttpStatus = $sendedHttpStatus;
    }

    /**
     * Обрамить контент в представление или документ для отправки
     * @param mixed $value
     * @return JsonDocument|object|Renderable
     */
    public static function wrapValueToView($value): Renderable {
        if (is_object($value)) {
            if (is_subclass_of($value, Renderable::class)) {
                return $value;
            }
        }
        return (new JsonDocument())->setJSON($value);
    }

    /**
     * Добавить кукис в массив заголовков
     * @param array $cookies
     * @param array<string, string|string[]|null> $headers Массив HTTP-заголовков
     * @return array<string, string|string[]|null> Возвращает массив HTTP-заголовков
     */
    public static function injectSetCookieHeaders(array $cookies, array $headers = []): array {
        foreach ($cookies as $key => $cookie) {
            if (is_a($cookie, Cookie::class)) {
                array_inject_multivalue_ref($headers, "Set-Cookie", $cookie->stringify($key));
            }
        }
        return $headers;
    }

    /**
     * Получить подготовленные к выводу в функию `header()` массив строк с HTTP-заголовками
     * @param array<string, string|string[]|null> $assocHeaders HTTP-заголовки ответа
     * @return string[]
     */
    public static function buildHttpHeaders(array $assocHeaders): array {
        $result = [];
        foreach ($assocHeaders as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $arrayValue) {
                    $result []= "$key: $arrayValue";
                }
            } else {
                $result []= "$key: $value";
            }
        }
        return $result;
    }
}