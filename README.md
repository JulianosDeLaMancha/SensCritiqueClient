# SensCritique PHP SDK

Unofficial PHP SDK for the GraphQL API behind [senscritique.com](https://www.senscritique.com).

SensCritique does not document or support this API: it can change or close without notice.
Check their terms of use before you use it, and keep your request rate reasonable.

## Installation

Requires PHP 8.3 or later, and any [PSR-18](https://packagist.org/providers/psr/http-client-implementation) HTTP client.
The package is not on Packagist, so declare its location first:

```bash
composer config repositories.senscritique path /path/to/senscritique
composer require xylis/senscritique-client:@dev guzzlehttp/guzzle
```

## Reading

Public data needs no account.

```php
use Xylis\SensCritiqueClient\Enum\{CollectionSort, ProductAction, Universe};
use Xylis\SensCritiqueClient\SensCritique;

$sc = new SensCritique();

$results = $sc->products->search('fight club', Universe::Movie, limit: 5);
echo $results->total;
foreach ($results as $product) {
    echo "{$product->title} ({$product->year}): {$product->rating}/10\n";
}

$product = $sc->products->get(363185);
$reviews = $sc->products->reviews($product->id);

$wishes = $sc->users->collection('some-username', Universe::Book, ProductAction::Wish);
$best = $sc->users->collection('some-username', sort: CollectionSort::UserRating);
echo $best->items[0]->ownerInfos?->rating; // the rating given by some-username
```

Paginated methods take `limit` and `offset`, and return a `Page` with the `items` and the overall `total`:

```php
$offset = 0;
do {
    $page = $sc->users->collection('some-username', limit: 50, offset: $offset);
    foreach ($page as $product) {
        // ...
    }
    $offset += 50;
} while ($offset < $page->total);
```

`seasons` and `episodes` return a plain array.

| Resource   | Reading                                                 | Writing (needs a session)                                                                                                            |
| ---------- | ------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| `products` | `get`, `search`, `reviews`, `seasons`, `episodes`       | `rate`, `wish`, `markDone`, `markCurrent`, `recommend`, their opposites (`unrate`, `unwish`, `unmarkDone`…), `setDateDone`           |
| `users`    | `get`, `search`, `collection`, `reviews`, `lists`       | `follow`, `unfollow`                                                                                                                 |
| `reviews`  | `get`                                                   | `publish`, `delete`, `like`, `unlike`                                                                                                |
| `lists`    | `get`, `items`                                          | `create`, `delete`, `addProduct`, `removeProduct`, `like`, `unlike`                                                                  |

## Writing

> [!WARNING]
> Logging in and writing have never been run with a real account.
> The mutations are only checked against the schema of the API, so try them on data you can afford to lose.

```php
$session = $sc->login($email, $password);
$sc->products->rate(363185, 9);
```

`login()` works with an email and a password only, not with a Google, Apple or Facebook account.
Store `$session->token` (it is a secret) and reuse it until `$session->expiresAt`, instead of logging in every time:

```php
use Xylis\SensCritiqueClient\Client;

$sc = new SensCritique(new Client($token));
```

`$sc->me()` returns the logged-in user, or `null` when the token is not valid anymore.
`$sc->logout()` revokes the session.

## Anything else

`execute()` sends any GraphQL document and returns its `data`:

```php
$data = $sc->client->execute(
    'query($universe: String!) { genres(universe: $universe) { id label } }',
    ['universe' => Universe::Movie],
);
```

The API has introspection disabled, but the site's own queries can be read in the network tab of a browser.

## Errors

All exceptions extend `SensCritiqueException`:

- `NotFoundException`: unknown product, user, review or list
- `AuthenticationException`: wrong credentials, or missing or expired session (extends `GraphQLException`)
- `GraphQLException`: any other error returned by the API, detailed in `$errors`
- `TransportException`: network failure, or a response that is not GraphQL

## Development

```bash
composer test       # unit tests, offline
composer test:live  # against the real API: detects schema changes, without writing anything
composer phpstan
```

## License

MIT
