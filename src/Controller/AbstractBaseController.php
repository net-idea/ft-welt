<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

abstract class AbstractBaseController extends AbstractController
{
    /**
     * @return array<string, mixed>
     */
    public function loadPageMetadata(string $slug): array
    {
        /** @var string $projectDir */
        $projectDir = $this->getParameter('kernel.project_dir');

        // Load page metadata from content/_pages.php
        $pagesFile = $projectDir . '/content/_pages.php';
        $pages = is_file($pagesFile) ? require $pagesFile : [];
        $metaSlug = '' === $slug || 'main' === $slug ? 'start' : $slug;

        /** @var array<string,mixed> $pageMeta */
        $pageMeta = $pages[$metaSlug] ?? [
            'title'       => ucfirst($metaSlug),
            'description' => 'Fenster und Türen Welt',
            'destination' => 'FT-Welt',
            'canonical'   => '/' . ('start' === $metaSlug ? '' : $metaSlug),
            'robots'      => 'index,follow',
            'og_image'    => '/assets/og/start.jpg',
        ];

        return $pageMeta;
    }
}
