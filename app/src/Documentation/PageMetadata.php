<?php

declare(strict_types=1);

/*
 * UserFrosting Learn (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/Learn
 * @copyright Copyright (c) 2025 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/Learn/blob/main/LICENSE.md (MIT License)
 */

namespace UserFrosting\Learn\Documentation;

/**
 * Serializable page data used to build the documentation navigation.
 */
class PageMetadata
{
    /** @var PageMetadata[] */
    protected array $children = [];

    public function __construct(
        protected readonly Version $version,
        protected readonly string $slug,
        protected readonly string $parentSlug,
        protected readonly string $title,
        protected readonly string $route,
        protected readonly string $resourceUri,
        protected readonly string $basePath,
    ) {
    }

    public function getVersion(): Version
    {
        return $this->version;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getParentSlug(): string
    {
        return $this->parentSlug;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getRoute(): string
    {
        return $this->route;
    }

    public function getResourceUri(): string
    {
        return $this->resourceUri;
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    /**
     * @return PageMetadata[]
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    /**
     * @param PageMetadata[] $children
     */
    public function setChildren(array $children): void
    {
        $this->children = $children;
    }
}
