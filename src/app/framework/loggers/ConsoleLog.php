<?php
namespace app\framework\loggers;

use app\framework\system\common\Log;
use app\framework\system\interfaces\LogInterface;

/**
 * Канал логирования для вывода в консоль сервера
 */
class ConsoleLog implements LogInterface {
    private int $groupLevel = 0;

    /**
     * Конструктор канала логирования
     * @param string $source Не используется
     */
    public function __construct(string $source = "") {}

    /**
     * Не используется
     * @return string
     */
    public function getSource(): string {
        return "";
    }

    /**
     * Не используется
     * @return string
     */
    public function getSourceEntity(): string {
        return "";
    }


    /**
     * Признак доступности канала логирования. Для консольного лога - всегда `true`
     * @return bool
     */
    public function isAvailable(): bool {
        return true;
    }

    /**
     * Признак того, что канал логирования успешно подключен и работает. Для консольного лога - всегда `true`
     * @return bool
     */
    public function isWork(): bool {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function getGroupLevel(): int {
        return $this->groupLevel;
    }

    /**
     * @inheritDoc
     */
    public function write(int $code, array $data): bool {
        if ($code == Log::GROUP_END) {
            if ($this->groupLevel > 0) {
                $this->groupLevel--;
            }
            return true;
        }
        if (!is_positive_constant("DEBUG_VERBOSE") && ($code == Log::DEBUG)) {
            return true;
        }
        echo str_repeat('└─', $this->groupLevel) . "[" . Log::peekTime() .  "][" . Log::getMessageCode($code) . "]: " . @implode(" ", $data) . "\n";
        if ($code == Log::GROUP) $this->groupLevel++;
        return true;
    }
}