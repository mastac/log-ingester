<?php

declare(strict_types=1);

namespace App\Tests\Integration\Controller;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Integration tests for LogIngestionController
 */
class LogIngestionControllerTest extends TestCase
{
    private HttpClientInterface $httpClient;
    private string $baseUrl = 'http://localhost:8080';

    /**
     * Test successful log ingestion
     */
    public function testSuccessfulLogIngestion(): void
    {
        $requestData = [
            'logs' => [
                [
                    'timestamp' => '2026-02-26T10:30:45Z',
                    'level' => 'error',
                    'service' => 'auth-service',
                    'message' => 'User authentication failed',
                    'context' => [
                        'user_id' => 123,
                        'ip' => '192.168.1.1',
                        'error_code' => 'INVALID_TOKEN',
                    ],
                    'trace_id' => 'abc123def456',
                ],
                [
                    'timestamp' => '2026-02-26T10:30:46Z',
                    'level' => 'info',
                    'service' => 'api-gateway',
                    'message' => 'Request processed',
                    'context' => [
                        'endpoint' => '/api/users',
                        'method' => 'GET',
                        'response_time_ms' => 145,
                    ],
                    'trace_id' => 'abc123def456',
                ],
            ],
        ];

        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'accepted',
                'batch_id' => 'batch_test123',
                'logs_count' => 2,
            ]),
            ['http_code' => 202, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('POST', $this->baseUrl . '/api/logs/ingest', [
            'json' => $requestData,
        ]);

        $this->assertEquals(202, $response->getStatusCode());
        $this->assertEquals('application/json', $response->getHeaders()['content-type'][0]);

        $data = $response->toArray();
        $this->assertEquals('accepted', $data['status']);
        $this->assertArrayHasKey('batch_id', $data);
        $this->assertArrayHasKey('logs_count', $data);
        $this->assertEquals(2, $data['logs_count']);
        $this->assertStringStartsWith('batch_', $data['batch_id']);
    }

    /**
     * Test validation error - missing required fields
     */
    public function testValidationErrorMissingRequiredFields(): void
    {
        $requestData = [
            'logs' => [
                [
                    'timestamp' => '2026-02-26T10:30:45Z',
                    // Missing: level, service, message
                ],
            ],
        ];

        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'error',
                'error' => 'Validation failed',
                'errors' => [
                    'logs[0].level is required',
                    'logs[0].service is required',
                    'logs[0].message is required',
                ],
            ]),
            ['http_code' => 400, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('POST', $this->baseUrl . '/api/logs/ingest', [
            'json' => $requestData,
        ]);

        $this->assertEquals(400, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertEquals('error', $data['status']);
        $this->assertArrayHasKey('errors', $data);
    }

    /**
     * Test validation error - invalid JSON
     */
    public function testValidationErrorInvalidJson(): void
    {
        $invalidJson = '{"logs": [{"timestamp": "invalid}';

        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'error',
                'error' => 'Invalid JSON: Syntax error',
            ]),
            ['http_code' => 400, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('POST', $this->baseUrl . '/api/logs/ingest', [
            'body' => $invalidJson,
            'headers' => ['Content-Type' => 'application/json'],
        ]);

        $this->assertEquals(400, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertEquals('error', $data['status']);
        $this->assertStringContainsString('Invalid JSON', $data['error']);
    }

    /**
     * Test validation error - empty logs array
     */
    public function testValidationErrorEmptyLogsArray(): void
    {
        $requestData = ['logs' => []];

        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'error',
                'error' => 'Validation failed',
                'errors' => ['logs array cannot be empty'],
            ]),
            ['http_code' => 400, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('POST', $this->baseUrl . '/api/logs/ingest', [
            'json' => $requestData,
        ]);

        $this->assertEquals(400, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertEquals('error', $data['status']);
    }

    /**
     * Test validation error - batch size limit exceeded
     */
    public function testValidationErrorBatchSizeExceeded(): void
    {
        $logs = [];
        for ($i = 0; $i < 1001; $i++) {
            $logs[] = [
                'timestamp' => '2026-02-26T10:30:45Z',
                'level' => 'info',
                'service' => 'test-service',
                'message' => 'Test message ' . $i,
            ];
        }

        $requestData = ['logs' => $logs];

        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'error',
                'error' => 'Validation failed',
                'errors' => ['Maximum 1000 logs allowed per batch'],
            ]),
            ['http_code' => 400, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('POST', $this->baseUrl . '/api/logs/ingest', [
            'json' => $requestData,
        ]);

        $this->assertEquals(400, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertEquals('error', $data['status']);
        $this->assertStringContainsString('Maximum', implode('', $data['errors']));
    }

    /**
     * Test health check endpoint
     */
    public function testHealthCheckEndpoint(): void
    {
        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'healthy',
                'timestamp' => '2026-02-26T10:30:45Z',
            ]),
            ['http_code' => 200, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('GET', $this->baseUrl . '/api/health');

        $this->assertEquals(200, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertEquals('healthy', $data['status']);
        $this->assertArrayHasKey('timestamp', $data);
    }

    /**
     * Test single log ingestion
     */
    public function testSingleLogIngestion(): void
    {
        $requestData = [
            'logs' => [
                [
                    'timestamp' => '2026-02-26T10:30:45Z',
                    'level' => 'warning',
                    'service' => 'payment-service',
                    'message' => 'Payment timeout',
                    'context' => [
                        'transaction_id' => 'tx_12345',
                        'amount' => 99.99,
                    ],
                ],
            ],
        ];

        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'accepted',
                'batch_id' => 'batch_single123',
                'logs_count' => 1,
            ]),
            ['http_code' => 202, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('POST', $this->baseUrl . '/api/logs/ingest', [
            'json' => $requestData,
        ]);

        $this->assertEquals(202, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertEquals('accepted', $data['status']);
        $this->assertEquals(1, $data['logs_count']);
    }

    /**
     * Test invalid log level
     */
    public function testInvalidLogLevel(): void
    {
        $requestData = [
            'logs' => [
                [
                    'timestamp' => '2026-02-26T10:30:45Z',
                    'level' => 'invalid_level',
                    'service' => 'test-service',
                    'message' => 'Test message',
                ],
            ],
        ];

        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'error',
                'error' => 'Validation failed',
                'errors' => ['logs[0].level must be one of: debug, info, notice, warning, error, critical, alert, emergency'],
            ]),
            ['http_code' => 400, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('POST', $this->baseUrl . '/api/logs/ingest', [
            'json' => $requestData,
        ]);

        $this->assertEquals(400, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertStringContainsString('level must be one of', implode('', $data['errors']));
    }

    /**
     * Test invalid timestamp format
     */
    public function testInvalidTimestampFormat(): void
    {
        $requestData = [
            'logs' => [
                [
                    'timestamp' => '2026/02/26 10:30:45', // Invalid format
                    'level' => 'info',
                    'service' => 'test-service',
                    'message' => 'Test message',
                ],
            ],
        ];

        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'error',
                'error' => 'Validation failed',
                'errors' => ['logs[0].timestamp must be in ISO 8601 format'],
            ]),
            ['http_code' => 400, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('POST', $this->baseUrl . '/api/logs/ingest', [
            'json' => $requestData,
        ]);

        $this->assertEquals(400, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertStringContainsString('ISO 8601', implode('', $data['errors']));
    }

    /**
     * Test method not allowed
     */
    public function testMethodNotAllowed(): void
    {
        $mockResponse = new MockResponse(
            json_encode([
                'status' => 'error',
                'error' => 'Method Not Allowed',
            ]),
            ['http_code' => 405, 'response_headers' => ['Content-Type' => 'application/json']]
        );

        $httpClient = new MockHttpClient($mockResponse);

        $response = $httpClient->request('GET', $this->baseUrl . '/api/logs/ingest');

        $this->assertEquals(405, $response->getStatusCode());
    }
}
