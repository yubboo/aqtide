<?php
declare(strict_types=1);

namespace AqTide\Core\Security;

/**
 * AqTide 基础输入验证器。
 */
final class Validator
{
    public function email(mixed $value): bool
    {
        if (!is_string($value) || $value === '' || trim($value) !== $value) {
            return false;
        }

        // ==================== 开始：严格邮箱格式校验 ====================
        // 只接受常见互联网邮箱地址格式，不限制具体服务商域名。
        // 邮箱所有权仍需后续验证码确认，这里负责挡住明显伪造和不合规输入。
        if (strlen($value) > 191 || strlen($value) > 254 || preg_match('/[\x00-\x20\x7f]/', $value) === 1) {
            return false;
        }

        $atPosition = strrpos($value, '@');
        if ($atPosition === false || substr_count($value, '@') !== 1) {
            return false;
        }

        $local = substr($value, 0, $atPosition);
        $domain = substr($value, $atPosition + 1);
        if (strlen($local) < 3 || strlen($local) > 64 || $domain === '' || strlen($domain) > 253) {
            return false;
        }

        if (
            preg_match('/^[A-Za-z0-9.!#$%&\'*+\/?^_`{|}~-]+$/', $local) !== 1
            || str_contains($local, '..')
            || $local[0] === '.'
            || str_ends_with($local, '.')
        ) {
            return false;
        }

        $asciiDomain = $domain;
        if (preg_match('/[^\x00-\x7F]/', $domain) === 1) {
            if (!function_exists('idn_to_ascii')) {
                return false;
            }

            $asciiDomain = idn_to_ascii($domain, IDNA_DEFAULT);
            if (!is_string($asciiDomain) || $asciiDomain === '') {
                return false;
            }
        }

        $labels = explode('.', $asciiDomain);
        $topLevelDomain = (string) end($labels);
        if (
            count($labels) < 2
            || strlen($topLevelDomain) < 2
            || preg_match('/^[A-Za-z](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?$/', $topLevelDomain) !== 1
            || preg_match('/^(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?$/', $asciiDomain) !== 1
            || filter_var($local . '@' . $asciiDomain, FILTER_VALIDATE_EMAIL) === false
        ) {
            return false;
        }

        // QQ 数字邮箱使用 QQ 号作为本地部分，2 位数字不是有效的 QQ 号邮箱。
        if (strtolower($asciiDomain) === 'qq.com' && ctype_digit($local) && strlen($local) < 5) {
            return false;
        }

        return true;
        // ==================== 结束：严格邮箱格式校验 ====================
    }

    public function databasePrefix(mixed $value): bool
    {
        return is_string($value)
            && preg_match('/^[A-Za-z][A-Za-z0-9_]{0,31}$/', $value) === 1;
    }
}
