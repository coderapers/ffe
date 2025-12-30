<?php
namespace app\framework\acl\annotations;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
/**
 * Атрибут гарантирующий авторизацию пользователя на сайте
 */
class AuthorizationRequired {

    /**
     * Конструктор атрибута проверки требования авторизации на сайте
     * @param bool $isRequired Признак того, что авторизация требуется
     */
    public function __construct(public bool $isRequired = true) {}

}