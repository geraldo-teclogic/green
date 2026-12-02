<?php
declare(strict_types=1);
/**
 * GREEN CONECTA - Autenticacao do painel (sessao, login, CSRF, niveis)
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

green_session_start();

// ---------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check(?string $token = null): bool
{
    $token = $token ?? ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

function require_csrf(): void
{
    if (csrf_check()) {
        return;
    }
    if (is_ajax()) {
        json_out(['ok' => false, 'message' => 'Sessão expirada. Recarregue a página.'], 419);
    }
    flash('Sessão expirada. Tente novamente.', 'danger');
    redirect($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/login.php'));
}

// ---------------------------------------------------------------------
// Auditoria de login
// ---------------------------------------------------------------------
function log_login(string $origem, string $identificador, bool $sucesso): void
{
    try {
        Database::run(
            "INSERT INTO `" . table('login_log') . "` (origem, identificador, ip, sucesso, created_at)
             VALUES (?, ?, ?, ?, NOW())",
            [$origem === 'app' ? 'app' : 'admin', mb_substr($identificador, 0, 160), client_ip(), $sucesso ? 1 : 0]
        );
    } catch (Throwable $e) {
        // auditoria nao deve interromper o login
    }
}

// ---------------------------------------------------------------------
// Sessao atual
// ---------------------------------------------------------------------
function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function is_logged(): bool
{
    return !empty($_SESSION['admin']['id']);
}

function admin_nivel(): string
{
    return (string) ($_SESSION['admin']['nivel'] ?? '');
}

function admin_id(): int
{
    return (int) ($_SESSION['admin']['id'] ?? 0);
}

function require_login(): void
{
    if (is_logged()) {
        return;
    }
    $dest = (string) ($_SERVER['REQUEST_URI'] ?? (APP_URL . '/dashboard.php'));
    redirect(APP_URL . '/login.php?redirect=' . urlencode($dest));
}

function require_nivel(array $niveis): void
{
    require_login();
    if (!in_array(admin_nivel(), $niveis, true)) {
        flash('Você não tem permissão para acessar esta área.', 'danger');
        redirect(APP_URL . '/dashboard.php');
    }
}

// ---------------------------------------------------------------------
// Permissoes de menu / acao
// ---------------------------------------------------------------------
function pode_publicacoes(): bool
{
    return in_array(admin_nivel(), ['administrador', 'editor'], true);
}

function pode_moderar(): bool
{
    return in_array(admin_nivel(), ['administrador', 'moderador'], true);
}

function pode_admin(): bool
{
    return admin_nivel() === 'administrador';
}

// ---------------------------------------------------------------------
// Login / Logout
// ---------------------------------------------------------------------
function login_admin(string $email, string $senha): array
{
    $email = strtolower(trim($email));
    $admins = table('admins');

    $adm = Database::one("SELECT * FROM `$admins` WHERE email = ? LIMIT 1", [$email]);

    if (!$adm) {
        log_login('admin', $email, false);
        return ['ok' => false, 'message' => 'E-mail ou senha inválidos.'];
    }
    if ((int) $adm['ativo'] !== 1) {
        log_login('admin', $email, false);
        return ['ok' => false, 'message' => 'Conta inativa. Contate o administrador.'];
    }
    if (!empty($adm['bloqueado_ate']) && strtotime((string) $adm['bloqueado_ate']) > time()) {
        $resta = (int) ceil((strtotime((string) $adm['bloqueado_ate']) - time()) / 60);
        log_login('admin', $email, false);
        return ['ok' => false, 'message' => "Conta temporariamente bloqueada. Tente novamente em {$resta} minuto(s)."];
    }

    $max  = (int) cfg('auth.max_tentativas', 5);
    $mins = (int) cfg('auth.bloqueio_minutos', 15);

    if (!password_verify($senha, (string) $adm['senha_hash'])) {
        $tent = (int) $adm['tentativas'] + 1;
        if ($tent >= $max) {
            Database::run(
                "UPDATE `$admins` SET tentativas = ?, bloqueado_ate = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?",
                [$tent, $mins, (int) $adm['id']]
            );
            $msg = "Conta bloqueada por {$mins} minutos após {$max} tentativas.";
        } else {
            Database::run("UPDATE `$admins` SET tentativas = ? WHERE id = ?", [$tent, (int) $adm['id']]);
            $resta = $max - $tent;
            $msg = "E-mail ou senha inválidos. Restam {$resta} tentativa(s).";
        }
        log_login('admin', $email, false);
        return ['ok' => false, 'message' => $msg];
    }

    // Sucesso
    Database::run(
        "UPDATE `$admins` SET tentativas = 0, bloqueado_ate = NULL, ultimo_acesso = NOW() WHERE id = ?",
        [(int) $adm['id']]
    );
    log_login('admin', $email, true);

    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id'    => (int) $adm['id'],
        'nome'  => (string) $adm['nome'],
        'email' => (string) $adm['email'],
        'nivel' => (string) $adm['nivel'],
        'setor' => (string) ($adm['setor'] ?? ''),
    ];
    $_SESSION['admin_login_at'] = time();

    return ['ok' => true, 'message' => 'Bem-vindo(a), ' . $adm['nome'] . '!'];
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            (string) ($p['path'] ?? '/'),
            (string) ($p['domain'] ?? ''),
            (bool) ($p['secure'] ?? false),
            (bool) ($p['httponly'] ?? true)
        );
    }
    session_destroy();
}
