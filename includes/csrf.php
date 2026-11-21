<?php
declare(strict_types=1);

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $submitted): bool
{
    return is_string($submitted) && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $submitted);
}

/** Call at the top of every POST handler. */
function csrf_require(): void
{
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }
}
