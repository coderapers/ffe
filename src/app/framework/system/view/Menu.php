<?php
namespace app\framework\system\view;

use app\framework\system\interfaces\Renderable;

/**
 * Абстрактный класс меню
 */
abstract class Menu implements Renderable {

    /**
     * Глобальный статический объект корня меню
     * @var 
     */
    private static ?MenuGroup $globalMenu = null;

    /**
     * Ключ меню
     * @var string
     */
    public string $key;

    /**
     * Заголовок меню
     * @var string
     */
    public string $title;

    /**
     * CSS-класс меню
     * @var string
     */
    public string $cssClass;

    /**
     * HTML-атрибуты данных `data-...`
     * @var string[]
     */
    public array $data;

    public function render(): void {
        render(view('menu/item', ['menu' => $this]));
    }

    /**
     * Проверить, что элемент меню является групповым
     * @return bool
     */
    public function isGroup(): bool {
        return false;
    }
    
    /**
     * Собрать для вывода HTML-атрибуты `data-...`
     * @return string
     */
    public function dataAttribute(): string {
        $attributes = [];
        foreach ($this->data as $key => $value) {
            $attributes["data-" . strtolower(trim($key))] = "$value";
        }
        return View::arrayToAttributesHTML($attributes);
    }

    /**
     * Получить экземпляр глобального статического объекта корня меню
     * @return MenuGroup
     */
    public static function global(): MenuGroup {
        if (static::$globalMenu === null) {
            static::$globalMenu = new MenuGroup('', '');
        }
        return static::$globalMenu;
    }
}