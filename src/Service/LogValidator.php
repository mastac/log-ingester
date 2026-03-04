<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\LogEntry;
use App\DTO\LogIngestRequest;
use App\DTO\ValidationErrorResponse;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Service for validating log entries
 */
class LogValidator
{
    private ValidatorInterface $validator;
    private int $maxLogsPerBatch;

    public function __construct(ValidatorInterface $validator, int $maxLogsPerBatch = 1000)
    {
        $this->validator = $validator;
        $this->maxLogsPerBatch = $maxLogsPerBatch;
    }

    /**
     * Validate the log ingestion request
     *
     * @param array $data Raw request data
     * @return array{valid: bool, errors: array<string>, request: LogIngestRequest|null}
     */
    public function validateRequest(array $data): array
    {
        $errors = [];

        // Check if logs key exists and is an array
        if (!isset($data['logs'])) {
            return [
                'valid' => false,
                'errors' => ['Missing required field: logs'],
                'request' => null,
            ];
        }

        if (!is_array($data['logs'])) {
            return [
                'valid' => false,
                'errors' => ['Field "logs" must be an array'],
                'request' => null,
            ];
        }

        // Check batch size limit
        if (count($data['logs']) > $this->maxLogsPerBatch) {
            return [
                'valid' => false,
                'errors' => [sprintf('Maximum %d logs allowed per batch, got %d', $this->maxLogsPerBatch, count($data['logs']))],
                'request' => null,
            ];
        }

        // Check for empty batch
        if (empty($data['logs'])) {
            return [
                'valid' => false,
                'errors' => ['logs array cannot be empty'],
                'request' => null,
            ];
        }

        // Validate each log entry
        $logEntries = [];
        foreach ($data['logs'] as $index => $logData) {
            $validationResult = $this->validateLogEntry($logData, $index);
            if (!empty($validationResult['errors'])) {
                $errors = array_merge($errors, $validationResult['errors']);
            } else {
                $logEntries[] = $validationResult['entry'];
            }
        }

        if (!empty($errors)) {
            return [
                'valid' => false,
                'errors' => $errors,
                'request' => null,
            ];
        }

        $request = new LogIngestRequest();
        $request->setLogs($logEntries);

        return [
            'valid' => true,
            'errors' => [],
            'request' => $request,
        ];
    }

    /**
     * Validate a single log entry
     *
     * @param array $data Log entry data
     * @param int $index Index in the batch for error reporting
     * @return array{errors: array<string>, entry: LogEntry|null}
     */
    public function validateLogEntry(array $data, int $index = 0): array
    {
        $errors = [];
        $prefix = sprintf('logs[%d]', $index);

        // Validate required fields
        $requiredFields = ['timestamp', 'level', 'service', 'message'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
                $errors[] = sprintf('%s.%s is required', $prefix, $field);
            }
        }

        // If required fields are missing, return early
        if (!empty($errors)) {
            return ['errors' => $errors, 'entry' => null];
        }

        // Validate timestamp format (ISO 8601)
        if (!$this->isValidTimestamp($data['timestamp'])) {
            $errors[] = sprintf('%s.timestamp must be in ISO 8601 format', $prefix);
        }

        // Validate log level
        $validLevels = ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'];
        if (!in_array(strtolower($data['level']), $validLevels, true)) {
            $errors[] = sprintf('%s.level must be one of: %s', $prefix, implode(', ', $validLevels));
        }

        // Validate service name length
        if (isset($data['service']) && strlen($data['service']) > 255) {
            $errors[] = sprintf('%s.service cannot exceed 255 characters', $prefix);
        }

        // Validate message length
        if (isset($data['message']) && strlen($data['message']) > 10000) {
            $errors[] = sprintf('%s.message cannot exceed 10000 characters', $prefix);
        }

        // Validate context is an array if provided
        if (isset($data['context']) && !is_array($data['context'])) {
            $errors[] = sprintf('%s.context must be an array', $prefix);
        }

        // Validate trace_id format if provided
        if (isset($data['trace_id']) && !preg_match('/^[a-zA-Z0-9\-_]+$/', $data['trace_id'])) {
            $errors[] = sprintf('%s.trace_id can only contain alphanumeric characters, hyphens and underscores', $prefix);
        }

        if (!empty($errors)) {
            return ['errors' => $errors, 'entry' => null];
        }

        // Create validated LogEntry
        $entry = new LogEntry();
        $entry->setTimestamp($data['timestamp']);
        $entry->setLevel(strtolower($data['level']));
        $entry->setService($data['service']);
        $entry->setMessage($data['message']);
        $entry->setContext($data['context'] ?? null);
        $entry->setTraceId($data['trace_id'] ?? null);

        return ['errors' => [], 'entry' => $entry];
    }

    /**
     * Validate ISO 8601 timestamp format
     */
    private function isValidTimestamp(string $timestamp): bool
    {
        // ISO 8601 format: YYYY-MM-DDTHH:MM:SS[Z|[+-]HH:MM]
        $pattern = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/';
        if (!preg_match($pattern, $timestamp)) {
            return false;
        }

        // Additional validation: try to parse the date
        try {
            $date = new \DateTime($timestamp);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Create a validation error response
     */
    public function createErrorResponse(array $errors): ValidationErrorResponse
    {
        return new ValidationErrorResponse('Validation failed', $errors);
    }
}
