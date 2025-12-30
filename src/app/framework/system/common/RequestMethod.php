<?php
namespace app\framework\system\common;

/**
 * Перечисление HTTP-методов
 */
enum RequestMethod {
    case GET;
    case POST;
    case PUT;
    case PATCH;
    case DELETE;
    case HEAD;
    case OPTIONS;
    case CONNECT;
    case TRACE;
}