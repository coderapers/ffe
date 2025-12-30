<?php
namespace app\framework\system\exceptions;

use app\framework\acl\UserModel;

/**
 * Класс исключения: требуется вход
 */
class LoginRequiredException extends MutableException {

    /**
     * Мутатор, который переводит пользователя на страницу входа
     * @return \app\framework\system\web\Response
     */
    public function mutate() {
        $response = response();
        $response->setContent(redirect(UserModel::currentClass()::getUserContollerClass()::urlOfLogin()));
        return $response;
    }
}