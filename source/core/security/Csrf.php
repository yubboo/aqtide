<?php
declare(strict_types=1);

namespace AqTide\Core\Security;

use AqTide\Core\Session\Session;
use AqTide\Core\Template\SafeHtml;

/**
 * AqTide CSRF 防护。
 */
final class Csrf
{
    private const SESSION_KEY = '_aqtide_csrf';

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public function verify(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        return hash_equals($this->token(), $token);
    }

    public function rotate(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set(self::SESSION_KEY, $token);

        return $token;
    }

    public function field(): SafeHtml
    {
        $token = htmlspecialchars($this->token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return new SafeHtml(
            '<input type="hidden" name="_token" value="' . $token . '">'
        );
    }
}
