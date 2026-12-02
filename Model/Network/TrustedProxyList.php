<?php
/**
 * Copyright © MageMe. All rights reserved.
 * See LICENSE for license terms, or https://mageme.com/license.
 */

declare(strict_types=1);

namespace MageMe\Core\Model\Network;

/**
 * A Trusted Proxies list as a store enters it: IPv4 and IPv6 addresses and CIDR ranges, separated by new lines,
 * spaces, commas or semicolons.
 */
class TrustedProxyList
{
    /**
     * @return string[] the valid entries; the others are left out
     */
    public static function entries(string $raw): array
    {
        $entries = preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter($entries, static fn(string $entry): bool => self::isValidEntry($entry)));
    }

    /**
     * @return array<int, array{int, string}> the line number (from 1) and the text of every entry that is neither an
     *     address nor a range
     */
    public static function errors(string $raw): array
    {
        $errors = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $index => $line) {
            foreach (preg_split('/[\s,;]+/', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $entry) {
                if (!self::isValidEntry($entry)) {
                    $errors[] = [$index + 1, $entry];
                }
            }
        }

        return $errors;
    }

    private static function isValidEntry(string $entry): bool
    {
        if (strpos($entry, '/') === false) {
            return filter_var($entry, FILTER_VALIDATE_IP) !== false;
        }
        [$network, $prefix] = explode('/', $entry, 2);
        if (filter_var($network, FILTER_VALIDATE_IP) === false || !ctype_digit($prefix)) {
            return false;
        }

        return (int)$prefix <= (strpos($network, ':') === false ? 32 : 128);
    }
}
