<?php
namespace app\framework\system\view;

/**
 * Выбрасываемый объект представления
 */
class ViewThrowable extends \Exception {

    /**
     * Объект представления
     * @var View
     */
    public View $view;

    /**
     * Параметры выброса
     * @var array
     */
    public array $parameters = [];

    /**
     * Установить объект представления
     * @param View $view
     * @return static
     */
    public function setView(View $view): static {
        $this->view = $view;
        return $this;
    }

    /**
     * Установить параметры выброса
     * @param array $parameters
     * @return static
     */
    public function setParameters(array $parameters): static {
        $this->parameters = $parameters;
        return $this;
    }
}