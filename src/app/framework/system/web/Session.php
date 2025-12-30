<?php
namespace app\framework\system\web;

use app\framework\system\exceptions\NotFoundException;
use app\framework\system\view\View;
use SessionHandlerInterface;

/**
 * Класс сессии
 */
abstract class Session implements SessionHandlerInterface {

    /**
     * Константа ключа хранения нотификаций
     * @var string
     */
    const NOTIFIES_KEY = 'notifies';

    public static function isActive(): bool {
        return session_status() == \PHP_SESSION_ACTIVE;
    }

    /**
     * Активировать сессию
     * @return bool Возвращает `true`, если сессия была активирована. Если сессия была ранее активирована, то возвращается `false`.
     */
    public static function activate(): bool {
        if (static::isActive()) {
            return false;
        }
        return session_start();
    }

    /**
     * Получить или установить массив одноразовых объектов
     * @param ?array $values Если передан массив, то значение устанавливается в сессию, иначе - возвращается.
     */
    private static function flushes(?array $values = null): ?array {
        if ($values !== null) {
            $serialization = serialize($values);
            $_SESSION[__METHOD__] = $serialization;
            return null;
        } elseif (isset($_SESSION[__METHOD__])) {
            $serialization = unserialize($_SESSION[__METHOD__]);
            return $serialization;
        } else {
            return [];
        }
    }

    /**
     * Установить одноразовое значение для сессии
     * @param string $key Ключ значения
     * @param mixed $value Значение
     * @return void
     */
    public static function setFlush(string $key, $value): void {
        $flushes = self::flushes();
        $flushes[$key] = $value;
        self::flushes($flushes);
    }

    /**
     * Получить одноразовое значение сессии, но не удалять его.
     * @param string $key Ключ значения
     * @return mixed
     */
    public static function peekFlush(string $key) {
        $flushes = self::flushes();
        if (isset($flushes[$key])) {
            return $flushes[$key];
        } else {
            throw (new NotFoundException(_tr("Item with key '<<0>>' not found in session flush values", [$key])))->setInformation($key);
        }
    }

    /**
     * Получить одноразовое значение сессии и удалить его из сессии
     * @param string $key Ключ значения
     * @param mixed $default Значение по умолчанию, если ключ значения не найден.
     */
    public static function getFlush(string $key, $default = null) {
        $flushes = self::flushes();
        if (isset($flushes[$key])) {
            $result = $flushes[$key];
            unset($flushes[$key]);
            self::flushes($flushes);
            return $result;
        } else {
            return $default;
        }
    }

    /**
     * Получить массив нотификаций
     * @return View[]
     */
    public static function peekNotifies(): array {
        $notifies = static::peekFlush(static::NOTIFIES_KEY);
        return $notifies;
    }

    /**
     * Получить массив нотификаций и удалить его из сессии
     * @return View[]
     */
    public static function getNotifies(): array {
        $notifies = static::getFlush(static::NOTIFIES_KEY, []);
        return $notifies;
    }

    /**
     * Добавить нотификацию
     * @param string $text Текст нотификации
     * @param ?string $type Тип нотификации
     * @param ?string $key Ключ нотификации
     * @return View Возвращает сгенерированное представление нотификации
     */
    public static function addNotify(string $text, ?string $type = null, ?string $key = null): View {
        try {
            $notifies = static::peekNotifies();
        } catch (NotFoundException) {
            $notifies = [];
        }
        $result = view_notify($text, $type);
        if ($key === null) {
            $notifies []= $result;
        } else {
            $notifies[$key] = $result;
        }
        static::setFlush(static::NOTIFIES_KEY, $notifies);
        return $result;
    }
}