<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Message class for RabbitMQ log messages
 */
class LogMessage
{
    private string $batchId;
    private string $timestamp;
    private string $level;
    private string $service;
    private string $message;
    private ?array $context;
    private ?string $traceId;
    private string $publishedAt;
    private int $retryCount;

    public function __construct(
        string $batchId,
        string $timestamp,
        string $level,
        string $service,
        string $message,
        ?array $context = null,
        ?string $traceId = null
    ) {
        $this->batchId = $batchId;
        $this->timestamp = $timestamp;
        $this->level = $level;
        $this->service = $service;
        $this->message = $message;
        $this->context = $context;
        $this->traceId = $traceId;
        $this->publishedAt = date('Y-m-d\TH:i:s\Z');
        $this->retryCount = 0;
    }

    public function getBatchId(): string
    {
        return $this->batchId;
    }

    public function getTimestamp(): string
    {
        return $this->timestamp;
    }

    public function getLevel(): string
    {
        return $this->level;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getContext(): ?array
    {
        return $this->context;
    }

    public function getTraceId(): ?string
    {
        return $this->traceId;
    }

    public function getPublishedAt(): string
    {
        return $this->publishedAt;
    }

    public function getRetryCount(): int
    {
        return $this->retryCount;
    }

    public function incrementRetryCount(): self
    {
        $this->retryCount++;
        return $this;
    }

    /**
     * Convert to array for serialization
     */
    public function toArray(): array
    {
        $result = [
            'batch_id' => $this->batchId,
            'timestamp' => $this->timestamp,
            'level' => $this->level,
            'service' => $this->service,
            'message' => $this->message,
            'published_at' => $this->publishedAt,
            'retry_count' => $this->retryCount,
        ];

        if ($this->context !== null) {
            $result['context'] = $this->context;
        }

        if ($this->traceId !== null) {
            $result['trace_id'] = $this->traceId;
        }

        return $result;
    }

    /**
     * Create from array
     */
    public static function fromArray(array $data): self
    {
        $message = new self(
            $data['batch_id'],
            $data['timestamp'],
            $data['level'],
            $data['service'],
            $data['message'],
            $data['context'] ?? null,
            $data['trace_id'] ?? null
        );

        if (isset($data['published_at'])) {
            $message->publishedAt = $data['published_at'];
        }

        if (isset($data['retry_count'])) {
            $message->retryCount = (int) $data['retry_count'];
        }

        return $message;
    }
}
