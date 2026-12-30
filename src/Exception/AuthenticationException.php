<?php

declare(strict_types=1);

namespace SensCritique\Exception;

/**
 * Wrong credentials, or missing or expired session.
 */
final class AuthenticationException extends GraphQLException {}
