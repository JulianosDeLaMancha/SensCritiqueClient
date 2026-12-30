<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Resource;

use Xylis\SensCritiqueClient\Client;
use Xylis\SensCritiqueClient\Enum\ProductReviewSort;
use Xylis\SensCritiqueClient\Enum\ReviewFilter;
use Xylis\SensCritiqueClient\Enum\SearchSort;
use Xylis\SensCritiqueClient\Enum\Universe;
use Xylis\SensCritiqueClient\Exception\NotFoundException;
use Xylis\SensCritiqueClient\Exception\SensCritiqueException;
use Xylis\SensCritiqueClient\Model\Product;
use Xylis\SensCritiqueClient\Model\Review;
use Xylis\SensCritiqueClient\Page;

final readonly class Products
{
    public function __construct(private Client $client) {}

    public function get(int $id): Product
    {
        return Product::fromArray($this->fetch($id, Product::FIELDS));
    }

    /**
     * @return Page<Product>
     */
    public function search(
        string $keywords,
        ?Universe $universe = null,
        SearchSort $sort = SearchSort::Relevance,
        int $limit = 20,
        int $offset = 0,
    ): Page {
        $result = $this->client->execute(
            'query($query: String, $filters: [SearchFilter], $sort: SearchProductExplorerSort, $limit: Int, $offset: Int) {
                searchProductExplorer(query: $query, filters: $filters, sortBy: $sort, limit: $limit, offset: $offset) {
                    total
                    items { ' . Product::FIELDS . ' }
                }
            }',
            [
                'query' => $keywords,
                'filters' => $universe === null ? null : [['identifier' => 'universe', 'termValues' => [$universe]]],
                'sort' => $sort,
                'limit' => $limit,
                'offset' => $offset,
            ],
        )['searchProductExplorer'];

        return new Page(array_map(Product::fromArray(...), $result['items'] ?? []), $result['total']);
    }

    /**
     * @return Page<Review>
     */
    public function reviews(
        int $id,
        ProductReviewSort $sort = ProductReviewSort::MostLiked,
        ?ReviewFilter $filter = null,
        int $limit = 20,
        int $offset = 0,
    ): Page {
        $reviews = $this->fetch(
            $id,
            'reviews(sortBy: $sort, filter: $filter, limit: $limit, offset: $offset) {
                total
                items { ' . Review::FIELDS . ' }
            }',
            ', $sort: ReviewsSorts, $filter: ReviewsFilter, $limit: Int!, $offset: Int!',
            ['sort' => $sort, 'filter' => $filter, 'limit' => $limit, 'offset' => $offset],
        )['reviews'];

        return new Page(array_map(Review::fromArray(...), $reviews['items'] ?? []), $reviews['total']);
    }

    /**
     * @return list<Product>
     */
    public function seasons(int $tvShowId): array
    {
        $product = $this->fetch($tvShowId, 'seasons { ' . Product::FIELDS . ' }');

        return array_values(array_map(Product::fromArray(...), $product['seasons'] ?? []));
    }

    /**
     * @return list<Product>
     */
    public function episodes(int $tvShowId, int $seasonNumber, int $limit = 50, int $offset = 0): array
    {
        $product = $this->fetch(
            $tvShowId,
            'season(seasonNumber: $season) { episodes(limit: $limit, offset: $offset) { ' . Product::FIELDS . ' } }',
            ', $season: Int!, $limit: Int, $offset: Int',
            ['season' => $seasonNumber, 'limit' => $limit, 'offset' => $offset],
        );

        return array_values(array_map(Product::fromArray(...), $product['season']['episodes'] ?? []));
    }

    /**
     * @param int<1, 10> $rating
     */
    public function rate(int $id, int $rating): void
    {
        $this->client->execute(
            'mutation($id: Int!, $rating: Int!) { productRate(productId: $id, rating: $rating) { id } }',
            ['id' => $id, 'rating' => $rating],
        );
    }

    public function unrate(int $id): void
    {
        $this->mutate('productUnrate', $id);
    }

    public function wish(int $id): void
    {
        $this->mutate('productWish', $id);
    }

    public function unwish(int $id): void
    {
        $this->mutate('productUnwish', $id);
    }

    public function markDone(int $id): void
    {
        $this->mutate('productDone', $id, '{ success }');
    }

    public function unmarkDone(int $id): void
    {
        $this->mutate('productUndone', $id, '{ success }');
    }

    public function markCurrent(int $id): void
    {
        $this->mutate('productSetIsCurrent', $id);
    }

    public function unmarkCurrent(int $id): void
    {
        $this->mutate('productRemoveIsCurrent', $id);
    }

    public function recommend(int $id): void
    {
        $this->mutate('productRecommend', $id);
    }

    public function unrecommend(int $id): void
    {
        $this->mutate('productUnrecommend', $id);
    }

    public function setDateDone(int $id, \DateTimeInterface $date): void
    {
        $this->client->execute(
            'mutation($id: Int!, $date: String!) { setProductDateDone(productId: $id, date: $date) { id } }',
            ['id' => $id, 'date' => $date->format('Y-m-d')],
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    private function fetch(int $id, string $fields, string $definitions = '', array $variables = []): array
    {
        return $this->client->execute(
            "query(\$id: Int!{$definitions}) { product(id: \$id) { {$fields} } }",
            ['id' => $id, ...$variables],
        )['product'] ?? throw new NotFoundException("Product {$id} not found");
    }

    private function mutate(string $mutation, int $id, string $selection = ''): void
    {
        $result = $this->client->execute(
            "mutation(\$id: Int!) { {$mutation}(productId: \$id) {$selection} }",
            ['id' => $id],
        )[$mutation];

        if (($result['success'] ?? $result) === false) {
            throw new SensCritiqueException("{$mutation} was refused for product {$id}");
        }
    }
}
