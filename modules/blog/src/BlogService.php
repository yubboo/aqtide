<?php
declare(strict_types=1);

namespace AqTide\Modules\Blog;

use AqTide\Core\Database\Database;

/**
 * AqTide 博客内容服务。
 *
 * 主要职责：
 * - 按公开状态读取首页需要的最新文章。
 * - 在业务边界内整理作者、摘要和发布时间，向 App 提供主题可消费的数据。
 *
 * 关联文件：
 * - /modules/blog/Module.php
 * - /modules/blog/schema.php
 * - /source/app/site/Site.php
 */
final class BlogService
{
    public function __construct(private readonly Database $database)
    {
    }

    public function moduleId(): string
    {
        return 'blog';
    }

    /**
     * 读取首页展示的最新已发布文章。
     *
     * @return list<array<string, mixed>>
     */
    public function latestPosts(int $limit = 6): array
    {
        $limit = max(1, min(12, $limit));
        $postsTable = $this->database->adapter()->quote($this->database->prefix() . 'blog_posts');
        $usersTable = $this->database->adapter()->quote($this->database->prefix() . 'users');
        $sql = "SELECT posts.id, posts.title, posts.slug, posts.content, "
            . "COALESCE(posts.published_at, posts.created_at) AS published_at, "
            . "users.username AS author_name "
            . "FROM {$postsTable} AS posts "
            . "LEFT JOIN {$usersTable} AS users ON users.id = posts.user_id "
            . "WHERE posts.status = :status "
            . "AND (posts.published_at IS NULL OR posts.published_at <= CURRENT_TIMESTAMP) "
            . "ORDER BY COALESCE(posts.published_at, posts.created_at) DESC, posts.id DESC "
            . "LIMIT {$limit}";

        $rows = $this->database->query()->all($sql, [':status' => 'published']);

        return array_map(static function (array $row): array {
            $content = trim((string) ($row['content'] ?? ''));
            $plainContent = trim((string) preg_replace('/\s+/u', ' ', strip_tags($content)));

            return [
                'id' => (int) ($row['id'] ?? 0),
                'title' => (string) ($row['title'] ?? ''),
                'slug' => (string) ($row['slug'] ?? ''),
                'excerpt' => self::excerpt($plainContent),
                'author_name' => (string) ($row['author_name'] ?? ''),
                'published_at' => (string) ($row['published_at'] ?? ''),
            ];
        }, $rows);
    }

    private static function excerpt(string $content): string
    {
        if ($content === '') {
            return '';
        }

        return function_exists('mb_strimwidth')
            ? mb_strimwidth($content, 0, 150, '…', 'UTF-8')
            : substr($content, 0, 150);
    }
}
