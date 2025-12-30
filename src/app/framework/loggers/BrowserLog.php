<?php
namespace app\framework\loggers;

use app\framework\system\common\Log;
use app\framework\system\interfaces\{LogInterface, Closeable};
use app\framework\system\web\Response;

/**
 * Класс канала логирования, который выводит логи в консоль браузера, т.н. DevTools
 */
class BrowserLog implements LogInterface, Closeable {

    /**
     * Буфер сообщений. Заполняется, пока не будет отправлен первый вывод тела ответа.
     * @var array
     */
    public array $buffer = [];
    private int $groupLevel = 0;

    /**
     * Конструктор канала браузерного логирования
     * @param string $source Не используется
     */
    public function __construct(string $source = "") {
        \APP->registerCloseable($this);
    }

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
     * Признак того, что канал логирования успешно подключен и работает. Для консольного лога - `true`, если запрос не вызван как API
     * @return bool
     */
    public function isWork(): bool {
        return !API_TRIGGERED;
    }

    /**
     * Метод принудительного вывода сообщения в консоль браузера
     * @param mixed $code Код сообщения
     * @param mixed $data Данные
     * @return array
     */
    private static function createMessage($code, $data): array {
        $methods = ["log", "info", "warn", "error", "groupCollapsed", "groupEnd", "log"];
        try {
            $result = [$methods[$code], substr(json_encode(array_values($data)), 1, -1)];
            echo '<script language="javascript" class="selfdestruct">console.' . $methods[$code] . '.apply(console, [' . substr(json_encode(array_values($data)), 1, -1) . "]);</script>\n";
        } catch (\Exception $e) {
            $result = [$methods[$code], json_encode(var_export(array_values($data), true))];
            echo '<script language="javascript" class="selfdestruct">console.' . $methods[$code] . '(' . json_encode(var_export(array_values($data), true)) . ");</script>\n";
        }
        return $result;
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
        if (is_positive_constant("BROWSER_LOG_SILENCE")) {
            return false;
        }
        if (!is_positive_constant("DEBUG_VERBOSE") && ($code == Log::DEBUG)) {
            return true;
        }
        if ($code == Log::GROUP) $this->groupLevel++;
        if ($code == Log::GROUP_END) $this->groupLevel--;
        $this->buffer []= ob_get_contents();
        return true;
    }

    public function close(): void {
        if (count($this->buffer) > 0) {
            for ($i = 0; $i < $this->groupLevel; $i++) {
                $this->buffer []= self::createMessage(Log::GROUP_END, []);
            }
            $this->outputToBrowser();
        }
    }

    /**
     * Вывести информацию из буфера лога в браузер
     * @return void
     */
    private function outputToBrowser(): void {
        if (Response::fromRequest()->getSendedContentType() == 'text/html') {
            foreach ($this->buffer as $message) {
                echo '<script language="javascript" class="selfdestruct">console.' . $message[0] . '.apply(console, [' . $message[1] . "]);</script>\n";
            }
            ?><script language="javascript" class="selfdestruct"> document.querySelectorAll('.selfdestruct').forEach(element => { element.parentNode.removeChild(element); });</script><?php
        }
    }
}