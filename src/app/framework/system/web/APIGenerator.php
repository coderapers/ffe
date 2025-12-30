<?php
namespace app\framework\system\web;

use app\framework\db\Model;
use app\framework\db\parsers\doccomment\MethodParser;
use app\framework\system\exceptions\DocCommentEmptyException;
use ReflectionClass;
use ReflectionClassConstant;

/**
 * Трейт генератора контакта API для JavaScript
 */
trait APIGenerator {

    /**
     * Извлечь код JavaScript из вывода колбэка
     * @param callable $callable
     * @return string
     */
    private static function extractJavaScript(callable $callable): string {
        $prefix = '<script>';
        $suffix = '</script>';
        ob_start();
        $callable();
        $javascript = trim(ob_get_contents());
        ob_end_clean();
        if (str_starts_with($javascript, $prefix)) {
            $javascript = substr($javascript, strlen($prefix));
        }
        if (str_ends_with($javascript, $suffix)) {
            $javascript = substr($javascript, 0, -strlen($suffix));
        }
        $javascript = explode(PHP_EOL, trim($javascript));
        foreach ($javascript as &$line) {
            $line = "$line ";
        }
        $javascript = join(PHP_EOL, $javascript);
        return $javascript;
    }

    /**
     * Конвертировать тип PHP в тип JavaScript
     * @param string $phpType
     * @return string
     */
    private static function convertType(string $phpType): string {
        $phpType = $phpType[0] == '\\' ? substr($phpType, 1) : $phpType;
        $phpType = match ($phpType) {
            'int', 'float', 'double' => 'Number',
            'string' => 'String',
            'bool' => 'Boolean',
            'DateTime' => 'Date|String',
            default => $phpType
        };
        return $phpType;
    }

    /**
     * Собрать аргументы метода контроллера API в метод JavaScript
     * @param ReflectionClass $reflOfController Объект отражения контроллера
     * @param string $methodName Имя метода
     * @param MethodParser $methodParser Объект разборщика методов
     * @return string[][]
     */
    private static function buildMethodArgs(ReflectionClass $reflOfController, string $methodName, MethodParser $methodParser): array {
        $parameters = $reflOfController->getMethod($methodName)->getParameters();
        $result = [];
        foreach ($parameters as $parameter) {
            if (!$parameter->isVariadic()) {
                $name = $parameter->getName();
                if (isset($methodParser->arguments[$name])) {
                    $result[$name] = [str_replace('?', '', $parameter->getType()->__tostring()), $methodParser->arguments[$name]->comment];
                }
            }
        }
        return $result;
    }

    /**
     * Метод-хелпер для быстрого преобразования в JSON
     * @param mixed $value Значение для преобразования
     * @param bool $pretty Признак того, что требуется выводить красивую версию
     * @param int $indent Количество пробелов от начала строки. По умолчанию: 0.
     * @return string
     */
    private static function json($value, bool $pretty = true, int $indent = 0): string {
        $json = explode(PHP_EOL, json_encode($value, JSON_UNESCAPED_UNICODE | ($pretty ? JSON_PRETTY_PRINT : 0)));
        $spaces = str_repeat(' ', $indent);
        $addSpaces = false;
        foreach ($json as &$line) {
            if ($addSpaces) {
                $line = "$spaces$line";
            }
            $addSpaces = true;
        }
        $json = join(PHP_EOL, $json);
        return $json;
    }

    /**
     * Собрать документацию JsDoc из данных метода PHP
     * @param array $parameters Массив параметров
     * @param string $methodDescription Описание метода PHP
     * @param int $indent Количество пробелов от начала строки
     * @param ?class-string<Model> $usedModel Имя класса использованной модели
     * @param bool $isArrayUsed Признак того, что возвращается массив
     * @return string
     */
    private static function buildMethodJsDoc(array $parameters, string $methodDescription, int $indent, ?string $usedModel, bool $isArrayUsed): string {
        $methodDescription = explode(PHP_EOL, $methodDescription);
        foreach ($methodDescription as &$line) {
            $line = trim($line);
            if (str_starts_with($line, '*')) {
                $line = substr($line, 1);
            }
            if (str_starts_with($line, ' ')) {
                $line = substr($line, 1);
            }
        }
        $methodDescription = trim(join(PHP_EOL, $methodDescription));
        $result = [' ', '/**', " * $methodDescription "];
        if (count($parameters) > 0) {
            $result []= ' * ';
        }
        foreach ($parameters as $argName => $returntypeAndComment) {
            $returntype = '{' . static::convertType($returntypeAndComment[0]) . '}';
            $comment = $returntypeAndComment[1];
            $result []= " * @param $returntype $argName - $comment ";
        }
        $returntype = '{' . ($usedModel !== null ? (class_name($usedModel)) : 'Object') . ($isArrayUsed ? '[]' : '') . '}';
        $result []= " * @returns $returntype";
        $result []= " */ ";
        foreach ($result as &$line) {
            $line = str_repeat(' ', $indent) . $line;
        }
        $result = join(PHP_EOL, $result);
        return $result;
    }

    /**
     * Сгенерировать JsDoc-описание константы
     * @param class-string $class Имя класса
     * @param string $constName Имя константы
     * @param int $indent Количество пробелов от начала строки. По умолчанию: 8.
     * @return string
     */
    private static function generateConstJsDoc(string $class, string $constName, int $indent = 8): string {
        $refl = new ReflectionClassConstant($class, $constName);
        $docComment = $refl->getDocComment();
        $spaces = str_repeat(' ', $indent);
        if (is_string($docComment)) {
            $docComment = explode(PHP_EOL, str_strip_doccomment($docComment), 2)[0];
            if ($docComment == '') {
                return '';
            }
            $result = ["/** ", " * $docComment ", " */ "];
            $result = join(PHP_EOL . $spaces, $result);
            return $result;
        }
        return '';
    }

    /**
     * Сгенерировать JavaScript кода для контрактирования интерфейса доступа к API.
     * @return string
     */
    public static function generateJavaScriptCodeFromInterface(): string {
        /**
         * @var class-string<Controller>
         */
        $controllerClass = static::class;

        $controllerURL = $controllerClass::methodURL([$controllerClass, 'get_index']);
        $reflOfController = new ReflectionClass($controllerClass);

        /**
         * @var ReflectionClass[]
         */
        $modelClassRefl = [];

        /**
         * @var MethodParser[]
         */
        $contollerMethodParsers = [];

        /**
         * @var MethodParser[]
         */
        $methodParsersMin = [];

        $methods = [];
        $buildJsDoc = function(array $parameters, string $methodDescription, int $space, ?string $usedModel, bool $isArrayUsed): string {
            return static::buildMethodJsDoc($parameters, $methodDescription, $space, $usedModel, $isArrayUsed);
        };
        
        $methodNames = array_flip($controllerClass::avialableMethods());
        foreach ($methodNames as $methodName => &$parser) {
            $methodFullName = "$controllerClass::$methodName";
            try {
                $contollerMethodParsers[$methodFullName] = $methodParsersMin[$methodName] = MethodParser::parse($reflOfController->getMethod($methodName));
                $modelClass = $contollerMethodParsers[$methodFullName]->getUsedModelClass();
                $jsMethodName = explode('_', $methodName, 2)[1];
                $methods[$methodName] = static::buildMethodArgs($reflOfController, $methodName, $contollerMethodParsers[$methodFullName]);
                if ($modelClass !== null) {
                    /**
                     * @var class-string<Model> $modelClass
                     */

                    $modelClassRefl[$modelClass] = new ReflectionClass($modelClass);
                }
            } catch (DocCommentEmptyException) {}
        }
        $usedModelsClasses = array_keys($modelClassRefl);
        foreach ($usedModelsClasses as &$modelClass) {
            $modelClass = class_name($modelClass);
        }
        $modelsJS = self::extractJavaScript(function() use ($modelClassRefl) {
?><script>
<? foreach ($modelClassRefl as $modelClass => $modelRefl): ?>
    
    /**
     * @interface <?=class_name($modelClass)?>
     * @description <?=str_replace(PHP_EOL, ' ', trim($modelClass::parseDocComment()->docDescription)) ?>
     */
    class <?=class_name($modelClass)?> {
        <?php
            /**
             * @var ReflectionClassConstant[]
             */
            $modelConsts = $modelRefl->getConstants(ReflectionClassConstant::IS_PUBLIC);

            /**
             * @var class-string<Model> $modelClass
             */

            foreach ($modelConsts as $name => $value) {
                $value = static::json($value, true, 8);
        ?>

        <?= static::generateConstJsDoc($modelRefl->getName(), $name) ?> 
        static <?=$name?> = <?=$value?>; 
        <?php
            }
            foreach ($modelClass::parseDocComment()->properties as $name => $property) {
        ?>

        /**
         * @property {<?= static::convertType($property->type) ?>} <?= $name ?> - <?= $property->comment ?> 
         */
        <?= $name ?>;
        <?php
        
            }
        ?> 

        static __meta__ = <?= static::json($modelClass::getEnumsDescriptions(true), true, 15) ?>; 
    } 
<? endforeach; ?>
</script><?php
        });

        $methodsJS = self::extractJavaScript(function() use ($methods, $controllerURL, $methodParsersMin, $buildJsDoc) {
?><script> 
            // 
            /** 
             * Call API method directly 
             * @param {String} method 
             * @param {Object} args 
             */
            async __query(method, args) {
                var controllerURL = <?= static::json($controllerURL) ?>; 
                var response = await fetch(`${controllerURL}/${method}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                    },
                    body: new URLSearchParams(args).toString()
                });
                if (!response.ok) { 
                    var data = await response.json(); 
                    var exception = new Error(`${data.errorMessage || data.error}`); 
                    exception.data = data; 
                    throw exception; 
                }
                var result = await response.json(); 
                return result; 
            } 
             
            <? foreach ($methods as $methodName => $parameters): ?> 
            
            <?= $buildJsDoc($parameters, $methodParsersMin[$methodName]->docDescription, 12, $methodParsersMin[$methodName]->getUsedModelClass(), $methodParsersMin[$methodName]->isArrayUsed()) ?> 
            async <?= explode('_', $methodName, 2)[1] ?>(<?= count($parameters) > 0 ? join(', ', array_keys($parameters)) : 'data' ?>) { 
                var method = <?= static::json(explode('_', "$methodName", 2)[1])?>; 
                if ((arguments.length == 1) && (typeof arguments[0] == 'object') && (arguments[0] instanceof HTMLFormElement)) { 
                    var result = await this.__query.apply(this, method, Object.fromEntries(new FormData(arguments[0]))); 
                } else { 
                    var result = await this.__query.apply(this, (function(method, namedArgs, listArgs) { 
                        var i = 0;
                        if (namedArgs.length > 0) { 
                            var entries = namedArgs.map(key => [key, listArgs[++i] || null]); 
                            return [method, Object.fromEntries(entries)]; 
                        } else { 
                            return [method, listArgs[0]]; 
                        } 
                    })(method, <?= static::json(array_keys($parameters), false) ?>, arguments)); 
                } 
                if (result.success) {
                    return result.data;
                } else { 
                    throw new Error(result.errorMessage || result.error);
                }
            } 
            <? endforeach; ?>

</script><?php	
        });

        $jsCode = self::extractJavaScript(function() use ($modelsJS, $methodsJS, $usedModelsClasses) {
?><script>

/**
 * AUTOGENERATED API
 * This file contains automatically generated code.
 * @generated
 */

const api = (function() {
    // 

    <?= $modelsJS ?> 


    class API { 
        <?= $methodsJS ?> 
    } 
     
   <? foreach ($usedModelsClasses as $class): ?>
   API.<?= $class ?> = <?= $class ?>; 
   <? endforeach; ?>
   window.API = API; 
   const api = new API();
   window.api = api; 
   return api;
})(); 

export default api;
// Your test can be here below: 
 


</script><?php
        });

        return $jsCode;
    }
}