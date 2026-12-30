<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient;

use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Xylis\SensCritiqueClient\Exception\GraphQLException;
use Xylis\SensCritiqueClient\Exception\TransportException;

final class Client
{
    public const string ENDPOINT = 'https://apollo.senscritique.com/';

    private readonly ClientInterface $httpClient;
    private readonly RequestFactoryInterface $requestFactory;
    private readonly StreamFactoryInterface $streamFactory;

    public function __construct(
        #[\SensitiveParameter] public ?string $token = null,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        $this->httpClient = $httpClient ?? Psr18ClientDiscovery::find();
        $this->requestFactory = $requestFactory ?? Psr17FactoryDiscovery::findRequestFactory();
        $this->streamFactory = $streamFactory ?? Psr17FactoryDiscovery::findStreamFactory();
    }

    /**
     * Null variables are left out, so that the API applies its own defaults.
     *
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed> the content of "data"
     */
    public function execute(string $query, #[\SensitiveParameter] array $variables = []): array
    {
        $variables = array_filter($variables, static fn (mixed $value): bool => $value !== null);

        $request = $this->requestFactory->createRequest('POST', self::ENDPOINT)
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('User-Agent', 'xylis-senscritique-client')
            ->withBody($this->streamFactory->createStream(json_encode(
                ['query' => $query, 'variables' => (object) $variables],
                \JSON_THROW_ON_ERROR,
            )));

        if ($this->token !== null) {
            // The API expects the bare token, without a "Bearer" prefix.
            $request = $request->withHeader('Authorization', $this->token);
        }

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new TransportException('Could not reach SensCritique: ' . $e->getMessage(), previous: $e);
        }

        // GraphQL validation errors come with a 400 and a regular GraphQL body.
        $payload = json_decode((string) $response->getBody(), true);

        if (\is_array($payload) && !empty($payload['errors'])) {
            throw GraphQLException::fromErrors($payload['errors']);
        }

        if ($response->getStatusCode() !== 200 || !\is_array($payload) || !\is_array($payload['data'] ?? null)) {
            throw new TransportException(
                \sprintf('Unexpected response from SensCritique (HTTP %d)', $response->getStatusCode()),
                $response->getStatusCode(),
            );
        }

        return $payload['data'];
    }
}
