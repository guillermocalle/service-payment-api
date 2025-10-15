<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function assertStatusWithValidationErrors($response, $expectedStatus = 200)
    {
        if ($response->status() !== $expectedStatus) {
            $this->fail(
                "Expected status {$expectedStatus} but got {$response->status()}. Validation errors: " .
                json_encode($response->json('errors') ?? $response->json(), JSON_PRETTY_PRINT)
            );
        }
    }

}
