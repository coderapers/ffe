<?php
namespace app\models;

use app\framework\db\Model;
use app\framework\forms\fields\Choice;
use app\framework\models\Hasher;
use app\framework\models\Linker;
use app\framework\system\common\FormStateEnum;

/**
 * Модель ролей доступа
 * @property int $id ID
 * @property string $title Название роли                        <br> VARCHAR(50) NOT NULL
 * @property bool $isSuperuser Признак суперпользователя        <br> bit(1) NOT NULL DEFAULT 0
 * @property ?string $homeController Домашний контроллер        <br> VARCHAR(255)
 * @index isSuperuser (isSuperuser)
 */
class Role extends Model {

    /**
     * Кеш ролей
     * @var array
     */
    private static array $cache = [];

    /**
     * Название типа связи для разрешения
     * @var string
     */
    const PERMISSION_LINK_NAME = '@permission';

    public static function getModelDescription(): string {
        return _tr("Roles");
    }

    /**
     * Получить ассоциативный массив ролей, в котором в ключе будет храниться ID роли, а в значении - название роли
     * @return string[]
     */
    public static function getAssociative(): array {
        $result = [];
        $fetcher = static::find();
        foreach ($fetcher as $role) {
            $result[$role->getId()] = $role->title;
        }
        return $result;
    }

    public static function onTableCreated(): void {
        static::create(['title' => _tr('Administrator'), 'isSuperuser' => true])->save();   
    }

    public function getFormCustomization(FormStateEnum $formState, string|null $stage = null): array {
        return array_merge(parent::getFormCustomization($formState, $stage), [
            'homeController' => (new Choice())->setCaption(_tr("Home controller"))->setOptions(\APP->getControllersMenuTitles())
        ]);
    }

    /**
     * Разрешить метод для текущей роли
     * @param string $methodConst Имя метода PHP в формате константы __METHOD__. Например: `Model::create`
     * @return static
     */
    public function allowMethod(string $methodConst): static {
        Linker::link($this->getCurrentTableName(), $this->getId(), static::PERMISSION_LINK_NAME, static::getHashByMethodName($methodConst));
        return $this;
    }

    /**
     * Запретить метод для текущей роли
     * @param string $methodConst Имя метода PHP в формате константы __METHOD__. Например: `Model::create`
     * @return static
     */
    public function rejectMethod(string $methodConst): static {
        Linker::unlink($this->getCurrentTableName(), $this->getId(), static::PERMISSION_LINK_NAME, static::getHashByMethodName($methodConst));
        return $this;
    }

    /**
     * Получить массив разрешенных методов для текущей роли
     * @param bool $reload Перезагрузить значения из базы данных
     * @return array
     */
    public function getAllowedMethods(bool $reload = false): array {
        $id = $this->getId();
        if ($reload || !isset(static::$cache[$id])) {
            $_role = $this->getCurrentTableName();
            $result = Linker::get($_role, $this->getId(), static::PERMISSION_LINK_NAME)->getData();
            foreach ($result as &$link) {
                $link = $link->getValue(static::PERMISSION_LINK_NAME);
            }
            $result = array_flip(Hasher::getHashValuesByIds($result));
            $permitableMethods = \APP->getPermitableMethods();
            $result = array_intersect_key($permitableMethods, $result);
            static::$cache[$id] = $result;
        }
        $result = static::$cache[$id];
        return $result;
    }

    /**
     * Получить имя метода по ID хеша
     * @param int $hashId ID хеша для метода
     * @return string|null
     */
    public static function getMethodNameByHash(int $hashId): ?string {
        $hash = Hasher::byId($hashId);
        if ($hash === null) {
            return null;
        }
        $result = $hash->hashValue;
        return $result;
    }

    /**
     * Получить имена методов для всех хешей
     * @return string[]
     */
    public static function getMethodNamesForAllHashes(): array {
        $result = Hasher::get(static::PERMISSION_LINK_NAME)->getAssocByKeyData('hashValue');
        return $result;
    }

    /**
     * Получить хеш по имени метода
     * @param string $methodConst Имя метода PHP в формате константы __METHOD__. Например: `Model::create`
     * @return int
     */
    public static function getHashByMethodName(string $methodConst): int {
        $result = Hasher::of(static::PERMISSION_LINK_NAME, $methodConst);
        return $result;
    }
}