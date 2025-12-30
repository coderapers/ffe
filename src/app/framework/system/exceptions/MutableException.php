<?php
namespace app\framework\system\exceptions;

/**
 * Класс исключения с возможностью изменения поведения
 */
class MutableException extends Exception {

    /**
     * Мутатор - метод, который должен выполниться, чтобы исключение и/или обрабатываемый им процесс достигли своей цели
     * @var 
     */
    public $mutator = null;

    /**
     * Установить мутатор - метод, который должен выполниться, чтобы исключение и/или обрабатываемый им процесс достигли своей цели
     * @param callable $mutator
     * @return static
     */
    public function setMutator($mutator) {
        $this->mutator = $mutator;
        return $this;
    }

    /**
     * Вызвать колбэк мутатора - метода, который должен выполниться, чтобы исключение и/или обрабатываемый им процесс достигли своей цели
     * @return mixed Возвращает результат работы колбэка мутатора, или `null` - если колбэк не назначен
     */
    public function mutate() {
        if (is_callable($this->mutator)) {
            return call_user_func($this->mutator, $this);
        } else {
            return null;
        }
    }
}