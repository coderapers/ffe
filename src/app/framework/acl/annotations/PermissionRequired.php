<?php
namespace app\framework\acl\annotations;

use app\framework\system\exceptions\SecurityException;
use Attribute;
use ReflectionClass;
use ReflectionMethod;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
/**
 * Атрибут проверки доступа к методу
 */
class PermissionRequired extends Middleware {
    /**
     * Конструтор автоматической проверки на разрешение доступа к методу
     * @param string $method Имя метода PHP, возвращаемый константой `__METHOD__`, к которому требуется проверить права доступа.
     */
    public function __construct(public string $method) {}

    /**
     * Проверить доступ к методу PHP
     * @param bool $throwOnAccessDenied Выбрасывать исключение `SecurityException` при отсутствии прав доступа к методу.
     * @throws SecurityException Выбрасываen исключение `SecurityException` при отсутствии прав доступа к методу.
     * @return bool
     */
    public function can(bool $throwOnAccessDenied = false): bool {
        return current_user()->can($this->method, $throwOnAccessDenied);
    }

    public function processReflection(ReflectionClass|ReflectionMethod $refl) {
        $this->can(true);
    }
}