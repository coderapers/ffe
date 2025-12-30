<?php
namespace app\framework\system;

use app\framework\acl\annotations\PermissionDefinition;
use app\framework\acl\UserModel;
use app\framework\ClassLoader;
use app\framework\db\AbstractDB;
use app\framework\db\Model;
use app\framework\system\common\DocCommentTypesParser;
use app\framework\system\common\Log;
use app\framework\system\exceptions\{AlreadyProcessedException, Exception, HttpException, MutableException, SystemException, ViewNotFoundException};
use app\framework\system\interfaces\{Closeable, app\framework\system\interfaces\ReflectionProcessable, Renderable};
use app\framework\system\view\Menu;
use app\framework\system\view\MenuGroup;
use ReflectionAttribute, ReflectionClass, ReflectionMethod;
use app\framework\system\web\{Request, Response, Session};
use app\framework\system\web\Controller;
use app\framework\system\web\APIController;
use TUserModel;

/**
 * Виртуальный класс для описания содержимого файла /config.php
 * 
 * @property string $siteName Название сайта
 * @property string $domainName Домен на котором работает сайт
 * @property string $privateRoot Путь до приватной папки с кодом приложения
 * @property string $logsDriverClass Имя класса драйвера логов.
 * @property string $logsSource Путь до хранилища логов. Это может быть как имя файла, так и имя таблицы в базе данных, в зависимости от выбранного драйвера логов.
 * @property string $templatesRoot Относительный путь до папки шаблонов
 * @property string $uploadsRoot Относительный путь до папки загрузок
 * @property string $languagesRoot Относительный путь до папки языковых переводов
 * @property string $defaultLanguage Язык по умолчанию
 * @property string $modelsNamespace Пространство имен для моделей
 * @property string $controllersNamespace Пространство имен для контроллеров
 * @property string $controllerClassNameSuffix Суффикс имен классов контроллеров
 * @property bool $loginRequired Требуется ли наличие входа у пользователя
 * @property bool $registrationAllowed Разрешить ли регистрацию пользователей
 * @property string $allowRegistrationHash Хэш, который разрешает регистрацию
 * @property string $developerAccessToken Ключ доступа к правам разработчика
 * @property bool $inviteAllowed Разрешить ли регистрацию пользователей по приглашению
 * @property bool $useCSRF Использовать защиту форм Cross-Site Request Forgery (CSRF)
 * @property string $apiGenerationFileName Имя файла, которое передается в контроллер API для генерации JavaScript-кода для бесшовного доступа
 * @property bool $cacheGeneratedFiles Кэшировать ли сгенерированные файлы
 * @property array{engine: string, hostname: string, username: string, password: string, database: string, options: array} $db Настройки подключения к базе данных
 * @property array<string, class-string> $classMappings Ассоциативный массив: Названия псевдонимов классов связанных с классами PHP, например обработок
 * @property array<string, string> $namespacePathes Ассоциативный массив: Пути для разрешения пространства имен для классов PHP, например пути до контроллеров
 * @property class-string[] $preloadClasses Список имен классов, которые нужно подгружать при каждом запросе, например, чтобы сканировать на наличие пунктов меню
 * @property array<int, string> $httpCodeTexts Тексты статусов для кодов ответа HTTP
 */
class ConfigFileObject extends \stdClass {
    public function __construct() {
        global $_CONFIG;
        foreach ($_CONFIG as $key => $value) {
            $this->$key = $value;
        }
        if (self::isDevelopmentConfig()) {
            global $_CONFIG_DEV;
            if (isset($_CONFIG_DEV)) {
                foreach ($_CONFIG_DEV as $key => $value) {
                    $this->$key = $value;
                }
            }
        }
    }

    public static function isDevelopmentConfig(): bool {
        if (defined('USE_DEVELOPER_CONFIG')) {
            return USE_DEVELOPER_CONFIG;
        }
        return isset($GLOBALS['_CONFIG_DEV']);
    }
}

/**
 * Основной класс приложения
 * 
 * @template TUserModel of UserModel
 * @property-read ?TUserModel $user
 */
class Application {
    public AbstractDB $db;
    public ConfigFileObject $config;
    public readonly Request $request;
    public readonly Response $response;
    public readonly string $uploadsRealPath;
    public readonly bool $isUploadsRootPublic;

    private array $classesWithPermissions = [];
    private ?array $permitableMethods = null;
    
    /**
     * Объекты, которые должны быть закрыты в любом случае, по завершении работы скрипта
     * @var Closeable[]
     */
    private array $closeables = [];

    /**
     * SPL-ID объектов, которые должны быть закрыты в любом случае, по завершении работы скрипта
     * @var array<int, int>
     */
    private array $closeablesIdsAndPositions = [];

    /**
     * Текущий авторизованный пользователь
     * @var ?TUserModel
     */
    private ?UserModel $user;

    /**
     * Магический метод для получения 
     * @param string $name
     * @return TUserModel|null
     */
    public function __get($name) {
        return match ($name) {
            'user' => $this->user
        };
    }

    /**
     * Сменить пользователя
     * @param TUserModel $user
     * @return static
     */
    public function changeUser(?UserModel $user): static {
        $this->user = $user;
        return $this;
    }

    /**
     * Защищенный конструктор
     */
    protected function __construct() {
        register_shutdown_function([$this, 'onShutdown']);
        $this->config = new ConfigFileObject();
        ClassLoader::setNamespacePathes($this->config->namespacePathes);
        $this->uploadsRealPath = realpath(DOCUMENT_ROOT . '/' . ($this->config->uploadsRoot ?? 'uploads'));
        $this->isUploadsRootPublic = str_starts_with($this->uploadsRealPath, DOCUMENT_ROOT);
        $this->request = Request::getCurrent();
        $this->response = Response::fromRequest();
        $this->db = $this->reinitDatabase();
    }

    /**
     * Обработать HTTP-запрос в HTTP-ответ
     * @return void
     */
    private function evaluateRequestToResponse(): void {
        try {
            $uri = $this->request->uri;
            $this->user = UserModel::getCurrentUser();
            $this->preloadClasses();
            
            /**
             * @var Renderable|object
             */
            $response = $this->response->process();

            render($response);
        } catch (MutableException $exception) {
            $response = $exception->mutate();
        } catch (\Throwable $exception) {
            server_debug_console("$exception");
            if (isset($response)) {
                unset($response);
            }
            if (!is_a($exception, HttpException::class)) {
                $httpCode = is_subclass_of($exception, Exception::class) ? $exception->getHttpCode() : 500;
                $exception = new HttpException("Unknown Exception" . PHP_EOL . $exception->getMessage(), $httpCode, $exception);
            }
            try {
                $httpCode = $exception->getCode();
                $errorMessage = $exception->getMessage();
                $isDevelopmentConfig = ConfigFileObject::isDevelopmentConfig();
                render(view("errors/$httpCode", ['exception' => $exception]));
            } catch (ViewNotFoundException) {
                if (is_file(FRAMEWORK_DIR_REALPATH . '/onhttperror.php')) {
                    include FRAMEWORK_DIR_REALPATH . '/onhttperror.php';
                } else {
                    echo "HTTP $httpCode: $errorMessage";
                }
            } catch (\Throwable $systemViewException) {
                fatal_error_render($systemViewException);
                exit;
            }
            exit;
        }
    }

    /**
     * Обработать HTTP-запрос
     * @throws AlreadyProcessedException Выбрасывает исключение `AlreadyProcessedException`, если запрос уже обработан.
     * @return void
     */
    public function processRequest(): void {
        static $isCalled;
        if (!isset($cached)) {
            $isCalled = true;
        } elseif ($isCalled) {
            throw new AlreadyProcessedException("Request already processed");
        }
        $this->evaluateRequestToResponse();
    }

    /**
     * Переинициализировать базу данных
     * @return AbstractDB
     */
    public function reinitDatabase(): AbstractDB {
        return AbstractDB::initInstanceFromConfig($this->config->db);
    }

    /**
     * Получить объект приложения
     * @return Application<TUserModel>
     */
    public static function get(): static {
        static $cached;
        if (!isset($cached)) {
            $cached = new static();
        }
        return $cached;
    }

    /**
     * Получить название сайта
     * @return string
     */
    public function getSiteTitle(): string {
        return trim($this->config->siteTitle ?? '');
    }

    /**
     * Зарегистрировать объект для закрытия
     * @param Closeable $objectThatNeedToClosed
     * @return static
     */
    public function registerCloseable(Closeable $objectThatNeedToClosed): static {
        $id = spl_object_id($objectThatNeedToClosed);
        if (isset($this->closeablesIdsAndPositions[$id])) {
            return $this;
        }
        $this->closeables []= $objectThatNeedToClosed;
        $this->closeablesIdsAndPositions[$id] = max(array_keys($this->closeables)) - 1;
        return $this;
    }

    /**
     * Удалить регистрацию объекта для закрытия
     * @param Closeable $objectThatNeedToClosed
     * @return static
     */
    public function unregisterCloseable(Closeable $objectThatNeedToClosed): static {
        $id = spl_object_id($objectThatNeedToClosed);
        if (!isset($this->closeablesIdsAndPositions[$id])) {
            return $this;
        }
        $index = $this->closeablesIdsAndPositions[$id];
        unset($this->closeables[$index]);
        unset($this->closeablesIdsAndPositions[$id]);
        return $this;
    }

    /**
     * Получить имена классов закрепленные за приложением
     * @return DocCommentTypesParser
     */
    public static function getBindedTypesOfApplication(): DocCommentTypesParser {
        static $cached;
        if (isset($cached)) {
            return $cached;
        }
        return $cached = DocCommentTypesParser::parse(new ReflectionClass(Typing::class));
    }

    /**
     * Получить имя класса модели пользователя
     * @phpstan-import-type TUserModel from \app\framework\system\Typing
     * @return class-string<TUserModel|UserModel>
     */
    public function getUserModelClass(): string {
        static $cached;
        if (isset($cached)) {
            return $cached;
        }
        $cached = static::getBindedTypesOfApplication()->getTypesMapping();
        if (!isset($cached['TUserModel'])) {
            throw new \TypeError("TUserModel virtual type not mapped for any Model class");
        }
        return $cached = $cached['TUserModel'];
    }

    /**
     * Получить путь до папки с шаблонами
     * @return string
     */
    public function getTemplatesRoot(): string {
        static $cached;
        if (isset($cached)) {
            return $cached;
        }
        return $cached = realpath(str_replace('/', DIRECTORY_SEPARATOR, DOCUMENT_ROOT . '/' . $this->config->templatesRoot ?? '../templates'));
    }

    /**
     * Получить массив объектов, которые должны быть закрыты в любом случае
     * @return Closeable[] Массив возвращается в порядке, необходимом для правильного закрытия: от последнего к первому.
     */
    public function getCloseables(): array {
        return array_reverse($this->closeables);
    }

    /**
     * Хэндлер, когда скрипт завершает свою работу
     * @return never
     */
    public function onShutdown(): void {
        $httpCode = $this->response->getSendedHttpCode();
        $httpStatusText = $this->response->getSendedHttpStatusText();
        $uri = $this->request->uri;
        $httpMethod = $this->request->realHttpMethod;
        Log::info("♦ [$httpMethod] $uri = $httpCode $httpStatusText");
        foreach ($this->getCloseables() as $closeable) {
            $closeable->close();
        }
    }

    /**
     * Проверить, работает ли защита CSRF
     * @return bool
     */
    public function isEnabledCSRF(): bool {
        return $this->config->useCSRF;
    }

    /**
     * Получить текущий CSRF-токен
     * @return string
     */
    public function csrfToken(): string {
        Session::activate();
        return isset($_SESSION[__METHOD__]) ? $_SESSION[__METHOD__] : $_SESSION[__METHOD__] = bin2hex(random_bytes(32));
    }

    /**
     * Получить имя домена сайта
     * @return string
     */
    public function getDomainName(): string {
        $domain = $this->config->domainName ?? '';
        $result = !$domain ? $_SERVER['SERVER_NAME'] : $domain;
        return $result;
    }

    /**
     * Получить пространство имен моделей
     * @return string
     */
    public function getModelsNamespace(): string {
        return $this->config->modelsNamespace ?? 'app\models';
    }

    /**
     * Получить имена классов всех моделей
     * @return class-string<Model>
     */
    public function getAllModelsClasses(): array {
        $modelsNamespace = $this->getModelsNamespace();
        $pattern = normalize_file_path(FRAMEWORK_DIR_REALPATH . "/$modelsNamespace/*.php");
        $glob = glob($pattern);
        $result = [];
        foreach ($glob as $file) {
            if (is_file($file)) {
                $file = explode('.', basename($file), 2)[0];
                $result []= "$modelsNamespace\\$file";
            }
        }
        return $result;
    }

    /**
     * Получить ассоциативный метод имен методов модели, к которым применяется контроль доступа.
     * @return string[]
     */
    public function getModelsPermitableMethods(): array {
        $modelsClasses = $this->getAllModelsClasses();
        $result = [];
        foreach ($modelsClasses as $class) {
            if (is_subclass_of($class, Model::class)) {
                $modelMethods = $class::getPermitableMethods();
                $result = array_merge($result, $modelMethods);
            }
        }
        return $result;
    }

    /**
     * Загрузить методы разрешений из классов
     * @param class-string[] $permissionClasses Имена классов, в которых есть разрешения
     * @return static
     */
    public function loadPermissionsFromClasses(array $permissionClasses): static {
        $this->classesWithPermissions = $permissionClasses;
        return $this;
    }

    /**
     * Получить ассоциативный метод имен методов классов, к которым применяется контроль доступа. 
     * @param bool $reload
     * @return array
     */
    public function getPermitableMethods(bool $reload = false): array {
        if (!$reload && ($this->permitableMethods !== null)) {
            return $this->permitableMethods;
        }
        $result = [];
        foreach ($this->classesWithPermissions as $class) {
            if (class_exists($class)) {
                $refl = new ReflectionClass($class);

                /**
                 * @var ReflectionAttribute[]
                 */
                $permissions = $refl->getAttributes(PermissionDefinition::class);

                foreach ($permissions as $permission) {
                    /**
                     * @var PermissionDefinition
                     */
                    $instance = $permission->newInstance();

                    $result["$class::__construct"] = _tr($instance->title);
                }

                foreach ($refl->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                    /**
                     * @var ReflectionMethod $method
                     */
                    
                    $methodName = $method->getName();

                    /**
                     * @var ReflectionAttribute[]
                     */
                    $permissions = $refl->getAttributes(PermissionDefinition::class);

                    foreach ($permissions as $permission) {
                        /**
                         * @var PermissionDefinition
                         */
                        $instance = $permission->newInstance();

                        $result["$class::$methodName"] = _tr($instance->title);
                    }
                }
            }
        }
        $modelMethods = $this->getModelsPermitableMethods();
        $this->permitableMethods = $result = array_merge($result, $modelMethods);
        return $result;
    }

    /**
     * Получить все имена классов контроллеров
     * @return class-string<Controller>[]
     */
    public function getControllersClasses(): array {
        static $cache;
        if (isset($cache)) {
            return $cache;
        }
        $cache = [];
        $controllersNamespace = Response::getControllersNamespace();
        $controllersSuffix = Response::getControllerClassNameSuffix();
        $pattern = str_replace('\\', DIRECTORY_SEPARATOR, str_replace('/', '\\', FRAMEWORK_DIR_REALPATH . "/$controllersNamespace/*$controllersSuffix.php"));
        $glob = glob($pattern);
        foreach ($glob as $file) {
            $file = filename_without_extension($file);
            $class = "$controllersNamespace\\$file";
            if (is_subclass_of($class, Controller::class)) {
                $cache []= $class;
            }
        }
        return $cache;
    }

    /**
     * Получить все имена классов контроллеров в ключе ассоциативного массива, а в значении отображаемый текст для них в меню
     * @return array<class-string<Controller>, string>
     */
    public function getControllersMenuTitles(string $separator = ' - '): array {
        $contollersClasses = $this->getControllersClasses();
        $result = [];
        foreach ($contollersClasses as $class) {
            if (!is_subclass_of($class, APIController::class)) {
                $result[$class] = $class::getControllerMenuTitle($separator) ?? $class;
            }
        }
        return $result;
    }

    /**
     * Выполнить предзагрузку классов, указанных в конфигурации
     * @return bool
     */
    public function preloadClasses(): bool {
        static $isPreloaded;
        if (!isset($isPreloaded)) {
            $menuGroupClass = MenuGroup::class;
            foreach (($this->config->preloadClasses ?? []) as $class) {
                class_exists($class);
                $globalMenu = Menu::global();
                $results = process_attributes(new ReflectionClass($class));
                foreach ($results as $result) {
                    if (is_a($result, $menuGroupClass)) {
                        $globalMenu->__set($result->key, $result);
                    }
                }
            }
            return $isPreloaded = true;
        } else {
            return false;
        }
    }
}