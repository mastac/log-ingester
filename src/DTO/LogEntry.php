<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Data Transfer Object for a single log entry
 */
class LogEntry
{
    #[Assert\NotBlank(message: 'timestamp is required')]
    #[Assert\Regex(
        pattern: '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/',
        message: 'timestamp must be in ISO 8601 format'
    )]
    private string $timestamp;

    #[Assert\NotBlank(message: 'level is required')]
    #[Assert\Choice(
        choices: ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'],
        message: 'level must be one of: debug, info, notice, warning, error, critical, alert, emergency'
    )]
    private string $level;

    #[Assert\NotBlank(message: 'service is required')]
    #[Assert\Length(max: 255, maxMessage: 'service name cannot exceed 255 characters')]
    private string $service;

    #[Assert\NotBlank(message: 'message is required')]
    #[Assert\Length(max: 10000, maxMessage: 'message cannot exceed 10000 characters')]
    private string $message;

    #[Assert\Type(type: 'array', message: 'context must be an array')]
    private ?array $context = null;

    #[Assert\Length(max: 255, maxMessage: 'trace_id cannot exceed 255 characters')]
    #[Assert\Regex(
        pattern: '/^[a-zA-Z0-9\-_]+$/',
        message: 'trace_id can only contain alphanumeric characters, hyphens and underscores'
    )]
    private ?string $traceId = null;

    public function getTimestamp(): string
    {
        return $this->timestamp;
    }

    public function setTimestamp(string $timestamp): self
    {
        $this->timestamp = $timestamp;
        return $this;
    }

    public function getLevel(): string
    {
        return $this->level;
    }

    public function setLevel(string $level): self
    {
        $this->level = strtolower($level);
        return $this;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function setService(string $service): self
    {
        $this->service = $service;
        return $this;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;
        return $this;
    }

    public function getContext(): ?array
    {
        return $this->context;
    }

    public function setContext(?array $context): self
    {
        $this->context = $context;
        return $this;
    }

    public function getTraceId(): ?string
    {
        return $this->traceId;
    }

    public function setTraceId(?string $traceId): self
    {
        $this->traceId = $traceId;
        return $this;
    }

    /**
     * Convert to array for serialization
     */
    public function toArray(): array
    {
        $result = [
            'timestamp' => $this->timestamp,
            'level' => $this->level,
            'service' => $this->service,
            'message' => $this->message,
        ];

        if ($this->context !== null) {
            $result['context'] = $this->context;
        }

        if ($this->traceId !== null) {
            $result['trace_id'] = $this->traceId;
        }

        return $result;
    }
}
