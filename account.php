<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/auth.php';

geocad_require_login();
$user = geocad_current_user();
$error = '';
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = (string)($_POST['current'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');
    if (!geocad_csrf_valid($_POST['csrf'] ?? null)) {
        $error = 'Sessione non valida. Ricarica la pagina.';
    } elseif (strlen($password) < 10) {
        $error = 'La nuova password deve contenere almeno 10 caratteri.';
    } elseif ($password !== $confirm) {
        $error = 'Le due password nuove non coincidono.';
    } else {
        try {
            $pdo = geocad_db();
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id=? LIMIT 1');
            $stmt->execute([(int)$user['id']]);
            if (!password_verify($current, (string)$stmt->fetchColumn())) {
                usleep(250000);
                $error = 'La password attuale non è corretta.';
            } else {
                $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), (int)$user['id']]);
                // Eventuali link di reset ancora aperti non devono più valere.
                $pdo->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([(int)$user['id']]);
                session_regenerate_id(true);
                $done = true;
            }
        } catch (Throwable $e) {
            error_log('GeoCAD cambio password: ' . $e->getMessage());
            $error = 'Non è stato possibile aggiornare la password.';
        }
    }
}
?>
<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Account · Phillo GeoCAD</title>
<style>*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#101d26;color:#eef7f8;font:15px system-ui,Arial}.card{width:min(92vw,420px);background:#142b35;border:1px solid #31515a;border-radius:14px;padding:24px}.err{padding:10px;background:#3a2225;border-left:3px solid #ff857a;margin-bottom:12px}.ok{padding:10px;background:#173a32;border-left:3px solid #65e0bd;margin-bottom:12px}.meta{color:#9ec8d0;margin:0 0 16px}input,button{width:100%;padding:12px;border-radius:8px;font:inherit}input{margin:6px 0 12px;border:1px solid #53727b;background:#17333e;color:#fff}button{border:1px solid #52e5d3;background:#0c948e;color:#fff;font-weight:650}a{color:#78ddd3}</style>
</head><body><div class="card"><h1>Account</h1>
<p class="meta"><?= htmlspecialchars((string)$user['username'], ENT_QUOTES, 'UTF-8') ?><?php if (!empty($user['email'])): ?> · <?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></p>
<?php if ($done): ?><div class="ok">Password aggiornata.</div><?php endif; ?>
<?php if ($error): ?><div class="err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form method="post"><h2 style="font-size:17px">Cambia password</h2>
<label>Password attuale</label><input type="password" name="current" autocomplete="current-password" required>
<label>Nuova password (almeno 10 caratteri)</label><input type="password" name="password" minlength="10" autocomplete="new-password" required>
<label>Ripeti la nuova password</label><input type="password" name="confirm" minlength="10" autocomplete="new-password" required>
<input type="hidden" name="csrf" value="<?= htmlspecialchars(geocad_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
<button>Aggiorna password</button></form>
<p><a href="/index.php">← Torna a GeoCAD</a></p></div></body></html>
