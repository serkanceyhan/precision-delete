<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/** Parse and validate CSV mappings before any search or redirect write. */
class CsvRedirectImport {

    const MAX_BYTES = 262144;
    const MAX_ROWS = 200;

    public static function error($row, $message) {
        return new \InvalidArgumentException(sprintf(
            /* translators: 1: CSV logical row number, 2: validation message. */
            __('CSV row %1$d: %2$s', 'flux360-precision-delete'),
            $row,
            $message
        ));
    }

    /** @return array{rows: array, duplicates: int} Validated UTF-8 mappings. */
    public static function parse($csv) {
        if (!is_string($csv) || strlen($csv) > self::MAX_BYTES) {
            throw new \InvalidArgumentException(__('Choose a CSV file no larger than 256 KB.', 'flux360-precision-delete'));
        }
        if (0 === strpos($csv, "\xef\xbb\xbf")) {
            $csv = substr($csv, 3);
        }
        if (1 !== preg_match('//u', $csv) || false !== strpos($csv, "\0")) {
            throw new \InvalidArgumentException(__('Save the CSV as UTF-8 before importing.', 'flux360-precision-delete'));
        }

        $first_line = substr($csv, 0, strcspn($csv, "\r\n"));
        $names = [
            'identifier' => 'identifier', 'source_url' => 'identifier',
            'redirect_url' => 'target', 'target_url' => 'target', 'http_status' => 'status',
        ];
        $columns = null;
        foreach ([',', ';', "\t"] as $delimiter) {
            try {
                $header = self::records($first_line, $delimiter)[0] ?? [];
            } catch (\InvalidArgumentException $error) {
                continue;
            }
            $fields = [];
            foreach ($header as $index => $name) {
                $key = strtolower(str_replace(' ', '_', trim($name)));
                if (!isset($names[$key]) || isset($fields[$names[$key]])) {
                    continue 2;
                }
                $fields[$names[$key]] = $index;
            }
            if (isset($fields['identifier'])) {
                $columns = $fields;
                break;
            }
        }
        if (null === $columns) {
            throw self::error(1, __('Expected identifier and optional redirect_url headers, or a Redirect Manager export.', 'flux360-precision-delete'));
        }

        $records = self::records($csv, $delimiter, self::MAX_ROWS + 1);
        $rows = [];
        $duplicates = 0;
        foreach (array_slice($records, 1, null, true) as $index => $cells) {
            $row = $index + 1;
            if (count($cells) !== count($columns)) {
                throw self::error($row, __('Wrong number of CSV columns.', 'flux360-precision-delete'));
            }
            $identifier = trim($cells[$columns['identifier']]);
            $target = isset($columns['target']) ? trim($cells[$columns['target']]) : '';
            $status = isset($columns['status']) ? trim($cells[$columns['status']]) : '';
            if ('' === $identifier) {
                throw self::error($row, __('An identifier is required.', 'flux360-precision-delete'));
            }
            if ('' !== $status && '301' !== $status) {
                throw self::error($row, __('Only 301 rules can be imported.', 'flux360-precision-delete'));
            }
            if ('' !== $target) {
                $target = self::redirect_url($target);
                if ('' === $target) {
                    throw self::error($row, __('Invalid redirect target. Use an HTTP(S) URL or a site-relative path.', 'flux360-precision-delete'));
                }
            }

            $key = 'identifier:' . $identifier;
            if (isset($rows[$key])) {
                if ($rows[$key]['target'] !== $target) {
                    throw self::error($row, __('The identifier already has a different target in this file.', 'flux360-precision-delete'));
                }
                ++$duplicates;
                continue;
            }
            $rows[$key] = compact('identifier', 'target', 'row');
        }
        if (!$rows) {
            throw new \InvalidArgumentException(__('The CSV contains no mappings.', 'flux360-precision-delete'));
        }
        return ['rows' => array_values($rows), 'duplicates' => $duplicates];
    }

    /** Strict CSV scanning with doubled quotes and CR, LF or CRLF record endings. */
    private static function records($text, $delimiter, $limit = 2) {
        $rows = [];
        $offset = 0;
        $size = strlen($text);
        $boundaries = $delimiter . "\r\n\"";
        $row = 0;
        while ($offset < $size) {
            ++$row;
            if ($row > $limit) {
                throw self::error($row, __('Import at most 200 mappings per file.', 'flux360-precision-delete'));
            }
            $cells = [];
            do {
                if ('"' === ($text[$offset] ?? '')) {
                    $start = ++$offset;
                    $end = strpos($text, '"', $start);
                    while (false !== $end && '"' === ($text[$end + 1] ?? '')) {
                        $end = strpos($text, '"', $end + 2);
                    }
                    if (false === $end) {
                        throw self::error($row, __('Unclosed quoted CSV field.', 'flux360-precision-delete'));
                    }
                    $cells[] = str_replace('""', '"', substr($text, $start, $end - $start));
                    $offset = $end + 1;
                } else {
                    $length = $offset < $size ? strcspn($text, $boundaries, $offset) : 0;
                    $cells[] = substr($text, $offset, $length);
                    $offset += $length;
                }
                $next = $text[$offset] ?? '';
                if ('' !== $next && false === strpos($delimiter . "\r\n", $next)) {
                    throw self::error($row, __('Unexpected character in a CSV field.', 'flux360-precision-delete'));
                }
                if ($delimiter === $next) {
                    ++$offset;
                }
            } while ($delimiter === $next);

            if ([''] !== $cells) {
                $rows[$row - 1] = $cells;
            }
            if ("\r" === $next && "\n" === ($text[$offset + 1] ?? '')) {
                ++$offset;
            }
            ++$offset;
        }
        return $rows;
    }

    /** An explicit HTTP(S) address or a site-relative path. No request is made. */
    public static function redirect_url($value) {
        if (0 === strpos($value, '/') && 0 !== strpos($value, '//')) {
            $value = home_url($value);
        }
        if (1 !== preg_match('#^https?://[^\s\\\\]+$#iuD', $value)) {
            return '';
        }
        $url = esc_url_raw($value, ['http', 'https']);
        $parts = wp_parse_url($url);
        return !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) ? $url : '';
    }

    /** Normalize site paths to the same absolute form used by the 404 lookup. */
    public static function source_url($value) {
        $url = self::redirect_url($value);
        $parts = $url ? wp_parse_url($url) : [];
        $home = wp_parse_url(home_url('/'));
        if (!self::same_site($parts, $home) || isset($parts['query']) || isset($parts['fragment'])) {
            return '';
        }
        $path = self::normalize_path($parts['path'] ?? '/');
        $home_path = rtrim($home['path'] ?? '/', '/');
        if ($path !== $home_path && 0 !== strpos($path, $home_path . '/')) {
            return '';
        }
        return esc_url_raw(home_url('/' . ltrim(substr($path, strlen($home_path)), '/')), ['http', 'https']);
    }

    public static function same_site($parts, $home) {
        return !empty($parts['host']) && !empty($home['host'])
            && 0 === strcasecmp($parts['host'], $home['host'])
            && self::effective_port($parts) === self::effective_port($home);
    }

    private static function effective_port($parts) {
        return $parts['port'] ?? (0 === strcasecmp($parts['scheme'], 'https') ? 443 : 80);
    }

    /** Collapse the literal and percent-encoded dot segments normalized by browsers. */
    private static function normalize_path($path) {
        $parts = explode('/', substr($path, 1));
        $segments = [];
        $last = count($parts) - 1;
        foreach ($parts as $index => $part) {
            $dot = str_ireplace('%2e', '.', $part);
            if ('.' !== $dot && '..' !== $dot) {
                $segments[] = $part;
                continue;
            }
            if ('..' === $dot) {
                array_pop($segments);
            }
            if ($index === $last) {
                $segments[] = '';
            }
        }
        return '/' . implode('/', $segments);
    }

    /** Key the browser-normalized route, ignoring query and fragment on targets. */
    private static function route_key($url, $home) {
        $parts = wp_parse_url($url);
        if (!self::same_site($parts, $home)) {
            return null;
        }
        return rtrim(rawurldecode(self::normalize_path($parts['path'] ?? '/')), '/');
    }

    /** Walk only chains reachable from new rules; leave unrelated old rules alone. */
    private static function validate_chains($known, $new_rows, $home) {
        $visited = [];
        foreach ($new_rows as $start => $row) {
            $stack = [[$start, false]];
            while ($stack) {
                [$key, $leaving] = array_pop($stack);
                if ($leaving) {
                    $visited[$key] = true;
                    continue;
                }
                if (isset($visited[$key])) {
                    if (!$visited[$key]) {
                        throw self::error($row, __('This rule would lead to a redirect cycle.', 'flux360-precision-delete'));
                    }
                    continue;
                }
                $visited[$key] = false;
                $stack[] = [$key, true];
                foreach ($known[$key] ?? [] as $target) {
                    $next = self::route_key($target, $home);
                    if (null !== $next && isset($known[$next])) {
                        $stack[] = [$next, false];
                    }
                }
            }
        }
    }

    /** Compare existing paths and all incoming rules before preparing a write. */
    public static function plan($existing, $rules) {
        $home = wp_parse_url(home_url('/'));
        $known = [];
        foreach ($existing as $source => $target) {
            $normalized = self::source_url((string) $source);
            if ('' !== $normalized) {
                $key = self::route_key($normalized, $home);
                $known[$key][] = is_string($target) ? self::redirect_url($target) : '';
            }
        }
        $new = [];
        $new_rows = [];
        $duplicates = 0;
        foreach ($rules as $rule) {
            $source = self::source_url($rule['source']);
            $target = self::redirect_url($rule['target']);
            $row = $rule['row'];
            if ('' === $source || '' === $target) {
                throw self::error($row, __('A site source URL and a valid redirect target are required.', 'flux360-precision-delete'));
            }

            $key = self::route_key($source, $home);
            if (self::route_key($target, $home) === $key) {
                throw self::error($row, __('Source and target cannot point to the same path.', 'flux360-precision-delete'));
            }

            if (isset($known[$key])) {
                if ([$target] !== array_values(array_unique($known[$key]))) {
                    throw self::error($row, __('This source already has a different redirect target.', 'flux360-precision-delete'));
                }
                ++$duplicates;
                continue;
            }
            $known[$key] = [$target];
            $new[$source] = $target;
            $new_rows[$key] = $row;
        }
        self::validate_chains($known, $new_rows, $home);
        return ['rules' => $new, 'duplicates' => $duplicates];
    }
}
