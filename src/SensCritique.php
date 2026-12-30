<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient;

use Xylis\SensCritiqueClient\Model\User;
use Xylis\SensCritiqueClient\Resource\Lists;
use Xylis\SensCritiqueClient\Resource\Products;
use Xylis\SensCritiqueClient\Resource\Reviews;
use Xylis\SensCritiqueClient\Resource\Users;

final readonly class SensCritique
{
    public Products $products;
    public Users $users;
    public Reviews $reviews;
    public Lists $lists;

    public function __construct(public Client $client = new Client())
    {
        $this->products = new Products($client);
        $this->users = new Users($client);
        $this->reviews = new Reviews($client);
        $this->lists = new Lists($client);
    }

    /**
     * Opens a session, and uses it for all subsequent calls.
     */
    public function login(string $email, #[\SensitiveParameter] string $password): Session
    {
        $data = $this->client->execute(
            'mutation($email: String!, $password: String!) {
                signInWithEmailAndPassword(email: $email, password: $password) {
                    me { ' . User::ME_FIELDS . ' }
                    userCookie { cookieRef dateExpiration }
                }
            }',
            ['email' => $email, 'password' => $password],
        )['signInWithEmailAndPassword'];

        $session = new Session(
            $data['userCookie']['cookieRef'],
            new \DateTimeImmutable($data['userCookie']['dateExpiration']),
            User::fromArray($data['me']),
        );
        $this->client->token = $session->token;

        return $session;
    }

    /**
     * Revokes the current session.
     */
    public function logout(): void
    {
        if ($this->client->token === null) {
            return;
        }

        $this->client->execute(
            'mutation($token: String!) { deactivateCookieRef(cookieRef: $token) }',
            ['token' => $this->client->token],
        );
        $this->client->token = null;
    }

    /**
     * The logged-in user, or null without a valid session.
     */
    public function me(): ?User
    {
        $me = $this->client->execute('{ me { ' . User::ME_FIELDS . ' } }')['me'];

        return $me === null ? null : User::fromArray($me);
    }
}
