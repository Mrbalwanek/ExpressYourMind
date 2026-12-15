<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        !empty($_SERVER['HTTPS']) &&
        strtolower((string)$_SERVER['HTTPS']) !== 'off'
    ) || (
        isset($_SERVER['SERVER_PORT']) &&
        (int)$_SERVER['SERVER_PORT'] === 443
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/** Soft per-session limit to catch accidental AI request loops. Not an IP-level firewall. */
function enforceAiRateLimit(int $limit = 25, int $windowSeconds = 300): void {
    $now = time();
    $storedTimes = $_SESSION['ai_request_times'] ?? [];

    if (!is_array($storedTimes)) {
        $storedTimes = [];
    }

    $recentTimes = array_values(array_filter(
        $storedTimes,
        static fn($timestamp): bool =>
            is_numeric($timestamp) &&
            (int)$timestamp > $now - $windowSeconds
    ));

    if (count($recentTimes) >= $limit) {
        http_response_code(429);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'AI request limit reached. Please try again in a few minutes.'
        ]);
        exit;
    }

    $recentTimes[] = $now;
    $_SESSION['ai_request_times'] = $recentTimes;
}

/** Validate an optional base64 image data URL before forwarding it to the AI provider. */
function validateUploadedImageBase64(string $dataUrl, int $maxBytes = 5_000_000): bool {
    // An empty value means the user did not upload a photo.
    if ($dataUrl === '') {
        return true;
    }

    $maxDataUrlLength = (int)ceil($maxBytes * 4 / 3) + 128;

    if (
        strlen($dataUrl) > $maxDataUrlLength ||
        !preg_match(
            '~^data:image/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+/]*={0,2})$~i',
            $dataUrl,
            $matches
        )
    ) {
        return false;
    }

    $imageBytes = base64_decode($matches[2], true);

    if (
        $imageBytes === false ||
        $imageBytes === '' ||
        strlen($imageBytes) > $maxBytes ||
        !function_exists('getimagesizefromstring')
    ) {
        return false;
    }

    $imageInfo = @getimagesizefromstring($imageBytes);

    if (!$imageInfo || empty($imageInfo['mime'])) {
        return false;
    }

    $type = strtolower($matches[1]);

    if ($type === 'jpg') {
        $type = 'jpeg';
    }

    $expectedMime = [
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ][$type] ?? null;

    if ($expectedMime === null) {
        return false;
    }

    return $imageInfo['mime'] === $expectedMime &&
        (int)$imageInfo[0] > 0 &&
        (int)$imageInfo[1] > 0 &&
        (int)$imageInfo[0] * (int)$imageInfo[1] <= 20_000_000;
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare(
        'SELECT id, name, email, is_demo, xp, streak, preferred_lang
         FROM users
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

function requireLogin(): array {
    $user = currentUser();

    if (!$user) {
        header('Location: index.php');
        exit;
    }

    return $user;
}

function loginDemoUser(): bool {
    $pdo = getDB();
    $stmt = $pdo->query(
        'SELECT id FROM users WHERE is_demo = 1 ORDER BY id ASC LIMIT 1'
    );
    $demo = $stmt->fetch();

    if (!$demo) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$demo['id'];

    return true;
}

function registerUser(string $name, string $email, string $password): array {
    $name = trim($name);
    $email = trim(strtolower($email));

    if (strlen($name) < 2) {
        return ['ok' => false, 'error' => 'Name must be at least 2 characters.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Please enter a valid email address.'];
    }

    if (strlen($password) < 6) {
        return ['ok' => false, 'error' => 'Password must be at least 6 characters.'];
    }

    $pdo = getDB();
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);

    if ($check->fetch()) {
        return ['ok' => false, 'error' => 'This email is already registered.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, is_demo, xp, streak)
         VALUES (?, ?, ?, 0, 50, 1)'
    );
    $stmt->execute([$name, $email, $hash]);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$pdo->lastInsertId();

    return ['ok' => true];
}

function loginUser(string $email, string $password): array {
    $email = trim(strtolower($email));

    $pdo = getDB();
    $stmt = $pdo->prepare(
        'SELECT id, password_hash
         FROM users
         WHERE email = ? AND is_demo = 0
         LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];

    return ['ok' => true];
}