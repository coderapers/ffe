<?php
namespace app\framework\system\common;

use app\framework\system\exceptions\DocCommentEmptyException;
use ReflectionClass;
use ReflectionMethod;

/**
 * Абстрактный класс парсера PHPDoc-комментариев
 */
abstract class DocCommentParser {

    /**
     * Массив обработанных PHPDoc-комментариев
     * @var array
     */
    private static $parsedDocComments = [];

    /**
     * Массив, содержащий информацию об обработанных элементах
     * @var array
     */
    private static $parsedInfo = [];

    /**
     * Описание сущности внутри PHPDoc-комментария
     * @var string
     */
    public string $docDescription = '';

    /**
     * Массив обработанных PHPDoc-директив
     * @var array
     */
    public array $parsedDirectives = [];

    /**
     * Номер текущей обрабатываемой строки
     * @var int
     */
    public int $parseCurrentLineNumber = 0;

    /**
     * Объект отражения текущего класса/метода обрабатываемого элемента
     * @var ReflectionClass|ReflectionMethod|null
     */
    public ReflectionClass|ReflectionMethod|null $parseCurrentModelClassReflection = null;

    /**
     * Выполнить разбор
     * @param ReflectionClass|ReflectionMethod $refl Объект отражения текущего класса/метода обрабатываемого элемента
     * @param bool $reload Требуется ли заново выполнить разбор элементов
     * @throws DocCommentEmptyException Выбрасывает исключение `DocCommentEmptyException`, если отображаемый объект для разбора не имеет PHPDoc-комментария
     */
    public static function parse(ReflectionClass|ReflectionMethod $refl, bool $reload = false): static {
        $reflName = ($refl instanceof ReflectionClass) ? $refl->getName() : ($refl->getDeclaringClass()->getName() . '::' . $refl->getName());
        if (isset(static::$parsedInfo[$reflName])) {
            return static::$parsedInfo[$reflName];
        }

        $docComment = $refl->getDocComment();
        if ($docComment === false) {
            throw new DocCommentEmptyException("Doc-comment for code entity '$reflName' not defined");
        }
        self::$parsedDocComments[static::class] = $docComment;

        $docComment = explode("@", $docComment, 2);
        if (count($docComment) == 1) {
            throw new DocCommentEmptyException("Doc-comment for code entity '$reflName' doesn't contains any @... declarations");
        }
        $docDescription = explode(PHP_EOL, substr(trim($docComment[0]), 3));
        if (trim($docDescription[0]) == '') {
            array_shift($docDescription);
        }
        foreach ($docDescription as &$line) {
            if (str_starts_with($line, ' *')) {
                $line = substr($line, 2);
            }
            if (str_starts_with($line, ' ')) {
                $line = substr($line, 1);
            }
        }
        $docDescription = trim(join(PHP_EOL, $docDescription));
        $docComment = "@" . $docComment[1];
        $docComment = explode(PHP_EOL, $docComment);
        $parser = new static();
        $parser->docDescription = $docDescription;

        $parser->parseCurrentLineNumber = 1;
        $parser->parseCurrentModelClassReflection = $refl;
        foreach ($docComment as $line) {
            if (trim($line[0]) == '*') {
                $line = substr($line, strlen($line[0]));
            }
            $line = explode('@', $line, 2);
            $prefix = trim($line[0]);
            $text = $line[1] ?? null;
            if (($prefix == '*') || ($prefix == '')) {
                if ($text !== null) {
                    $data = explode(' ', $text, 2);
                    $data[0] = mb_strtolower($data[0]);
                    $data[1] = $data[1] ?? '';
                    if (!isset($parser->parsedDirectives[$data[0]])) {
                        $parser->parsedDirectives[$data[0]] = [];
                    }
                    $parser->parsedDirectives[$data[0]] []= $data[1];
                    $method = "parse_" . str_replace('-', '_', $data[0]);
                    if (method_exists($parser, $method)) {
                        $parser->{$method}($data[1]);
                    } else {
                        $parser->parse_($text);
                    }
                }
            }
            $parser->parseCurrentLineNumber++;
        }
        static::$parsedInfo[$reflName] = $parser;
        $parser->parseCurrentLineNumber = 0;
        $parser->parseCurrentModelClassReflection = null;
        return $parser;
    }

    /**
     * Метод, который будет вызываться при попадании на строку DocComment без `@...` директив.
     * Для директив в экземпляре класса `DocCommentParser` надо определить методы с именами parse_*имяДирективы*(string $line);
     * 
     * Например:
     * ```php
     * <?php
     * public function parse_property(string $line) {}
     * ```
     * Метод из примера выше будет вызываться при прохождении парсера через директиву `@property`
     * 
     * @param string $line Входная строка
     * @return void
     */
    public function parse_(string $line) {}
}