<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The password rule of the site, kept in one place so that registration, the
 * password change and the admin command all apply the same one.
 */
final class PasswordRules
{
    public const MIN_LENGTH = 8;

    public const HELP = 'At least 8 characters, with a letter and a digit.';

    /** @return list<Constraint> */
    public static function constraints(): array
    {
        return [
            new Assert\NotBlank(message: 'Enter a password.'),
            new Assert\Length(
                min: self::MIN_LENGTH,
                // Longer inputs are refused before hashing (limit of the Symfony hashers).
                max: 4096,
                minMessage: 'The password needs at least {{ limit }} characters.',
            ),
            new Assert\Regex(pattern: '/\p{L}/u', message: 'The password needs at least one letter.'),
            new Assert\Regex(pattern: '/\d/', message: 'The password needs at least one digit.'),
        ];
    }
}
