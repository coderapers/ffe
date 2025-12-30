<?php
namespace app\framework\system\view;

use app\framework\system\interfaces\ReflectionProcessable;
use app\framework\system\web\Controller;
use Attribute;
use BadMethodCallException;
use ReflectionClass;
use ReflectionMethod;
use TypeError;

#[Attribute(Attribute::TARGET_METHOD)]
/**
 * Класс элемента меню. Может вызываться как атрибут метода контроллера
 */
class MenuItem extends Menu implements ReflectionProcessable {

    /**
     * URI для меню
     * @var string
     */
    public string $url;

    /**
     * Конструктор пункта меню
     * @property string $key Ключ меню
     * @param string $title Заголовок меню
     * @param array|string|null $controllerMethodOrUrl Метод контроллера в формате массива-колбэка PHP, или адрес URL
     * @param array $parameters Параметры, передаваемые в URL запроса
     * @param string $cssClass CSS-класс
     * @param array $data Массив `data-*` HTML-атрибутов
     * @throws BadMethodCallException Выбрасывает исключение `BadMethodCallException`, если формат метода контроллера не подходит под нотацию массива-колбэка PHP.
     */
    public function __construct(string $key, string $title, array|string|null $controllerMethodOrUrl = null, public array $parameters = [], string $cssClass = '', array $data = []) {
        $this->key = trim($key);
        $this->title = $title;
        $this->cssClass = $cssClass;
        $this->data = $data;
        if (is_array($controllerMethodOrUrl) && (count($controllerMethodOrUrl) == 2) && is_string($controllerMethodOrUrl[1])) {
            $this->setControllerMethod($controllerMethodOrUrl, $parameters);
        } elseif (is_string($controllerMethodOrUrl)) {
            $this->url = $controllerMethodOrUrl;
        }
    }

    /**
     * Выбросить исключение `BadMethodCallException`
     * @throws BadMethodCallException
     * @return never
     */
    private function throwBadMethodCallException(): never {
        throw new BadMethodCallException("Incorrect menu item controller method or url argument");
    }

    public function setControllerMethod(array $controllerMethod, ?array $parameters): static {
        if (is_array($controllerMethod) && (count($controllerMethod) == 2) && is_string($controllerMethod[1])) {
            $class = is_object($controllerMethod[0]) ? get_class($controllerMethod[0]) : "$controllerMethod[0]";
            if (is_subclass_of($class, Controller::class)) {
                $this->url = $class::methodURL([$class, $controllerMethod[1]], $parameters !== null ? $parameters : $this->parameters);
                return $this;
            }
            $this->throwBadMethodCallException();
        }
        $this->throwBadMethodCallException();
    }

    public function processReflection(ReflectionClass|ReflectionMethod $refl) {
        if ($refl instanceof ReflectionMethod) {
            $method = [$refl->getDeclaringClass()->getName(), $refl->getName()];
            $this->setControllerMethod($method, null);
            return $this;
        } else {
            return new TypeError("Processing reflection of menu item by ReflectionClass is not allowed");
        }
    }
}