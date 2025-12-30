<?php

/**
 * Класс для отрисовки компонентов через магический вызов
 */
class Component {

    /**
     * Отрисовать компонент по имени магического метода
     * @param mixed $method Имя компонента. Символы `__` преобразовываются в символ разделения подпапок. Компонент должен находиться в папке представлений, в подпапке `components`
     * @param mixed $args Аргументы. Должен включать в себя один аргумент с ассоциативным массивом имени переменных, которые будут развернуты в представлении.
     * @return void
     */
    public static function __callStatic($method, $args) {
        $componentName = str_replace('__', '/', trim($method));
        if ($componentName[0] != '/') {
            $componentName = "/$componentName";
        }
?><component name="<?=_e($method)?>"><?
        render(build_component($componentName, $args[1] ?? []));
?></component><?
    }
}