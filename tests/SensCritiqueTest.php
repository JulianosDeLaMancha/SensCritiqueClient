<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Tests;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Xylis\SensCritiqueClient\Client;
use Xylis\SensCritiqueClient\Enum\Universe;
use Xylis\SensCritiqueClient\Exception\AuthenticationException;
use Xylis\SensCritiqueClient\Exception\GraphQLException;
use Xylis\SensCritiqueClient\Exception\NotFoundException;
use Xylis\SensCritiqueClient\Exception\SensCritiqueException;
use Xylis\SensCritiqueClient\Exception\TransportException;
use Xylis\SensCritiqueClient\SensCritique;

final class SensCritiqueTest extends TestCase
{
    /** @var list<RequestInterface> */
    private array $requests = [];

    public function testSearchSendsOnlyTheGivenFilters(): void
    {
        $empty = ['searchProductExplorer' => ['total' => 0, 'items' => []]];
        $sdk = $this->createSdk($this->data($empty), $this->data($empty));

        $sdk->products->search('matrix');
        $sdk->products->search('matrix', Universe::Movie, limit: 5);

        self::assertSame(
            ['query' => 'matrix', 'sort' => 'RELEVANCE', 'limit' => 20, 'offset' => 0],
            $this->sentVariables(0),
        );
        self::assertSame(
            [
                'query' => 'matrix',
                'filters' => [['identifier' => 'universe', 'termValues' => ['movie']]],
                'sort' => 'RELEVANCE',
                'limit' => 5,
                'offset' => 0,
            ],
            $this->sentVariables(1),
        );
    }

    public function testLoginAuthenticatesTheNextCallsUntilLogout(): void
    {
        $sdk = $this->createSdk(
            $this->data(['signInWithEmailAndPassword' => [
                'me' => ['id' => 1, 'username' => 'neo', 'name' => 'Neo', 'email' => 'neo@example.com', 'medias' => null],
                'userCookie' => ['cookieRef' => 'secret', 'dateExpiration' => '2027-01-01T00:00:00.000Z'],
            ]]),
            $this->data(['productWish' => true]),
            $this->data(['deactivateCookieRef' => true]),
            $this->data(['me' => null]),
        );

        $session = $sdk->login('neo@example.com', 'password');
        $sdk->products->wish(1);
        $sdk->logout();

        self::assertNull($sdk->me());
        self::assertSame('secret', $session->token);
        self::assertSame('neo', $session->user->username);
        self::assertSame('2027-01-01', $session->expiresAt->format('Y-m-d'));
        self::assertSame(
            ['', 'secret', 'secret', ''],
            array_map(static fn (RequestInterface $request): string => $request->getHeaderLine('Authorization'), $this->requests),
        );
    }

    public function testUnknownProductIsNotFound(): void
    {
        $this->expectException(NotFoundException::class);

        $this->createSdk($this->data(['product' => null]))->products->get(1);
    }

    public function testEmptyCollectionComesAsNull(): void
    {
        $sdk = $this->createSdk($this->data(['user' => ['collection' => ['total' => 0, 'products' => null]]]));

        self::assertSame([], $sdk->users->collection('neo')->items);
    }

    public function testRefusedActionThrows(): void
    {
        $sdk = $this->createSdk(
            $this->data(['productWish' => false]),
            $this->data(['productDone' => ['success' => false]]),
        );

        foreach ([$sdk->products->wish(...), $sdk->products->markDone(...)] as $action) {
            try {
                $action(1);
                self::fail('No exception was thrown');
            } catch (SensCritiqueException $e) {
                self::assertStringContainsString('was refused for product 1', $e->getMessage());
            }
        }
    }

    public function testAuthenticationErrorsHaveTheirOwnException(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('User does not exist');

        $this->createSdk($this->error('User does not exist', 'auth/user-missing', 200))->login('a@b.c', 'x');
    }

    public function testValidationErrorsAreReportedDespiteThe400(): void
    {
        try {
            $this->createSdk($this->error('Cannot query field "x"', 'GRAPHQL_VALIDATION_FAILED', 400))
                ->client->execute('{ x }');
            self::fail('No exception was thrown');
        } catch (GraphQLException $e) {
            self::assertNotInstanceOf(AuthenticationException::class, $e);
            self::assertSame('Cannot query field "x"', $e->getMessage());
        }
    }

    public function testNonGraphQLResponseIsATransportError(): void
    {
        $this->expectException(TransportException::class);
        $this->expectExceptionCode(503);

        $this->createSdk(new Response(503, [], '<html>'))->me();
    }

    public function testNetworkFailureIsATransportError(): void
    {
        $this->expectException(TransportException::class);

        $this->createSdk(new ConnectException('timeout', new Request('POST', '/')))->me();
    }

    private function createSdk(Response|\Throwable ...$responses): SensCritique
    {
        $stack = HandlerStack::create(new MockHandler(array_values($responses)));
        $stack->push(Middleware::tap(function (RequestInterface $request): void {
            $this->requests[] = $request;
        }));

        return new SensCritique(new Client(httpClient: new HttpClient(['handler' => $stack])));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function data(array $data): Response
    {
        return new Response(200, [], json_encode(['data' => $data], \JSON_THROW_ON_ERROR));
    }

    private function error(string $message, string $code, int $status): Response
    {
        return new Response($status, [], json_encode(
            ['errors' => [['message' => $message, 'extensions' => ['code' => $code]]], 'data' => null],
            \JSON_THROW_ON_ERROR,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function sentVariables(int $call): array
    {
        return json_decode((string) $this->requests[$call]->getBody(), true)['variables'];
    }
}
