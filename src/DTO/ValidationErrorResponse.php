<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Data Transfer Object for validation error response
 */
class ValidationErrorResponse
{
    private string $status;
    private string $error;
    private array $errors;

    public function __construct(string $error, array $errors = [])
    {
        $this->status = 'error';
        $this->error = $error;
        $this->errors = $errors;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getError(): string
    {
        return $this->error;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Convert to array for JSON serialization
     */
    public function toArray(): array
    {
        $result = [
            'status' => $this->status,
            'error' => $this->error,
        ];

        if (!empty($this->errors)) {
            $result['errors'] = $this->errors;
        }

        return $result;
    }
}
