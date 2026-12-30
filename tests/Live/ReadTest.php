<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Tests\Live;

use PHPUnit\Framework\TestCase;
use Xylis\SensCritiqueClient\Enum\CollectionSort;
use Xylis\SensCritiqueClient\Enum\ListSort;
use Xylis\SensCritiqueClient\Enum\ProductAction;
use Xylis\SensCritiqueClient\Enum\ProductReviewSort;
use Xylis\SensCritiqueClient\Enum\ReviewFilter;
use Xylis\SensCritiqueClient\Enum\SearchSort;
use Xylis\SensCritiqueClient\Enum\Universe;
use Xylis\SensCritiqueClient\Enum\UserReviewSort;
use Xylis\SensCritiqueClient\Exception\NotFoundException;
use Xylis\SensCritiqueClient\SensCritique;

final class ReadTest extends TestCase
{
    private const int FIGHT_CLUB = 363185;

    private SensCritique $sdk;

    protected function setUp(): void
    {
        $this->sdk = new SensCritique();
    }

    public function testProduct(): void
    {
        $product = $this->sdk->products->get(self::FIGHT_CLUB);

        self::assertSame('Fight Club', $product->title);
        self::assertSame(Universe::Movie, $product->universe);
        self::assertSame(1999, $product->year);
        self::assertSame('David Fincher', $product->directors[0]->name);
        self::assertContains('Drame', $product->genres);
        self::assertGreaterThan(200_000, $product->stats?->ratingCount);
    }

    public function testSearchProductsInEveryUniverse(): void
    {
        foreach ([Universe::Movie, Universe::Book, Universe::Game, Universe::TvShow, Universe::ComicBook, Universe::MusicAlbum] as $universe) {
            $page = $this->sdk->products->search('star wars', $universe, limit: 3);

            self::assertNotEmpty($page->items, $universe->name);
            foreach ($page as $product) {
                self::assertSame($universe, $product->universe);
            }
        }
    }

    public function testReviewsOfAProductAndOfTheirAuthor(): void
    {
        $reviews = $this->sdk->products->reviews(self::FIGHT_CLUB, limit: 2);
        self::assertCount(2, $reviews);

        $review = $this->sdk->reviews->get($reviews->items[0]->id);
        self::assertEquals($reviews->items[0]->title, $review->title);
        self::assertNotNull($review->author?->username);

        $username = $review->author->username;
        self::assertSame($username, $this->sdk->users->get($username)->username);
        self::assertNotEmpty($this->sdk->users->reviews($username, limit: 2)->items);
        $this->sdk->users->lists($username, limit: 2);

        $collection = $this->sdk->users->collection($username, Universe::Movie, ProductAction::Rating, limit: 2);
        self::assertNotEmpty($collection->items);
        self::assertNotNull($collection->items[0]->ownerInfos?->rating);
    }

    public function testSeasonsAndEpisodes(): void
    {
        $show = $this->sdk->products->search('breaking bad', Universe::TvShow, limit: 1)->items[0];

        self::assertNotEmpty($this->sdk->products->seasons($show->id));
        self::assertSame(1, $this->sdk->products->episodes($show->id, 1, limit: 2)[0]->episodeNumber);
    }

    public function testLists(): void
    {
        $listId = $this->sdk->client->execute(
            '{ searchListExplorer(query: "films", limit: 1) { items { list { id } } } }',
        )['searchListExplorer']['items'][0]['list']['id'];

        self::assertSame($listId, $this->sdk->lists->get($listId)->id);
        self::assertNotEmpty($this->sdk->lists->items($listId, limit: 2)->items);
    }

    public function testSearchUsers(): void
    {
        $page = $this->sdk->users->search('julien', limit: 5);

        self::assertCount(5, $page);
        self::assertGreaterThan(5, $page->total);
    }

    public function testEveryEnumValueIsAccepted(): void
    {
        $username = $this->sdk->products->reviews(self::FIGHT_CLUB, limit: 1)->items[0]->author?->username;
        self::assertNotNull($username);

        foreach (CollectionSort::cases() as $sort) {
            $this->sdk->users->collection($username, sort: $sort, limit: 1);
        }
        foreach (ProductAction::cases() as $action) {
            $this->sdk->users->collection($username, action: $action, limit: 1);
        }
        foreach (UserReviewSort::cases() as $sort) {
            $this->sdk->users->reviews($username, sort: $sort, limit: 1);
        }
        foreach (ListSort::cases() as $sort) {
            $this->sdk->users->lists($username, sort: $sort, limit: 1);
        }
        foreach (ProductReviewSort::cases() as $sort) {
            $this->sdk->products->reviews(self::FIGHT_CLUB, sort: $sort, limit: 1);
        }
        foreach (ReviewFilter::cases() as $filter) {
            $this->sdk->products->reviews(self::FIGHT_CLUB, filter: $filter, limit: 1);
        }
        foreach (SearchSort::cases() as $sort) {
            $this->sdk->products->search('matrix', sort: $sort, limit: 1);
        }
    }

    public function testUnknownUser(): void
    {
        $this->expectException(NotFoundException::class);

        $this->sdk->users->get('zzzzz-nope-zzzz');
    }

    public function testAnonymousMe(): void
    {
        self::assertNull($this->sdk->me());
    }
}
