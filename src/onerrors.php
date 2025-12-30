<?php

set_error_handler(function(int $code, string $message, $filename, int $line) {
    throw new \ErrorException($message, $code, \E_ERROR, $filename, $line);
});

/**
 * Вывести сообщение о фатальной ошибке
 * @param \Throwable $ex
 * @return never
 */
function fatal_error_render(\Throwable $ex): void {
    try {
        server_debug_console(str_repeat('-', 60) . PHP_EOL . var_export($ex, true));
    } catch (\ErrorException $exportException) {
        if (str_contains($exportException->getMessage(), 'handle circular references')) {
            server_debug_console(str_repeat('-', 60) . PHP_EOL . $ex);
        } else {
            server_debug_console(str_repeat('-', 60) . PHP_EOL . "CANT var_dump() due exception: $exportException");
        }
    }
    ?><pre style="all: revert; position: fixed; left: 0; top: 0; width: 100vw; box-sizing: border-box; padding: 1px; margin: 0px; border: 2px solid red; text-wrap: unset; font-size: 8pt; background: #faa; color: #000;">
<?php echo "FATAL ERROR!" . PHP_EOL . "$ex"; ?>
    </pre><?php
}