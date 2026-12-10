<?php

namespace App\MyTel\Support;

use Illuminate\Validation\ValidationException;

/**
 * Server-side request forgery protection for outbound webhooks.
 *
 * A webhook URL is chosen by an organization administrator, not by the platform, so it
 * may point at the console's own network: the cloud metadata service, an intranet host,
 * the console itself. The host is resolved here and every address it resolves to must be
 * public — loopback, private, link-local, carrier-grade NAT, multicast and the reserved
 * ranges are refused, in IPv4 and in IPv6, including addresses carried inside IPv6
 * (IPv4-mapped, NAT64 and 6to4). A name that resolves to nothing is refused as well.
 *
 * config('mytel.webhooks.allow_private_networks') turns the range check off for an
 * installation whose receivers genuinely are on a private network. The default is off.
 */
final class SsrfGuard
{
    /** IPv4 ranges nobody may point a webhook at, in CIDR notation. */
    private const IPV4_DENIED = [
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16',
        '172.16.0.0/12', '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16',
        '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
    ];

    /**
     * IPv6: only global unicast space (2000::/3) can be public, minus the blocks IETF
     * holds for special purposes (Teredo, ORCHID, benchmarking), documentation, and 6to4,
     * whose embedded IPv4 address is checked on its own below.
     */
    private const IPV6_GLOBAL_UNICAST = '2000::/3';

    private const IPV6_DENIED = ['2001::/23', '2001:db8::/32', '3fff::/20'];

    public static function privateNetworksAllowed(): bool
    {
        return (bool) config('mytel.webhooks.allow_private_networks', false);
    }

    /**
     * Validate a webhook URL: scheme, host and resolved addresses.
     *
     * @return list<string> The addresses the host resolves to, for pinning the connection.
     *
     * @throws ValidationException With the reason on the `url` key.
     */
    public static function resolve(string $url): array
    {
        $refuse = fn (string $reason): never => throw ValidationException::withMessages([
            'url' => $reason,
        ]);

        $parts = parse_url(trim($url));

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            $refuse(__('mytel.error_webhook_url_invalid'));
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            $refuse(__('mytel.error_webhook_url_scheme'));
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            $refuse(__('mytel.error_webhook_url_invalid'));
        }

        $host = strtolower(rtrim(trim($parts['host'], '[]'), '.'));

        if ($host === '') {
            $refuse(__('mytel.error_webhook_url_invalid'));
        }

        $addresses = self::addresses($host);

        if ($addresses === []) {
            $refuse(__('mytel.error_webhook_host_unresolved'));
        }

        if (! self::privateNetworksAllowed()) {
            foreach ($addresses as $address) {
                if (! self::isPublic($address)) {
                    $refuse(__('mytel.error_webhook_host_private'));
                }
            }
        }

        return $addresses;
    }

    /**
     * Is this address one a webhook may be sent to? Literal IPv4 and IPv6 only; names
     * are resolved first, so an address in an unusual notation (decimal, octal, hex)
     * arrives here in the form the resolver normalized it to.
     */
    public static function isPublic(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            foreach (self::IPV4_DENIED as $range) {
                if (self::inRange($address, $range)) {
                    return false;
                }
            }

            return true;
        }

        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            return false;
        }

        $packed = inet_pton($address);

        if (self::inRange($address, '::ffff:0:0/96') || self::inRange($address, '64:ff9b::/96')) {
            return self::isPublic(inet_ntop(substr($packed, 12, 4)));
        }

        if (! self::inRange($address, self::IPV6_GLOBAL_UNICAST)) {
            return false;
        }

        if (self::inRange($address, '2002::/16')) {
            return self::isPublic(inet_ntop(substr($packed, 2, 4)));
        }

        foreach (self::IPV6_DENIED as $range) {
            if (self::inRange($address, $range)) {
                return false;
            }
        }

        return true;
    }

    /** Is the address inside the CIDR range? Both must be of the same IP family. */
    public static function inRange(string $address, string $range): bool
    {
        $addressPacked = inet_pton($address);

        if ($addressPacked === false) {
            return false;
        }

        [$base, $bits] = explode('/', $range, 2);
        $basePacked = inet_pton($base);

        if ($basePacked === false) {
            return false;
        }

        $bits = (int) $bits;
        $total = strlen($basePacked) * 8;

        if (strlen($basePacked) !== strlen($addressPacked) || $bits < 0 || $bits > $total) {
            return false;
        }

        // Compare the leading bits without unpacking: whole bytes first, then the remainder.
        $wholeBytes = intdiv($bits, 8);
        $remainingBits = $bits % 8;

        if ($wholeBytes > 0 && substr($addressPacked, 0, $wholeBytes) !== substr($basePacked, 0, $wholeBytes)) {
            return false;
        }

        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return ((ord($addressPacked[$wholeBytes]) ^ ord($basePacked[$wholeBytes])) & $mask) === 0;
    }

    /**
     * Every address the host resolves to. An IP literal is returned as it is.
     *
     * @return list<string>
     */
    private static function addresses(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [strtolower($host)];
        }

        $addresses = [];

        foreach ((array) gethostbynamel($host) as $address) {
            if (is_string($address)) {
                $addresses[] = $address;
            }
        }

        $records = dns_get_record($host, DNS_AAAA);

        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $addresses[] = strtolower($record['ipv6']);
                }
            }
        }

        return array_values(array_unique($addresses));
    }
}
