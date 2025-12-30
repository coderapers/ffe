<?php
namespace app\framework\system;

use app\controllers\AdminController;
use app\controllers\IndexController;

define('DOCUMENT_ROOT', __DIR__);
define('USE_DEVELOPER_CONFIG', true);
require_once __DIR__ . '/coderapers_functions.php';

# Файл конфигурации
$_CONFIG = (object) [
    'siteTitle' => 'Task Storm',                                                // Название сайта
    'privateRoot' => '../src',                                                  // Относительный путь до приватной папки приложения
    'logsDriverClass' => 'Log',                                                 // Имя класса драйвера логов.
    'logsSource' => '../logs',                                                  // Путь до хранилища логов. Это может быть как имя файла, так и имя таблицы в базе данных, в зависимости от выбранного драйвера логов.
    'templatesRoot' => '../templates',                                          // Относительный путь до папки шаблонов
    'languagesRoot' => '../lang',                                               // Относительный путь до папки языковых переводов
    'defaultLanguage' => 'ru',                                                  // Язык по умолчанию
    'uploadsRoot' => 'uploads',                                                 // Относительный путь до папки загрузок
    'modelsNamespace' => 'app\models',                                          // Пространство имен для моделей
    'controllersNamespace' => 'app\controllers',                                // Пространство имен для контроллеров
    'controllerClassNameSuffix' => 'Controller',                                // Суффикс имен классов контроллеров
    'loginRequired' => true,                                                    // Требуется ли наличие входа у пользователя
    'registrationAllowed' => false,                                             // Разрешить ли регистрацию пользователей
    'allowRegistrationHash' => '7Dfcn7Bqh7K6q8hJ776vKQ7x33t',                   // Хэш, который разрешает регистрацию
    'inviteAllowed' => true,                                                    // Разрешить ли регистрацию пользователей по приглашению
    'useCSRF' => true,                                                          // Использовать защиту форм Cross-Site Request Forgery (CSRF)
    'cacheGeneratedFiles' => true,                                              // Кэшировать ли сгенерированные файлы
    'db' => [                                                                   // Настройки подключения к БД
        'engine' => 'mysql',                                                    //   - Выбранный движок БД
        'hostname' => '127.0.0.1',                                              //   - Адрес сервера БД
        'username' => '',                                                       //   - Имя пользователя БД
        'password' => '',                                                       //   - Пароль пользователя БД
        'database' => '',                                                       //   - Имя базы данных
    ],
    'namespacePathes' => [                                                      // Ассоциативный массив: Пути для разрешения пространства имен для классов PHP, например пути до контроллеров
        
    ],
    'preloadClasses' => [                                                       // Список имен классов, которые нужно подгружать при каждом запросе, например, чтобы сканировать на наличие пунктов меню
        IndexController::class,
        AdminController::class,
    ],
    'developerAccessToken' => '',                                               // Ключ доступа к правам разработчика
];

if (is_file(__DIR__ . '/config.dev.php')) {
    include_once __DIR__ . '/config.dev.php';
}

/**
 * Приватная конфигурация для детальной настройки возвращаемых типов приложением.
 * Виртуальный класс.
 * 
 * @phpstan-type TUserModel \app\models\User Модель пользователя
 */
class Typing {}