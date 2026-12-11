<?php

function signed_in(): ?array
{
    return $_SESSION['user'] ?? null;
}

function safe_next($value, $fallback = 'index.php'): string
{
    $value = is_string($value) ? trim($value) : '';
    if ($value === '' || preg_match('/[\x00-\x20]/', $value)) {
        return $fallback;
    }
    if (!preg_match('/^[A-Za-z0-9._\/-]+\.php(\?[A-Za-z0-9._~%=&+\/-]*)?$/', $value)) {
        return $fallback;
    }
    if (str_contains($value, '..')) {
        return $fallback;
    }
    return $value;
}

function require_role(array $roles): void
{
    $user = signed_in();
    if (!$user) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Location: ' . app_url('customer/login.php'));
            exit;
        }
        $next = current_route();
        $query = (string)($_SERVER['QUERY_STRING'] ?? '');
        if ($query !== '') {
            $next .= '?' . $query;
        }
        header('Location: ' . app_url('customer/login.php?next=' . rawurlencode($next)));
        exit;
    }

    $st = $GLOBALS['pdo']->prepare('SELECT u.status,u.role,v.status vendor_status FROM users u LEFT JOIN vendor_profiles v ON v.user_id=u.user_id WHERE u.user_id=?');
    $st->execute([(int)($user['user_id'] ?? 0)]);
    $account = $st->fetch();
    if (!$account || $account['status'] !== 'active' || $account['role'] !== ($user['role'] ?? '') || ($account['role'] === 'vendor' && $account['vendor_status'] !== 'active')) {
        unset($_SESSION['user']);
        flash('This account is inactive or awaiting vendor approval. Contact the administrator for help.');
        header('Location: ' . app_url('customer/login.php'));
        exit;
    }
    if (!in_array($account['role'], $roles, true)) {
        error_page(403, 'You do not have access to this page', 'Your account is signed in as a different type of user. Use the link in the header to open the area that belongs to your account.');
    }
}