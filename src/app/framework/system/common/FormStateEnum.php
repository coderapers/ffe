<?php
namespace app\framework\system\common;

/**
 * Тип состояния формы
 */
enum FormStateEnum {

    /**
     * Создание объекта
     */
    case CREATE;

    /**
     * Редактирования объекта
     */
    case EDIT;

    /**
     * Перемещение объекта
     */
    case MOVE;

    /**
     * Клонирование объекта
     */
    case CLONE;

    /**
     * Фильтр объектов
     */
    case FILTER;

    /**
     * Процесс контроля доступа
     */
    case ACCESS_CONTROL;

    /**
     * Удаление объекта
     */
    case DELETE;
}