<?php

declare(strict_types=1);

function handle_login(PDO $db, array $c, $input): never
{
    rate($db, 'login', 10);
    $q = $db->prepare('SELECT * FROM users WHERE email=?');
    $q->execute([$input['email'] ?? '']);
    $u = $q->fetch();
    if (!$u || !password_verify($input['password'] ?? '', $u['password_hash'])) {
        fail('Credenziali non valide.', 401);
    }
    session_regenerate_id(true);
    $_SESSION['user'] = $u['id'];
    $_SESSION['last_activity'] = time();
    respond(['ok' => true]);
}

function handle_forgot(PDO $db, array $c, $input): never
{
    rate($db, 'forgot', 5);
    $q = $db->prepare('SELECT id FROM users WHERE email=?');
    $q->execute([$input['email'] ?? '']);
    $id = $q->fetchColumn();
    if ($id) {
        $token = bin2hex(random_bytes(32));
        $db->prepare(
            'INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
        )->execute([$id, hash('sha256', $token)]);
        $link = rtrim($c['site_url'], '/') . '/#/reset/' . $token;
        try {
            send_email($c, $input['email'], 'Reimposta la password', "Apri questo link entro 30 minuti:\n" . $link);
        } catch (Throwable $e) {
            $db->prepare('DELETE FROM password_resets WHERE token_hash=?')->execute([hash('sha256', $token)]);
            error_log('Password reset email: ' . $e::class);

            // Keep the response identical for known and unknown accounts.
        }
    }
    respond(['ok' => true]);
}

function handle_reset(PDO $db, array $c, $input): never
{
    rate($db, 'reset', 10);
    $password = $input['password'] ?? '';
    if (strlen($password) < 12) {
        fail('Usa almeno 12 caratteri.');
    }
    $db->beginTransaction();
    $q = $db->prepare('SELECT * FROM password_resets WHERE token_hash=? AND expires_at>NOW() FOR UPDATE');
    $q->execute([hash('sha256', $input['token'] ?? '')]);
    $reset = $q->fetch();
    if (!$reset) {
        $db->rollBack();
        fail('Link scaduto o non valido.');
    }
    $db->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([
        password_hash($password, PASSWORD_DEFAULT),
        $reset['user_id']
    ]);
    $db->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$reset['user_id']]);
    $db->commit();
    respond(['ok' => true]);
}

function handle_logout(PDO $db, array $c, $input): never
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    unset($cookie['lifetime']);
    setcookie(session_name(), '', ['expires' => time() - 3600] + $cookie);
    session_destroy();
    respond(['ok' => true]);
}
