<?php

namespace App\Libraries;

/**
 * The password rule for registration and password reset, in one place, so the
 * server check, the live check in the browser and the hints all accept the
 * same special characters.
 *
 * A password needs at least 8 characters, a capital letter, a digit and one of
 * the SPECIAL_CHARS.
 */
final class PasswordPolicy
{
    public const MIN_LENGTH = 8;

    /** The special characters the rule accepts, each one once. */
    public const SPECIAL_CHARS = '@.,!#$%^&*()-_+=?:;<>{}[]';

    /**
     * CodeIgniter validation rules for a new password.
     */
    public static function rules(): string
    {
        return 'required|min_length[' . self::MIN_LENGTH . ']|regex_match[' . self::pattern() . ']';
    }

    /**
     * The regular expression for capital letter, digit and special character.
     */
    public static function pattern(): string
    {
        // Every character is escaped: no "{name}" placeholder or "|" rule
        // separator can appear in the validation rule string
        $class = implode('', array_map(static fn (string $c): string => '\\' . $c, str_split(self::SPECIAL_CHARS)));

        return '/^(?=.*[A-Z])(?=.*\d)(?=.*[' . $class . '])/';
    }

    /**
     * The special characters separated by spaces, for hints shown to the user.
     */
    public static function specialCharsForDisplay(): string
    {
        return implode(' ', str_split(self::SPECIAL_CHARS));
    }
}
