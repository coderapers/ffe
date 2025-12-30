<?php
    use app\framework\system\view\{Menu, MenuGroup, MenuItem};
    /**
     * @var Menu|MenuGroup|MenuItem $item
     */

?>
<? if ($item->isGroup()): ?>
    <li id="-menu-<?=_e($item->key)?>" class="<?=_e(trim('menu-group ' . $item->cssClass))?>" <?=$item->dataAttribute()?>>
        <? if ($item->title != ''): ?>
        <span class="menu-title"><?=_e($item->title)?></span>
        <? endif; ?>
        <ul class="menu-submenu">
            <? foreach (iterator_to_array($item->getIterator()) as $item): ?>
                <? include __FILE__ ?>
            <? endforeach; ?>
        </ul>
    </li>
<? else: ?>
    <li id="-menu-<?=_e($item->key)?>" class="<?=_e(trim('menu-item ' . ($item->url == $currentUrl ? 'menu-selected ' : '') . $item->cssClass))?>" <?=$item->dataAttribute()?>>
        <a href="<?=_e($item->url)?>"><span class="menu-title"><?=_e($item->title)?></span></a>
    </li>
<? endif; ?>