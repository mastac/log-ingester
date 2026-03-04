<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\LogEntry;
use App\Message\LogMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Service for publishing log messages to RabbitMQ
 */
class LogProducer
{
    private MessageBusInterface $messageBus;
    private LoggerInterface $logger;

    public function __construct(MessageBusInterface $messageBus, LoggerInterface $logger)
    {
        $this->messageBus = $messageBus;
        $this->logger = $logger;
    }

    /**
     * Publish a batch of logs to RabbitMQ
     * Each log entry is published as a separate message
     *
     * @param LogEntry[] $logs Array of log entries
     * @param string $batchId Unique batch identifier
     * @return int Number of messages published
     */
    public function publishBatch(array $logs, string $batchId): int
    {
        $publishedCount = 0;

        foreach ($logs as $logEntry) {
            try {
                $message = new LogMessage(
                    $batchId,
                    $logEntry->getTimestamp(),
                    $logEntry->getLevel(),
                    $logEntry->getService(),
                    $logEntry->getMessage(),
                    $logEntry->getContext(),
                    $logEntry->getTraceId()
                );

                $this->messageBus->dispatch($message);
                $publishedCount++;

                $this->logger->debug('Log message dispatched', [
                    'batch_id' => $batchId,
                    'service' => $logEntry->getService(),
                    'level' => $logEntry->getLevel(),
                ]);
            } catch (\Exception $e) {
                $this->logger->error('Failed to dispatch log message', [
                    'batch_id' => $batchId,
                    'service' => $logEntry->getService(),
                    'error' => $e->getMessage(),
                ]);
                // Continue with remaining logs even if one fails
            }
        }

        $this->logger->info('Batch published to queue', [
            'batch_id' => $batchId,
            'total_logs' => count($logs),
            'published' => $publishedCount,
        ]);

        return $publishedCount;
    }

    /**
     * Publish a single log entry to RabbitMQ
     */
    public function publishSingle(LogEntry $logEntry, string $batchId): bool
    {
        try {
            $message = new LogMessage(
                $batchId,
                $logEntry->getTimestamp(),
                $logEntry->getLevel(),
                $logEntry->getService(),
                $logEntry->getMessage(),
                $logEntry->getContext(),
                $logEntry->getTraceId()
            );

            $this->messageBus->dispatch($message);

            $this->logger->debug('Log message dispatched', [
                'batch_id' => $batchId,
                'service' => $logEntry->getService(),
                'level' => $logEntry->getLevel(),
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to dispatch log message', [
                'batch_id' => $batchId,
                'service' => $logEntry->getService(),
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
