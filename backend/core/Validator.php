<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Checks input and collects every problem, so the user sees them all at once.
 *
 *   $input = new Validator($request->json());
 *   $name  = $input->string('full_name', max: 120);
 *   $input->check();   // throws a 422 error if anything was invalid
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private readonly array $data)
    {
    }

    public function string(string $field, int $max, int $min = 1, bool $required = true): ?string
    {
        $value = $this->value($field, $required);
        if ($value === null) {
            return null;
        }

        $value = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : null;
        if ($value === null || mb_strlen($value) < $min || mb_strlen($value) > $max) {
            $this->errors[$field] = "Must be text of $min to $max characters.";
            return null;
        }

        return $value;
    }

    public function integer(string $field, int $min = 1, int $max = 4294967295, bool $required = true): ?int
    {
        $value = $this->value($field, $required);
        if ($value === null) {
            return null;
        }

        $number = is_int($value) || is_string($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]])
            : false;
        if ($number === false) {
            $this->errors[$field] = "Must be a whole number from $min to $max.";
            return null;
        }

        return $number;
    }

    public function boolean(string $field): ?bool
    {
        $value = $this->value($field, true);
        if ($value !== null && !is_bool($value)) {
            $this->errors[$field] = 'Must be true or false.';
            return null;
        }

        return $value;
    }

    public function email(string $field): ?string
    {
        $value = $this->string($field, max: 190);
        if ($value !== null && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = 'Must be a valid email address.';
            return null;
        }

        return $value === null ? null : strtolower($value);
    }

    /** Optional. Spaces and dashes are removed: "984-123 4567" becomes "9841234567". */
    public function phone(string $field): ?string
    {
        $value = $this->string($field, max: 30, required: false);
        if ($value === null) {
            return null;
        }

        $value = str_replace([' ', '-'], '', $value);
        if (!preg_match('/^\+?\d{7,15}$/D', $value)) {
            $this->errors[$field] = 'Must be a valid phone number.';
            return null;
        }

        return $value;
    }

    /** Never trimmed: a space can be part of a password. */
    public function password(string $field): ?string
    {
        $value = $this->value($field, true);
        // The hash only reads the first 72 bytes and cannot read a zero byte.
        if ($value !== null && (!is_string($value) || strlen($value) > 72 || str_contains($value, "\0"))) {
            $this->errors[$field] = 'Must be text of at most 72 bytes.';
            return null;
        }

        return $value;
    }

    public function newPassword(string $field): ?string
    {
        $value = $this->password($field);
        if ($value !== null && mb_strlen($value) < 8) {
            $this->errors[$field] = 'Must be at least 8 characters.';
            return null;
        }

        return $value;
    }

    /** Records a problem found outside this class, such as an id that does not exist. */
    public function fail(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    public function check(): void
    {
        if ($this->errors !== []) {
            throw new HttpException(422, 'validation_failed', 'Some fields are invalid.', $this->errors);
        }
    }

    private function value(string $field, bool $required): mixed
    {
        $value = $this->data[$field] ?? null;
        if ($value === '' || $value === null) {
            if ($required) {
                $this->errors[$field] = 'This field is required.';
            }
            return null;
        }

        return $value;
    }
}
