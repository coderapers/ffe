<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=build_page_title()?></title>
    <link rel="stylesheet" href="/css/noscript_main.css">
</head>
<body class="layout">
<div class="logo">
    <h1><?=_e(_tr(site_title()))?></h1>
</div>
<header>
    <? Component::userblock() ?>
    <? if (is_logged_in()): ?>
        <? if (current_user()?->isSuperuser()): ?>
            <? Component::menu() ?>
        <? endif; ?>
    <? endif; ?>
    <? Component::globalNotifies() ?>
</header>
<div class="content-outer">
    <? content() ?>
</div>
<footer>
    <?=_e(copyright())?>
</footer>
</body>
</html>