<?php
    $type = _e(strtolower(trim($type ?? 'info')));
?><div class="notify notify-<?=$type?>">
    <span class="text"><?=_e($text)?></span>
</div>