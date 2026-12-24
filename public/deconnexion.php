<?php

declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS'])
    && $_SERVER['HTTPS'] !== 'off';
const SESSION_DUREE = 60 * 60 * 24 * 2;

ini_set('session.gc_maxlifetime', (string) SESSION_DUREE);
session_set_cookie_params([
    'lifetime' => SESSION_DUREE,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Méthode non autorisée.');
}

$csrfToken = (string) ($_POST['csrf_token'] ?? '');
$sessionToken = $_SESSION['csrf_token'] ?? null;

if (
    !is_string($sessionToken)
    || $sessionToken === ''
    || !hash_equals($sessionToken, $csrfToken)
) {
    http_response_code(403);
    exit('Requête invalide. Veuillez actualiser la page.');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]
    );
}

session_destroy();

if (!session_destroy()) {
    http_response_code(500);
    exit('Impossible de terminer la session.');
}

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('Location: connexion.php');
exit;

