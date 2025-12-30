<?php
    use app\framework\forms\Form;
    use app\framework\system\common\AccessControlStage;

    /**
     * @var Form $form
     */

    set_page_title($form->getAccessControlFormStage() == AccessControlStage::REGISTRATION->value ? 'Registration' : 'Sign in');
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=build_page_title()?></title>
</head>
<body>
    <div class="user-profile">
        <? render($form) ?>
    </div>
</body>
</html>