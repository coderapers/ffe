<?php

use app\controllers\AdminController;
use app\framework\system\web\Controller;

/**
 * Дамп каждого SQL-запроса в консоль xdebug
 */
on('sql_exec', function($sql) {
    server_debug_console("SQL: $sql");
});

/**
 * Колбэк события, для получения адреса домашнего контроллера для определенной роли
 */
on('home_url', function() {
    $currentUser = current_user();
    if ($currentUser !== null) {
        if ($currentUser->id === 0) {
            return [AdminController::class];
        }
        $role = $currentUser->boundRole();
        if ($role !== null) {
            $class = $role->homeController;
            if ($class && (is_subclass_of($class, Controller::class))) {
                return [$class];
            }
        }
    }
    return '/';
});