<?php
namespace app\framework\loggers;

use app\framework\system\common;
use app\framework\system\interfaces\LogInterface;

/**
 * Канал логирования для вывода в консоль сервера
 */
class Log extends common\Log implements LogInterface {}