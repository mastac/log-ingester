<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Data Transfer Object for log ingestion request
 */
class LogIngestRequest
{
    /**
     * @var LogEntry[]
     */
    #[Assert\NotBlank(message: 'logs array is required')]
    #[Assert\Count(
        max: 1000,
        maxMessage: 'Maximum 1000 logs allowed per batch'
    )]
    #[Assert\Valid]
    private array $logs = [];

    /**
     * @return LogEntry[]
     */
    public function getLogs(): array
    {
        return $this->logs;
    }

    /**
     * @param LogEntry[] $logs
     */
    public function setLogs(array $logs): self
    {
        $this->logs = $logs;
        return $this;
    }
}
