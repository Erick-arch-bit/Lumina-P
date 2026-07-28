<?php

declare(strict_types=1);

namespace Lumina\Core\Validation;

use Lumina\Core\Database;

class Validator
{
    private array $data = [];
    private array $rules = [];
    private array $errors = [];
    private ?Database $db = null;

    public function __construct(?Database $db = null)
    {
        $this->db = $db;
    }

    public function make(array $data, array $rules): self
    {
        $this->data = $data;
        $this->rules = $rules;
        $this->errors = [];
        return $this;
    }

    public function validate(): bool
    {
        $map = [
            'required' => fn(string $field, mixed $value, string $rule): ?string => $this->validateRequired($field, $value, $rule),
            'email'    => fn(string $field, mixed $value, string $rule): ?string => $this->validateEmail($field, $value, $rule),
            'min'      => fn(string $field, mixed $value, string $rule): ?string => $this->validateMin($field, $value, $rule),
            'max'      => fn(string $field, mixed $value, string $rule): ?string => $this->validateMax($field, $value, $rule),
            'unique'   => fn(string $field, mixed $value, string $rule): ?string => $this->validateUnique($field, $value, $rule),
        ];

        foreach ($this->rules as $field => $ruleSet) {
            if (is_string($ruleSet)) {
                $ruleSet = explode('|', $ruleSet);
            }

            foreach ($ruleSet as $rule) {
                $parsed = $this->parseRule($rule);
                $name = $parsed['name'];
                $value = $this->data[$field] ?? null;

                if (isset($map[$name])) {
                    $error = $map[$name]($field, $value, $rule);
                    if ($error !== null) {
                        $this->errors[$field][] = $error;
                    }
                }
            }
        }

        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function parseRule(string $rule): array
    {
        $parts = explode(':', $rule, 2);
        return [
            'name' => $parts[0],
            'parameters' => isset($parts[1]) ? explode(',', $parts[1]) : [],
        ];
    }

    private function validateRequired(string $field, mixed $value, string $rule): ?string
    {
        if ($value === null || $value === '') {
            return "{$field} is required";
        }
        return null;
    }

    private function validateEmail(string $field, mixed $value, string $rule): ?string
    {
        if ($value !== null && $value !== '' && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
            return "{$field} must be a valid email";
        }
        return null;
    }

    private function validateMin(string $field, mixed $value, string $rule): ?string
    {
        $parsed = $this->parseRule($rule);
        $min = (int) ($parsed['parameters'][0] ?? 0);

        if (is_string($value) && strlen($value) < $min) {
            return "{$field} must be at least {$min} characters";
        }
        return null;
    }

    private function validateMax(string $field, mixed $value, string $rule): ?string
    {
        $parsed = $this->parseRule($rule);
        $max = (int) ($parsed['parameters'][0] ?? 0);

        if (is_string($value) && strlen($value) > $max) {
            return "{$field} must not exceed {$max} characters";
        }
        return null;
    }

    private function validateUnique(string $field, mixed $value, string $rule): ?string
    {
        if ($this->db === null || $value === null || $value === '') {
            return null;
        }

        $parsed = $this->parseRule($rule);
        $table = $parsed['parameters'][0] ?? null;
        $column = $parsed['parameters'][1] ?? $field;

        if ($table === null) {
            return null;
        }

        $exists = $this->db->fetch(
            "SELECT COUNT(*) as count FROM {$table} WHERE {$column} = ?",
            [$value]
        );

        if ($exists !== null && (int) $exists->count > 0) {
            return "{$field} already exists";
        }

        return null;
    }
}
