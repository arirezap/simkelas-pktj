<?php
declare(strict_types=1);

const ROLE_LABEL = [
    'pemesan'     => 'Pemesan',
    'verifikator' => 'Petugas Sarpras / Manajer Kelas',
    'taruna'      => 'Taruna',
];

function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['uid'])) {
        return $cache = null;
    }
    $u = q('SELECT u.*, g.nama AS group_nama, g.jumlah AS group_jumlah
            FROM users u LEFT JOIN study_groups g ON g.id = u.group_id
            WHERE u.id = ? AND u.aktif = 1', [$_SESSION['uid']])->fetch();
    return $cache = ($u ?: null);
}

function require_login(): array
{
    $u = current_user();
    if ($u === null) {
        redirect('login.php');
    }
    return $u;
}

/** Batasi halaman ke satu atau beberapa peran. */
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        $title = 'Akses ditolak';
        require __DIR__ . '/header.php';
        echo '<div class="card"><h2>Akses ditolak</h2><p>Halaman ini tidak tersedia untuk peran '
           . e(ROLE_LABEL[$u['role']]) . '.</p><a class="btn" href="dashboard.php">Kembali ke beranda</a></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $u;
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    unset($_SESSION['csrf']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
