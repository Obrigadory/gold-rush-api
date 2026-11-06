<?php

namespace Tests\Feature;

use Tests\TestCase;

class OrdersEndpointTest extends TestCase
{
    public function test_orders_endpoint_returns_two_orders(): void
    {
        $response = $this->getJson('/api/v1/orders');

        $response
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.item', 'Keyboard')
            ->assertJsonPath('1.item', 'Mouse');
    }
}
