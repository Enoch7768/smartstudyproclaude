<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];
    private array $clean = [];

    private function __construct(private array $input, private array $rules, private array $labels)
    {
        $this->run();
    }

    public static function make(array $input, array $rules, array $labels = []): self
    {
        return new self($input, $rules, $labels);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function data(): array
    {
        return $this->clean;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $raw = $this->input[$field] ?? null;
            $value = is_string($raw) ? trim($raw) : $raw;
            $nullable = in_array('nullable', $rules, true);
            $required = in_array('required', $rules, true);
            $empty = $value === null || $value === '' || $value === [];
            if ($empty) {
                if ($required) {
                    $this->errors[$field] = $this->label($field) . ' is required.';
                } else {
                    $this->clean[$field] = null;
                }
                continue;
            }
            $isNumeric = in_array('int', $rules, true) || in_array('numeric', $rules, true);
            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = $this->check($field, $name, $arg, $value, $isNumeric);
                if ($error !== null) {
                    $this->errors[$field] = $error;
                    break;
                }
            }
            if (!isset($this->errors[$field])) {
                $this->clean[$field] = in_array('int', $rules, true) ? (int) $value : $value;
            }
        }
    }

    private function label(string $field): string
    {
        return $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }

    private function check(string $field, string $rule, ?string $arg, mixed $value, bool $numeric): ?string
    {
        $label = $this->label($field);
        switch ($rule) {
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.';
            case 'int':
                return filter_var($value, FILTER_VALIDATE_INT) !== false ? null : $label . ' must be a whole number.';
            case 'numeric':
                return preg_match('/^-?\\d+(?:\\.\\d+)?$/', trim((string) $value)) ? null : $label . ' must be a number.';
            case 'min':
                if ($numeric) {
                    return (float) $value >= (float) $arg ? null : $label . ' must be at least ' . $arg . '.';
                }
                return mb_strlen((string) $value) >= (int) $arg ? null : $label . ' must be at least ' . $arg . ' characters.';
            case 'max':
                if ($numeric) {
                    return (float) $value <= (float) $arg ? null : $label . ' must be at most ' . $arg . '.';
                }
                return mb_strlen((string) $value) <= (int) $arg ? null : $label . ' must be at most ' . $arg . ' characters.';
            case 'in':
                return in_array((string) $value, explode(',', (string) $arg), true) ? null : 'Choose a valid option for ' . strtolower($label) . '.';
            case 'url':
                return filter_var($value, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', (string) $value) ? null : 'Enter a valid web address starting with http:// or https://.';
            case 'confirmed':
                return ($this->input[$field . '_confirmation'] ?? null) === $value ? null : $label . ' confirmation does not match.';
            case 'date':
                return strtotime((string) $value) !== false ? null : 'Enter a valid date.';
            case 'slug':
                return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $value) ? null : 'Use lowercase letters, numbers and hyphens only.';
            case 'phone':
                return preg_match('/^[0-9+()\-\s]{7,20}$/', (string) $value) ? null : 'Enter a valid phone number.';
            case 'string':
                return is_string($value) ? null : $label . ' is invalid.';
        }
        return null;
    }
}
