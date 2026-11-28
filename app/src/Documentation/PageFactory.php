<?php

/*
 * UserFrosting Learn (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/Learn
 * @copyright Copyright (c) 2025 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/Learn/blob/main/LICENSE.md (MIT License)
 */

namespace UserFrosting\Learn\Documentation;

use League\CommonMark\ConverterInterface;
use League\CommonMark\Extension\FrontMatter\FrontMatterParserInterface;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Util\MarkdownFile;
use UserFrosting\Sprinkle\Core\Util\RouteParserInterface;
use UserFrosting\Support\Exception\FileNotFoundException;
use UserFrosting\UniformResourceLocator\ResourceInterface;

/**
 * Factory service for creating PageResource objects.
 *
 * This service handles the creation of PageResource objects and manages
 * the dependencies (Router & Markdown converter) so that PageResource
 * objects can focus on being data containers.
 */
class PageFactory
{
    public function __construct(
        protected ConverterInterface $markdown,
        protected FrontMatterParserInterface $frontMatterParser,
        protected RouteParserInterface $router,
        protected Config $config,
    ) {
    }

    /**
     * Create a PageResource from a ResourceInterface.
     *
     * @param Version           $version  The version of the documentation page.
     * @param ResourceInterface $resource The resource representing the documentation page.
     *
     * @return PageResource The created page resource.
     */
    public function createFromResource(Version $version, ResourceInterface $resource): PageResource
    {
        return $this->createFromData($version, $resource, $this->convertResource($resource));
    }

    /**
     * Read and convert Markdown into a cache-safe payload.
     *
     * @param ResourceInterface $resource The resource representing the Markdown file.
     *
     * @return array{content: string, frontMatter: array<string, mixed>} The converted Markdown content and front matter.
     */
    public function convertResource(ResourceInterface $resource): array
    {
        $path = $resource->getAbsolutePath();
        if (($content = @file_get_contents($path)) === false) {
            throw new FileNotFoundException("The file '$path' could not be read.");
        }

        $result = $this->markdown->convert($content);
        $frontMatter = method_exists($result, 'getFrontMatter') ? $result->getFrontMatter() : [];

        return [
            'content'     => (string) $result,
            'frontMatter' => is_array($frontMatter) ? $frontMatter : [],
        ];
    }

    /**
     * Create a full page from converted, serializable Markdown data.
     *
     * @param Version                                                   $version  The version of the documentation page.
     * @param ResourceInterface                                         $resource The resource representing the documentation page.
     * @param array{content: string, frontMatter: array<string, mixed>} $data     The converted Markdown content and front matter.
     *
     * @return PageResource The created page resource.
     */
    public function createFromData(Version $version, ResourceInterface $resource, array $data): PageResource
    {
        $page = new PageResource(
            $version,
            $resource->getStream(),
            $resource->getLocation(),
            $resource->getPath(),
            $resource->getLocatorBasePath(),
            new MarkdownFile($data['content'], $data['frontMatter']),
        );

        // Generate the route based on version and slug
        if ($version->latest) {
            $route = $this->router->urlFor('documentation', ['path' => $page->getSlug()]);
        } else {
            $route = $this->router->urlFor('documentation.versioned', [
                'version' => $version->id,
                'path'    => $page->getSlug(),
            ]);
        }
        $page->setRoute($route);

        // Generate the GitHub URL
        $githubBaseUrl = rtrim($this->config->get('learn.github.url'), '/');
        $githubPath = ltrim($this->config->get('learn.github.path'), '/');
        $githubBranch = $this->config->get('learn.github.branch', 'main');
        $githubUrl = sprintf('%s/blob/%s/%s/%s', $githubBaseUrl, $githubBranch, $githubPath, ltrim($resource->getPath(), '/'));
        $page->setGithub($githubUrl);

        return $page;
    }

    /**
     * Create lightweight navigation metadata without converting Markdown.
     *
     * @param Version           $version  The version of the documentation page.
     * @param ResourceInterface $resource The resource representing the documentation page.
     *
     *
     * @throws FileNotFoundException
     * @return PageMetadata          The metadata for the documentation page.
     */
    public function createMetadataFromResource(Version $version, ResourceInterface $resource): PageMetadata
    {
        $frontMatter = $this->readFrontMatter($resource);
        $basePath = $resource->getBasePath();
        $versionPrefix = $version->id . '/';
        $pathWithoutVersion = str_starts_with($basePath, $versionPrefix)
            ? substr($basePath, strlen($versionPrefix))
            : $basePath;
        $directory = pathinfo($pathWithoutVersion, PATHINFO_DIRNAME);
        $fragments = explode('/', $directory);
        foreach ($fragments as &$fragment) {
            $parts = explode('.', $fragment);
            $fragment = $parts[array_key_last($parts)];
        }
        unset($fragment);

        $slug = implode('/', $fragments);
        $slugParts = explode('/', $slug);
        array_pop($slugParts);
        $parentSlug = implode('/', $slugParts);

        return new PageMetadata(
            version: $version,
            slug: $slug,
            parentSlug: $parentSlug,
            title: (string) ($frontMatter['title'] ?? $slug),
            route: $this->createRoute($version, $slug),
            resourceUri: $resource->getUri(),
            basePath: $basePath,
        );
    }

    /**
     * Read only the front-matter block before parsing it with CommonMark.
     *
     * @param ResourceInterface $resource The resource representing the Markdown file.
     *
     * @return array<string, mixed> The front matter extracted from the Markdown file.
     */
    protected function readFrontMatter(ResourceInterface $resource): array
    {
        $path = $resource->getAbsolutePath();
        $stream = @fopen($path, 'rb');
        if ($stream === false) {
            throw new FileNotFoundException("The file '$path' could not be read.");
        }

        $content = '';
        try {
            $line = fgets($stream);
            if ($line !== false) {
                $content = $line;
                if (rtrim($line, "\r\n") === '---') {
                    while (($line = fgets($stream)) !== false) {
                        $content .= $line;
                        if (rtrim($line, "\r\n") === '---') {
                            break;
                        }
                    }
                }
            }
        } finally {
            fclose($stream);
        }

        $frontMatter = $this->frontMatterParser->parse($content)->getFrontMatter();

        return is_array($frontMatter) ? $frontMatter : [];
    }

    /**
     * Create the route for a documentation page.
     *
     * @param Version $version The version of the documentation page.
     * @param string  $slug    The slug of the documentation page.
     *
     * @return string The URL for the documentation page.
     */
    protected function createRoute(Version $version, string $slug): string
    {
        if ($version->latest) {
            return $this->router->urlFor('documentation', ['path' => $slug]);
        }

        return $this->router->urlFor('documentation.versioned', [
            'version' => $version->id,
            'path'    => $slug,
        ]);
    }
}
