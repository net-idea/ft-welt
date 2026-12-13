<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bridge\Twig\AppVariable;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

final class PrivacyTest extends WebTestCase
{
    /** @return iterable<string, array{string}> */
    public static function pages(): iterable
    {
        foreach (['/', '/fenster', '/tueren', '/planung-montage', '/kontakt', '/impressum', '/datenschutz', '/agb'] as $path) {
            yield $path => [$path];
        }
    }

    #[DataProvider('pages')]
    public function testPublicPagesKeepLegalLinksAndLoadOnlyLocalAssets(string $path): void
    {
        $client = self::createClient();
        // Exercise production-only template branches too: the removed GA block was hidden in tests.
        $app = self::getContainer()->get('twig')->getGlobals()['app'];
        self::assertInstanceOf(AppVariable::class, $app);
        $app->setEnvironment('prod');

        $crawler = $client->request('GET', $path);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('meta[name="google-site-verification"]');
        self::assertSelectorExists('footer nav a[href="/impressum"]');
        self::assertSelectorExists('footer nav a[href="/datenschutz"]');
        self::assertSelectorExists('footer nav a[href="/datenschutz#cookies-speicher"]');
        self::assertSelectorNotExists('script:not([src]), iframe, embed, object');
        self::assertSelectorNotExists('link[rel="preconnect"], link[rel="dns-prefetch"]');

        $resources = $crawler->filter('script[src], link[rel="stylesheet"][href], link[rel="preload"][href], link[rel="modulepreload"][href], img[src], source[src], video[src], video[poster], audio[src]');
        self::assertGreaterThan(0, $resources->count());

        foreach ($resources as $resource) {
            foreach (['src', 'href', 'poster'] as $attribute) {
                if ($resource->hasAttribute($attribute)) {
                    self::assertMatchesRegularExpression(
                        '~^(?:/(?!/)|data:image/)~',
                        $resource->getAttribute($attribute),
                        sprintf('%s: external %s resource found.', $path, $attribute),
                    );
                }
            }
        }

        if ('/kontakt' !== $path) {
            self::assertSame([], $client->getResponse()->headers->getCookies(), 'Ordinary page views must not start a session.');
        }
    }

    public function testContactSessionCookieHasNecessarySecurityAndLifetime(): void
    {
        $client = self::createClient();
        $client->request('GET', '/kontakt', server: ['HTTPS' => 'on']);

        self::assertResponseIsSuccessful();
        $cookies = $client->getResponse()->headers->getCookies();
        self::assertCount(1, $cookies);
        $cookie = $cookies[0];
        // The test environment uses Symfony's mock session storage instead of native PHP sessions.
        self::assertSame('MOCKSESSID', $cookie->getName());
        self::assertSame('PHPSESSID', self::getContainer()->getParameter('session.storage.options')['name']);
        self::assertSame(0, $cookie->getExpiresTime());
        self::assertTrue($cookie->isHttpOnly());
        // Secure=auto is resolved by native storage; the test's mock storage does not apply it.
        self::assertSame('auto', self::getContainer()->getParameter('session.storage.options')['cookie_secure']);
        self::assertSame('lax', $cookie->getSameSite());
        self::assertSelectorNotExists('input[name="form_contact[consent]"]');
        self::assertSelectorExists('a[href="/datenschutz#kontakt"]');
        self::assertSelectorTextContains('.card-text', 'Art. 6 Abs. 1 lit. b DSGVO');
        self::assertSelectorTextContains('.card-text', 'Art. 6 Abs. 1 lit. f DSGVO');
    }

    public function testPrivacyInformationIsNavigableWithoutJavaScript(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/datenschutz');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#cookies-speicher + p', 'keine Speicherung in LocalStorage oder SessionStorage');
        self::assertSelectorTextContains('table', 'PHPSESSID');
        $crawler->filter('nav[aria-label="Inhalt der Datenschutzerklärung"] a')->each(
            static function (Crawler $link) use ($crawler): void {
                self::assertCount(1, $crawler->filter((string) $link->attr('href')));
            },
        );
        self::assertSelectorExists('.content .contact-email');
    }

    public function testLegalPagesAndFooterKeepContactPlaceholdersWithoutExposingValues(): void
    {
        $client = self::createClient();

        foreach (['/impressum', '/datenschutz'] as $path) {
            $crawler = $client->request('GET', $path);
            self::assertResponseIsSuccessful();

            $content = $crawler->filter('.content')->text();
            self::assertStringContainsString('Vertreten durch den Geschäftsführer: Bartlomiej Calka', $content);
            self::assertDoesNotMatchRegularExpression('~\[(?:Inhaber:|BITTE PRÜFEN|VOR- UND NACHNAME|ZU ERGÄNZEN|VOR VERÖFFENTLICHUNG)~u', $content);
            self::assertStringNotContainsString('Inhaber / Vertretungsberechtigter:', $content);
            self::assertStringNotContainsString('Datenschutzbeauftragter', $content);

            if ('/impressum' === $path) {
                $editorialContact = $crawler->filterXPath('//h3[contains(., "§ 18 Abs. 2 MStV")]/following-sibling::p[1]');
                self::assertStringContainsString('Bartlomiej Calka', $editorialContact->text());
                self::assertStringContainsString('Droysenstr. 5', $editorialContact->text());
            }

            foreach (['.content', 'footer'] as $selector) {
                $block = $crawler->filter($selector);

                foreach (['FT-Welt UG (haftungsbeschränkt)', 'Fenster & Türen-Welt (FT-Welt)', 'Droysenstr. 5', '10629 Berlin', 'Deutschland'] as $text) {
                    self::assertStringContainsString($text, $block->text());
                }

                $websiteLink = $block->filter('a[href="https://ft-welt.de/"]')->first();
                self::assertCount(1, $websiteLink);
                self::assertSame('https://ft-welt.de/', $websiteLink->text());

                foreach (['.contact-email', '.contact-phone', '.contact-whatsapp'] as $placeholder) {
                    self::assertGreaterThan(0, $block->filter($placeholder)->count());
                }

                foreach (['post@ft-welt.de', '4915755423430', '491728268640', '+49 1575 / 5423430', '+49 1728 / 268640'] as $value) {
                    self::assertStringNotContainsString($value, $block->html(), 'Contact values must only be decoded by JavaScript.');
                }
            }
        }
    }

    public function testImpressumContainsFinalRegistrationDisputeAndAgencyDetails(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/impressum');
        self::assertResponseIsSuccessful();

        self::assertSelectorTextContains('#register + p', 'Amtsgericht Charlottenburg');
        self::assertSelectorTextContains('#register + p', 'HRB 164032 B');
        self::assertSelectorTextContains('#umsatzsteuer + p', 'DE298999285');
        self::assertSelectorTextContains('#verbraucherstreitbeilegung + p', 'Wir sind weder verpflichtet noch bereit, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen.');
        self::assertSelectorTextContains('#agentur + p', 'net-idea');
        self::assertSelectorTextContains('#agentur + p', 'Meßweg 7');
        self::assertSelectorTextContains('#agentur + p', '41542 Dormagen');

        foreach (['.agency-phone', '.agency-email', '.agency-website'] as $selector) {
            self::assertSelectorExists('#agentur + p ' . $selector);
        }

        foreach (['mail@net-i.de', '+4921332255868', '+49 (0)2133 / 22 55 868', 'net-i.de/impressum'] as $value) {
            self::assertStringNotContainsString($value, $crawler->filter('.content')->html(), 'Agency contact details must be decoded by JavaScript too.');
        }
    }

    public function testPrivacyNamesHostEuropeAndExplainsInquiryProcessingWithoutConsent(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/datenschutz');
        self::assertResponseIsSuccessful();

        $content = $crawler->filter('.content')->text();
        self::assertStringContainsString('Host Europe GmbH, Hansestraße 111, 51149 Köln, Deutschland', $content);
        self::assertStringContainsString('Art. 28 DSGVO', $content);
        self::assertStringContainsString('spätestens nach 14 Tagen', $content);
        self::assertStringContainsString('keine gesonderte Einwilligung erforderlich', $content);
        self::assertStringContainsString('EU-US Data Privacy Framework', $content);
        self::assertStringContainsString('Standardvertragsklauseln', $content);
        self::assertStringContainsString('Berliner Beauftragte für Datenschutz und Informationsfreiheit', $content);
        self::assertSame('2026-12-13', $crawler->filter('time')->attr('datetime'));
    }
}
