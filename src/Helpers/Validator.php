<?php

namespace App\Helpers;

class Validator
{
    private array $errors = [];
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function required(string $field, string $label): static
    {
        if (empty(trim($this->data[$field] ?? ''))) {
            $this->errors[$field] = "{$label} is required.";
        }
        return $this;
    }

    public function email(string $field): static
    {
        if (!empty($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "Invalid email address.";
        }
        return $this;
    }

    public function min(string $field, int $length, string $label): static
    {
        if (!empty($this->data[$field]) && mb_strlen($this->data[$field]) < $length) {
            $this->errors[$field] = "{$label} must be at least {$length} characters.";
        }
        return $this;
    }

    public function max(string $field, int $length, string $label): static
    {
        if (!empty($this->data[$field]) && mb_strlen($this->data[$field]) > $length) {
            $this->errors[$field] = "{$label} must not exceed {$length} characters.";
        }
        return $this;
    }

    public function numeric(string $field, string $label): static
    {
        if (!empty($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field] = "{$label} must be a number.";
        }
        return $this;
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        return implode(' ', array_values($this->errors));
    }
}
