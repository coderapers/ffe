<?php
namespace app\framework\acl\annotations;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
/**
 * Атрибут определения разрешения
 */
class PermissionDefinition {
    /**
     * Конструтор определения метода разрешения
     * @param string $title Название разрешения
     */
    public function __construct(public string $title) {}

}