<?php
    $currentUser = current_user();
    if ($currentUser !== null) {
        $currentUserName = _e($currentUser->login);
    } else {
        $currentUserName = _e(_tr('Guest'));
    }
?>
<div class="user-block">
    <div class="info">
        <?=_e(_tr('Hello'))?>, <span class="username"><?=$currentUserName?></span>
        <? if (is_logged_in()): ?>
            <span class="logout-link"><a href="<?=url_of_logout()?>"><?=_e(_tr("Logout"))?></a></span>
        <? endif; ?>
    </div>
</div>