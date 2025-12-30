<?php
namespace app\framework\system\common;

use app\framework\system\exceptions\NotFoundException;
use app\framework\system\web\Session;

/**
 * Класс системы переводов текста
 * 
 * Для того, чтобы создать файл перевода, нужно создать файл с двухбувенным обозначением локали в подпапке `langs` папки движка, или в папке `langs` в корне проекта.
 * Формат файла переводов текста:
 * 
 *   ```
 *   Some phase in English=Фраза переведенная на необходимый язык
 *   You can use substitutions for process values for output like this: <<0>>, <<1>>. And it's <<2>> - third element of substitution array.=Вы можете использовать подстановки чтобы обрабатывать значения для вывода подобным образом: <<0>>, <<1>>. А это <<2>> - третье значения из массива подстановки
 *   ```
 * 
 * Пользовательские файлы переводов текста имеют приоритет перед файлами системных переводов текста.
 */
class Translator {

    /**
     * Используемый язык
     * @var string
     */
    public readonly string $language;

    /**
     * Объекты переводчиков
     * @var static[]
     */
    private static array $instances = [];

    /**
     * Ассоциативный массив переводов
     * @var string[]
     */
    public array $translations = [];

    /**
     * Конструктор класса системы переводов текста
     * @param string $language Требуемый для загрузки язык
     */
    public function __construct(string $language) {
        $this->language = strtolower(trim($language));
        $this->loadLanguage();
    }

    /**
     * Загрузить файл переводов текста
     * @param string $file Имя файлов перевода.
     * @return bool
     */
    public function loadLanguageFile(string $file): bool {
        $realFile = realpath($file);
        if (!$realFile) {
            return false;
        }
        $translations = file($realFile);
        foreach ($translations as $line) {
            $line = trim($line);
            if ($line != '') {
                $line = explode('=', $line, 2);
                $this->translations[$line[0]] = $line[1];
            }
        }
        return true;
    }

    /**
     * Получить путь до папки с системными переводами текста
     * @return string
     */
    public static function getSystemLanguagesRoot(): string {
        return str_replace('/', DIRECTORY_SEPARATOR, FRAMEWORK_DIR_REALPATH . '/lang');
    }

    /**
     * Получить путь до папки с пользовательскими переводами текста
     * @return string
     */
    public static function getUserLanguagesRoot(): string {
        return str_replace('/', DIRECTORY_SEPARATOR, FRAMEWORK_DIR_REALPATH . '/' . (\APP->config->languagesRoot ?? '../lang'));
    }

    /**
     * Загрузить текущий язык
     * @throws NotFoundException Выбрасывает исключение `NotFoundException`, если файл языка не найден.
     * @return static
     */
    public function loadLanguage(): static {
        $files = [
            static::getSystemLanguagesRoot() . '/' . $this->language . '.txt',
            static::getUserLanguagesRoot() . '/' . $this->language . '.txt',
        ];
        $checkup = [];
        foreach ($files as &$file) {
            $file = str_replace('/', DIRECTORY_SEPARATOR, $file);
            $checkup []= $this->loadLanguageFile($file);
        }
        foreach ($checkup as $value) {
            if ($value) {
                return $this;
            }
        }
        throw (new NotFoundException("Language files not found for language: $this->language"))->setInformation($this);
    }

    /**
     * Получить переведенный текст
     * @param string $phrase Фраза для перевода на английском языке
     * @param string[] $substitutions Массив подстановок
     * @return string Вовращает переведенную фразу или исходную фразу на английском языке, если перевод не удался.
     */
    public function getTranslatedText(string $phrase, array $substitutions = []): ?string {
        $translated = $this->translations[trim($phrase)] ?? null;
        if ($translated === null) {
            return self::substitute($phrase, $substitutions);
        }
        $translated = self::substitute($translated, $substitutions);
        return $translated;
    }

    /**
     * Произвести подстановки в фразе
     * @param string $phrase Фраза
     * @param array $substitutions Массив подстановок
     * @return string Возвращает фразу, в которой все макроподстановки в формате `<<N>>`
     */
    public static function substitute(string $phrase, array $substitutions): string {
        return preg_replace_callback('/<<(\\d+)>>/', function($matches) use ($substitutions) {
            $matches[1] = is_numeric($matches[1]) ? intval($matches[1]) : $matches[1];
            $result = $substitutions[$matches[1]] ?? null;
            return "$result";
        }, $phrase);
    }

    /**
     * Перевести фразу на выбранный язык локализации
     * @param string $phrase Фраза для перевода на английском языке
     * @param string[] $substitutions Массив подстановок
     * @return string Вовращает переведенную фразу или исходную фразу на английском языке, если перевод не удался.
     */
    public static function translate($phrase, array $substitutions = []): string {
        $phrase = trim("$phrase");
        $lang = static::getCurrentLanguage();
        try {
            $translator = self::$instances[$lang] ?? self::$instances[$lang] = new static($lang);
            return $translator->getTranslatedText($phrase, $substitutions) ?? $phrase;
        } catch (NotFoundException) {
            return self::substitute($phrase, $substitutions); 
        }
    }

    /**
     * Получить или установить текущий язык локализации из сессии
     * @param ?string $value Язык локализации. Если передано `null`, то будет произведено чтение данных из сессии
     * @return string
     */
    private static function currentLanguage(?string $value = null): string {
        Session::activate();
        if ($value !== null) {
            return $_SESSION[__METHOD__] = strtolower(trim("$value"));
        } else {
            return $_SESSION[__METHOD__] ?? \APP->config->defaultLanguage ?? 'en';
        }
    }

    /**
     * Получить текущий язык локализации из сессии
     * @return string
     */
    public static function getCurrentLanguage(): string {
        return self::currentLanguage();
    }

    /**
     * Установить текущий язык локализации для сессии
     * @param string $language Язык локализации.
     * @return void
     */
    public static function setCurrentLanguage(string $language): void {
        self::currentLanguage($language);
    }
}