<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Tests\Live;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Xylis\SensCritiqueClient\Client;
use Xylis\SensCritiqueClient\Enum\Universe;
use Xylis\SensCritiqueClient\Exception\GraphQLException;
use Xylis\SensCritiqueClient\SensCritique;

/**
 * Checks mutations against the real schema without running them: an unknown field is added to each one,
 * so the server validates the whole document, then refuses to execute it.
 */
final class MutationContractTest extends TestCase
{
    /**
     * @param \Closure(SensCritique): mixed $call
     */
    #[DataProvider('provideMutations')]
    public function testMutationMatchesTheSchema(\Closure $call): void
    {
        $httpClient = new class implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $body = json_decode((string) $request->getBody(), true);
                $body['query'] = preg_replace('/}\s*$/', ' notAField }', $body['query']);
                $body['variables'] = (object) $body['variables'];

                return (new HttpClient())->sendRequest($request->withBody(Utils::streamFor(json_encode($body))));
            }
        };

        try {
            $call(new SensCritique(new Client('not-a-token', $httpClient)));
            self::fail('The mutation was executed');
        } catch (GraphQLException $e) {
            self::assertSame('Cannot query field "notAField" on type "Mutation".', $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{\Closure(SensCritique): mixed}>
     */
    public static function provideMutations(): iterable
    {
        yield 'login' => [static fn (SensCritique $sdk) => $sdk->login('nobody@example.invalid', 'x')];
        yield 'logout' => [static fn (SensCritique $sdk) => $sdk->logout()];
        yield 'rate' => [static fn (SensCritique $sdk) => $sdk->products->rate(1, 8)];
        yield 'unrate' => [static fn (SensCritique $sdk) => $sdk->products->unrate(1)];
        yield 'wish' => [static fn (SensCritique $sdk) => $sdk->products->wish(1)];
        yield 'unwish' => [static fn (SensCritique $sdk) => $sdk->products->unwish(1)];
        yield 'markDone' => [static fn (SensCritique $sdk) => $sdk->products->markDone(1)];
        yield 'unmarkDone' => [static fn (SensCritique $sdk) => $sdk->products->unmarkDone(1)];
        yield 'markCurrent' => [static fn (SensCritique $sdk) => $sdk->products->markCurrent(1)];
        yield 'unmarkCurrent' => [static fn (SensCritique $sdk) => $sdk->products->unmarkCurrent(1)];
        yield 'recommend' => [static fn (SensCritique $sdk) => $sdk->products->recommend(1)];
        yield 'unrecommend' => [static fn (SensCritique $sdk) => $sdk->products->unrecommend(1)];
        yield 'setDateDone' => [static fn (SensCritique $sdk) => $sdk->products->setDateDone(1, new \DateTimeImmutable())];
        yield 'publish review' => [static fn (SensCritique $sdk) => $sdk->reviews->publish(1, 'title', 'text')];
        yield 'delete review' => [static fn (SensCritique $sdk) => $sdk->reviews->delete(1)];
        yield 'like review' => [static fn (SensCritique $sdk) => $sdk->reviews->like(1)];
        yield 'unlike review' => [static fn (SensCritique $sdk) => $sdk->reviews->unlike(1)];
        yield 'follow' => [static fn (SensCritique $sdk) => $sdk->users->follow(1)];
        yield 'unfollow' => [static fn (SensCritique $sdk) => $sdk->users->unfollow(1)];
        yield 'create list' => [static fn (SensCritique $sdk) => $sdk->lists->create('title', Universe::Movie)];
        yield 'delete list' => [static fn (SensCritique $sdk) => $sdk->lists->delete(1)];
        yield 'add to list' => [static fn (SensCritique $sdk) => $sdk->lists->addProduct(1, 1)];
        yield 'remove from list' => [static fn (SensCritique $sdk) => $sdk->lists->removeProduct(1, 1)];
        yield 'like list' => [static fn (SensCritique $sdk) => $sdk->lists->like(1)];
        yield 'unlike list' => [static fn (SensCritique $sdk) => $sdk->lists->unlike(1)];
    }
}
