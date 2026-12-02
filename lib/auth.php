<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db.php';

function geocad_is_logged_in(): bool {
    return !empty($_SESSION['geocad_user']);
}

function geocad_user(): ?string {
    return geocad_is_logged_in() ? (string)$_SESSION['geocad_user'] : null;
}

function geocad_current_user(): ?array {
    if (!geocad_is_logged_in()) return null;

    if (geocad_db_ready()) {
        try {
            $pdo = geocad_db();
            if (!empty($_SESSION['geocad_user_id'])) {
                $stmt = $pdo->prepare('SELECT id,username,email,role,project_limit,active FROM users WHERE id=? LIMIT 1');
                $stmt->execute([(int)$_SESSION['geocad_user_id']]);
            } else {
                $stmt = $pdo->prepare('SELECT id,username,email,role,project_limit,active FROM users WHERE username=? LIMIT 1');
                $stmt->execute([(string)$_SESSION['geocad_user']]);
            }
            $user = $stmt->fetch();
            if (!$user || !(int)$user['active']) return null;

            $_SESSION['geocad_user_id'] = (int)$user['id'];
            $_SESSION['geocad_user'] = (string)$user['username'];
            $_SESSION['geocad_role'] = (string)$user['role'];
            $_SESSION['geocad_project_limit'] = (int)$user['project_limit'];
            return $user;
        } catch (Throwable $e) {
            return null;
        }
    }

    return null;
}

function geocad_is_admin(): bool {
    $user = geocad_current_user();
    return $user && ($user['role'] ?? '') === 'admin';
}

function geocad_require_login(bool $json = false): void {
    if (geocad_is_logged_in() && geocad_current_user()) return;

    geocad_logout();

    if ($json) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Autenticazione richiesta']);
        exit;
    }

    $next = rawurlencode($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: /login.php?next=' . $next);
    exit;
}

function geocad_require_admin(): void {
    geocad_require_login();
    if (!geocad_is_admin()) {
        http_response_code(403);
        exit('Accesso riservato agli amministratori.');
    }
}

function geocad_attempt_login(string $login, string $password): bool {
    $login = trim($login);

    if (geocad_db_ready()) {
        try {
            $pdo = geocad_db();
            $stmt = $pdo->prepare('SELECT id,username,email,password_hash,role,project_limit,active FROM users WHERE (username=? OR email=?) LIMIT 1');
            $stmt->execute([$login, strtolower($login)]);
            $user = $stmt->fetch();

            if (!$user || !(int)$user['active'] || !password_verify($password, (string)$user['password_hash'])) {
                usleep(250000);
                return false;
            }

            if (password_needs_rehash((string)$user['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([
                    password_hash($password, PASSWORD_DEFAULT),
                    (int)$user['id']
                ]);
            }

            $pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([(int)$user['id']]);

            session_regenerate_id(true);
            $_SESSION['geocad_user_id'] = (int)$user['id'];
            $_SESSION['geocad_user'] = (string)$user['username'];
            $_SESSION['geocad_role'] = (string)$user['role'];
            $_SESSION['geocad_project_limit'] = (int)$user['project_limit'];
            $_SESSION['login_time'] = time();
            return true;
        } catch (Throwable $e) {
            error_log('GeoCAD login DB: ' . $e->getMessage());
            usleep(250000);
            return false;
        }
    }

    // Senza database non si entra: gli utenti nel config.php servivano solo prima dell'installazione.
    error_log('GeoCAD login: database non disponibile');
    usleep(250000);
    return false;
}

// Tentativi falliti contati per IP e per account su 15 minuti, in data/ratelimit.
// Se la cartella non è scrivibile il limite non si applica: il login resta possibile.
const GEOCAD_LOGIN_WINDOW = 900;
const GEOCAD_LOGIN_LIMITS = ['ip' => 10, 'account' => 20];

function geocad_login_buckets(string $login): array {
    $dir = dirname(__DIR__) . '/data/ratelimit';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) return [];
    $keys = ['ip' => 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? ''), 'account' => 'account:' . strtolower(trim($login))];
    return array_map(static fn(string $key): string => $dir . '/' . hash('sha256', $key) . '.json', $keys);
}

function geocad_login_recent(mixed $times): array {
    $since = time() - GEOCAD_LOGIN_WINDOW;
    $recent = array_filter(is_array($times) ? $times : [], static fn($t): bool => is_int($t) && $t > $since);
    sort($recent);
    return $recent;
}

function geocad_login_retry_after(string $login): int {
    $wait = 0;
    foreach (geocad_login_buckets($login) as $type => $path) {
        $recent = geocad_login_recent(json_decode((string)@file_get_contents($path), true));
        $over = count($recent) - GEOCAD_LOGIN_LIMITS[$type];
        if ($over >= 0) $wait = max($wait, $recent[$over] + GEOCAD_LOGIN_WINDOW - time());
    }
    return max(0, $wait);
}

function geocad_login_record_failure(string $login): void {
    foreach (geocad_login_buckets($login) as $path) {
        $handle = @fopen($path, 'c+');
        if ($handle === false) continue;
        if (flock($handle, LOCK_EX)) {
            $recent = geocad_login_recent(json_decode((string)stream_get_contents($handle), true));
            $recent[] = time();
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($recent));
            fflush($handle);
            flock($handle, LOCK_UN);
        }
        fclose($handle);
    }
}

function geocad_login_clear(string $login): void {
    $paths = geocad_login_buckets($login);
    if (isset($paths['account'])) @unlink($paths['account']);
}

function geocad_logout(): void {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool)$p['secure'], (bool)$p['httponly']);
    }

    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}
