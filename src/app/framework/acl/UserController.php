<?php
namespace app\framework\acl;
use app\framework\acl\annotations\AuthorizationRequired;
use app\framework\db\exceptions\DataDuplicateException;
use app\framework\forms\fields\Text;
use app\framework\system\common\{AccessControlStage, FormStateEnum};
use app\framework\system\exceptions\InvalidCredentialsException;
use app\framework\system\web\Controller;
use app\framework\system\exceptions\{SecurityException, LoginRequiredException};

/**
 * Абстрактный класс контроллера к панели управления пользователя
 * 
 * @phpstan-import-type TUserModel from \app\framework\system\Typing
 */
abstract class UserController extends Controller {

    /**
     * Страница входа
     * @return \app\framework\forms\Form
     */
    public function get_index() {
        require_login();
        return current_user()->getForm(FormStateEnum::EDIT);
    }

    /**
     * Метод, который вызывается, чтобы гарантировать наличие авторизации у пользователя
     * @throws LoginRequiredException Выбрасывает исключение `LoginRequiredException`, если у пользователя отсуствует авторизация
     * @return void
     */
    public static function requireLogin(): void {
        if (UserModel::getCurrentUserId() === null) {
            throw new LoginRequiredException(_tr("Authorization required"));
        }
    }

    #[AuthorizationRequired(false)]
    /**
     * Страница входа
     * @return \app\framework\system\view\View|\app\framework\system\web\ResponseMessage
     */
    public function any_login() {
        $class = static::getUserModelClass();
        $developerAccessToken = \APP->config->developerAccessToken;
        if ($developerAccessToken !== null) {
            if ($_SERVER['QUERY_STRING'] === "=$developerAccessToken") {
                $class::setCurrentUserId(0);
                _w("Developer access taken!");
                return redirect(url_of_home());
            }
        }
        $inviteColumn = $class::getInviteColumnName();
        if ($inviteColumn !== null) {
            if (isset(\APP->request[$inviteColumn])) {
                $primaryKeyColumn = $class::getPrimaryKeyForModel();
                if (isset(\APP->request[$primaryKeyColumn])) {
                    $credentials = \APP->request->data();
                    $currentUser = $class::authorizeUser($credentials);
                    if ($currentUser !== null) {
                        return redirect(url_of_home());
                    } else {
                        throw (new InvalidCredentialsException(_tr("User by specified credentials not found")))->setInformation($credentials);
                    }
                }
            }
        }
            
        /**
         * @phpstan-import-type TUserModel from \app\framework\system\Typing
         * @var TUserModel
         */
        $model = $class::create();

        $form = $model->getForm(FormStateEnum::ACCESS_CONTROL, AccessControlStage::LOGIN->value);
        if (\APP->request->isPOST()) {
            if (($user = $form->processRequestData()->getSuccessResult()) !== null) {
                return redirect(url_of_home());
            }
        }

        return view('user/form', ['form' => $form]);
    }

    /**
     * Получить адрес страницы для входа
     * @param array $parameters Подставляемые параметры в строку запроса
     * @return string
     */
    public static function urlOfLogin(array $parameters = []): string {
        return static::methodURL([static::class, 'any_login'], $parameters);
    }

    #[AuthorizationRequired(true)]
    /**
     * Страница выхода
     * @return \app\framework\system\web\ResponseMessage
     */
    public function any_logout() {
        $class = static::getUserModelClass();
        $class::setCurrentUserId(null);
        if (\APP->config->loginRequired) {
            return redirect(static::urlOfLogin());
        }
        return redirect(url_of_home());
    }

    /**
     * Получить адрес страницы для выхода
     * @return string
     */
    public static function urlOfLogout(): string {
        return static::methodURL([static::class, 'any_logout']);
    }

    #[AuthorizationRequired(false)]
    /**
     * Страница регистрации
     * @return \app\framework\system\view\View|\app\framework\system\web\ResponseMessage
     */
    public function any_registration() {
        $allowRegistrationHash = \APP->config->allowRegistrationHash;
        $allowRegistrationHash = "$allowRegistrationHash";
        $isRegistrationAllowedByHash = $allowRegistrationHash != '' ? array_key_exists($allowRegistrationHash, \APP->request->data()) : false;
        if (!\APP->config->registrationAllowed && !$isRegistrationAllowedByHash) {
            return view_notify(_tr('Registration not allowed'), 'error');
        }
        $class = static::getUserModelClass();
        $currentUser = current_user();
        if ($currentUser !== null) {
            $currentUser->can("$class::create", true);
        }
        
        /**
         * @phpstan-import-type TUserModel from \app\framework\system\Typing
         * @var TUserModel
         */
        $model = $class::create();

        $form = $model->getForm(FormStateEnum::ACCESS_CONTROL, AccessControlStage::REGISTRATION->value);
        if ($isRegistrationAllowedByHash) {
            $form->appendChild((new Text())->asHidden(), $allowRegistrationHash);
        }
        if (\APP->request->isPOST()) {
            if (($user = $form->processRequestData()->getSuccessResult()) !== null) {
                /**
                 * @var UserModel $user
                 */
                
                $userClass = \APP->getUserModelClass();
                $primaryKeyColumn = $userClass::getPrimaryKeyForModel();
                $inviteColumn = $userClass::getInviteColumnName();
                $user->reload();
                if ($inviteColumn !== null) {
                    $loginParameters = [$primaryKeyColumn => $user->getId(), $inviteColumn => $user->$inviteColumn];
                    $inviteLink = static::methodURL([static::class, 'get_login'], $loginParameters);
                } else {
                    $inviteLink = '';
                }
                return redirect([static::class, 'get_registrationSuccess'], ['inviteLink' => $inviteLink]);
            } elseif (($ex = $form->processRequestData()->getFailedResult()) !== null) {
                if ($ex instanceof DataDuplicateException) {                    
                    $duplicatedColumnName = $ex->getDuplicateColumn();
                    $duplicatedValue = $ex->getDuplicateValueRepresentation();
                    $form->__get($duplicatedColumnName)->notifies []= view_notify(_tr("Record '<<0>>' already exists", [$duplicatedValue]), 'error');
                }
            }
        }
        return view('user/form', ['form' => $form]);
    }

    /**
     * Получить адрес страницы для регистрации
     * @return string
     */
    public static function urlOfRegistration(): string {
        return static::methodURL([static::class, 'any_registration']);
    }

    #[AuthorizationRequired(false)]
    /**
     * Страница, которая вызывается при успешной регистрации
     * @param mixed $inviteLink Если у пользователя есть ссылка для быстрого входа, то она будет отображена через этот параметр запроса
     * @return \app\framework\system\view\View
     */
    public function get_registrationSuccess($inviteLink = null) {
        return view('user/registered', ['inviteLink' => "$inviteLink"]);
    }

    /**
     * Страница входа/регистрации по ссылке быстрого входа
     * @param mixed $invite
     * @return \app\framework\forms\Form|\app\framework\system\view\View|\app\framework\system\web\ResponseMessage
     */
    public function get_invite($invite) {
        if (!\APP->config->inviteAllowed) {
            return view_notify(_tr('Registration by invite not allowed'), 'error');
        }
        $class = static::getUserModelClass();
        $inviteColumn = $class::getInviteColumnName();
        if ($inviteColumn === null) {
            throw (new SecurityException(_tr('Registration by invite not working')))->setInformation($this);
        }
        $model = $class::findOne([$inviteColumn => $invite]);
        if ($model === null) {
            /**
             * @phpstan-import-type TUserModel from \app\framework\system\Typing
             * @var TUserModel
             */
            $model = new $class();

            $model->$inviteColumn = $invite;
            $model->save();
            return $model->getForm(FormStateEnum::ACCESS_CONTROL, AccessControlStage::REGISTRATION_SUCCESS->value);
        } else {
            return redirect(url_of_home());
        }
    }

    /**
     * Получить имя класса модели пользователя
     * @return class-string<TUserModel>
     */
    public static function getUserModelClass(): string {
        return \APP->getUserModelClass();
    }
}