<?php
namespace app\framework\system\interfaces;

/**
 * Интерфейс, указывающий на объект, который должен быть закрыт в любом случае по завершению обработки запроса
 */
interface Closeable {

    /**
     * Закрыть объект
     * @return void
     */
    public function close(): void;
}