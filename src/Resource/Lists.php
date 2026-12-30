<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Resource;

use Xylis\SensCritiqueClient\Client;
use Xylis\SensCritiqueClient\Enum\Universe;
use Xylis\SensCritiqueClient\Exception\NotFoundException;
use Xylis\SensCritiqueClient\Model\ListItem;
use Xylis\SensCritiqueClient\Model\Product;
use Xylis\SensCritiqueClient\Model\ProductList;
use Xylis\SensCritiqueClient\Page;

final readonly class Lists
{
    public function __construct(private Client $client) {}

    public function get(int $id): ProductList
    {
        return ProductList::fromArray($this->fetch($id, ProductList::FIELDS));
    }

    /**
     * @return Page<ListItem>
     */
    public function items(int $id, int $limit = 20, int $offset = 0): Page
    {
        $items = $this->fetch(
            $id,
            'productsList(limit: $limit, offset: $offset) {
                total
                items { position annotation product { ' . Product::FIELDS . ' } }
            }',
            ', $limit: Int, $offset: Int',
            ['limit' => $limit, 'offset' => $offset],
        )['productsList'];

        return new Page(array_map(ListItem::fromArray(...), $items['items'] ?? []), $items['total']);
    }

    /**
     * @return int the list id
     */
    public function create(string $title, Universe $universe, bool $isPublic = true, bool $isOrdered = false): int
    {
        return $this->client->execute(
            'mutation($title: String!, $universe: String!, $isPublic: Boolean, $isOrdered: Boolean) {
                userListCreate(title: $title, universe: $universe, isPublic: $isPublic, isOrdered: $isOrdered) { id }
            }',
            ['title' => $title, 'universe' => $universe, 'isPublic' => $isPublic, 'isOrdered' => $isOrdered],
        )['userListCreate']['id'];
    }

    public function delete(int $id): void
    {
        $this->client->execute('mutation($id: Int!) { userListDelete(listId: $id) }', ['id' => $id]);
    }

    public function addProduct(int $id, int $productId): void
    {
        $this->client->execute(
            'mutation($id: Int!, $productId: Int!) {
                userListAddItem(listId: $id, itemId: $productId) { product { id } }
            }',
            ['id' => $id, 'productId' => $productId],
        );
    }

    public function removeProduct(int $id, int $productId): void
    {
        $this->client->execute(
            'mutation($id: Int!, $productId: Int!) { userListDeleteItem(listId: $id, itemId: $productId) }',
            ['id' => $id, 'productId' => $productId],
        );
    }

    public function like(int $id): void
    {
        $this->client->execute('mutation($id: Int!) { userListLike(listId: $id) { id } }', ['id' => $id]);
    }

    public function unlike(int $id): void
    {
        $this->client->execute('mutation($id: Int!) { userListUnlike(listId: $id) { id } }', ['id' => $id]);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    private function fetch(int $id, string $fields, string $definitions = '', array $variables = []): array
    {
        return $this->client->execute(
            "query(\$id: Int!{$definitions}) { userList(id: \$id) { {$fields} } }",
            ['id' => $id, ...$variables],
        )['userList'] ?? throw new NotFoundException("List {$id} not found");
    }
}
