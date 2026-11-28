<?php

/*
 * UserFrosting Learn (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/Learn
 * @copyright Copyright (c) 2025 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/Learn/blob/main/LICENSE.md (MIT License)
 */

namespace UserFrosting\Learn\Documentation;

use Closure;
use Illuminate\Cache\Repository as Cache;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Util\RouteParserInterface;
use UserFrosting\UniformResourceLocator\ResourceInterface;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

/**
 * Repository for managing documentation pages across different versions.
 *
 * Handles retrieval, caching, and organization of documentation content
 * from various sources using the resource locator system.
 */
class DocumentationRepository
{
    /** @var array<string, array{tree: list<PageMetadata>, index: array<string, PageMetadata>, flat: array<string, PageMetadata>, firstSlug: string|null}> */
    protected array $requestMetadata = [];

    public function __construct(
        protected ResourceLocatorInterface $locator,
        protected VersionValidator $versionValidator,
        protected PageFactory $pageFactory,
        protected Config $config,
        protected Cache $cache,
        protected RouteParserInterface $router,
    ) {
    }

    /**
     * Clear request-local metadata before processing a new request.
     */
    public function resetRequestMetadata(): void
    {
        $this->requestMetadata = [];
    }

    /**
     * Return the documentation tree for a given version, using cache if enabled.
     *
     * @param string|null $version
     *
     * @return PageMetadata[]
     */
    public function getTree(?string $version = null): array
    {
        $versionObj = $this->versionValidator->getVersion($version);

        return $this->getMetadataCollection($versionObj)['tree'];
    }

    /**
     * Return the list of all variables version, with the link to the provided
     * page alternate versions. Uses cache if enabled.
     *
     * @param string $path
     *
     * @return array<string, string> Array containing Label => Route
     */
    public function getAlternateVersions(string $path): array
    {
        return $this->remember(
            'versions',
            $path,
            function () use ($path) {
                $available = $this->config->get('learn.versions.available', []);

                // $available contains a list of version => name
                // We need for the dropdown to have name => path
                return array_map(
                    fn ($v) => $this->router->urlFor('documentation.versioned', [
                        'version' => $v,
                        'path'    => $path,
                    ]),
                    array_flip($available)
                );
            }
        );
    }

    /**
     * Get a single page by version and slug.
     *
     * @param string      $slug
     * @param string|null $version
     *
     *
     * @throws PageNotFoundException
     * @return PageResource
     */
    public function getPage(string $slug, ?string $version = null): PageResource
    {
        $versionObj = $this->versionValidator->getVersion($version);
        $metadata = $this->getMetadataCollection($versionObj);
        $pageSlug = $slug === '' ? $metadata['firstSlug'] : $slug;

        if ($pageSlug === null || !isset($metadata['index'][$pageSlug])) {
            $message = $slug === ''
                ? "Page not found: (version: {$versionObj->id})"
                : "Page not found: {$slug} (version: {$versionObj->id})";
            throw new PageNotFoundException($message);
        }

        $pageMetadata = $metadata['index'][$pageSlug];
        $resource = $this->locator->getResource($pageMetadata->getResourceUri());
        if ($resource === null) {
            throw new PageNotFoundException("Page not found: {$pageSlug} (version: {$versionObj->id})");
        }

        $data = $this->remember(
            'rendered-page',
            $versionObj->id . '.' . $pageSlug,
            fn () => $this->pageFactory->convertResource($resource)
        );

        $data = $this->validatePageData($data, $pageSlug, $versionObj->id);

        return $this->pageFactory->createFromData($versionObj, $resource, $data);
    }

    /**
     * Get a list of lightweight metadata entries for a version.
     *
     * @return list<PageMetadata> An array of metadata entries
     */
    protected function getPages(Version $version, bool $useCache = true): array
    {
        $resolver = fn () => $this->discoverMetadata($version);

        return $useCache ? $this->remember('metadata-pages', $version->id, $resolver) : $resolver();
    }

    /**
     * Get the breadcrumbs for a given page.
     *
     * @param PageResource $page
     *
     * @return array<int, array{label: string, url: string}>
     */
    public function getBreadcrumbsForPage(PageResource $page): array
    {
        return $this->remember(
            'breadcrumbs',
            $page->getSlug() . $page->getVersion()->id,
            function () use ($page) {
                $breadcrumbs = [];
                $metadata = $this->getMetadataCollection($page->getVersion());
                $currentSlug = $page->getSlug();

                while (isset($metadata['index'][$currentSlug])) {
                    $current = $metadata['index'][$currentSlug];
                    array_unshift($breadcrumbs, [
                        'label' => $current->getTitle(),
                        'url'   => $current->getRoute(),
                    ]);
                    $currentSlug = $current->getParentSlug();
                    if ($currentSlug === '') {
                        break;
                    }
                }

                // Add home link at the start
                array_unshift($breadcrumbs, [
                    'label' => 'Home',
                    'url'   => $page->getVersion()->latest ?
                        $this->router->urlFor('documentation', [
                            'path'    => ''
                        ]) :
                        $this->router->urlFor('documentation.versioned', [
                            'path'    => '',
                            'version' => $page->getVersion()->id,
                        ]),
                ]);

                return $breadcrumbs;
            }
        );
    }

    /**
     * Get the next page in the documentation tree after the given page.
     *
     * Traverses the documentation tree in depth-first order to determine
     * the next page. Returns null if the given page is the last page.
     *
     * @param PageResource $page The current page
     *
     * @return PageMetadata|null The next page, or null if at the end
     */
    public function getNextPageForPage(PageResource|PageMetadata $page): ?PageMetadata
    {
        return $this->getAdjacentPage($page, 1);
    }

    /**
     * Get the previous page in the documentation tree before the given page.
     *
     * Traverses the documentation tree in depth-first order to determine
     * the previous page. Returns null if the given page is the first page.
     *
     * @param PageResource $page The current page
     *
     * @return PageMetadata|null The previous page, or null if at the beginning
     */
    public function getPreviousPageForPage(PageResource|PageMetadata $page): ?PageMetadata
    {
        return $this->getAdjacentPage($page, -1);
    }

    /**
     * Get an adjacent page in the documentation tree relative to the given page.
     *
     * @param PageResource|PageMetadata $page   The current page
     * @param int                       $offset The offset (+1 for next, -1 for previous)
     *
     * @return PageMetadata|null The adjacent page, or null if not found
     */
    protected function getAdjacentPage(PageResource|PageMetadata $page, int $offset): ?PageMetadata
    {
        $flatPages = $this->getFlattenedTree($page->getVersion()->id);
        $slugs = array_keys($flatPages);
        $currentIndex = array_search($page->getSlug(), $slugs, true);

        if ($currentIndex === false || !isset($slugs[$currentIndex + $offset])) {
            return null;
        }

        return $flatPages[$slugs[$currentIndex + $offset]];
    }

    /**
     * Get a flattened list of pages in tree order (depth-first traversal).
     * Uses page slugs as array keys for efficient lookups.
     *
     * @param string|null $version
     *
     * @return array<string, PageMetadata> Array keyed by page slug
     */
    public function getFlattenedTree(?string $version = null): array
    {
        return $this->remember(
            'flat-tree',
            $version ?? 'latest',
            function () use ($version) {
                return $this->getMetadataCollection($this->versionValidator->getVersion($version))['flat'];
            }
        );
    }

    /**
     * Return page counts for the requested version(s) when preparing cache warmup.
     *
     * @return array<string, int>
     */
    public function getCacheWarmupPlan(?string $version = null): array
    {
        $versions = $version === null
            ? array_keys($this->config->get('learn.versions.available', []))
            : [$version];
        $plan = [];

        foreach ($versions as $versionId) {
            $versionObj = $this->versionValidator->getVersion((string) $versionId);
            $plan[$versionObj->id] = count($this->getMetadataCollection($versionObj)['index']);
        }

        return $plan;
    }

    /**
     * Warm the metadata and rendered-page caches through the request code paths.
     *
     * @param callable(): void|null $onPageWarmed
     */
    public function warmCacheVersion(string $version, ?callable $onPageWarmed = null): int
    {
        if (!$this->isCacheEnabled()) {
            throw new \LogicException('Documentation cache is disabled; cache warming requires learn.cache.enabled.');
        }

        $versionObj = $this->versionValidator->getVersion($version);
        $metadata = $this->getMetadataCollection($versionObj);

        foreach (array_keys($metadata['index']) as $slug) {
            $this->getPage($slug, $versionObj->id);
            if ($onPageWarmed !== null) {
                $onPageWarmed();
            }
        }

        return count($metadata['index']);
    }

    /**
     * Build or retrieve metadata and indexes for a documentation version.
     *
     * @return array{
     *     tree: list<PageMetadata>,
     *     index: array<string, PageMetadata>,
     *     flat: array<string, PageMetadata>,
     *     firstSlug: string|null
     * }
     */
    protected function getMetadataCollection(Version $version): array
    {
        return $this->requestMetadata[$version->id] ??= $this->remember(
            'metadata-tree',
            $version->id,
            fn () => $this->buildMetadataCollection($this->getPages($version, false))
        );
    }

    /**
     * Discover Markdown resources and create their lightweight metadata.
     *
     * @return list<PageMetadata>
     */
    protected function discoverMetadata(Version $version): array
    {
        $resources = $this->locator->listResources("pages://{$version->id}/");
        $resources = array_filter(
            $resources,
            fn (ResourceInterface $resource) => $resource->getExtension() === 'md'
        );

        $pages = array_map(
            fn (ResourceInterface $resource) => $this->pageFactory->createMetadataFromResource($version, $resource),
            $resources
        );
        usort($pages, fn (PageMetadata $a, PageMetadata $b) => strcmp($a->getBasePath(), $b->getBasePath()));

        return $pages;
    }

    /**
     * Validate the cache-safe Markdown payload before hydrating a full page.
     *
     * @return array{content: string, frontMatter: array<string, mixed>}
     */
    protected function validatePageData(mixed $data, string $slug, string $version): array
    {
        if (!is_array($data)
            || !array_key_exists('content', $data)
            || !array_key_exists('frontMatter', $data)
            || !is_string($data['content'])
            || !is_array($data['frontMatter'])) {
            throw new \UnexpectedValueException("Invalid cached Markdown payload for page '{$slug}' ({$version}).");
        }

        return [
            'content'     => $data['content'],
            'frontMatter' => $data['frontMatter'],
        ];
    }

    /**
     * Index metadata once and attach children in the sorted path order.
     *
     * @param list<PageMetadata> $pages
     *
     * @return array{
     *     tree: list<PageMetadata>,
     *     index: array<string, PageMetadata>,
     *     flat: array<string, PageMetadata>,
     *     firstSlug: string|null
     * }
     */
    protected function buildMetadataCollection(array $pages): array
    {
        $index = [];
        $childrenByParent = [];
        foreach ($pages as $page) {
            $index[$page->getSlug()] = $page;
            $childrenByParent[$page->getParentSlug()][] = $page;
        }

        foreach ($pages as $page) {
            $page->setChildren($childrenByParent[$page->getSlug()] ?? []);
        }

        $tree = $childrenByParent[''] ?? [];
        $flat = [];
        $flatten = function (array $nodes) use (&$flatten, &$flat): void {
            foreach ($nodes as $node) {
                $flat[$node->getSlug()] = $node;
                $flatten($node->getChildren());
            }
        };
        $flatten($tree);

        return [
            'tree'      => $tree,
            'index'     => $index,
            'flat'      => $flat,
            'firstSlug' => array_key_first($index),
        ];
    }

    /**
     * Get the HTTP cache max-age in seconds, based on the documentation cache
     * configuration. Returns 0 when caching is disabled (e.g. in development).
     *
     * @return int
     */
    public function getHttpCacheMaxAge(): int
    {
        if (!$this->isCacheEnabled()) {
            return 0;
        }

        return $this->getCacheTtl();
    }

    /**
     * Get a versioned image resource by path and version.
     *
     * @param string $version The version (empty string for latest)
     * @param string $path    The image path
     *
     * @throws PageNotFoundException If the image is not found
     * @return ResourceInterface
     */
    public function getVersionedImage(string $version, string $path): ResourceInterface
    {
        // Get version object (throws exception if invalid)
        $versionObj = $this->versionValidator->getVersion($version === '' ? null : $version);

        // Try to get the versioned image resource first
        $resource = $this->locator->getResource("pages://{$versionObj->id}/images/{$path}");

        if ($resource === null) {
            throw new PageNotFoundException("Image not found: {$path} (version: {$versionObj->id})");
        }

        return $resource;
    }

    /**
     * Get the cache key for documentation items.
     *
     * @param string $type       The type of item (e.g., 'tree', 'page', 'versions', 'pages')
     * @param string $identifier The identifier for the item (e.g., version, slug)
     *
     * @return string The cache key
     */
    protected function getCacheKey(string $type, string $identifier): string
    {
        $keyFormat = $this->config->get('learn.cache.key', '%s.%s');

        return sprintf($keyFormat, $type, $identifier);
    }

    /**
     * Execute a caching operation if enabled, otherwise compute directly.
     *
     * @template T
     * @param string      $type       Cache entry type (tree, page, etc.)
     * @param string      $identifier Cache identifier
     * @param Closure():T $callback   Value generator when cache miss or disabled
     *
     * @return T
     */
    protected function remember(string $type, string $identifier, Closure $callback): mixed
    {
        if (!$this->isCacheEnabled()) {
            return $callback();
        }

        return $this->cache->remember(
            $this->getCacheKey($type, $identifier),
            $this->getCacheTtl(),
            $callback
        );
    }

    /**
     * Determine if documentation caching is enabled.
     */
    protected function isCacheEnabled(): bool
    {
        return $this->config->getBool('learn.cache.enabled', true);
    }

    /**
     * Get the cache TTL for documentation items.
     *
     * @return int The cache TTL in seconds
     */
    protected function getCacheTtl(): int
    {
        return $this->config->get('learn.cache.ttl', 3600);
    }
}
