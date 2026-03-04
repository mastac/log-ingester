<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\LogIngestResponse;
use App\DTO\ValidationErrorResponse;
use App\Service\BatchIdGenerator;
use App\Service\LogProducer;
use App\Service\LogValidator;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for log ingestion API
 */
class LogIngestionController extends AbstractController
{
    private LogValidator $validator;
    private LogProducer $producer;
    private BatchIdGenerator $batchIdGenerator;
    private LoggerInterface $logger;

    public function __construct(
        LogValidator $validator,
        LogProducer $producer,
        BatchIdGenerator $batchIdGenerator,
        LoggerInterface $logger
    ) {
        $this->validator = $validator;
        $this->producer = $producer;
        $this->batchIdGenerator = $batchIdGenerator;
        $this->logger = $logger;
    }

    /**
     * Handle log ingestion request
     *
     * POST /api/logs/ingest
     */
    #[Route('/api/logs/ingest', name: 'api_logs_ingest', methods: ['POST'])]
    public function ingest(Request $request): JsonResponse
    {
        try {
            // Parse JSON request body
            $content = $request->getContent();
            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->logger->warning('Invalid JSON received', [
                    'error' => json_last_error_msg(),
                ]);

                return new JsonResponse(
                    new ValidationErrorResponse('Invalid JSON: ' . json_last_error_msg()),
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Validate the request
            $validationResult = $this->validator->validateRequest($data);

            if (!$validationResult['valid']) {
                $this->logger->warning('Validation failed', [
                    'errors' => $validationResult['errors'],
                ]);

                return new JsonResponse(
                    $this->validator->createErrorResponse($validationResult['errors']),
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Generate batch ID
            $batchId = $this->batchIdGenerator->generate();

            // Publish logs to RabbitMQ
            $logRequest = $validationResult['request'];
            $logsCount = count($logRequest->getLogs());

            $publishedCount = $this->producer->publishBatch(
                $logRequest->getLogs(),
                $batchId
            );

            $this->logger->info('Logs ingested successfully', [
                'batch_id' => $batchId,
                'logs_count' => $logsCount,
                'published_count' => $publishedCount,
            ]);

            // Return success response
            $response = new LogIngestResponse($batchId, $logsCount);

            return new JsonResponse(
                $response->toArray(),
                Response::HTTP_ACCEPTED
            );
        } catch (\Exception $e) {
            $this->logger->error('Unexpected error during log ingestion', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return new JsonResponse(
                new ValidationErrorResponse('Internal server error'),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Health check endpoint
     */
    #[Route('/api/health', name: 'api_health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return new JsonResponse([
            'status' => 'healthy',
            'timestamp' => date('Y-m-d\TH:i:s\Z'),
        ]);
    }
}
