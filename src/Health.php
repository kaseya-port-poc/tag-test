<?php

declare(strict_types=1);

final class Health
{
    public function status(): string
    {
        return 'healthy';
    }

    public function info(): array
    {
        return [
            'service'       => getenv('SERVICE_NAME')    ?: 'php-pipeline-service',
            'status'        => $this->status(),
            'pipeline_type' => getenv('PIPELINE_TYPE')   ?: 'batch',
            'version'       => getenv('SERVICE_VERSION') ?: '1.0.0',
            'timestamp'     => gmdate('c'),
        ];
    }
}
