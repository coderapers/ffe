<?php
    /**
     * @var string $inviteLink Ссылка для быстрого входа
     */
?><? extend('layout') ?>
<div class="frame-standalone user-registered">
    <h1><?=_e('User registered')?></h1>
    <? if ($inviteLink != ''): ?>
        <? $inviteLink = full_url($inviteLink) ?>
        <div class="invite-link">
            <p><?=_e(_tr('You can use this link for invite user or quick login'))?>:</p>
            <p><a href="<?= $inviteLink ?>"><?= $inviteLink ?></a></p>
        </div>
    <? endif; ?>
    <hr>
    <p><a href="/"><?=_e(_tr("Back to home page"))?></a></p>
</div>