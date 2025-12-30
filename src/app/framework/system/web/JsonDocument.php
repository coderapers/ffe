<?php
namespace app\framework\system\web;

use app\framework\system\exceptions\EmptyException;
use app\framework\system\interfaces\{Prepareable, Renderable};

/**
 * Класс JSON-документа
 */
class JsonDocument implements Prepareable, Renderable {

    /**
     * MIME-тип передаваемых данных
     * @var string
     */
    const MIME_TYPE = 'application/json';

    /**
     * Значение для передачи в JSON
     * @var 
     */
    public $value;

    /**
     * Флаги преобразования JSON. Соответствуют константам `JSON_ ...`
     * @var int
     */
    public int $flags = \JSON_UNESCAPED_UNICODE;

    /**
     * Глубина вложенности преобразования объектов JSON
     * @var int
     */
    public int $depth = 512;

    /**
     * Объект HTTP-ответа
     * @var 
     */
    public ?Response $response;

    /**
     * Конструктор JSON-документа
     * @param ?Response $response Объект HTTP-ответа. Если передано `null` - берет текущий объект HTTP-ответа.
     */
    public function __construct(?Response $response = null) {
        $this->response = $response ?? response();
    }

    /**
     * Установить значение для передачи в JSON
     * @param mixed $value
     * @return static
     */
    public function setJSON($value): static {
        $this->value = $value;
        return $this;
    }

    /**
     * Флаги преобразования JSON. Соответствуют константам `JSON_ ...`
     * @param int $flags
     * @return static
     */
    public function setOutputFlags(int $flags): static {
        $this->flags = $flags;
        return $this;
    }

    /**
     * Глубина вложенности преобразования объектов JSON
     * @param int $depth
     * @return static
     */
    public function setOutputDepth(int $depth): static {
        $this->depth = $depth;
        return $this;
    }

    public function prepare(): void {
        if ($this->response !== null) {
            $this->response->setContentType(static::MIME_TYPE);
        }
    }

    public function render(): void {
        if (!isset($this->value)) {
            throw new EmptyException("JSON data is empty");
        }
        $flags = $this->flags == 0 ? \JSON_UNESCAPED_UNICODE : $this->flags;
        $depth = $this->depth < 1 ? 512 : $this->depth;
        echo json_encode($this->value, $flags, $depth);
    }
}