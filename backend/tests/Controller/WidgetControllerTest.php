<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class WidgetControllerTest extends WebTestCase
{
    public function testWidgetRatesEndpointReturnsJson(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/widget/rates');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('rates', $data);
        $this->assertArrayHasKey('refresh_interval', $data);
        $this->assertIsArray($data['rates']);
        $this->assertIsInt($data['refresh_interval']);
    }

    public function testCurrenciesEndpointReturnsJson(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/currencies');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');
    }

    public function testSettingsEndpointReturnsJson(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/settings');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');
    }
}
