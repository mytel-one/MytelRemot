<?php

namespace App\MyTel\Support;

use App\MyTel\Models\Webhook;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Delivers one webhook: a JSON POST, signed so the receiver can prove it came from the
 * organization's secret and is not a replayed delivery.
 *
 * Signature: HMAC-SHA256 with the webhook secret over "<timestamp>.<body>", sent as
 * `X-MyTel-Signature: sha256=<hex>` next to `X-MyTel-Timestamp` (Unix seconds). A
 * receiver recomputes the HMAC over the timestamp it received and the raw request body,
 * compares with a constant-time function, and rejects timestamps too far from its clock.
 *
 * The connection is pinned to the addresses SsrfGuard approved, so a name cannot resolve
 * to an internal address between the check and the request. Redirects are not followed.
 * A delivery never throws: the outcome is returned, and recorded on the webhook.
 */
class WebhookDelivery
{
    /** Event name of a delivery sent from the console to try a webhook. */
    public const TEST_EVENT = 'ping';

    /** Seconds without a response before a delivery is abandoned. */
    public const TIMEOUT_SECONDS = 5;

    public static function timeout(): int
    {
        return min(10, max(1, (int) config('mytel.webhooks.timeout', self::TIMEOUT_SECONDS)));
    }

    /** @return array{0: string, 1: string} The timestamp and the signature header value. */
    public static function signature(string $secret, string $body): array
    {
        $timestamp = (string) time();

        return [$timestamp, 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $secret)];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, status: ?int, error: ?string, delivery: string, duration_ms: int}
     */
    public function send(Webhook $webhook, string $event, array $data): array
    {
        $started = microtime(true);
        $result = ['ok' => false, 'status' => null, 'error' => null, 'delivery' => (string) Str::uuid(), 'duration_ms' => 0];

        try {
            $addresses = SsrfGuard::resolve((string) $webhook->url);

            $body = json_encode([
                'event' => $event,
                'created_at' => now()->toIso8601String(),
                'organization' => [
                    'id' => $webhook->organization_id === null ? null : (int) $webhook->organization_id,
                    'slug' => (string) ($webhook->organization?->slug ?? ''),
                ],
                'data' => $data,
            ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            [$timestamp, $signature] = self::signature((string) $webhook->secret, $body);

            // The configured product name, so a receiver can tell the installation apart.
            $product = Str::slug((string) config('brand.name', 'MyTel Remote')) ?: 'mytel-remote';

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'User-Agent' => $product.'-webhook/1.0',
                'X-MyTel-Event' => $event,
                'X-MyTel-Delivery' => $result['delivery'],
                'X-MyTel-Timestamp' => $timestamp,
                'X-MyTel-Signature' => $signature,
            ])
                ->withBody($body, 'application/json')
                ->timeout(self::timeout())
                ->connectTimeout(self::timeout())
                ->withoutRedirecting()
                ->withOptions(['curl' => [CURLOPT_RESOLVE => $this->pinning((string) $webhook->url, $addresses)]])
                ->post((string) $webhook->url);

            $result['status'] = $response->status();
            $result['ok'] = $response->successful();
            $result['error'] = $result['ok'] ? null : 'HTTP '.$response->status();
        } catch (ValidationException $exception) {
            $result['error'] = implode(' ', $exception->errors()['url'] ?? [__('mytel.error_webhook_url_invalid')]);
        } catch (\Throwable $exception) {
            $result['error'] = $exception instanceof ConnectionException
                ? __('mytel.error_webhook_unreachable')
                : class_basename($exception).': '.Str::limit($exception->getMessage(), 300);
        }

        Webhook::withoutGlobalScopes()->whereKey($webhook->getKey())->update([
            'last_delivery_at' => now(),
            'last_status' => $result['status'],
            'last_error' => $result['error'] === null ? null : Str::limit($result['error'], 500),
        ]);

        $result['duration_ms'] = (int) round((microtime(true) - $started) * 1000);

        return $result;
    }

    /**
     * curl resolve entries that tie the URL's host to the approved addresses. An address
     * written into the URL needs none: there is no name to answer differently.
     *
     * @param  list<string>  $addresses
     * @return list<string>
     */
    private function pinning(string $url, array $addresses): array
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '' || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false) {
            return [];
        }

        $port = parse_url($url, PHP_URL_PORT) ?: (parse_url($url, PHP_URL_SCHEME) === 'https' ? 443 : 80);

        return array_map(
            fn (string $address) => $host.':'.$port.':'.(str_contains($address, ':') ? '['.$address.']' : $address),
            $addresses,
        );
    }
}
