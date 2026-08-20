<?php
/**
 * Valoric — Auth (session-based). Replaces NextAuth credentials flow.
 * register_user, login_user, ensure_guest, logout, current user.
 */

declare(strict_types=1);

const GUEST_EMAIL = 'guest@valoric.app';
const GUEST_PASSWORD = 'valoric123';

function register_user(string $email, string $password, ?string $name = null): array {
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'A valid email is required.'];
    }
    if (strlen($password) < 8) {
        return ['ok' => false, 'error' => 'Password must be at least 8 characters.'];
    }
    $reg = new Registry();
    if ($reg->get_user_by_email($email)) {
        return ['ok' => false, 'error' => 'An account with this email already exists.'];
    }

    $db = ValoricDb::connection();
    $userId = valoric_id();
    $teamId = valoric_id();
    $now = (int)(microtime(true) * 1000);

    $stmt = $db->prepare('INSERT INTO users (id, email, password_hash, name, created_at, updated_at) VALUES (:id, :email, :hash, :name, :ca, :ua)');
    $stmt->bindValue(':id', $userId, SQLITE3_TEXT);
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':hash', password_hash($password, PASSWORD_BCRYPT), SQLITE3_TEXT);
    $stmt->bindValue(':name', $name, SQLITE3_TEXT);
    $stmt->bindValue(':ca', $now, SQLITE3_INTEGER);
    $stmt->bindValue(':ua', $now, SQLITE3_INTEGER);
    $stmt->execute();

    $stmt = $db->prepare('INSERT INTO teams (id, name, owner_id, plan, created_at) VALUES (:id, :name, :owner, :plan, :ca)');
    $stmt->bindValue(':id', $teamId, SQLITE3_TEXT);
    $stmt->bindValue(':name', ($name ?: 'My') . ' team', SQLITE3_TEXT);
    $stmt->bindValue(':owner', $userId, SQLITE3_TEXT);
    $stmt->bindValue(':plan', 'free', SQLITE3_TEXT);
    $stmt->bindValue(':ca', $now, SQLITE3_INTEGER);
    $stmt->execute();

    return ['ok' => true, 'user_id' => $userId];
}

function ensure_guest_user(): array {
    $reg = new Registry();
    $existing = $reg->get_user_by_email(GUEST_EMAIL);
    if ($existing) return $existing;

    $db = ValoricDb::connection();
    $userId = valoric_id();
    $teamId = valoric_id();
    $now = (int)(microtime(true) * 1000);

    $stmt = $db->prepare('INSERT INTO users (id, email, password_hash, name, created_at, updated_at) VALUES (:id, :email, :hash, :name, :ca, :ua)');
    $stmt->bindValue(':id', $userId, SQLITE3_TEXT);
    $stmt->bindValue(':email', GUEST_EMAIL, SQLITE3_TEXT);
    $stmt->bindValue(':hash', password_hash(GUEST_PASSWORD, PASSWORD_BCRYPT), SQLITE3_TEXT);
    $stmt->bindValue(':name', 'Guest', SQLITE3_TEXT);
    $stmt->bindValue(':ca', $now, SQLITE3_INTEGER);
    $stmt->bindValue(':ua', $now, SQLITE3_INTEGER);
    $stmt->execute();

    $stmt = $db->prepare('INSERT INTO teams (id, name, owner_id, plan, created_at) VALUES (:id, :name, :owner, :plan, :ca)');
    $stmt->bindValue(':id', $teamId, SQLITE3_TEXT);
    $stmt->bindValue(':name', 'Guest team', SQLITE3_TEXT);
    $stmt->bindValue(':owner', $userId, SQLITE3_TEXT);
    $stmt->bindValue(':plan', 'pro', SQLITE3_TEXT);
    $stmt->bindValue(':ca', $now, SQLITE3_INTEGER);
    $stmt->execute();

    return $reg->get_user_by_email(GUEST_EMAIL);
}

function login_user(string $email, string $password): array {
    $email = strtolower(trim($email));

    // Guest shortcut (mirrors NextAuth guest credentials).
    if ($email === GUEST_EMAIL) {
        if ($password !== GUEST_PASSWORD) {
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }
        $user = ensure_guest_user();
        valoric_set_session($user);
        return ['ok' => true, 'user_id' => $user['id']];
    }

    $reg = new Registry();
    $user = $reg->get_user_by_email($email);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }
    valoric_set_session($user);
    return ['ok' => true, 'user_id' => $user['id']];
}

function valoric_set_session(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['name'] ?? null;
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function current_user_id(): ?string {
    return $_SESSION['user_id'] ?? null;
}
