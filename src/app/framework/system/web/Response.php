<?php
namespace app\framework\system\web;

use app\framework\acl\UserModel;
use app\framework\system\Application;
use app\framework\system\exceptions\{AlreadyProcessedException, NotFoundException, HttpException, MutableException, SecurityException};

/**
 * Класс HTTP-ответа
 */
class Response extends ResponseMessage {

    /**
     * Имя запрашиваемого действия
     * @var string
     */
    public readonly string $requestedActionPath;

    /**
     * Обнаруженный и использованный колбэк для обработки действия
     * @var 
     */
    public ?array $usingCallable = null;

    /**
     * Признак того, что обработка завершена
     * @var bool
     */
    private bool $isProcessed = false;

    /**
     * Объект HTTP-запроса
     * @var Request
     */
    public readonly Request $request;

    /**
     * Защищенный конструктор
     * @param Request $request Объект HTTP-запроса
     */
    protected final function __construct(Request $request) {
        $this->request = $request;
        $this->requestedActionPath = trim($request->phpSelf);
    }

    /**
     * Обработать запрос
     * @throws AlreadyProcessedException Выбрасывает исключение `AlreadyProcessedException`, если HTTP-запрос уже был обработан
     */
    public function process(): static {
        if ($this->isProcessed) {
            throw new AlreadyProcessedException("Response already processed");
        }
        $actionPath = substr($this->request->uri, 1);
        try {
            $result = $this->processActionPath($actionPath, $this->request->method->name);
            if ($result !== null) {
                $this->setContent($result);
            }
            return $this;
        } catch (MutableException $exception) {
            return $exception->mutate();
        } catch (SecurityException $exception) {
            $this->raiseHttpError($exception, 403);
        } catch (NotFoundException $exception) {
            $this->raiseHttpError($exception, 404);
        } catch (\Throwable $exception) {
            _err($exception);
            $this->raiseHttpError($exception, 500);
        }
        return $this;
    }

    /**
     * Получить имя пространства имен контроллеров
     * @return string
     */
    public static function getControllersNamespace(): string {
        return \APP->config->controllersNamespace ?? 'app\controllers';
    }

    /**
     * Получить суффикс классов контроллеров
     * @return string
     */
    public static function getControllerClassNameSuffix(): string {
        return \APP->config->controllerClassNameSuffix ?? 'Controller';
    }

    /**
     * Получить имя класса контроллера по имени действия в URI
     * @param string $actionPath
     * @return class-string<Controller>
     */
    public static function getControllerClassFromActionPath(string $actionPath): string {
        $actionPath = explode('/', $actionPath, 2)[0];
        $controllersNamespace = static::getControllersNamespace();
        return $controllersNamespace . '\\' . str_camel_case($actionPath, true) . static::getControllerClassNameSuffix();
    }

    /**
     * Перенаправить пользователя на страницу профиля
     * @return ResponseMessage
     */
    public function redirectToProfile(): ResponseMessage {
        return redirect(UserModel::currentClass()::getUserContollerClass()::page());
    }

    /**
     * Обработать запрос в соответствии с названием поддействия
     * @param string $actionPath Имя поддействия
     * @param ?string $requestMethod Метод HTTP-запроса. Если параметр не передан, берет метод из текущего HTTP-запроса
     * @throws NotFoundException Выбрасывает `NotFoundException`, если не удалось подобрать контроллер и метод контроллера для выполнения действия
     * @throws \TypeError Выбрасывает `\TypeError`, если класс с подходящим именем содержится в пространстве имен контроллера, но не является контроллером.
     * @return mixed
     */
    protected function processActionPath(string $actionPath, ?string $requestMethod = null): mixed {
        $app = Application::get();
        if ($actionPath == 'favicon.ico') {
            return output_file(__DIR__ . '/monkey.ico');
        }
        $callable = explode('/', $actionPath, 2);
        if (trim($callable[0]) == '') {
            $callable[0] = 'index';
        }

        /**
         * @var class-string<Controller>
         */
        $class = static::getControllerClassFromActionPath($callable[0]);

        if (!class_exists($class)) {
            throw new NotFoundException("Controller '$class' not found");
        } elseif (!is_subclass_of($class, Controller::class)) {
            throw new \TypeError("Class '$class' is not controller");
        }

        $callable[1] ??= 'index';
        $subactionName = str_camel_case($callable[1]);
        $this->usingCallable = $callable;

        $isAccessAllowed = $class::tryAccessToController();
        $controller = new $class();
        if ($isAccessAllowed) {
            return $controller->runAction($subactionName, $requestMethod);
        } else {
            return $controller->{'onAccessNotAllowed'}($subactionName, $requestMethod);
        }
    }
    
    /**
     * Получает объект HTTP-ответа на базе объекта HTTP-запроса
     * @param mixed $request
     * @return static
     */
    public static function fromRequest(?Request $request = null): static {
        static $cached;
        if (isset($cached)) {
            return $cached;
        }
        $request ??= Request::getCurrent();
        return $cached = new static($request);
    }

    /**
     * Отправляет сообщение об ошибке, преобразуя в соответствующий HTTP-код ответа
     * @param \Throwable $ex Начальное исключение
     * @return never
     */
    public function raiseHttpError(\Throwable $ex, int $httpCode): void {
        if (($httpCode < 100) || ($httpCode) > 599) {
            $httpCode = 200;
        }
        $errorText = $ex->getMessage();
        $errorText = trim($errorText) != '' ? $errorText : static::getHttpStatusMessage($httpCode);
        throw new HttpException($errorText, $httpCode, $ex);
    }

    /**
     * Получить стандартные тексты для кодов ответа HTTP
     * @return string[]
     */
    public static function getHttpStatusMessages(): array {
        return  [
            100 => 'Continue',
            101 => 'Switching Protocols',
            200 => 'OK',
            201 => 'Created',
            202 => 'Accepted',
            204 => 'No Content',
            301 => 'Moved Permanently',
            302 => 'Found',
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            500 => 'Internal Server Error',
            503 => 'Service Unavailable',
        ];
    }

    /**
     * Получить стандартные тексты для кодов ответа HTTP
     * @return string[]
     */
    public static function getHttpStatusMessage(int $httpCode): string {
        $userHttpCodeTexts = Application::get()->config->httpCodeTexts ?? [];
        return static::getHttpStatusMessages()[$httpCode] ?? $userHttpCodeTexts[$httpCode] ?? 'Unknown Status';
    }
}