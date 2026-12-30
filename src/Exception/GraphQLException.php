<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Exception;

class GraphQLException extends SensCritiqueException
{
    /**
     * @param list<array<string, mixed>> $errors
     */
    final public function __construct(public readonly array $errors)
    {
        parent::__construct(implode('; ', array_map(
            static fn (array $error): string => (string) ($error['message'] ?? 'Unknown GraphQL error'),
            $errors,
        )));
    }

    /**
     * @param list<array<string, mixed>> $errors
     */
    public static function fromErrors(array $errors): self
    {
        foreach ($errors as $error) {
            $code = (string) ($error['extensions']['code'] ?? '');

            if (
                str_starts_with($code, 'auth/')
                || \in_array($code, ['UNAUTHENTICATED', 'api/invalid-token', 'api/missing-token'], true)
            ) {
                return new AuthenticationException($errors);
            }
        }

        return new self($errors);
    }
}
