<?php
    $item = menu_tree();
    $currentUrl = current_url();
?><div class="menu-tree">
    <ul class="menu-root">
        <? include 'menu-iterator.php' ?>
    </ul>
</div>