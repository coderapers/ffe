<?php
namespace app\framework\system\web;

use app\framework\system\exceptions\NotFoundException;
use app\framework\system\interfaces\Renderable;

/**
 * Класс передачи на клиент файла
 */
class FileRenderer implements Renderable {

    /**
     * Имя файла для передачи
     * @var string
     */
    public readonly string $filename;

    /**
     * Конструктор
     * @param string $filename Имя файла для передачи
     * @throws NotFoundException Выбрасывает `NotFoundException` если файл не найден на сервере.
     */
    public function __construct(string $filename) {
        if (!is_file($filename)) {
            throw (new NotFoundException(_tr("File '<<0>>' not found", [$filename]), 404))->setInformation($filename);
        }
        $this->filename = $filename;
    }

    /**
     * Передать файл на клиент
     * @return void
     */
    public function render(): void {
        readfile($this->filename);
    }
}