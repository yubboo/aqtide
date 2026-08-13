<?php
declare(strict_types=1);

namespace AqTide\App\Admin;

use AqTide\Core\I18n;

/**
 * 后台导航的单一来源。
 *
 * 主要职责：
 * - 依据权限集合裁剪可见菜单，不向客户端暴露不可访问入口。
 * - 基于当前后台配置生成 Dashboard 与 Settings 的实际路由。
 *
 * 关联文件：
 * - /source/app/admin/Admin.php
 * - /source/app/admin/AdminAccess.php
 * - /source/app/admin/views/app.php
 */
final class AdminMenu
{
    public function __construct(
        private readonly I18n $i18n,
        private readonly AdminAccess $access,
        private readonly string $entryPath
    ) {
    }

    /**
     * @param list<string> $permissions
     * @return list<array{id:string,label:string,path:string,permission:string}>
     */
    public function visible(array $permissions): array
    {
        $items = [
            [
                'id' => 'dashboard',
                'label' => $this->i18n->text('admin.dashboard.title'),
                'path' => $this->entryPath,
                'permission' => 'dashboard.view',
            ],
            [
                'id' => 'settings',
                'label' => $this->i18n->text('admin.setting.title'),
                'path' => $this->entryPath . '/settings',
                'permission' => 'settings.view',
            ],
        ];

        return array_values(array_filter(
            $items,
            fn (array $item): bool => $this->access->allows($permissions, $item['permission'])
        ));
    }
}
