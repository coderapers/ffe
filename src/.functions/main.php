<?php
define('FRAMEWORK_DIR_REALPATH', realpath(__DIR__ . '/..'));
define('FRAMEWORK_ROOT_REALPATH', realpath(__DIR__ . '/../..'));

include_once __DIR__ . '/.functions.php';
include_once FRAMEWORK_DIR_REALPATH . '/onerrors.php';
set_exception_handler('fatal_error_render');

include_once FRAMEWORK_DIR_REALPATH . '/app/framework/ClassLoader.php';
spl_autoload_register([app\framework\ClassLoader::class, 'loadClass']);
include_once FRAMEWORK_DIR_REALPATH . '/user_functions.php';
include_once __DIR__ . '/types.php';
include_once __DIR__ . '/public_classes.php';
require_once FRAMEWORK_DIR_REALPATH . '/oneveryrequest.php';

\APP->processRequest();