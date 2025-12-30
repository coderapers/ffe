<?php
namespace app\framework\system\view;

use app\framework\system\interfaces\ReflectionProcessable;
use ArrayIterator;
use Attribute;
use IteratorAggregate;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use TypeError;

#[Attribute(Attribute::TARGET_CLASS)]
/**
 * Класс группы меню. Может вызываться как атрибут контроллера
 */
class MenuGroup extends Menu implements IteratorAggregate, ReflectionProcessable {

    /**
     * Массив подменю
     * @var Menu[]
     */
    private array $subitems = [];

    /**
     * Конструктор группы меню
     * @param string $key Ключ группы меню
     * @param string $title Заголовок
     * @param string $cssClass CSS-класс
     * @param array $data Массив `data-*` HTML-атрибутов
     */
    public function __construct(string $key, string $title, string $cssClass = '', array $data = []) {
        $this->key = trim($key);
        $this->title = $title;
        $this->cssClass = $cssClass;
        $this->data = $data;
    }

    public function isGroup(): bool {
        return true;
    }

    /**
     * Получить итератор элементов подменю
     * @return ArrayIterator<Menu>
     */
    public function getIterator(): ArrayIterator {
        return new ArrayIterator($this->subitems);
    }

    /**
     * Получить элемент подменю ключу
     * @param mixed $key
     * @return Menu
     */
    public function __get($key) {
        return $this->subitems[$key];
    }

    /**
     * Установить подпункт меню по имени
     * @param string $key Ключ подподпункта
     * @param Menu $value
     * @return void
     */
    public function __set($key, $value) {
        $key = trim("$key");
        $menuClass = Menu::class;
        if (is_subclass_of($value, $menuClass)) {
            $this->subitems[$key] = $value;
            $value->key = $key;
        } else {
            throw new TypeError("Trying to set submenu with name '$key' by object that isn't Menu");
        }
    }

    /**
     * Удалить элемент подменю по ключу
     * @param mixed $key
     * @return void
     */
    public function __unset($key) {
        if (isset($this->subitems[$key])) {
            unset($this->subitems[$key]);
        }
    }

    public function processReflection(ReflectionClass|ReflectionMethod $refl) {
        if ($refl instanceof ReflectionClass) {
            foreach ($refl->getMethods(ReflectionMethod::IS_PUBLIC) as $reflMethod) {
                /**
                 * @var ReflectionMethod $reflMethod
                 */
                
                /**
                 * @var ReflectionAttribute[]
                 */
                $attributes = $reflMethod->getAttributes(MenuItem::class);

                foreach ($attributes as $attribute) {
                    /**
                     * @var MenuItem
                     */
                    $menuItem = $attribute->newInstance();

                    $menuItem->processReflection($reflMethod);
                    $this->{$menuItem->key} = $menuItem;
                }
            }
            return $this;
        } else {
            return new TypeError("Processing reflection of menu group by ReflectionMethod is not allowed");
        }
    }

}