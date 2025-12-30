<?
    $notifies = notifies();
?><div class="global-notifies">
    <? foreach ($notifies as $notify): ?>
        <? render($notify) ?>
    <? endforeach; ?>
</div>