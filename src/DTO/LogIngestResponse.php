<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Data Transfer Object for log ingestion response
 */
class LogIngestResponse
{
    private string $status;
    private string $batchId;
    private int $logsCount;

    public function __construct(string $batchId, int $logsCount)
    {
        $this->status = 'accepted';
        $this->batchId = $batchId;
        $this->logsCount = $logsCount;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getBatchId(): string
    {
        return $this->batchId;
    }

    public function getLogsCount(): int
    {
        return $this->logsCount;
    }

    /**
     * Convert to array for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'batch_id' => $this->batchId,
            'logs_count' => $this->logsCount,
        ];
    }
}
