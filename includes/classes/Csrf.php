<?php
/**
 * Csrf - protects every POST form with a secret token stored in the
 * session, so another site cannot submit forms in the user's name.
 */
class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    /** The hidden input that every form prints. */
    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . self::token() . '">';
    }

    public static function valid(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION[self::KEY]) && hash_equals($_SESSION[self::KEY], $token);
    }

    /** Stops the request if the token is missing or wrong. */
    public static function check(): void
    {
        if (!self::valid($_POST['_token'] ?? null)) {
            abort(403, 'Your session expired or the form is not valid. Please go back, reload the page and try again.', 'Session expired');
        }
    }
}
