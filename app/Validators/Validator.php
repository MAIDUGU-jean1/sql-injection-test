<?php
declare(strict_types=1);

namespace App\Validators;

/**
 * Reusable server-side input validator.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     */
    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $ruleList = explode('|', $ruleString);

            foreach ($ruleList as $rule) {
                if ($rule === 'required') {
                    if ($value === null || trim((string) $value) === '') {
                        $this->errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
                        break;
                    }
                } elseif ($rule === 'email' && trim((string) $value) !== '') {
                    if (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                        $this->errors[$field] = 'Please provide a valid email address.';
                        break;
                    }
                } elseif ($rule === 'numeric' && trim((string) $value) !== '') {
                    if (!is_numeric($value)) {
                        $this->errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' must be numeric.';
                        break;
                    }
                } elseif ($rule === 'positive' && trim((string) $value) !== '') {
                    if ((float) $value <= 0) {
                        $this->errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' must be greater than zero.';
                        break;
                    }
                } elseif (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (strlen(trim((string) $value)) < $min) {
                        $this->errors[$field] = ucfirst(str_replace('_', ' ', $field)) . " must be at least {$min} characters.";
                        break;
                    }
                } elseif (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (strlen(trim((string) $value)) > $max) {
                        $this->errors[$field] = ucfirst(str_replace('_', ' ', $field)) . " must not exceed {$max} characters.";
                        break;
                    }
                }
            }
        }

        return $this->errors === [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors !== [] ? reset($this->errors) : null;
    }
}

