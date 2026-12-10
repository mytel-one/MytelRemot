<?php

/*
 * SsrfGuard's address table, checked without the application: these are plain
 * functions of an address string. Public addresses here are arbitrary routable
 * ones; what matters is which side of each range boundary they fall on.
 */

use App\MyTel\Support\SsrfGuard;

it('tells the addresses a webhook may reach from the ones it must never reach', function (string $address, bool $public) {
    expect(SsrfGuard::isPublic($address))->toBe($public);
})->with([
    'public IPv4' => ['11.0.0.1', true],
    'public IPv4, just past carrier-grade NAT' => ['100.128.0.1', true],
    'public IPv6' => ['2001:200::1', true],
    'unspecified' => ['0.0.0.0', false],
    'this network' => ['0.1.2.3', false],
    'IPv4 loopback' => ['127.0.0.1', false],
    'IPv4 loopback, top of the range' => ['127.255.255.254', false],
    'private, 10/8' => ['10.255.255.255', false],
    'private, 172.16/12, first' => ['172.16.0.0', false],
    'private, 172.16/12, last' => ['172.31.255.255', false],
    'just outside 172.16/12' => ['172.32.0.1', true],
    'private, 192.168/16' => ['192.168.0.1', false],
    'link-local' => ['169.254.1.1', false],
    'carrier-grade NAT' => ['100.64.0.1', false],
    'carrier-grade NAT, last' => ['100.127.255.255', false],
    'benchmarking' => ['198.18.0.1', false],
    'multicast' => ['224.0.0.1', false],
    'reserved' => ['240.0.0.1', false],
    'broadcast' => ['255.255.255.255', false],
    'IPv6 loopback' => ['::1', false],
    'IPv6 unspecified' => ['::', false],
    'IPv4-mapped loopback' => ['::ffff:127.0.0.1', false],
    'IPv4-mapped public' => ['::ffff:11.0.0.1', true],
    'NAT64 of a private address' => ['64:ff9b::a00:1', false],
    '6to4 of a private address' => ['2002:c0a8:101::', false],
    '6to4 of a public address' => ['2002:b00:1::', true],
    'IPv6 unique local' => ['fd00::1', false],
    'IPv6 link-local' => ['fe80::1', false],
    'IPv6 multicast' => ['ff02::1', false],
    'IPv6 documentation' => ['2001:db8::1', false],
    'IPv6 Teredo' => ['2001::1', false],
    'IPv6 ORCHID' => ['2001:10::1', false],
    'not an address' => ['example.com', false],
    'nothing' => ['', false],
]);

it('matches an address against a range by the leading bits only', function () {
    expect(SsrfGuard::inRange('10.1.2.3', '10.0.0.0/8'))->toBeTrue()
        ->and(SsrfGuard::inRange('11.1.2.3', '10.0.0.0/8'))->toBeFalse()
        ->and(SsrfGuard::inRange('192.168.1.1', '192.168.0.0/16'))->toBeTrue()
        ->and(SsrfGuard::inRange('192.167.1.1', '192.168.0.0/16'))->toBeFalse()
        ->and(SsrfGuard::inRange('2001:db8::1', '2001::/23'))->toBeFalse()
        ->and(SsrfGuard::inRange('2001::1', '2001::/23'))->toBeTrue()
        ->and(SsrfGuard::inRange('172.16.0.1', '172.16.0.0/12'))->toBeTrue()
        // A range of the other family never matches.
        ->and(SsrfGuard::inRange('::1', '127.0.0.0/8'))->toBeFalse()
        ->and(SsrfGuard::inRange('nonsense', '10.0.0.0/8'))->toBeFalse();
});
