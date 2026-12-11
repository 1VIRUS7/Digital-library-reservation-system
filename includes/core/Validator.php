<?php
/**
 * Validator - checks form input on the server and collects one clear
 * error message per field. JavaScript checks in the browser are only a
 * help for the user; this class is the check that really counts.
 *
 *   $v = new Validator($_POST);
 *   $v->required('email', 'Email')->email('email', 'Email');
 *   if ($v->fails()) { ... $v->errors() ... }
 */
class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /** The trimmed value of a field ('' if it was not sent). */
    public function value(string $field): string
    {
        if (!isset($this->data[$field]) || is_array($this->data[$field])) {
            return '';
        }
        return trim((string) $this->data[$field]);
    }

    /** isset + empty check: the field must be sent and must not be blank ("0" is allowed). */
    public function required(string $field, string $label): self
    {
        $value = $this->value($field);
        if (!isset($this->data[$field]) || (empty($value) && $value !== '0')) {
            $this->addError($field, "$label is required.");
        }
        return $this;
    }

    public function email(string $field, string $label = 'Email'): self
    {
        $value = $this->value($field);
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "$label must be a valid email address, like name@example.com.");
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && mb_strlen($value) < $min) {
            $this->addError($field, "$label must be at least $min characters.");
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        if (mb_strlen($this->value($field)) > $max) {
            $this->addError($field, "$label must be $max characters or fewer.");
        }
        return $this;
    }

    /** Whole number, optionally between $min and $max. Empty is allowed (use required() too). */
    public function integer(string $field, string $label, ?int $min = null, ?int $max = null): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            $this->addError($field, "$label must be a whole number.");
        } elseif ($min !== null && (int) $value < $min) {
            $this->addError($field, "$label must be $min or more.");
        } elseif ($max !== null && (int) $value > $max) {
            $this->addError($field, "$label must be $max or less.");
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && !in_array($value, array_map('strval', $allowed), true)) {
            $this->addError($field, "Please choose a valid $label.");
        }
        return $this;
    }

    public function matches(string $field, string $otherField, string $label): self
    {
        if ($this->value($field) !== $this->value($otherField)) {
            $this->addError($field, "$label does not match.");
        }
        return $this;
    }

    /** At least 8 characters with at least one letter and one number. */
    public function password(string $field, string $label = 'Password'): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (strlen($value) < 8 || !preg_match('/[A-Za-z]/', $value) || !preg_match('/\d/', $value)) {
            $this->addError($field, "$label must be at least 8 characters and contain a letter and a number.");
        }
        return $this;
    }

    public function phone(string $field, string $label = 'Phone'): self
    {
        $value = $this->value($field);
        if ($value !== '' && !preg_match('/^\+?[0-9 ]{7,15}$/', $value)) {
            $this->addError($field, "$label must contain 7 to 15 digits.");
        }
        return $this;
    }

    /** ISBN-10 or ISBN-13 with a correct check digit (dashes and spaces are ignored). */
    public function isbn(string $field, string $label = 'ISBN'): self
    {
        $value = self::cleanIsbn($this->value($field));
        if ($value !== '' && !self::isValidIsbn($value)) {
            $this->addError($field, "$label is not valid. Enter 10 or 13 digits (the last digit is a check digit).");
        }
        return $this;
    }

    public function date(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $value);
            if (!$d || $d->format('Y-m-d') !== $value) {
                $this->addError($field, "$label must be a valid date.");
            }
        }
        return $this;
    }

    /** Any other rule: if $ok is false, the message is added to the field. */
    public function check(bool $ok, string $field, string $message): self
    {
        if (!$ok) {
            $this->addError($field, $message);
        }
        return $this;
    }

    public function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {   // keep the first error of each field
            $this->errors[$field] = $message;
        }
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public static function cleanIsbn(string $isbn): string
    {
        return strtoupper(str_replace(['-', ' '], '', trim($isbn)));
    }

    public static function isValidIsbn(string $isbn): bool
    {
        if (preg_match('/^\d{13}$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
            }
            return (10 - $sum % 10) % 10 === (int) $isbn[12];
        }
        if (preg_match('/^\d{9}[\dX]$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $digit = ($isbn[$i] === 'X') ? 10 : (int) $isbn[$i];
                $sum += $digit * (10 - $i);
            }
            return $sum % 11 === 0;
        }
        return false;
    }
}
