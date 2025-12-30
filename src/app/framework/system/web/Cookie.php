<?php
namespace app\framework\system\web;

/**
 * Класс хранения информации о Cookies
 */
class Cookie {

    /**
     * Количество секунд в дне
     * @var int
     */
    const MAX_AGE_DAY = 86400;

    /**
     * Выводимый формат в HTTP
     * @var string
     */
    const FORMAT = 'D, d M Y H:i:s T';

    /**
     * Конструктор объекта Cookies
     * @param string $value Значение
     * @param ?\DateTime $expires Дата/время истечения Cookie
     * @param string $domain Домен, к которому прикреплена Cookie
     * @param string $path Путь на домене, к которому прикреплена Cookie
     * @param bool $secure Признак того, что Cookie защищенная
     * @param bool $httpOnly Признак того, что Cookie выводится только во время сессий HTTP
     */
    public function __construct(public string $value, public ?\DateTime $expires, public string $domain = '', public string $path = '', public bool $secure = false, public bool $httpOnly = false) {}

    /**
     * Преобразовать Max Age в объект даты/времени
     * @param int $maxAge
     * @return \DateTime
     */
    public static function maxAgeToDateTime(int $maxAge): \DateTime {
        $now = new \DateTime();
        if ($maxAge == 0) {
            $maxAge--;
        }
        return $now->add(new \DateInterval('PT' . $maxAge . 'S'));
    }

    /**
     * Получить Max Age текущей Cookie
     * @return float|int
     */
    public function getMaxAge(): int {
        if ($this->expires !== null) {
            $now = new \DateTime();
            $interval = $now->diff($this->expires);
            $seconds = ($interval->days * 24 * 60 * 60) + ($interval->h * 60 * 60) + ($interval->i * 60) + $interval->s;
            return $seconds;
        }
        return 0;
    }

    /**
     * Создать объект Cookie по времени Max Age
     * @param string $value @param string $value Значение
     * @param ?int $maxAge Значение Max Age. Если не задано, то будет брать из константы `static::MAX_AGE_DAY`.
     * @param string $domain Домен, к которому прикреплена Cookie
     * @param string $path Путь на домене, к которому прикреплена Cookie
     * @param bool $secure Признак того, что Cookie защищенная
     * @param bool $httpOnly Признак того, что Cookie выводится только во время сессий HTTP
     * @return static
     */
    public static function withMaxAge(string $value, ?int $maxAge = null, string $domain = '', string $path = '', bool $secure = false, bool $httpOnly = false): static {
        if ($maxAge === null) {
            $maxAge = self::MAX_AGE_DAY;
        }
        return new self($value, static::maxAgeToDateTime($maxAge), $domain, $path, $secure, $httpOnly);
    }

    /**
     * Удалить Cookie
     * @param string $domain Домен, к которому прикреплена Cookie
     * @param string $path Путь на домене, к которому прикреплена Cookie
     * @return static
     */
    public static function delete(string $domain = '', string $path = ''): static {
        return new self('', new \DateTime("@0"), $domain, $path);
    }

    /**
     * Вывести Cookie в строку
     * @param string $name Имя назначенной Cookie
     * @return string
     */
    public function stringify(string $name): string {
        $result = [urlencode(trim($name)) . '=' . urlencode($this->value)];
        if ($this->expires !== null) {
            $expires = gmdate(static::FORMAT, $this->expires->getTimestamp());
            $result []= "expires=$expires";
        }
        $domain = trim($this->domain);
        $path = trim($this->path);
        if ($domain != '') {
            $result []= "domain=" . urlencode($domain);
        }
        if ($path == '') {
            $path = '/';
        }
        $result []= "path=$path";
        $result = join('; ', $result);
        return $result;
    }

}