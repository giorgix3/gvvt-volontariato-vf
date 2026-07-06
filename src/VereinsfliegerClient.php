<?php

declare(strict_types=1);

namespace Gvvt\Volontariato;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Typed HTTP client that wraps the Vereinsflieger REST API.
 *
 * Responsibilities:
 *   - Obtain and hold an access-token (via SignIn / SetToken).
 *   - Expose individual API operations as strongly-typed methods.
 *   - Never leak credentials into response objects.
 */
final class VereinsfliegerClient
{
    private string $accessToken = '';
    private readonly Client $http;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $appKey,
        private readonly int    $cid,
    ) {
        $this->http = new Client([
            'base_uri'        => $this->baseUrl,
            'timeout'         => 15.0,
            'verify'          => true,          // always verify TLS in production
            'allow_redirects' => true,
        ]);
    }

    // -------------------------------------------------------------------------
    // Authentication
    // -------------------------------------------------------------------------

    /**
     * Sign in with username / password.
     * The plain MD5 of the password is what the VF API expects.
     *
     * @throws \RuntimeException on HTTP error or failed sign-in
     */
    public function signIn(string $username, string $password): void
    {
        // Step 1 – retrieve a fresh access-token nonce
        $tokenData = $this->get('auth/accesstoken');
        $this->accessToken = (string) ($tokenData['accesstoken'] ?? '');

        if ($this->accessToken === '') {
            throw new \RuntimeException('Failed to retrieve access-token from Vereinsflieger.');
        }

        // Step 2 – authenticate (API expects plain MD5, not double-hashed)
        $passwordHash = md5($password);

        $result = $this->post('auth/signin', [
            'accesstoken' => $this->accessToken,
            'username'    => $username,
            'password'    => $passwordHash,
            'cid'         => $this->cid,
            'appkey'      => $this->appKey,
        ]);

        if (!isset($result['httpstatuscode']) || (int) $result['httpstatuscode'] !== 200) {
            $this->accessToken = '';
            throw new \RuntimeException('Vereinsflieger sign-in failed: invalid credentials.');
        }
    }

    /**
     * Validate and adopt an existing access-token (reuse from session).
     *
     * @throws \RuntimeException when the token is no longer valid
     */
    public function setToken(string $token): void
    {
        // Probe the token with a lightweight call
        $result = $this->post('auth/getuser', ['accesstoken' => $token]);

        if (!isset($result['uid'])) {
            throw new \RuntimeException('Provided access-token is expired or invalid.');
        }

        $this->accessToken = $token;
    }

    public function getToken(): string
    {
        return $this->accessToken;
    }

    public function signOut(): void
    {
        if ($this->accessToken === '') {
            return;
        }
        $this->delete('auth/signout/' . $this->accessToken, ['accesstoken' => $this->accessToken]);
        $this->accessToken = '';
    }

    // -------------------------------------------------------------------------
    // User / Member
    // -------------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function getMe(): array
    {
        $data = $this->post('auth/getuser', ['accesstoken' => $this->accessToken]);
        unset($data['httpstatuscode']);

        return $data;
    }

    /**
     * Returns a flat list of all club members.
     *
     * @return list<array<string, mixed>>
     */
    public function getMembers(): array
    {
        $data = $this->post('user/list', ['accesstoken' => $this->accessToken]);
        unset($data['httpstatuscode']);

        return array_values($data);
    }

    // -------------------------------------------------------------------------
    // Work-hours
    // -------------------------------------------------------------------------

    /**
     * Returns all work-hour categories indexed by their category id string.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getWorkHourCategories(): array
    {
        $data = $this->post('workhourcategories/list', ['accesstoken' => $this->accessToken]);
        unset($data['httpstatuscode']);

        $categories = [];
        foreach ($data as $item) {
            if (isset($item['category'])) {
                $categories[(string) $item['category']] = $item;
            }
        }

        return $categories;
    }

    /**
     * Returns work-hour records for a given user and calendar year.
     *
     * @return list<array<string, mixed>>
     */
    public function getWorkHoursForUser(int $uid, int $year): array
    {
        $data = $this->post('workhours/list/daterange', [
            'accesstoken' => $this->accessToken,
            'datefrom'    => "{$year}-01-01",
            'dateto'      => "{$year}-12-31",
        ]);

        unset($data['httpstatuscode']);

        return array_values(
            array_filter(
                $data,
                static fn (mixed $item): bool =>
                    is_array($item) && isset($item['uid']) && (int) $item['uid'] === $uid,
            )
        );
    }

    // -------------------------------------------------------------------------
    // Internal HTTP helpers
    // -------------------------------------------------------------------------

    /** @return array<string, mixed> */
    private function get(string $endpoint): array
    {
        return $this->request('GET', $endpoint);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function post(string $endpoint, array $data = []): array
    {
        return $this->request('POST', $endpoint, $data);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function delete(string $endpoint, array $data = []): array
    {
        return $this->request('DELETE', $endpoint, $data);
    }

    /**
     * @param array<string, mixed> $formParams
     * @return array<string, mixed>
     * @throws \RuntimeException
     */
    private function request(string $method, string $endpoint, array $formParams = []): array
    {
        try {
            $options = $method !== 'GET' && $formParams !== []
                ? ['form_params' => $formParams]
                : [];

            $response = $this->http->request($method, $endpoint, $options);
            /** @var array<string, mixed>|null $decoded */
            $decoded  = json_decode((string) $response->getBody(), associative: true);

            return is_array($decoded) ? $decoded : [];
        } catch (GuzzleException $e) {
            throw new \RuntimeException(
                "Vereinsflieger API error [{$method} {$endpoint}]: " . $e->getMessage(),
                (int) $e->getCode(),
                $e,
            );
        }
    }
}
