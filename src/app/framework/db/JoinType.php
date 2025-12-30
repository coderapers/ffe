<?php
namespace app\framework\db;

/**
 * Перечисление типов объединения
 */
enum JoinType {
    /**
     * Левое соединение
     */
    case LEFT;

    /**
     * Внутреннее соединение
     */
    case INNER;

    /**
     * Внешнее соединение
     */
    case OUTER;

    /**
     * Правое соединение
     */
    case RIGHT;
}