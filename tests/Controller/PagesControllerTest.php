<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PagesControllerTest extends WebTestCase
{
    public function testHomepageIsSuccessful(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        //$this->assertSelectorTextContains('h1', 'Willkommen bei FT-Welt');
    }

    public function testFensterPageIsSuccessful(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/fenster');

        $this->assertResponseIsSuccessful();
    }

    public function testTuerenPageIsSuccessful(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/tueren');

        $this->assertResponseIsSuccessful();
    }

    public function testPlanungMontagePageIsSuccessful(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/planung-montage');

        $this->assertResponseIsSuccessful();
    }

    public function testImpressumPageIsSuccessful(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/impressum');

        $this->assertResponseIsSuccessful();
        self::assertStringContainsString('Droysenstr. 5', $client->getResponse()->getContent());
        self::assertStringContainsString('10629 Berlin', $client->getResponse()->getContent());
    }

    public function testDatenschutzPageIsSuccessful(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/datenschutz');

        $this->assertResponseIsSuccessful();
    }
}
