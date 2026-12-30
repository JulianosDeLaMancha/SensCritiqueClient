<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Resource;

use Xylis\SensCritiqueClient\Client;
use Xylis\SensCritiqueClient\Enum\CollectionSort;
use Xylis\SensCritiqueClient\Enum\ListSort;
use Xylis\SensCritiqueClient\Enum\ProductAction;
use Xylis\SensCritiqueClient\Enum\Universe;
use Xylis\SensCritiqueClient\Enum\UserReviewSort;
use Xylis\SensCritiqueClient\Exception\NotFoundException;
use Xylis\SensCritiqueClient\Model\Product;
use Xylis\SensCritiqueClient\Model\ProductList;
use Xylis\SensCritiqueClient\Model\ProductUserInfos;
use Xylis\SensCritiqueClient\Model\Review;
use Xylis\SensCritiqueClient\Model\User;
use Xylis\SensCritiqueClient\Page;

final readonly class Users
{
    public function __construct(private Client $client) {}

    public function get(string $username): User
    {
        return User::fromArray($this->fetch($username, User::FULL_FIELDS));
    }

    /**
     * Searches in display names, not in usernames.
     *
     * @return Page<User>
     */
    public function search(string $keywords, int $limit = 20, int $offset = 0): Page
    {
        $result = $this->client->execute(
            'query($query: String, $limit: Int, $offset: Int) {
                searchUserExplorer(query: $query, limit: $limit, offset: $offset) {
                    total
                    items { user { ' . User::FIELDS . ' } }
                }
            }',
            ['query' => $keywords, 'limit' => $limit, 'offset' => $offset],
        )['searchUserExplorer'];

        // A deleted account can still be indexed, without a user.
        $users = array_filter(array_column($result['items'] ?? [], 'user'));

        return new Page(array_map(User::fromArray(...), $users), $result['total']);
    }

    /**
     * Products the user rated, wished, marked as done…, with what they did in Product::$ownerInfos.
     *
     * @return Page<Product>
     */
    public function collection(
        string $username,
        ?Universe $universe = null,
        ?ProductAction $action = null,
        CollectionSort $sort = CollectionSort::LastAction,
        ?string $keywords = null,
        int $limit = 20,
        int $offset = 0,
    ): Page {
        $collection = $this->fetch(
            $username,
            'collection(
                universe: $universe, action: $action, order: $sort, keywords: $keywords, limit: $limit, offset: $offset
            ) {
                total
                products {
                    ' . Product::FIELDS . '
                    otherUserInfos(username: $username) { ' . ProductUserInfos::FIELDS . ' }
                }
            }',
            ', $universe: String, $action: ProductAction, $sort: CollectionSort, $keywords: String, $limit: Int, $offset: Int',
            [
                'universe' => $universe,
                'action' => $action,
                'sort' => $sort,
                'keywords' => $keywords,
                'limit' => $limit,
                'offset' => $offset,
            ],
        )['collection'];

        return new Page(array_map(Product::fromArray(...), $collection['products'] ?? []), $collection['total']);
    }

    /**
     * @return Page<Review>
     */
    public function reviews(
        string $username,
        ?Universe $universe = null,
        UserReviewSort $sort = UserReviewSort::Newest,
        int $limit = 20,
        int $offset = 0,
    ): Page {
        $reviews = $this->fetch(
            $username,
            'reviewsCreated(universe: $universe, order: $sort, limit: $limit, offset: $offset) {
                total
                items { ' . Review::FIELDS . ' }
            }',
            ', $universe: String, $sort: UserReviewsSort, $limit: Int, $offset: Int',
            ['universe' => $universe, 'sort' => $sort, 'limit' => $limit, 'offset' => $offset],
        )['reviewsCreated'];

        return new Page(array_map(Review::fromArray(...), $reviews['items'] ?? []), $reviews['total']);
    }

    /**
     * @return Page<ProductList>
     */
    public function lists(
        string $username,
        ?Universe $universe = null,
        ListSort $sort = ListSort::LastEdited,
        int $limit = 20,
        int $offset = 0,
    ): Page {
        $lists = $this->fetch(
            $username,
            'listsCreated(
                universe: $universe, order: $sort, listTypes: [USERLIST_PRODUCT], limit: $limit, offset: $offset
            ) {
                total
                items { ' . ProductList::FIELDS . ' }
            }',
            ', $universe: String, $sort: ListUserSort, $limit: Int!, $offset: Int!',
            ['universe' => $universe, 'sort' => $sort, 'limit' => $limit, 'offset' => $offset],
        )['listsCreated'];

        return new Page(array_map(ProductList::fromArray(...), $lists['items'] ?? []), $lists['total']);
    }

    public function follow(int $id): void
    {
        $this->client->execute('mutation($id: Int!) { userFollow(id: $id) { id } }', ['id' => $id]);
    }

    public function unfollow(int $id): void
    {
        $this->client->execute('mutation($id: Int!) { userUnfollow(id: $id) { id } }', ['id' => $id]);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    private function fetch(string $username, string $fields, string $definitions = '', array $variables = []): array
    {
        return $this->client->execute(
            "query(\$username: String!{$definitions}) { user(username: \$username) { {$fields} } }",
            ['username' => $username, ...$variables],
        )['user'] ?? throw new NotFoundException("User \"{$username}\" not found");
    }
}
