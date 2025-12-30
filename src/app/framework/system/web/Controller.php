<?php
namespace app\framework\system\web;

use app\framework\acl\annotations\AuthorizationRequired;
use app\framework\acl\annotations\HttpMethods;
use app\framework\system\Application;
use app\framework\system\exceptions\{LoginRequiredException, NotFoundException, NotImplementedException, SecurityException, UndefinedArgumentException};
use app\framework\system\view\{MenuGroup, MenuItem};
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;

/**
 * Абстрактный класс контроллера
 */
abstract class Controller {

    /**
     * Список разрешенных HTTP-методов
     * @var array
     */
    const ALLOWED_HTTP_METHODS = ['get', 'head', 'post', 'put', 'delete'];

    /**
     * Суффикс изначального метода вызова контроллера
     * @var string
     */
    public string $initialMethodSuffix = '';

    /**
     * Имя метода, который был избран для выполнения действия
     * @var string
     */
    private static string $executingMethod = '';

    /**
     * Получить имя метода контроллера по имени поддействия контроллера
     * @param string $subactionName Название поддействия: та часть адреса, которая идет после `имя-контроллера/<имя-поддействия>`
     * @param ?string $httpMethod HTTP-метод используемый для вывода
     * @return string
     */
    public static function getNativeMethodForAction(string $subactionName, ?string $httpMethod = null) {
        if ($httpMethod === null) {
            $httpMethod = static::ALLOWED_HTTP_METHODS[0];
        }
        $httpMethod = strtolower(trim($httpMethod));
        $camelCaseName = str_camel_case(trim($subactionName));
        $method = $httpMethod . '_' . $camelCaseName;
        return $method;
    }

    /**
     * Получить URL для корневного поддействия контроллера
     * @return string
     */
    public static function urlOfIndex() {
        return static::methodURL(static::getControllerHomeMethod());
    }

    /**
     * Выполнить действие
     * @param string $subactionName Имя поддействия (то, что идет после символа `/`)
     * @param mixed $httpMethod HTTP-метод для вызываемого поддействия
     * @return mixed
     */
    public function runAction(string $subactionName, ?string $httpMethod = null) {
        $httpUri = \APP->request->uri;
        if ((substr($httpUri, -1) == '/') && ($subactionName == '')) {
            $httpUri = substr($httpUri, 0, -1);
            $subactionName = 'index';
        }
        $realHttpMethod = \APP->request->method->name;
        $httpMethod = strtolower(trim($httpMethod));
        $initialIInfo = false;
        foreach ([$httpMethod, 'any'] as $httpMethod) {
            $method = static::getNativeMethodForAction($subactionName, $httpMethod);
            $info = "$realHttpMethod $httpUri -> " . static::class . '::' . $method;
            if ($initialIInfo === false) {
                $this->initialMethodSuffix = explode('_', $method, 2)[1];
                $initialIInfo = $info;
            }
            if (method_exists($this, $method)) {
                server_debug_console($info);
                return $this->checkAccessAndExecuteMethod($method, $_REQUEST, $httpMethod);
            }
        }
        foreach ([$httpMethod . '_', 'any_'] as $method) {
            if (method_exists($this, $method)) {
                $info = "$realHttpMethod $httpUri -> " . static::class . '::' . $method;
                server_debug_console($info);
                return $this->checkAccessAndExecuteMethod($httpMethod . '_', $_REQUEST, $httpMethod);
            }
        }
        throw (new NotFoundException("Page not found: $httpUri ($realHttpMethod)"))->setInformation($initialIInfo);
    }

    /**
     * Проверить возможность доступа к методу контроллера и выполнить действие, если разрешение есть.
     * @param string $methodName Имя метода контроллера
     * @param array $args Аргументы для передачи
     * @param mixed $httpMethod HTTP-метод для вызываемого поддействия
     */
    public function checkAccessAndExecuteMethod(string $methodName, array $args, string $httpMethod) {
        $refl = (new ReflectionClass($this))->getMethod($methodName);
        static::$executingMethod = static::class . '::' . $methodName;

        /**
         * @var ReflectionAttribute
         */
        $httpMethodsAttribute = $refl->getAttributes(HttpMethods::class)[0] ?? null;
        
        if ($httpMethodsAttribute !== null) {
            /**
             * @var HttpMethods
             */
            $instance = $httpMethodsAttribute->newInstance();

            if (!$instance->testHttpMethod()) {
                throw (new NotFoundException(_tr("HTTP method '<<0>>' for controller method '<<1>>' not allowed", [$httpMethod, static::$executingMethod . '()'])))->setInformation($this);
            }
        }
        if (self::isAuthorizationRequiredForReflection($refl)) {
            require_login();
        }
        if (self::tryAccessToController()) {
            try {
                return call_user_func_assoc([$this, $methodName], $args);
            } catch (UndefinedArgumentException $ex) {
                throw (new UndefinedArgumentException(_tr("Argument '<<0>>' mapping failed for method '<<1>>'", [$ex->information, static::$executingMethod . '()'])))->setInformation($ex->information);
            }
        }
    }

    /**
     * Преобразовать нотацию массива-колбэка PHP в URI для выполнения поддействия
     * @param array|string $urlOrControllerMethod Нотация массива-колбэка PHP: `[Controller::class, 'method_name']`
     *   - Допустимо передавать массив с именем класса контроллера и без имени метода вторым аргументом: тогда будет найден метод поддействия по умолчанию, как будто Вы вызываете `имя-контроллера/`
     * @param array $parameters Параметры для передачи в строку запроса URL
     * @param bool $ignoreUnknownMethod Признак того, что требуется игнорировать несуществующие методы
     * @return string
     */
    public static function methodURL(array|string $urlOrControllerMethod, array $parameters = [], bool $ignoreUnknownMethod = false) {
        if (is_array($urlOrControllerMethod) && (count($urlOrControllerMethod) == 1)) {
            if (method_exists(static::class, $urlOrControllerMethod[0])) {
                $urlOrControllerMethod = [static::class, $urlOrControllerMethod[0]];
            } else {
                $method = static::class . '::' . static::getControllerHomeMethod();
                throw (new NotImplementedException(_tr("Method '$method' not found")))->setInformation([static::class, $urlOrControllerMethod[0]]);
            }
        }
        if (is_array($urlOrControllerMethod) && (count($urlOrControllerMethod) == 2)) {
            if ($ignoreUnknownMethod || method_exists($urlOrControllerMethod[0], $urlOrControllerMethod[1])) {
                $urlOrControllerMethod[1] = explode('_', $urlOrControllerMethod[1], 2);
                $allowedMethods = array_merge(static::ALLOWED_HTTP_METHODS, ['any']);
                if (in_array($urlOrControllerMethod[1][0], $allowedMethods)) {
                    $urlOrControllerMethod[1] = $urlOrControllerMethod[1][1];
                    if ($urlOrControllerMethod[1] == 'index') {
                        unset($urlOrControllerMethod[1]);
                    }
                    $controllersNamespace = Response::getControllersNamespace();
                    if (str_starts_with($urlOrControllerMethod[0], $controllersNamespace)) {
                        $urlOrControllerMethod[0] = substr($urlOrControllerMethod[0], mb_strlen($controllersNamespace) + 1);
                    }
                    $controllerClassSuffix = Response::getControllerClassNameSuffix();
                    if (str_ends_with($urlOrControllerMethod[0], $controllerClassSuffix)) {
                        $urlOrControllerMethod[0] = substr($urlOrControllerMethod[0], 0, -mb_strlen($controllerClassSuffix));
                    }
                    foreach ($urlOrControllerMethod as &$value) {
                        $value = str_camelCase_to_kebab($value);
                    }
                    if ($urlOrControllerMethod[0][0] != '/') {
                        $urlOrControllerMethod[0] = '/' . $urlOrControllerMethod[0];
                    }
                    $urlOrControllerMethod = join('/', $urlOrControllerMethod);
                }
            } else {
                $method = count($urlOrControllerMethod) == 1 ? (static::class . '::' . $urlOrControllerMethod[0]) : $urlOrControllerMethod[0];
                throw (new NotImplementedException(_tr("Method '$method' not found")))->setInformation([static::class, $urlOrControllerMethod[0]]);
            }
        }
        if (is_array($urlOrControllerMethod)) {
            php_uname();
        }
        $result = str_camelCase_to_kebab($urlOrControllerMethod) . http_build_parameters($parameters);
        return $result;
    }

    /**
     * Метод, который вызывается при ошибке доступа к контроллеру
     * @param string $subactionName Имя поддействия
     * @param mixed $httpMethod HTTP-метод для вызываемого поддействия
     */
    public function onAccessNotAllowed(string $subactionName, ?string $httpMethod = null) {
        throw (new SecurityException(_tr("Access denied")))->setInformation($this);
    }

    /**
     * Получить URL страницы поддействия по имени метода контроллела
     * @param string $methodName Имя метода контроллера
     * @return string
     */
    public static function page(string $methodName = 'index'): string {
        return static::methodURL([static::class, "get_$methodName"]);
    }

    /**
     * Проверить, требуется ли проверка авторизации для переданного объекта отражения класса или метода класса
     * @param ReflectionClass|ReflectionMethod $refl Объект отражения
     * @return bool
     */
    private static function isAuthorizationRequiredForReflection(ReflectionClass|ReflectionMethod $refl): bool {
        /**
         * @var ReflectionAttribute[]
         */
        $attributes = $refl->getAttributes(AuthorizationRequired::class);

        if (count($attributes) > 0) {
            return $attributes[0]->getArguments()[0] ?? true;
        } else {
            $app = Application::get();
            return (bool) $app->config->loginRequired;
        }
    }

    /**
     * Проверить, что гостевой доступ к контроллеру разрешен
     * @return bool
     */
    public static function isGuestAccessAllowed(): bool {
        return self::isAuthorizationRequiredForReflection(new ReflectionClass(static::class));
    }

    /**
     * Попробовать получить доступ к контроллеру, основываясь на текущих правах пользователя
     * @return bool Возвращает `true`, если доступ получить удалось, иначе перенаправляет пользователя на страницу входа и возвращает `false`.
     */
    public static function tryAccessToController(): bool {
        $app = Application::get();
        if ($app->config->loginRequired) {
            if (!(static::isGuestAccessAllowed())) {
                require_login();
                return false;
            }
        }
        return true;
    }

    /**
     * Получить список доступных HTTP-методов для запуска действий
     * @return string[]
     */
    public static function avialableMethods(): array {
        $allowedMethods = array_merge(static::ALLOWED_HTTP_METHODS, ['any']);
        $result = [];

        /**
         * @var ReflectionMethod[]
         */
        $methods = (new ReflectionClass(static::class))->getMethods(ReflectionMethod::IS_PUBLIC);

        foreach ($methods as $method) {
            $name = $method->getName();
            foreach ($allowedMethods as $allowedMethod) {
                if (str_starts_with($name, $allowedMethod . '_')) {
                    $result[] = $name;
                    break;
                }
            }
        }
        return $result;
    }

    /**
     * Получить нотацию колбека-массива для домашнего поддействия контроллера
     * @return array<class-string<Controller>|string>|null
     */
    public static function getControllerHomeMethod(): ?array {
        /**
         * @var class-string<static>
         */
        $class = static::class;

        $allowedHttpMethods = array_merge(['any'], $class::ALLOWED_HTTP_METHODS);
        foreach ($allowedHttpMethods as $httpMethod) {
            $method = $class::getNativeMethodForAction('index', $httpMethod);
            if (method_exists($class, $method)) {
                return [$class, $method];
            }
        }
        return null;
    }

    /**
     * Получить заголовок меню контроллера
     * @param string $separator Разделитель. По умолчанию ` - `.
     * @return string|null
     */
    public static function getControllerMenuTitle(string $separator = ' - '): ?string {
        $homeMethod = static::getControllerHomeMethod();
        if ($homeMethod === null) {
            return null;
        }
        $refl = new ReflectionClass($homeMethod[0]);
        $result = [];
        
        /**
         * @var \ReflectionAttribute
         */
        $menuGroup = $refl->getAttributes(MenuGroup::class)[0] ?? null;

        /**
         * @var \ReflectionAttribute
         */
        $menuItem = $refl->getMethod($homeMethod[1])->getAttributes(MenuGroup::class)[0] ?? null;

        if ($menuGroup !== null) {
            /**
             * @var MenuGroup
             */
            $menuGroup = $menuGroup->newInstance();

            $result []= $menuGroup->title;
        }
        if ($menuItem !== null) {
            /**
             * @var MenuGroup
             */
            $menuItem = $menuItem->newInstance();

            $result []= $menuGroup->title;
        }
        $result = count($result) > 0 ? join($separator, $result) : null;
        return $result;
    }
}