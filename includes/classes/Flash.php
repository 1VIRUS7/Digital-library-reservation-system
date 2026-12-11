<?php
/**
 * Flash - one-time messages that survive a redirect
 * (Post/Redirect/Get: save the form, redirect, then show "Saved!").
 */
class Flash
{
    private const KEY = '_flash';

    public static function set(string $type, string $message): void
    {
        $_SESSION[self::KEY][] = ['type' => $type, 'message' => $message];
    }

    public static function success(string $message): void
    {
        self::set('success', $message);
    }

    public static function error(string $message): void
    {
        self::set('danger', $message);
    }

    public static function info(string $message): void
    {
        self::set('info', $message);
    }

    /** Returns the waiting messages and removes them from the session. */
    public static function pull(): array
    {
        $messages = $_SESSION[self::KEY] ?? [];
        unset($_SESSION[self::KEY]);
        return $messages;
    }
}
