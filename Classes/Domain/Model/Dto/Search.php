<?php

namespace NITSAN\NsNewsAdvancedsearch\Domain\Model\Dto;

use GeorgRinger\News\Domain\Model\Dto\Search as NewsSearch;

/**
 * Extended search DTO for advanced news search filters.
 *
 * Category is kept as a plain list of UIDs (from checkbox values) so Extbase
 * can map GET params without ObjectStorage identity mapping errors.
 */
class Search extends NewsSearch
{
    /**
     * Search teaser
     *
     * @var string
     */
    protected string $teaser = '';

    /**
     * Search title
     *
     * @var string
     */
    protected string $title = '';

    /**
     * Selected category UIDs from the search form.
     *
     * @var array<int, int|string>
     */
    protected array $category = [];

    /**
     * @param array<int, int|string> $category
     */
    public function setCategory(array $category): void
    {
        $this->category = $category;
    }

    /**
     * @return array<int, int|string>
     */
    public function getCategory(): array
    {
        return $this->category;
    }

    public function setTeaser($teaser): void
    {
        $this->teaser = $teaser;
    }

    public function getTeaser(): string
    {
        return $this->teaser;
    }

    public function setTitle($title): void
    {
        $this->title = $title;
    }

    public function getTitle(): string
    {
        return $this->title;
    }
}
