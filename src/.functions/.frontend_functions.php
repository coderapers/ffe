<?php

use app\framework\system\view\{Menu, MenuGroup, View};
use app\framework\system\web\Session;

/**
 * Создать экземпляр представления, которое находится в папке заданной параметром конфигурации `templatesRoot`.
 * Эквивалент записи `new app\framework\system\view\View($viewPath, $variables)`
 * @param string $viewPath Путь до файла представления, который находится в папке заданной параметром конфигурации `templatesRoot`.
 * @param array $variables Ассоциативный массив переменных, которые будут инициализированы внутри шаблона представления
 * @return View
 */
function view(string $viewPath, array $variables = []): View {
    return new View($viewPath, $variables);
}

/**
 * Создать экземпляр представления системного уведомления
 * @param string $text Текст уведомления
 * @param mixed $type Тип уведомления
 * @return View
 */
function view_notify(string $text, ?string $type = null): View {
    return view('/system/notify', ['type' => $type ?? 'info', 'text' => $text]);
}

/**
 * Создать экземпляр представления системного уведомления и сразу отрисовать его
 * @param string $text Текст уведомления
 * @param mixed $type Тип уведомления
 * @return View
 */
function render_notify(string $text, ?string $type = null): View {
    render($result = view_notify($text, $type));
    return $result;
}

/**
 * Включить представление и сразу отрисовать его
 * @param string $viewPath Путь до файла представления, который находится в папке заданной параметром конфигурации `templatesRoot`.
 * @param array $variables Ассоциативный массив переменных, которые будут инициализированы внутри шаблона представления
 * @return void
 */
function include_view(string $viewPath, array $variables = []): void {
    render(new View($viewPath, $variables));
}

/**
 * Обернуть текущее представление шаблоном, указанным в параметре `$viewPath`
 * @param string $viewPath Путь до файла представления, который находится в папке заданной параметром конфигурации `templatesRoot`.
 * @param array $variables Ассоциативный массив переменных, которые будут инициализированы внутри шаблона представления
 * @return void
 */
function extend(string $viewPath, array $variables = []): void {
    View::extend($viewPath, $variables);
}

/**
 * Функция для указания вложенности основного контента в представлении обертке
 * @return void
 */
function content(): void {
    View::content();
}

/**
 * Подключить стили страницы (CSS-файлы)
 * @param array $URLs Массив URL с путями до CSS-файлов
 * @return void
 */
function include_css(...$URLs): void {
    View::includeCSS($URLs);
}

/**
 * Подключить скрипты (JS-файлы)
 * @param array $URLs Массив URL с путями до JS-файлов
 * @return void
 */
function include_js(...$URLs): void {
    View::includeJS($URLs);
}

/**
 * Получить URL путей подключенных стилей
 * @return string[]
 */
function included_stylesheets(): array {
    return View::getIncludedStylesheetsURLs();
}

/**
 * Получить URL путей подключенных скриптов
 * @return string[]
 */
function included_scripts(): array {
    return View::getIncludedScriptsURLs();
}

/**
 * Установить заголовок страницы, который выводится в теге `<title>`
 * @param string $title
 * @return void
 */
function set_page_title(string $title): void {
    View::setPageTitle($title);
}

/**
 * Получить заголовок страницы, для вывода в теге `<title>`
 * @return string
 */
function page_title(): string {
    return View::getPageTitle();
}

/**
 * Получить заголовок сайта, для вывода в теге `<title>`
 * @return string
 */
function site_title(): string {
    return View::getSiteTitle();
}

/**
 * Экранирование HTML-сущностей. Эквивалент вызова `htmlspecialchars()`
 * 
 * Преобразовывает специальные символы в HTML-сущности
 * Ряд символов в HTML несёт отдельный смысл и для сохранения значения такие символы представляют HTML-сущностями. Функция возвращает строку с этими преобразованиями. Вместо этой функции вызывают функцию htmlentities(), когда требуется перевести каждую входную подстроку, у которой есть связанная именованная сущность.
 *
 * @param string $string Конвертируемая строка (`string`).
 * @param int $flags Битовая маска из следующих флагов, которые определяют, как обрабатывать кавычки, неправильные последовательности кодовых единиц и тип документа. Флаги по умолчанию: `ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401`.
 *                   Доступные значения параметра `flags`
 *                   | `ENT_COMPAT` | Преобразовывает двойные кавычки, одинарные кавычки не изменяются. |
 *                   | `ENT_QUOTES` | Преобразовывает как двойные, так и одинарные кавычки. |
 *                   | `ENT_NOQUOTES` | Оставляет без изменения как двойные, так и одинарные кавычки. |
 *                   | `ENT_IGNORE` | Без предупреждения отбрасывает неправильные последовательности кодовых единиц вместо возврата пустой строки. Передача этого флага не рекомендуется, поскольку это » небезопасно . |
 *                   | `ENT_SUBSTITUTE` | Заменяет неправильные последовательности кодовых единиц символом замены Юникода вместо возврата пустой строки: U+FFFD для строк в кодировке UTF-8 и &#FFFD; для строк в других кодировках. |
 *                   | `ENT_DISALLOWED` | Заменяет неверные кодовые точки для заданного типа документа символом замены юникода U+FFFD для строк в кодировке UTF-8 или &#FFFD; для строк в других кодировках вместо того, чтобы оставлять всё как есть. Это бывает полезно для правильного оформления XML-документов, в которые встроили внешнее содержимое. |
 *                   | `ENT_HTML401` | Обрабатывает код по правилам стандарта HTML 4.01. |
 *                   | `ENT_XML1` | Обрабатывает код по правилам стандарта XML 1. |
 *                   | `ENT_XHTML` | Обрабатывает код по правилам стандарта XHTML. |
 *                   | `ENT_HTML5` | Обрабатывает код по правилам стандарта HTML 5. |
 * @param string|null $encoding Необязательный аргумент, который определяет кодировку для преобразования символов. Функция примет за значение по умолчанию для параметра `encoding` значение опции конфигурации default_charset , если параметр опустили. Хотя технически этот аргумент необязателен, настоятельно рекомендуется указать правильное значение для кода, на случай если значение опции default_charset окажется неправильным для входных данных. Для целей этой функции кодировки `ISO-8859-1`, `ISO-8859-15`, `UTF-8`, `cp866`, `cp1251`, `cp1252` и `KOI8-R` практически эквивалентны, при условии, что сама строка `string` содержит допустимые для заданной кодировки символы, поскольку символы, которые изменяет функция htmlspecialchars(), занимают одинаковые позиции в перечисленных кодировках. Функция поддерживает следующие кодировки:
 *                              Кодировки, которые поддерживает функция
 *                              | ISO-8859-1 | ISO8859-1 | Западно-Европейская кодировка с набором символов Latin-1. |
 *                              | ISO-8859-5 | ISO8859-5 | Кириллическая кодировка с набором символов Latin/Cyrillic; применяют редко. |
 *                              | ISO-8859-15 | ISO8859-15 | Западно-Европейская кодировка с набором символов Latin-9. Добавляет к набору символов Latin-1 кодировки ISO-8859-1 знак евро, французские и финские буквы. |
 *                              | UTF-8 | | ASCII-совместимая многобайтовая 8-битная кодировка Unicode. |
 *                              | cp866 | ibm866, 866 | Кириллическая кодировка, которую применяют в семействе операционных систем DOS. |
 *                              | cp1251 | Windows-1251, win-1251, 1251 | Кириллическая кодировка, которую применяют в операционных системах Windows. |
 *                              | cp1252 | Windows-1252, 1252 | Западно-Европейская кодировка, которую применяют в операционных системах Windows. |
 *                              | KOI8-R | koi8-ru, koi8r | Русская кодировка. |
 *                              | BIG5 | 950 | Кодировка с набором символов Traditional Chinese (Традиционный китайский), которую применяют в основном на Тайване. |
 *                              | GB2312 | 936 | Стандартная национальная кодировка с набором символов Simplified Chinese (Упрощённый китайский). |
 *                              | BIG5-HKSCS | | Кодировка Big5 с расширениями для Гонконга с набором символов Traditional Chinese (Традиционный китайский). |
 *                              | Shift_JIS | SJIS, SJIS-win, cp932, 932 | Японская кодировка. |
 *                              | EUC-JP | EUCJP, eucJP-win | Японская кодировка. |
 *                              | MacRoman | | Кодировка, которую использовала операционная система Mac OS. |
 *                              | `''` | | Пустая строка активирует режим определения кодировки из файла скрипта (Zend multibyte), директивы default_charset и текущей локали (смотрите описание функций nl_langinfo() и setlocale()), в перечисленном порядке. Не рекомендуется использовать. | Замечание : Другие кодировки функция не распознаёт. Вместо других кодировок функция будет использовать кодировку по умолчанию и выдаст предупреждение.
 * @param bool $double_encode Когда параметр `double_encode` отключён, PHP не будет кодировать существующие HTML-сущности. По умолчанию функция преобразовывает каждый символ.
 * @return string Функция возвращает преобразованную строку (`string`).
 *                Функция вернёт пустую строку, если входная строка `string` содержит недопустимую для кодировки `encoding` последовательность кодовых единиц, если только не установили флаг `ENT_IGNORE` или `ENT_SUBSTITUTE` .
 */
function _e(string $string, int $flags = ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, ?string $encoding = null, bool $double_encode = true): string {
    return htmlspecialchars($string, $flags, $encoding, $double_encode);
}

/**
 * Собрать заголовок страницы, для вывода в теге `<title>`
 * @param string $separator Используемый разделитель
 * @return string
 */
function build_page_title(string $separator = ' - '): string {
    $pageTitle = page_title();
    if (trim($pageTitle) != '') {
        return _e("$pageTitle$separator" . site_title());
    } else {
        return _e(site_title());
    }
}

/**
 * Получить корневой объект группы меню
 * @return MenuGroup
 */
function menu_tree(): MenuGroup {
    $result = Menu::global();
    return $result;
}

/**
 * Сгенерировать копирайт для вывода в формате `<текущий год><копирайт>`. Используется настройка приложения `copyright`.
 * @return string
 */
function copyright(): string {
    $year = date('Y');
    $copyright = trim(\APP->config->copyright ?? '');
    if ($copyright != '') {
        $copyright = " $copyright";
    }
    return "© $year$copyright";
}

/**
 * Получить массив глобальных нотификаций
 * @return View[]
 */
function notifies(): array {
    return Session::getNotifies();
}

/**
 * Добавить глобалььную нотификацию.
 * @param string $text Текст уведомления
 * @param mixed $type Тип уведомления
 * @param mixed $key Ключ для доступа к нотификации
 * @return View
 */
function add_notify(string $text, ?string $type = null, ?string $key = null): View {
    return Session::addNotify($text, $type, $key);
}

/**
 * Подготовить компонент для вывода
 * @param string $componentName Имя компонента. Файл должен храниться в подпапке `components` папки шаблонов
 * @param array $variables Ассоциативный массив переменных, которые будут инициализированы внутри шаблона представления
 * @return View
 */
function build_component(string $componentName, array $variables = []) {
    $componentName = "/components/$componentName";
    $componentName = str_replace('//', '/', $componentName);
    return view($componentName, $variables);
}