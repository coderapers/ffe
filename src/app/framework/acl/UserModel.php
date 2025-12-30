<?php
namespace app\framework\acl;
use app\framework\db\exceptions\DataDuplicateException;
use app\framework\db\Model;
use app\framework\forms\fields\Button;
use app\framework\system\common\AccessControlStage;
use app\framework\system\common\FormStateEnum;
use app\framework\system\exceptions\{NotFoundException, SecurityException};
use app\framework\system\web\Session;

/**
 * Абстрактный класс модели пользователя
 */
abstract class UserModel extends Model {

    /**
     * Массив элементов меню пользователя
     * @var 
     */
    private static ?array $userMenuLinks = null;

    /**
     * Получить объект пользователя по переданным данным для входа
     * @param array $assocFormData
     * @return void
     */
    abstract public static function getUserByCredentials(array $assocFormData): ?static;

    /**
     * Получить имя класса контроллера пользователя
     * @return class-string<UserController>
     */
    abstract public static function getUserContollerClass(): string;

    /**
     * Получить имя колонки для поля логина пользователя
     * @return void
     */
    abstract public static function getUserNameColumn(): string;

    /**
     * Проверить, имеет ли данный пользователь право на выполнение определенных методов PHP
     * @param string $methodConst Имя метода из констранты `__METHOD__`
     * @param bool $throwOnAccessDenied Выбрасывать исключение `SecurityException` при отсутствии прав доступа к методу.
     * @param bool $reload Требуется ли перекэшировать права доступа
     * @throws SecurityException Выбрасываen исключение `SecurityException` при отсутствии прав доступа к методу.
     * @return bool
     */
    abstract public function can(string $methodConst, bool $throwOnAccessDenied = false, bool $reload = false): bool;

    /**
     * Функция авторизации пользователя
     * @param array $assocFormData Данные переданные в форме
     * @return UserModel Метод возвращает экземпляр модели пользователя.
     * @throws NotFoundException Выбрасывает исключение `NotFoundException`, если пользователь не найден
     * @throws SecurityException Выбрасывает исключение `SecurityException`, если пользователь не имеет доступа в результате ошибки безопасности, например, если он заблокирован.
     */
    public static function authorizeUser(array $assocFormData): ?static {
        $user = static::getUserByCredentials($assocFormData);
        if ($user !== null) {
            static::setCurrentUserId($user->getPrimaryKeyValue());
        }
        return $user;
    }

    /**
     * Сгенерировать имя пользователя
     * @return string
     */
    public static function generateUserName(): string {
        return 'user_' . time() . '_' . static::getRecordsCount();
    }

    /**
     * Функция авторизации пользователя
     * @param array $assocFormData Данные переданные в форме
     * @return static
     */
    public static function registerUser(array $assocFormData): static {
        $user = static::create();
        $user->setFromArray($assocFormData);
        $user->insert();
        return $user;
    }

    /**
     * Установить или получить ID текущего пользователя в сессии
     * @param int|string|bool|float|null $id
     * @return int|string|bool|float|null
     */
    private static function currentUser(int|string|bool|float|null $id = null): int|string|bool|float|null {
        Session::activate();
        if ($id === null) {
            return isset($_SESSION[__METHOD__]) ? $_SESSION[__METHOD__] : null;
        } else {
            $_SESSION[__METHOD__] = $id;
        }
        return $id;
    }

    /**
     * Установить ID текущего пользователя в сессию
     * @param int|string|bool|float|null $id
     * @return void
     */
    public static function setCurrentUserId(int|string|bool|float|null $id): void {
        if ($id === null) {
            \APP->changeUser(null);
        } elseif ($id !== 0) {
            \APP->changeUser(static::byIdOrFail($id));
        }
        self::currentUser($id);
    }

    /**
     * Получить ID текущего пользователя из сессии
     * @return bool|float|int|string|null
     */
    public static function getCurrentUserId(): int|string|bool|float|null {
        return self::currentUser();
    }

    public function isStorePermitted(): bool {
        if ($this->getId() === 0) {
            return false;
        }
        return true;
    }

    /**
     * Получить объект текущего пользователя
     * @return ?UserModel
     */
    public static function getCurrentUser(): ?UserModel {
        $id = self::currentUser();
        $userModel = \APP->getUserModelClass();
        if ($id === 0) {
            $result = $userModel::create();
            $result->{$result->getCurrentPrimaryKeyOfTable()} = 0;
            $result->{$userModel::getUserNameColumn()} = "Developer";
            return $result;
        }
        if ($id !== null) {
            $result = $userModel::byId($id);
            return $result;
        }
        return null;
    }

    /**
     * Получить имя колонки для быстрого входа
     * @return ?string Если необходимо предусмореть возможность быстрого входа, то метод должен возвращать имя колонки в модели, иначе возвращает `null`
     */
    public static function getInviteColumnName(): ?string {
        return null;
    }

    /**
     * Получить текущий класс модели
     * @phpstan-import-type TUserModel from \app\framework\system\Typing
     * @return class-string<TUserModel|Model>
     */
    public static function currentClass(): string {
        return \APP->getUserModelClass();
    }

    public static function getFormFieldsAfter(FormStateEnum $formState, ?string $stage = null): array {
        $result = [];
        if ($formState == FormStateEnum::ACCESS_CONTROL) {
            if ($stage == AccessControlStage::LOGIN->value) {
                $result []= (new Button())->setCaption(_tr("Sign in"))->asSubmit()->setOnClick(function(Button $button) {
                    $notifies = [];
                    try {
                        $result = static::authorizeUser(\APP->request->data());
                        $button->form->setResult($result);
                    } catch (SecurityException $ex) {
                        $notifies []= view_notify(_tr($ex->getMessage()));
                        $button->form->setResult($ex, false);
                    } catch (NotFoundException $ex) {
                        $notifies []= view_notify(_tr($ex->getMessage()));
                        $button->form->setResult($ex, false);
                    }
                    $button->notifies = $notifies;
                });
            } elseif ($stage == AccessControlStage::REGISTRATION->value) {
                $result []= (new Button())->setCaption(_tr("Sign up"))->asSubmit()->setOnClick(function(Button $button) {
                    $notifies = [];
                    try {
                        $result = static::registerUser(\APP->request->data());
                        $button->form->setResult($result);
                    } catch (DataDuplicateException $ex) {
                        $button->form->setResult($ex, false);
                    }
                    $button->notifies = $notifies;
                });
            }
        }
        return array_merge($result, parent::getFormFieldsAfter($formState, $stage));
    }

    public function overrideValue(string $column, $value, FormStateEnum $formState = FormStateEnum::CREATE, string|null $stage = null) {
        if ($formState == FormStateEnum::EDIT) {
            $columnDefinition = static::getDefinition()->properties[$column];
            if ($columnDefinition->isSensetiveValue()) {
                return '';
            }
        }
        return $value;
    }
}