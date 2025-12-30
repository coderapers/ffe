<?php
extend('layout');

use app\controllers\AdminController;
use app\models\Role;

if (!user_is_developer() && !current_user()->boundRole()->isSuperuser) {
    render_notify(_tr("You don't have access to this section of site"), 'error');
    return;
}

$roles = Role::getAssociative();
$instances = Role::find(['id' => _in(array_keys($roles))])->getAssocByKeyData();
$methodTitles = \APP->getPermitableMethods();

set_page_title('Roles - Administration');
?>
<div class="roles-page">
    <ul class="roles-list">
    <? foreach ($roles as $id => $role): ?>
        <li class="role-item">
            <div class="role-name"><?=_e($role)?></div>
            <? $allowedMethods = $instances[$id]->getAllowedMethods(); if (count($allowedMethods) > 0): ?>
                <ul class="role-rights">
                <? foreach ($allowedMethods as $title): ?>
                    <li><?=_e(_tr($title))?></li>
                <? endforeach; ?>
                </ul>
            <? else: ?>
                <? if ($instances[$id]->isSuperuser): ?>
                    <i><?=_e(_tr("This role is superuser"))?>. </i>
                <? endif; ?>
                <i><?=_e(_tr("This role doesn't have any another access rights"))?>. </i>
            <? endif; ?>
            <li class="edit-role-link"><a href="<?=AdminController::methodURL(['any_role'], ['id' => $id]) ?>"> + <?=_e(_tr('Set access rights / Edit role'))?></a></li>
        </li>
    <? endforeach; ?>
    </ul>
</div>