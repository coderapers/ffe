<?php
namespace app\controllers;

use app\framework\acl\annotations\{AuthorizationRequired, HttpMethods, PermissionDefinition};
use app\framework\db\exceptions\DataDuplicateException;
use app\framework\db\Model;
use app\framework\forms\{AbstractField, fields\Checkbox, Form};
use app\framework\forms\fields\{Button, Choice};
use app\framework\system\common\FormStateEnum;
use app\framework\system\common\HTML;
use app\framework\system\interfaces\Renderable;
use app\framework\system\view\{MenuGroup, MenuItem};
use app\framework\system\web\Controller;
use app\models\Role;
use app\models\User;

#[AuthorizationRequired]
#[PermissionDefinition('Access to admin-panel')]
#[MenuGroup('@admin', 'Administration')]
class AdminController extends Controller {

    #[MenuItem('index', 'Main page')]
    public function get_index() {
        return view('admin/index');
    }

    #[MenuItem('user', 'Create user', parameters: ['id' => 0])]
    #[HttpMethods(['GET', 'POST'])]
    public function any_user(int $id) {
        return $this->crud(user_model_class(), $id, onformcreated: function(Form $form, User $user) {
            $inviteColumn = user_model_class()::getInviteColumnName();
            if (($inviteColumn !== null) && $form->hasField($inviteColumn)) {
                $primaryKey = $user->getCurrentPrimaryKeyOfTable();
                $primaryKeyValue = $user->getId();
                $inviteField = $form->__get($inviteColumn);
                $inviteHash = $user->$inviteColumn;
                $inviteURL = full_url(user_model_class()::getUserContollerClass()::urlOfLogin([$primaryKey => $primaryKeyValue, $inviteColumn => $inviteHash]));
                $inviteField->notifies []= new HTML(function() use ($inviteURL) {
                    ?><span class="invite-url"><?=_e(_tr("Invite URL"))?>: <a href="<?=$inviteURL?>"><?=$inviteURL?></a></span><?php
                });
            }
        });
    }

    public static function urlOfUser(): array {
        return [static::class, 'any_user'];
    }

    #[MenuItem('roles', 'Roles')]
    public function get_roles() {
        return view('admin/roles');
    }

    #[MenuItem('role', 'Create role', parameters: ['id' => 0])]
    #[HttpMethods(['GET', 'POST'])]
    public function any_role(int $id) {
        $accessRights = \APP->getPermitableMethods();
        $role = Role::byId($id);
        $allowedMethods =  ($role !== null) ? $role->getAllowedMethods() : [];
        foreach (array_keys($accessRights) as $method) {
            $accessRights[$method] = (new Checkbox())->setCaption($accessRights[$method])->setChecked(isset($allowedMethods[$method]));
        }
        array_unshift($accessRights, new HTML(function() {
            ?><h3><?=_e(_tr('Access rights'))?></h3><?php
        }));
        return $this->crud(Role::class, $id, $accessRights, onsuccess: function(Form $form) use (&$id, $role, $accessRights) {
            $currentAccessRights = \APP->getPermitableMethods();
            foreach ($accessRights as $method => $field) {
                if (is_a($field, Checkbox::class)) {
                    $isChecked = $field->isChecked();
                    if ($isChecked) {
                        $role->allowMethod($method);
                    } elseif (!$isChecked && isset($currentAccessRights[$method])) {
                        $role->rejectMethod($method);
                    }
                }
            }
            return redirect(static::urlOfRoles());
        });
    }

    public static function urlOfRoles(): array {
        return [static::class, 'get_roles'];
    }

    public static function urlOfRole(): array {
        return [static::class, 'any_role'];
    }

    /**
     * Метод контроллера для CRUD-модели
     * @param class-string<Model> $modelClass Имя класса модели
     * @param int $id ID записи. Если указан 0, то производится показ формы создания записи
     * @param array<AbstractField|Renderable> $additionalFields Ассоциативный массив дополнительных полей
     * @param ?callable $onformcreated Колбэк, который вызывается при успешном создании/изменении формы
     * @param ?callable $onsuccess Колбэк, который вызывается при успешном создании/изменении записи в БД
     */
    public function crud(string $modelClass, int &$id, array $additionalFields = [], $onformcreated = null, $onsuccess = null) {
        $ok = false;
        $isPOST = request()->isPOST();
        if ($id > 0) {
            $model = $modelClass::byId($id);
        } else {
            $model = $modelClass::create();
        }
        $modelDescription = $model->getClass()::getModelDescription();
        $title = _tr($id > 0 ? "Save record" : "Create record") . ": $modelDescription";
        $buttonCaption = _tr($id > 0 ? "Save" : "Create");
        $form = $model->getForm($id > 0 ? FormStateEnum::EDIT : FormStateEnum::CREATE)->appendChild(
            (new Button())->asSubmit()
            ->setCaption($buttonCaption)
            ->setOnClick(function(Button $button) use ($model, $modelDescription, &$id, &$ok) {
                $data = $button->form->getData();
                $sensetiveColumns = $model->getClass()::getSensetiveColumns();
                foreach ($sensetiveColumns as $column) {
                    if ($data[$column] == '') {
                        $model->forgetColumn($column);
                    }
                }
                try {
                    $model->setFromArray($data)->save();
                    add_notify(_tr('Record saved') . ": $modelDescription");
                    $ok = true;
                    $model->reload();
                    $id = $model->getId();
                } catch (DataDuplicateException $ex) {
                    $duplicatedValue = $ex->getDuplicateValueRepresentation();
                    add_notify(_tr("Record '<<0>>' already exists", [$duplicatedValue]));
                }
            }))
        ;
        if (is_callable($onformcreated)) {
            $onformcreated($form, $model);
        }
        foreach ($additionalFields as $name => $field) {
            $form->appendChild($field, is_string($name) ? $name : null);
        }
        if ($isPOST) {
            $form->processRequestData();
            server_debug_console($id);
        }
        if ($ok) {
            if (is_callable($onsuccess)) {
                $result = $onsuccess($form);
                if ($result !== null) {
                    return $result;
                }
            }
            return redirect(static::methodURL([static::class, 'get_index']));
        }
        return view('admin/crud', ['title' => $title, 'form' => $form]);
    }
}