<?php
namespace app\framework\system\web;

use app\framework\system\Application;
use app\framework\system\exceptions\Exception;
use app\framework\system\exceptions\SecurityException;

/**
 * Абстрактный класс контроллера API
 */
abstract class APIController extends Controller {
    use APIGenerator;

    public function runAction(string $subactionName, ?string $httpMethod = null) {
        $apiGenerationFileName = \APP->config->apiGenerationFileName ?? 'api.generated.js';
        if ($apiGenerationFileName !== null) {
            if ($subactionName == $apiGenerationFileName) {
                $javascript = static::generateJavaScriptCodeFromInterface();
                if (\APP->config->cacheGeneratedFiles ?? false) {
                    file_put_contents(DOCUMENT_ROOT . "/api/$apiGenerationFileName", $javascript);
                }
                return (new ResponseMessage())->sendRawBody()->setContentType('text/javascript')->setContent($javascript);
            }
        }
        $method = static::getNativeMethodForAction($subactionName, $httpMethod);
        $this->initialMethodSuffix = explode('_', $method, 2)[1];
        if (method_exists($this, $method)) {
            $httpUri = \APP->request->uri;
            $realHttpMethod = \APP->request->method->name;
            server_debug_console("$realHttpMethod $httpUri -> " . static::class . '::' . $method);
            try {
                $result = ['success' => true, 'data' => $this->checkAccessAndExecuteMethod($method, $_REQUEST, $httpMethod)];
            } catch (\Throwable $ex) {
                server_debug_console("$ex");
                _err($ex);
                $result = ['success' => false, 'error' => 'Runtime error', 'errorMessage' => $ex->getMessage(), 'errorCode' => $ex->getCode()];
                if (is_subclass_of($ex, Exception::class)) {
                    $result['information'] = $ex->information;
                }
            }
        } else {
            $result = ['success' => false, 'error' => 'Unknown API method'];
        }
        if ($result['success'] === false) {
            return (new ResponseMessage())->setHttpCode(500)->setContent($result);
        }
        return $result;
    }

    public function get_index() {
        throw new SecurityException("Access to root method not allowed");
    }

    public function onAccessNotAllowed(string $subactionName, ?string $httpMethod = null) {
        return ['success' => false, 'error' => 'Access not allowed'];
    }

    public static function tryAccessToController(): bool {
        $app = Application::get();
        if ($app->config->loginRequired) {
            if (!(static::isGuestAccessAllowed())) {
                return false;
            }
        }
        return true;
    }

}