<?php
    use app\framework\forms\AbstractField;
    use app\framework\forms\fields\Checkbox;

    $choiceClass = Checkbox::class;
    $renderNotifies = function() use ($origin) {
        ?><div class="notifies">
        <? foreach($origin->getNotifies() as $nofify): ?>
            <? render($nofify) ?>
        <? endforeach; ?>
        </div><?
    };

    $renderOrigin = function() use ($origin, $renderNotifies) {
        ?><div class="origin">
            <? render($origin); ?>
            <? $renderNotifies(); ?>
        </div><?
    };

    /**
     * @var AbstractField $origin
     */
    if (is_hidden($origin) || must_render_only_origin($origin)) {
        return $renderOrigin();
    }
?><div class="field">
<? if (is_a($origin, $choiceClass)): ?>
    <? render($origin); ?> <span class="caption"><?=_e($origin->caption)?></span>
<? else: ?>
    <p class="caption"><?=_e($origin->caption)?></p>
    <? $renderOrigin(); ?>
<? endif; ?>
</div>