<?php
declare(strict_types=1);

/**
 * AqTide 简体中文 admin 语言：lang_admin.php。
 *
 * 语言文件只返回纯数组，不执行数据库、IO 或业务逻辑。
 */
return [
    'title' => '管理中心',
    'logout' => '安全退出',
    'back_site' => '返回站点',
    'login_title' => '登录管理中心',
    'login_description' => '使用安装 AqTide 时创建的管理员账号继续。',
    'login_account' => '管理员账号或邮箱',
    'login_password' => '密码',
    'login_submit' => '进入管理中心',
    'login_security_hint' => '后台会话受 CSRF、限流与超时策略保护',
    'login_invalid' => '账号、密码或管理员权限不正确。',
    'login_limited' => '登录尝试过于频繁，请稍后再试。',
    'login_csrf' => '请求验证已失效，请刷新页面后重新操作。',
    'security_title' => '安全验证',
    'security_description' => '继续管理员登录',
    'security_message' => '安全入口已准备，点击后继续管理员登录',
    'security_submit' => '进入登录',
    'security_transition_message' => '正在验证...',
    'security_transition_status' => '正在准备管理员登录...',
    'security_required' => '请先完成安全验证。',
    'security_limited' => '安全入口请求过于频繁，请稍后再试。',
];
