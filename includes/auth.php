<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

function admin_user(): ?array {
    if (empty($_SESSION['admin_id'])) return null;
    static $user = null;
    if ($user && (int)$user['id'] === (int)$_SESSION['admin_id']) return $user;
    $user = db_one('SELECT id,name,email,role,status FROM users WHERE id = ? LIMIT 1', [(int)$_SESSION['admin_id']]);
    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['admin_id'], $_SESSION['admin_role']);
        return null;
    }
    return $user;
}

function require_admin(): array {
    $u = admin_user();
    if (!$u) {
        flash('error', 'Please log in to continue.');
        redirect(ADMIN_URL . '/login.php');
    }
    return $u;
}

function require_role(array $roles): array {
    $u = require_admin();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('Forbidden');
    }
    return $u;
}

function login_admin(array $user): void {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$user['id'];
    $_SESSION['admin_role'] = $user['role'];
    db_exec('UPDATE users SET last_login = ? WHERE id = ?', [now_iso(), (int)$user['id']]);
}

function logout_admin(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
