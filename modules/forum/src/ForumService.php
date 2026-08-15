<?php
declare(strict_types=1);

namespace AqTide\Modules\Forum;

use AqTide\Core\Database\Database;

/**
 * AqTide 论坛内容服务。
 *
 * 主要职责：
 * - 按讨论热度和最近活跃度整理首页精选主题。
 * - 在业务边界内提供版块、作者、回复和浏览量数据，避免主题接触数据库。
 *
 * 关联文件：
 * - /modules/forum/Module.php
 * - /modules/forum/schema.php
 * - /source/app/site/Site.php
 */
final class ForumService
{
    public function __construct(private readonly Database $database)
    {
    }

    public function moduleId(): string
    {
        return 'forum';
    }

    /**
     * 读取首页展示的精选主题。
     *
     * 当前 Schema 没有单独的精选标记，因此使用回复量、浏览量和最近活跃度组成稳定排序；
     * 后续增加人工精选能力时，只需替换本模块的排序规则，首页模板无需改动。
     *
     * @return list<array<string, mixed>>
     */
    public function featuredThreads(int $limit = 6): array
    {
        $limit = max(1, min(12, $limit));
        $threadsTable = $this->database->adapter()->quote($this->database->prefix() . 'threads');
        $forumsTable = $this->database->adapter()->quote($this->database->prefix() . 'forums');
        $usersTable = $this->database->adapter()->quote($this->database->prefix() . 'users');
        $sql = "SELECT threads.id, threads.title, threads.reply_count, threads.view_count, "
            . "threads.updated_at, forums.name AS forum_name, users.username AS author_name "
            . "FROM {$threadsTable} AS threads "
            . "LEFT JOIN {$forumsTable} AS forums ON forums.id = threads.forum_id "
            . "LEFT JOIN {$usersTable} AS users ON users.id = threads.user_id "
            . "WHERE threads.status = :thread_status "
            . "AND (forums.status = :forum_status OR forums.status IS NULL) "
            . "ORDER BY threads.reply_count DESC, threads.view_count DESC, "
            . "threads.updated_at DESC, threads.id DESC "
            . "LIMIT {$limit}";

        return array_map(static fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'title' => (string) ($row['title'] ?? ''),
            'forum_name' => (string) ($row['forum_name'] ?? ''),
            'author_name' => (string) ($row['author_name'] ?? ''),
            'reply_count' => (int) ($row['reply_count'] ?? 0),
            'view_count' => (int) ($row['view_count'] ?? 0),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        ], $this->database->query()->all($sql, [
            ':thread_status' => 'open',
            ':forum_status' => 'open',
        ]));
    }
}
