<?php

declare(strict_types=1);

namespace App\Middleware;

/*
 * Every POST form route must carry the session's CSRF token (see app/core/Security.php).
 * List it FIRST on POST routes, before GuestMiddleware / AuthMiddleware.
 */
class CsrfMiddleware implements Middleware
{
    public function handle(array $params): void
    {
        if (isCrossSiteRequest() || !csrfTokenIsValid($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'This form expired or did not come from this site. Go back, reload the page and try again.';
            exit;
        }
    }
}
