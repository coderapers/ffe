<?php
namespace app\framework\forms\fields;

/**
 * Поле ввода пароля
 */
class Password extends Text {
    public function __construct() {
        parent::__construct();
        $this->setHtmlAttribute('type', 'password');
    }
}