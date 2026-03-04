<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Service for generating unique batch IDs
 */
class BatchIdGenerator
{
    /**
     * Generate a unique batch ID
     * Format: batch_{uuid_without_hyphens}
     */
    public function generate(): string
    {
        return 'batch_' . str_replace('-', '', uniqid('', true) . bin2hex(random_bytes(8)));
    }
}
