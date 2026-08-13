<?php
declare(strict_types=1);

namespace AqTide\Modules\User;

use AqTide\Core\Database\Database;

/**
 * AqTide 用户中心核心服务。
 *
 * 主要职责：
 * - 提供用户身份读取与密码验证能力。
 * - 统一管理员后台与未来前台登录对 users 表的访问方式。
 * - 保持 App 层不直接拼接用户模块 SQL。
 *
 * 关联文件：
 * - /modules/user/Module.php
 * - /modules/user/schema.php
 * - /source/app/admin/AdminAuth.php
 */
final class UserService
{
    /** 可进入后台的角色白名单；禁止仅靠前台菜单控制后台权限。 @var list<string> */
    private const ADMINISTRATIVE_ROLES = ['super_administrator', 'administrator'];

    public function __construct(private readonly Database $database)
    {
    }

    /**
     * 按用户名或邮箱查找用户。
     *
     * @return array<string, mixed>|null
     */
    public function findByLogin(string $login): ?array
    {
        // ==================== 开始：用户登录标识查询 ====================
        $table = $this->database->adapter()->quote($this->database->prefix() . 'users');
        $sql = "SELECT id,username,email,password_hash,role,status,created_at,updated_at "
            . "FROM {$table} WHERE username = :login OR email = :login LIMIT 1";

        return $this->database->query()->first($sql, [':login' => $login]);
        // ==================== 结束：用户登录标识查询 ====================
    }

    /**
     * 按内部用户 ID 查找用户。
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $userId): ?array
    {
        if ($userId < 1) {
            return null;
        }

        $table = $this->database->adapter()->quote($this->database->prefix() . 'users');
        $sql = "SELECT id,username,email,password_hash,role,status,created_at,updated_at "
            . "FROM {$table} WHERE id = :id LIMIT 1";

        return $this->database->query()->first($sql, [':id' => $userId]);
    }

    public function verifyPassword(array $user, string $password): bool
    {
        $hash = $user['password_hash'] ?? null;

        return is_string($hash) && $hash !== '' && password_verify($password, $hash);
    }

    public function refreshPasswordHash(int $userId, string $password, string $currentHash): void
    {
        if (!password_needs_rehash($currentHash, PASSWORD_DEFAULT)) {
            return;
        }

        $table = $this->database->adapter()->quote($this->database->prefix() . 'users');
        $this->database->query()->execute(
            "UPDATE {$table} SET password_hash = :hash, updated_at = CURRENT_TIMESTAMP WHERE id = :id",
            [
                ':hash' => password_hash($password, PASSWORD_DEFAULT),
                ':id' => $userId,
            ]
        );
    }

    /**
     * 判断激活用户是否具备后台访问资格。
     *
     * @param array<string, mixed> $user
     */
    public function canAccessAdministration(array $user): bool
    {
        return ($user['status'] ?? null) === 'active'
            && in_array($user['role'] ?? null, self::ADMINISTRATIVE_ROLES, true);
    }

    public function isAdministrator(array $user): bool
    {
        return $this->canAccessAdministration($user);
    }

    public function countUsers(): int
    {
        $table = $this->database->adapter()->quote($this->database->prefix() . 'users');
        $row = $this->database->query()->first("SELECT COUNT(*) AS total FROM {$table}");

        return max(0, (int) ($row['total'] ?? 0));
    }
}
