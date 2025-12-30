<?php
namespace app\models;

use app\framework\acl\annotations\PermissionDefinition;
use app\framework\db\AbstractRecord;
use app\framework\db\Model;
use app\framework\forms\fields\TextArea;
use app\framework\models\Tags;
use app\framework\system\common\FormStateEnum;
use app\framework\system\exceptions\NotAllowedException;

/**
 * Модель тикета
 * 
 * @property int $id ID     
 * @property string $name ФИО                                   <br> varchar(255) NOT NULL COMMENT 'ФИО'
 * @property int $building Корпус                               <br> int(11) NOT NULL COMMENT 'Корпус'
 * @property string $room Кабинет                               <br> varchar(10) NOT NULL COMMENT 'Кабинет'
 * @property string $subject Тема                               <br> varchar(255) NOT NULL COMMENT 'Тема'
 * @property string $description Описание                       <br> TEXT NOT NULL COMMENT 'Описание'
 * @property int $priority Приоритет                            <br> int(11) DEFAULT NULL COMMENT 'Приоритет'
 * @property \DateTime $createdAt Время создания                <br> int(11) NOT NULL DEFAULT 0 COMMENT 'Время создания'
 * @property int $status Статус                                 <br> int(11) NOT NULL DEFAULT 0 COMMENT 'Статус'
 * @property int $createdByUser Кем создана                     <br> int(11) NOT NULL COMMENT 'Кем создана'
 * @property int $processingByUser Кем обрабатывается           <br> int(11) NOT NULL DEFAULT 0 COMMENT 'Кем обрабатывается'
 * @property int $resultRating Рейтинг решенной задачи          <br> int(11) DEFAULT 0 COMMENT 'Рейтинг решенной задачи'
 * @property ?string $comment Комментарий                        <br> TEXT COMMENT 'Комментарий'
 * @index idx_corps (corps)
 * @index idx_resultRating (resultRating)
 */
class Ticket extends Model {
    /**
     * Качинцев 63
     * @var int
     */
    const BUILDING_KACHA = 0;

    /**
     * Шоссе Авиаторов 1
     * @var int
     */
    const BUILDING_AURORA = 1;

    /**
     * Неразобранное
     * @var int
     */
    const STATUS_NEW = 0;

    /**
     * Принято
     * @var int
     */
    const STATUS_TAKEN = 1;

    /**
     * В работе
     * @var int
     */
    const STATUS_PROCESSING = 2;

    /**
     * Выполнена
     * @var int
     */
    const STATUS_COMPLETED = -9999;

    /**
     * Отклонено
     * @var int
     */
    const STATUS_DECLINED = -8000;

    /**
     * Нет рейтинга решения
     * @var int
     */
    const RESULT_RATING_NOT_COMPLETED = 0;

    /**
     * Участие техника было необходимо
     * @var int
     */
    const RESULT_RATING_GOOD = 1;

    /**
     * Проблема могла быть решена самостоятельно
     * @var int
     */
    const RESULT_RATING_COULD_SOLVE_OWN = 2;

    /**
     * Мартышкин труд
     * @var int
     */
    const RESULT_RATING_DUMB_MONKEY = 3;

    public static function getModelDescription(): string {
        return _tr("Tickets");
    }

    public static function getCastFromDatabaseFunctions(): array {
        return [
            'createdAt' => 'timestamp_date'
        ];
    }

    public static function getCastToDatabaseFunctions(): array {
        return [
            'createdAt' => 'timestamp_date'
        ];
    }

    public static function getCreationColumns(): array {
        return ['name', 'employee', 'corps', 'room', 'subject', 'description'];
    }

    public static function getLinkedUserColumnName(): ?string {
        return 'createdByUser';
    }

    public function getFormCustomization(FormStateEnum $formState, ?string $stage = null): array {
        return array_merge(parent::getFormCustomization($formState, $stage), [
            'description' => new TextArea(),
            'comment' => new TextArea(),
        ]);
    }

    public static function getFormColumnsForCreate(?string $stage = null): array {
        return ['name', 'building', 'room', 'subject', 'description'];
    }

    public static function getFormColumnsForEdit(?string $stage = null): ?array {
        if ($stage == 'comment') {
            return ['id', 'comment'];
        }
        return null;
    }

    public function getTextValue(string $column): string {
        return match ($column) {
            'description' => str_trim_ellipsis($this->description, 100),
            'createdAt' => $this->createdAt->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('d.m.Y H:i:s'),
            default => parent::getTextValue($column)
        };
    }

    public function getAvailableStatuses(): array {
        $result = array_flip(match ($this->status) {
            static::STATUS_NEW => [static::STATUS_TAKEN, static::STATUS_PROCESSING],
            static::STATUS_TAKEN => [static::STATUS_PROCESSING],
            static::STATUS_PROCESSING => [static::STATUS_COMPLETED, static::STATUS_DECLINED],
            default => []
        });
        $enum = array_flip(static::getEnumColumnValueCases('status'));
        $descriptions = static::getEnumDescriptionForColumn('status') ?? [];
        foreach ($result as $value => &$const) {
            $const = $descriptions[$enum[$value]] ?? $const;
        }
        return $result;
    }

    /**
     * @inheritDoc
     * @param static $record
     * @return void
     */
    public static function onBeforeInsert(AbstractRecord $record): void {
        $record->createdAt = new \DateTime();
        $record->createdByUser = current_user_id();
    }

    #[PermissionDefinition("Take ticket for execution")]
    /**
     * Взять заявку
     * @return static
     */
    public function take(): static {
        $currentUser = current_user();
        if (!$currentUser->can(__METHOD__)) {
            throw (new NotAllowedException(_tr("You can't take ticket to execution or processing")))->setReason($this, __METHOD__, $currentUser);
        }
        if ($this->status == static::STATUS_COMPLETED) {
            throw (new NotAllowedException(_tr("You can't take already completed ticket to execution or processing")))->setReason($this, __METHOD__, $currentUser);
        }
        $this->status = static::STATUS_TAKEN;
        $this->processingByUser = $currentUser->getId();
        $this->save();
        return $this;
    }

    /**
     * Взять пометить что заявка в работе
     * @return static
     */
    public function markAsProcessing(): static {
        $currentUser = current_user();
        if (!$currentUser->can(static::class . '::take')) {
            throw (new NotAllowedException(_tr("You can't take ticket to execution or processing")))->setReason($this, __METHOD__, $currentUser);
        }
        if ($this->status == static::STATUS_COMPLETED) {
            throw (new NotAllowedException(_tr("You can't take already completed ticket to execution or processing")))->setReason($this, __METHOD__, $currentUser);
        }
        $this->status = static::STATUS_PROCESSING;
        $this->processingByUser = $currentUser->getId();
        $this->save();
        return $this;
    }

    #[PermissionDefinition("Decline ticket for execution")]
    /**
     * Взять заявку
     * @return void
     */
    public function decline(string $comment): static {
        $currentUser = current_user();
        if (!$currentUser->can(__METHOD__)) {
            throw (new NotAllowedException(_tr("You can't decline ticket")))->setReason($this, __METHOD__, $currentUser);
        }
        if ($this->status == static::STATUS_COMPLETED) {
            throw (new NotAllowedException(_tr("You can't decline already completed ticket to execution")))->setReason($this, __METHOD__, $currentUser);
        }
        $this->status = static::STATUS_DECLINED;
        $this->comment = $comment;
        $this->save();
        return $this;
    }

    #[PermissionDefinition("Mark ticket as completed")]
    /**
     * Установить статус выполнена
     * @param int $resultRating Оценка необходимости участия техника
     * @return void
     */
    public function markCompleted(int $resultRating): static {
        $currentUser = current_user();
        if (!$currentUser->can(__METHOD__)) {
            throw (new NotAllowedException(_tr("You can't mark ticket as completed")))->setReason($this, __METHOD__, $currentUser);
        }
        if ($this->processingByUser != $currentUser->getId()) {
            throw (new NotAllowedException(_tr("You can't mark ticket as completed taken by another user")))->setReason($this, __METHOD__, $currentUser);
        }
        $this->status = static::STATUS_COMPLETED;
        $this->resultRating = $resultRating;
        $this->save();
        return $this;
    }

    #[PermissionDefinition("Mark ticket as completed")]
    /**
     * Прокомментировать тикет
     * @param string $comment Комментарий
     * @return static
     */
    public function setComment(string $comment): static {
        $currentUser = current_user();
        if ((!$currentUser->can(__METHOD__)) || ($this->processingByUser != $currentUser->getId())) {
            throw (new NotAllowedException(_tr("You can't comment this ticket")))->setReason($this, __METHOD__, $currentUser);
        }
        $this->comment = $comment;
        $this->save();
        return $this;
    }
}