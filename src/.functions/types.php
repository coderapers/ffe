<?php

/**
 * Константа для доступа к standalone-экземпляру приложения
 * @phpstan-import-type TUserModel from \app\framework\system\Typing
 * @var app\framework\system\Application<TUserModel>
 */
define("APP", app\framework\system\Application::get());

/**
 * Получить текущего пользователя.
 * @phpstan-import-type TUserModel from \app\framework\system\Typing
 * @suppress 413
 * @return ?TUserModel
 */
function current_user() {
    return \APP->user;
}