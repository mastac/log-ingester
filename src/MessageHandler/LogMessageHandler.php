<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\LogMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Handler for processing log messages from RabbitMQ
 */
#[AsMessageHandler]
class LogMessageHandler
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Process the log message
     * This handler can be extended to index logs in Elasticsearch or other storage
     */
    public function __invoke(LogMessage $message): void
    {
        // Log the processing for demonstration
        $this->logger->info('Processing log message', [
            'batch_id' => $message->getBatchId(),
            'level' => $message->getLevel(),
            'service' => $message->getService(),
            'trace_id' => $message->getTraceId(),
        ]);

        // Here you would typically:
        // 1. Index the log in Elasticsearch
        // 2. Store in database
        // 3. Trigger alerts based on log level
        // 4. Update metrics

        // Example: Index to Elasticsearch (to be implemented)
        // $this->elasticsearchService->index($message->toArray());
    }
}
