<?php
namespace app\models;
use app\controllers\UserController;
use app\framework\acl\UserModel;
use app\framework\db\AbstractFetcher;
use app\framework\db\AbstractRecord;
use app\framework\forms\fields\Choice;
use app\framework\forms\fields\Password;
use app\framework\system\common\AccessControlStage;
use app\framework\system\common\FormStateEnum;
use app\framework\system\exceptions\{NotFoundException, SecurityException};
use SensitiveParameterValue;

/**
 * Модель пользователя
 * 
 * @property int $id ID
 * @property string $login Логин                                    <br> VARCHAR(50) NOT NULL UNIQUE
 * @property SensitiveParameterValue<string> $password Пароль       <br> VARCHAR(255) NOT NULL
 * @property string $quicklogin Хэш быстрого входа                  <br> VARCHAR(255) NOT NULL UNIQUE DEFAULT ''
 * @property string $name ФИО пользователя                          <br> VARCHAR(255) NOT NULL DEFAULT ''
 * @property int $role Роль пользователя                            <br> INT(11) NOT NULL
 * @property bool $blocked Признак блокировки пользователя          <br> BIT(1) NOT NULL DEFAULT 0
 * @index `role` (`role`)
 * @index `blocked` (`blocked`)
 * @method ?Role boundRole()
 */
class User extends UserModel {

    private static array $aceessRights = [];
    private ?bool $__isSuperuser = null;

    public static function getModelDescription(): string {
        return _tr("Users");
    }

    public static function getUserNameColumn(): string {
        return 'login';
    }

    /**
     * Найти тикеты пользователя
     * @return AbstractFetcher<Ticket>
     */
    public function findTicket(array $condition = []): AbstractFetcher {
        return Ticket::find(array_merge($condition, ['createdByUser' => $this->id]));
    }

    public static function getUserByCredentials(array $assocFormData): ?static {
        if (isset($assocFormData['quicklogin']) && isset($assocFormData['id'])) {
            $user = static::findOne(['quicklogin' => $assocFormData['quicklogin'], 'id' => $assocFormData['id']]);
            /* FIXME: Уточнить логику создания новых пользоваьтелей с АВ
            if ($user === null) {
                $user = static::create(['login' => static::generateUserName(), 'password' => generate_password()]);
            }
            */
            return $user;
        } else {
            return static::findOne(['login' => $assocFormData['login'], 'password' => $assocFormData['password']]);
        }
    }

    /**
     * @inheritDoc
     * @param static $record
     * @return void
     */
    public static function onBeforeInsert(AbstractRecord $record): void {
        $record->quicklogin = hash('sha256', random_bytes(32));
    }

    /**
     * Получить имя класса контроллера пользователя
     * @return class-string<UserController>
     */
    public static function getUserContollerClass(): string {
        return UserController::class;
    }
    
    public static function authorizeUser(array $assocFormData): static {
        $user = static::getUserByCredentials($assocFormData);
        if ($user !== null) {
            if ($user->blocked) {
                throw new SecurityException(_tr("User is blocked"));
            }
            static::setCurrentUserId($user->getId());
            return $user;
        } else {
            throw new NotFoundException(_tr("User with specified credentials not found"));
        }
    }

    public static function getInviteColumnName(): ?string {
        return 'quicklogin';
    }

    public static function getFormColumnsForStateEnum(FormStateEnum $formState, ?string $stage = null): ?array {
        if ($formState == FormStateEnum::ACCESS_CONTROL) {
            if ($stage == AccessControlStage::LOGIN->value) {
                return ['login', 'password'];
            } elseif ($stage == AccessControlStage::REGISTRATION->value) {
                return ['login', 'role', 'password'];
            }
        } elseif ($formState == FormStateEnum::CREATE) {
            $inviteColumn = static::getInviteColumnName();
            $result = parent::getFormColumnsForStateEnum($formState, $stage);
            if ($inviteColumn !== null) {
                $result = array_remove_value($result, $inviteColumn);
            }
            return $result;
        }
        return null;
    }

    public static function getFormFieldsAfter(FormStateEnum $formState, ?string $stage = null): array {
        $result = [];
        if ($formState == FormStateEnum::ACCESS_CONTROL) {
            if ($stage == AccessControlStage::REGISTRATION->value) {
                $result['password__confirm'] = (new Password())->setCaption(_tr("Confirm password"));
            }
        }
        return array_merge($result, parent::getFormFieldsAfter($formState, $stage));
    }

    public function getFormCustomization(FormStateEnum $formState, ?string $stage = null): array {
        return [
            'role' => (new Choice())->setOptions(Role::getAssociative())
        ];
    }
    
    /**
     * Получить все права доступа для текущего пользователя
     * @param bool $reload Перезагрузить значения из базы данных
     */
    public function getAccessRights(bool $reload = false): ?array {
        $userId = $this->getId();
        if (!$reload && isset(static::$aceessRights[$userId])) {
            return static::$aceessRights[$userId];
        }
        $permitableMethods = \APP->getPermitableMethods();
        if ($userId === 0) {
            return $permitableMethods;
        }
        $role = $this->boundRole();
        static::$aceessRights[$userId] = $role->getAllowedMethods();
        return static::$aceessRights[$userId] ?? null;
    }

    /**
     * Метод проверки, что пользователь имеет право выполнять определенные методы
     * @param string $methodConst Имя метода PHP в формате константы __METHOD__. Например: `Model::create`
     * @param bool $throwOnAccessDenied Признак того, что надо выбрасывать исключение `SecurityException`, если пользователь не имеет прав доступа
     * @param bool $reload Перезагрузить настройки доступа из базы данных
     * @throws SecurityException Выбрасывает исключение `SecurityException`, если пользователь не имеет доступа к запрашиваемому методу и параметр `$throwOnAccessDenied` передан как `true`
     * @return bool Возвращает `true`, если пользователь имеет доступ к запрашиваемому методу, иначе возвращается `false`, если параметр `$throwOnAccessDenied` передан как `false`
     */
    public function can(string $methodConst, bool $throwOnAccessDenied = false, bool $reload = false): bool {
        $userId = $this->getId();
        if ($userId === 0) {
            return true;
        }
        $currentAccessRights = (static::getAccessRights($reload) ?? []);
        $isAllow = isset($currentAccessRights[$methodConst]);
        if ($throwOnAccessDenied && !$isAllow) {
            throw (new SecurityException(_tr("Action not permitted")))->setInformation($methodConst);
        }
        return $isAllow;
    }

    /**
     * Проверить, является ли пользователь суперпользователем
     * @return bool
     */
    public function isSuperuser(): bool {
        if ($this->__isSuperuser === null) {
            if ($this->id === 0) {
                $this->__isSuperuser = true;
            } else {
                $this->__isSuperuser = $this->boundRole()?->isSuperuser ?? false;
            }
        }
        return $this->__isSuperuser;
    }
}