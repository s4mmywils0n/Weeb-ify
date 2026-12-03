<?php

declare(strict_types=1);

/*
 * Session cookie + CSRF helpers, shared by public/index.php (pages) and api.php (API).
 *
 * CSRF = another website making the visitor's browser send a request to us, with our
 * session cookie attached. Defences used here:
 *   - SameSite=Lax cookie: browsers don't attach it to cross-site POST/PUT/PATCH/DELETE
 *   - isCrossSiteRequest(): refuse writes the browser itself labels as cross-site
 *   - a secret token in every HTML form (csrfField / csrfTokenIsValid)
 */

// Call this instead of session_start().
function startSecureSession(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;

    ini_set('session.use_strict_mode', '1');  // ignore session ids the server never created
    ini_set('session.use_only_cookies', '1'); // never accept ?PHPSESSID=... in a URL

    session_set_cookie_params([
        'lifetime' => 0,          // until the browser closes
        'path'     => '/',
        'secure'   => $https,     // cookie only sent over HTTPS when the site uses HTTPS
        'httponly' => true,       // JavaScript (and so XSS) can't read the cookie
        'samesite' => 'Lax',      // not sent on cross-site POST/PUT/PATCH/DELETE
    ]);

    session_start();
}

// The current session's CSRF token, created on first use.
function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Hidden input for the token: echo csrfField() inside every <form method="post">
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrfTokenIsValid(mixed $submitted): bool
{
    $expected = $_SESSION['csrf_token'] ?? null;
    return is_string($expected) && $expected !== ''
        && is_string($submitted)
        && hash_equals($expected, $submitted); // constant-time compare
}

// Call after login (with session_regenerate_id) so a token seen before login is useless after.
function rotateCsrfToken(): void
{
    unset($_SESSION['csrf_token']);
}

/*
 * True when the browser tells us the request came from another site.
 * Modern browsers send Sec-Fetch-Site and Origin on writes. When neither header is there
 * (curl, very old browsers) this returns false and the other defences still apply.
 */
function isCrossSiteRequest(): bool
{
    $fetchSite = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    if ($fetchSite !== '' && !in_array($fetchSite, ['same-origin', 'none'], true)) {
        return true; // 'cross-site', or 'same-site' (another subdomain)
    }

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') {
        return false;
    }
    if ($origin === 'null') {
        return true; // sandboxed iframes, file:// pages, some redirects
    }

    $parts = parse_url($origin);
    if (!is_array($parts) || !isset($parts['host'])) {
        return true;
    }
    $originHost = strtolower($parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : ''));
    $ourHost    = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

    return $originHost !== $ourHost;
}
