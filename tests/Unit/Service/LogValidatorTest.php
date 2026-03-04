<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\LogValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Unit tests for LogValidator service
 */
class LogValidatorTest extends TestCase
{
    private LogValidator $validator;
    private ValidatorInterface $symfonyValidator;

    protected function setUp(): void
    {
        $this->symfonyValidator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();

        $this->validator = new LogValidator($this->symfonyValidator, 1000);
    }

    /**
     * Test valid log entry validation
     */
    public function testValidateValidLogEntry(): void
    {
        $data = [
            'timestamp' => '2026-02-26T10:30:45Z',
            'level' => 'error',
            'service' => 'auth-service',
            'message' => 'User authentication failed',
            'context' => [
                'user_id' => 123,
                'ip' => '192.168.1.1',
            ],
            'trace_id' => 'abc123def456',
        ];

        $result = $this->validator->validateLogEntry($data);

        $this->assertEmpty($result['errors']);
        $this->assertNotNull($result['entry']);
        $this->assertEquals('2026-02-26T10:30:45Z', $result['entry']->getTimestamp());
        $this->assertEquals('error', $result['entry']->getLevel());
        $this->assertEquals('auth-service', $result['entry']->getService());
        $this->assertEquals('User authentication failed', $result['entry']->getMessage());
    }

    /**
     * Test missing required fields
     */
    public function testValidateMissingRequiredFields(): void
    {
        $data = [
            'timestamp' => '2026-02-26T10:30:45Z',
            // Missing: level, service, message
        ];

        $result = $this->validator->validateLogEntry($data);

        $this->assertNotEmpty($result['errors']);
        $this->assertNull($result['entry']);
        $this->assertStringContainsString('level is required', implode('', $result['errors']));
        $this->assertStringContainsString('service is required', implode('', $result['errors']));
        $this->assertStringContainsString('message is required', implode('', $result['errors']));
    }

    /**
     * Test invalid timestamp format
     */
    public function testValidateInvalidTimestampFormat(): void
    {
        $data = [
            'timestamp' => '2026/02/26 10:30:45', // Wrong format
            'level' => 'info',
            'service' => 'test-service',
            'message' => 'Test message',
        ];

        $result = $this->validator->validateLogEntry($data);

        $this->assertNotEmpty($result['errors']);
        $this->assertStringContainsString('ISO 8601 format', implode('', $result['errors']));
    }

    /**
     * Test invalid log level
     */
    public function testValidateInvalidLogLevel(): void
    {
        $data = [
            'timestamp' => '2026-02-26T10:30:45Z',
            'level' => 'invalid_level',
            'service' => 'test-service',
            'message' => 'Test message',
        ];

        $result = $this->validator->validateLogEntry($data);

        $this->assertNotEmpty($result['errors']);
        $this->assertStringContainsString('level must be one of', implode('', $result['errors']));
    }

    /**
     * Test valid log levels
     */
    public function testValidateValidLogLevels(): void
    {
        $validLevels = ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'];

        foreach ($validLevels as $level) {
            $data = [
                'timestamp' => '2026-02-26T10:30:45Z',
                'level' => $level,
                'service' => 'test-service',
                'message' => 'Test message',
            ];

            $result = $this->validator->validateLogEntry($data);
            $this->assertEmpty($result['errors'], "Level '$level' should be valid");
            $this->assertEquals($level, $result['entry']->getLevel());
        }
    }

    /**
     * Test log level case insensitivity
     */
    public function testValidateLogLevelCaseInsensitivity(): void
    {
        $data = [
            'timestamp' => '2026-02-26T10:30:45Z',
            'level' => 'ERROR', // Uppercase
            'service' => 'test-service',
            'message' => 'Test message',
        ];

        $result = $this->validator->validateLogEntry($data);

        $this->assertEmpty($result['errors']);
        $this->assertEquals('error', $result['entry']->getLevel()); // Should be lowercase
    }

    /**
     * Test invalid trace_id format
     */
    public function testValidateInvalidTraceIdFormat(): void
    {
        $data = [
            'timestamp' => '2026-02-26T10:30:45Z',
            'level' => 'info',
            'service' => 'test-service',
            'message' => 'Test message',
            'trace_id' => 'invalid trace!@#', // Contains invalid characters
        ];

        $result = $this->validator->validateLogEntry($data);

        $this->assertNotEmpty($result['errors']);
        $this->assertStringContainsString('trace_id', implode('', $result['errors']));
    }

    /**
     * Test valid trace_id formats
     */
    public function testValidateValidTraceIdFormats(): void
    {
        $validTraceIds = ['abc123', 'trace-id-123', 'trace_id_456', 'ABC-123_xyz'];

        foreach ($validTraceIds as $traceId) {
            $data = [
                'timestamp' => '2026-02-26T10:30:45Z',
                'level' => 'info',
                'service' => 'test-service',
                'message' => 'Test message',
                'trace_id' => $traceId,
            ];

            $result = $this->validator->validateLogEntry($data);
            $this->assertEmpty($result['errors'], "Trace ID '$traceId' should be valid");
        }
    }

    /**
     * Test valid request with multiple logs
     */
    public function testValidateValidRequest(): void
    {
        $data = [
            'logs' => [
                [
                    'timestamp' => '2026-02-26T10:30:45Z',
                    'level' => 'error',
                    'service' => 'auth-service',
                    'message' => 'User authentication failed',
                ],
                [
                    'timestamp' => '2026-02-26T10:30:46Z',
                    'level' => 'info',
                    'service' => 'api-gateway',
                    'message' => 'Request processed',
                ],
            ],
        ];

        $result = $this->validator->validateRequest($data);

        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
        $this->assertNotNull($result['request']);
        $this->assertCount(2, $result['request']->getLogs());
    }

    /**
     * Test missing logs field
     */
    public function testValidateMissingLogsField(): void
    {
        $data = [];

        $result = $this->validator->validateRequest($data);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('logs', implode('', $result['errors']));
    }

    /**
     * Test empty logs array
     */
    public function testValidateEmptyLogsArray(): void
    {
        $data = ['logs' => []];

        $result = $this->validator->validateRequest($data);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('empty', implode('', $result['errors']));
    }

    /**
     * Test batch size limit
     */
    public function testValidateBatchSizeLimit(): void
    {
        $validator = new LogValidator($this->symfonyValidator, 3); // Max 3 logs

        $data = [
            'logs' => [
                ['timestamp' => '2026-02-26T10:30:45Z', 'level' => 'info', 'service' => 's1', 'message' => 'm1'],
                ['timestamp' => '2026-02-26T10:30:46Z', 'level' => 'info', 'service' => 's2', 'message' => 'm2'],
                ['timestamp' => '2026-02-26T10:30:47Z', 'level' => 'info', 'service' => 's3', 'message' => 'm3'],
                ['timestamp' => '2026-02-26T10:30:48Z', 'level' => 'info', 'service' => 's4', 'message' => 'm4'], // 4th log exceeds limit
            ],
        ];

        $result = $validator->validateRequest($data);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Maximum', implode('', $result['errors']));
    }

    /**
     * Test logs not an array
     */
    public function testValidateLogsNotAnArray(): void
    {
        $data = ['logs' => 'not an array'];

        $result = $this->validator->validateRequest($data);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('must be an array', implode('', $result['errors']));
    }

    /**
     * Test multiple validation errors
     */
    public function testValidateMultipleErrorsInBatch(): void
    {
        $data = [
            'logs' => [
                [
                    'timestamp' => 'invalid',
                    'level' => 'invalid',
                    'service' => 'test-service',
                    'message' => 'Test message',
                ],
                [
                    // Missing all required fields
                ],
            ],
        ];

        $result = $this->validator->validateRequest($data);

        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
    }

    /**
     * Test optional context field
     */
    public function testValidateOptionalContext(): void
    {
        $dataWithValidContext = [
            'timestamp' => '2026-02-26T10:30:45Z',
            'level' => 'info',
            'service' => 'test-service',
            'message' => 'Test message',
            'context' => ['key' => 'value', 'nested' => ['data' => 123]],
        ];

        $result = $this->validator->validateLogEntry($dataWithValidContext);
        $this->assertEmpty($result['errors']);
        $this->assertEquals(['key' => 'value', 'nested' => ['data' => 123]], $result['entry']->getContext());

        // Test without context
        $dataWithoutContext = [
            'timestamp' => '2026-02-26T10:30:45Z',
            'level' => 'info',
            'service' => 'test-service',
            'message' => 'Test message',
        ];

        $result = $this->validator->validateLogEntry($dataWithoutContext);
        $this->assertEmpty($result['errors']);
        $this->assertNull($result['entry']->getContext());
    }

    /**
     * Test context must be array
     */
    public function testValidateContextMustBeArray(): void
    {
        $data = [
            'timestamp' => '2026-02-26T10:30:45Z',
            'level' => 'info',
            'service' => 'test-service',
            'message' => 'Test message',
            'context' => 'not an array',
        ];

        $result = $this->validator->validateLogEntry($data);
        $this->assertNotEmpty($result['errors']);
        $this->assertStringContainsString('context must be an array', implode('', $result['errors']));
    }

    /**
     * Test various valid timestamp formats
     */
    public function testValidateVariousValidTimestampFormats(): void
    {
        $validTimestamps = [
            '2026-02-26T10:30:45Z',
            '2026-02-26T10:30:45+00:00',
            '2026-02-26T10:30:45.123Z',
            '2026-02-26T10:30:45.123456+02:00',
        ];

        foreach ($validTimestamps as $timestamp) {
            $data = [
                'timestamp' => $timestamp,
                'level' => 'info',
                'service' => 'test-service',
                'message' => 'Test message',
            ];

            $result = $this->validator->validateLogEntry($data);
            $this->assertEmpty($result['errors'], "Timestamp '$timestamp' should be valid");
        }
    }
}
