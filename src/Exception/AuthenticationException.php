<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Exception;

/**
 * Wrong credentials, or missing or expired session.
 */
final class AuthenticationException extends GraphQLException {}
