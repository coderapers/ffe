<?php
    /**
     * @var \Throwable $exception
     */
?><? extend('layout') ?>
<div class="http-error">
    <h1><?=_e($exception->getMessage())?></h1>
    <a href="<?=url_of_home()?>"><?=_e(_tr("Back to home page"))?></a>
</div>