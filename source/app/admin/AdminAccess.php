<?php
declare(strict_types=1);

namespace AqTide\App\Admin;

/**
 * 后台权限映射。
 *
 * 主要职责：
 * - 将已验证的后台角色映射为明确、可传输的权限集合。
 * - 为 API 鉴权和菜单裁剪提供同一套权限判定。
 *
 * 关联文件：
 * - /source/app/admin/Admin.php
 * - /source/app/admin/AdminMenu.php
 * - /modules/user/src/UserService.php
 */
final class AdminAccess
{
    /**
     * @param array{id:int,username:string,email:string,role:string} $administrator
     * @return list<string>
     */
    public function permissions(array $administrator): array
    {
        $role = (string) ($administrator['role'] ?? '');
        if (!in_array($role, ['super_administrator', 'administrator'], true)) {
            return [];
        }

        $permissions = [
            'admin.access',
            'dashboard.view',
            'settings.view',
            'settings.update',
            // 后续用户、用户组和管理组模块沿用同一组能力标识。
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'groups.view',
            'groups.update',
        ];

        if ($role === 'super_administrator') {
            $permissions[] = 'administrators.manage';
            $permissions[] = 'permissions.manage';
            $permissions[] = 'security.manage';
        }

        return $permissions;
    }

    /**
     * @param list<string> $permissions
     */
    public function allows(array $permissions, string $permission): bool
    {
        return in_array($permission, $permissions, true);
    }
}
