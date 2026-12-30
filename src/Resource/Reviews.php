<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Resource;

use Xylis\SensCritiqueClient\Client;
use Xylis\SensCritiqueClient\Exception\NotFoundException;
use Xylis\SensCritiqueClient\Model\Review;

final readonly class Reviews
{
    public function __construct(private Client $client) {}

    public function get(int $id): Review
    {
        $review = $this->client->execute(
            'query($id: Int!) { review(id: $id) { ' . Review::FIELDS . ' } }',
            ['id' => $id],
        )['review'] ?? throw new NotFoundException("Review {$id} not found");

        return Review::fromArray($review);
    }

    /**
     * Publishes a review, or replaces the one the logged-in user already wrote on this product.
     *
     * @return int the review id
     */
    public function publish(int $productId, string $title, string $markdown): int
    {
        return $this->client->execute(
            'mutation($productId: Int!, $title: String, $markdown: String!) {
                reviewCreateOrEdit(productId: $productId, title: $title, markdown: $markdown, isPublished: 1) { id }
            }',
            ['productId' => $productId, 'title' => $title, 'markdown' => $markdown],
        )['reviewCreateOrEdit']['id'];
    }

    public function delete(int $id): void
    {
        $this->client->execute('mutation($id: Int!) { reviewDelete(reviewId: $id) }', ['id' => $id]);
    }

    public function like(int $id): void
    {
        $this->client->execute('mutation($id: Int!) { reviewLike(reviewId: $id) { id } }', ['id' => $id]);
    }

    public function unlike(int $id): void
    {
        $this->client->execute('mutation($id: Int!) { reviewUnlike(reviewId: $id) { id } }', ['id' => $id]);
    }
}
