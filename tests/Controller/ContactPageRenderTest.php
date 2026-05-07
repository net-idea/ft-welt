<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Guard against the contact page rendering an empty content area.
 *
 * Regression: kontakt.html.twig once defined `{% block body %}` while
 * base.html.twig only renders `{% block content %}`. The form silently
 * disappeared into an undefined block, so the page returned 200 with an
 * empty `<div class="container wrapper content">`. These assertions fail
 * if the form ever stops being rendered inside the page's content area.
 */
class ContactPageRenderTest extends WebTestCase
{
    public function testContactPageRendersFormInsideContentWrapper(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');

        self::assertResponseIsSuccessful();

        // The form must actually be on the page — not silently dropped into
        // an unknown block.
        $form = $crawler->filter('form[name="form_contact"]');
        self::assertCount(1, $form, 'Contact form must be rendered exactly once.');

        // And it must live inside the base layout's content wrapper, not
        // floating at top-level (which would mean the block name is wrong).
        $formInsideContentWrapper = $crawler->filter('div.container.wrapper.content form[name="form_contact"]');
        self::assertCount(
            1,
            $formInsideContentWrapper,
            'Contact form must be rendered inside the base layout\'s "container wrapper content" block.',
        );

        // All user-facing fields must be present so a future refactor can't
        // ship a half-rendered form.
        foreach (['name', 'email', 'phone', 'message', 'consent'] as $field) {
            self::assertCount(
                1,
                $crawler->filter(sprintf('form[name="form_contact"] [name="form_contact[%s]"]', $field)),
                sprintf('Field "%s" is missing from the rendered contact form.', $field),
            );
        }

        // CSRF token must be rendered (otherwise the AJAX submit would never validate).
        self::assertCount(
            1,
            $crawler->filter('form[name="form_contact"] input[name="form_contact[_token]"]'),
            'CSRF token field is missing from the contact form.',
        );

        // The form must POST to the AJAX endpoint, not the GET-only page route.
        $action = $form->attr('action');
        self::assertNotNull($action, 'Contact form is missing an "action" attribute.');
        self::assertStringEndsWith('/api/contact', $action, 'Contact form must submit to /api/contact.');
    }

    public function testContactPageContentWrapperIsNotEmpty(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');

        self::assertResponseIsSuccessful();

        $contentWrapperHtml = trim($crawler->filter('div.container.wrapper.content')->html());

        self::assertNotSame(
            '',
            $contentWrapperHtml,
            'The "container wrapper content" area is empty — the page template is likely '
            . 'using a block name that does not exist in base.html.twig.',
        );
    }
}
