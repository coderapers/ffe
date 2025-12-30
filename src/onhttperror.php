<?
/**
 * Стандартный шаблон ошибки, если никакой шаблон из папки `errors` не подошел.
 * 
 * @var int $httpCode
 * @var string $errorMessage
 */
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HTTP <?=$httpCode?> Error</title>
</head>
<body>
<style>

html, body {
    background-color: blue;
    color: white;
    font-family: Consolas;
    font-size: 10pt;
}

.bsod {
    margin: 20px;
}

</style>
<div class="bsod">
    <h1><?=$httpCode?> Error</h1>
    <h3><?=htmlspecialchars($errorMessage)?></h3>
    <p>A problem has been detected and Windows has been shut down to prevent damage to your computer.</p>
    <?if($isDevelopmentConfig):?>
        <pre style="max-width: 100vw; text-wrap: unset;"><?=htmlspecialchars("$exception")?></pre>
    <?endif;?>
</div>
</body>
</html>