<?php
namespace app\framework\acl\annotations;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
/**
 * Атрибут указания допустимых методов HTTP, которые могут быть использованы в этом методе контроллера
 */
class HttpMethods {

    /**
     * Конструктор атрибута
     * @param array $allowedMethods Список разрешенных HTTP-методов. Например `['GET', 'POST`]`
     */
    public function __construct(public array $allowedMethods) {}

    /**
     * Проверить текущий HTTP-запрос на соответствие разрешенным HTTP-методам
     * @return bool
     */
    public function testHttpMethod(): bool {
        $currentMethod = strtoupper(trim(request()->method->name));
        foreach ($this->allowedMethods as $httpMethod) {
            if (strtoupper(trim($httpMethod)) == $currentMethod) {
                return true;
            }
        }
        return false;
    }
}