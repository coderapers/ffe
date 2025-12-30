<?php
use app\controllers\AdminController;

if (!user_is_developer() && !current_user()->boundRole()->isSuperuser) {
    render_notify(_tr("You don't have access to this section of site"), 'error');
    return;
}
use app\framework\db\AbstractFetcher;
use app\models\Role;
use app\models\User;

/**
 * @var AbstractFetcher|User[]
 */
$users = \APP->getUserModelClass()::find();

$roles = Role::getAssociative();

?>
<div class="users-table">
    <table width="100%">
        <thead>
            <tr>
                <th>ID</th>
                <th><?=_e(_tr('Login'))?> (<?=_e(_tr('Fullname'))?>)</th>
                <th><?=_e(_tr('Role'))?></th>
                <th><?=_e(_tr('Blocked'))?></th>
                <th><?=_e(_tr('Actions'))?></th>
            </tr>
        </thead>
        <tbody>
            <? foreach ($users as $user) :?>
            <tr>
                <td><?=_e(_tr($user->id))?></td>
                <td>
                    <a href="<?= method_url(AdminController::urlOfUser(), ['id' => $user->id]) ?>">
                        <?=_e(_tr($user->login))?>
                    </a> <? if (trim($user->name) != ''): ?>(<?=_e(_tr($user->name))?>)<? endif; ?>
                </td>
                <td>
                    <? if (isset($roles[$user->role])): ?>
                        <?=_e(_tr($roles[$user->role]))?>
                    <? else: ?>
                        <i><?=_e(_tr("Not set"))?></i>
                    <? endif; ?>
                </td>
                <td><?=_e(_tr($user->blocked ? 'Yes' : 'No'))?></td>
                <td class="actions">

                </td>
            </tr>
            <? endforeach; ?>
        </tbody>
    </table>
</div>