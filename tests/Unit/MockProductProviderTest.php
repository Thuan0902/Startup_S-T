<?php

namespace Tests\Unit;

use App\Providers\MockProductProvider;
use RuntimeException;
use Tests\TestCase;

class MockProductProviderTest extends TestCase
{
    public function test_it_returns_normalized_mock_price(): void
    {
        config([
            'price_sync.mock.mode' => 'deterministic',
        ]);

        $provider = new MockProductProvider();
        $result = $provider->getNormalizedPrice([
            'external_product_id' => 'MOCK-001',
            'current_price' => 100000,
        ]);

        $this->assertSame('MOCK-001', $result['external_product_id']);
        $this->assertGreaterThan(0, $result['current_price']);
        $this->assertSame('VND', $result['currency']);
        $this->assertTrue($result['sample_data']);
    }

    public function test_it_rejects_invalid_mock_price_mode(): void
    {
        config([
            'price_sync.mock.mode' => 'invalid',
        ]);

        $provider = new MockProductProvider();
        $this->expectException(RuntimeException::class);
        $provider->getNormalizedPrice([
            'external_product_id' => 'MOCK-001',
            'current_price' => 100000,
        ]);
    }
}
