<?php

namespace SmartDeleteManager\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shared CSV parsing, delimiter detection, and URL normalization helper.
 */
class CsvHelper {

    const MAX_FILE_BYTES = 2097152; // 2 MB
    const MAX_ROWS       = 2000;

    /**
     * Validate and read an uploaded CSV file from $_FILES.
     *
     * @param array $file Uploaded file entry from $_FILES.
     * @return array|WP_Error ['content' => string] on success.
     */
    public static function read_uploaded_file($file) {
        if (!is_array($file) || empty($file['tmp_name']) || !isset($file['error'])) {
            return new \WP_Error('fsdm_csv_missing', __('Please select a CSV file to upload.', 'flux360-precision-delete'));
        }

        if (UPLOAD_ERR_OK !== intval($file['error'])) {
            return new \WP_Error('fsdm_csv_upload_err', __('File upload failed. Please try again.', 'flux360-precision-delete'));
        }

        $name = isset($file['name']) ? sanitize_file_name((string) $file['name']) : '';
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            return new \WP_Error('fsdm_csv_ext', __('Invalid file type. Please upload a .csv file.', 'flux360-precision-delete'));
        }

        $size = isset($file['size']) ? intval($file['size']) : 0;
        if ($size <= 0) {
            return new \WP_Error('fsdm_csv_empty', __('The uploaded CSV file is empty.', 'flux360-precision-delete'));
        }
        if ($size > self::MAX_FILE_BYTES) {
            return new \WP_Error('fsdm_csv_size', __('CSV file exceeds the 2 MB limit.', 'flux360-precision-delete'));
        }

        $tmp_name = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp_name) && !defined('FSDM_ALLOW_LOCAL_CSV_TEST')) {
            return new \WP_Error('fsdm_csv_invalid_upload', __('Invalid uploaded file.', 'flux360-precision-delete'));
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        $content = file_get_contents($tmp_name);
        if (false === $content || '' === trim($content)) {
            return new \WP_Error('fsdm_csv_unreadable', __('Could not read the uploaded CSV file.', 'flux360-precision-delete'));
        }

        return ['content' => $content];
    }

    /**
     * Strip UTF-8 BOM if present.
     *
     * @param string $content Raw file string.
     * @return string
     */
    public static function strip_utf8_bom($content) {
        if (0 === strncmp($content, "\xEF\xBB\xBF", 3)) {
            return substr($content, 3);
        }
        return $content;
    }

    /**
     * Detect delimiter (comma, semicolon, or tab) from the first non-empty line, respecting quotes.
     *
     * @param string $content UTF-8 CSV content (BOM stripped).
     * @return string
     */
    public static function detect_delimiter($content) {
        $lines = preg_split("/\r\n|\n|\r/", $content);
        $sample = '';
        if (is_array($lines)) {
            foreach ($lines as $line) {
                if ('' !== trim($line)) {
                    $sample = $line;
                    break;
                }
            }
        }

        if ('' === $sample) {
            return ',';
        }

        $counts = [',' => 0, ';' => 0, "\t" => 0];
        $in_quotes = false;
        $len = strlen($sample);
        for ($i = 0; $i < $len; $i++) {
            $ch = $sample[$i];
            if ('"' === $ch) {
                $in_quotes = !$in_quotes;
            } elseif (!$in_quotes && isset($counts[$ch])) {
                $counts[$ch]++;
            }
        }

        arsort($counts);
        $top_delim = key($counts);
        return ($counts[$top_delim] > 0) ? (string) $top_delim : ',';
    }

    /**
     * Parse raw CSV content into mapped rows for 'search' or 'redirects' mode.
     *
     * @param string $raw_content Raw CSV bytes.
     * @param string $mode 'search' or 'redirects'.
     * @return array ['rows' => array, 'delimiter' => string, 'has_header' => bool, 'truncated' => bool]
     */
    public static function parse_csv($raw_content, $mode = 'search') {
        $content   = self::strip_utf8_bom((string) $raw_content);
        $delimiter = self::detect_delimiter($content);

        $stream = fopen('php://temp', 'r+'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        if (!$stream) {
            return ['rows' => [], 'delimiter' => $delimiter, 'has_header' => false, 'truncated' => false];
        }

        fwrite($stream, $content); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
        rewind($stream);

        $raw_rows = [];
        // Explicit $escape arg keeps PHP 8.4+ free of deprecation warnings.
        while (($fields = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            if (!is_array($fields)) {
                continue;
            }
            $trimmed = array_map(static function ($v) {
                return trim((string) $v);
            }, $fields);
            if ('' === implode('', $trimmed)) {
                continue;
            }
            $raw_rows[] = $trimmed;
            if (count($raw_rows) > (self::MAX_ROWS + 1)) {
                break;
            }
        }
        fclose($stream); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

        if (empty($raw_rows)) {
            return ['rows' => [], 'delimiter' => $delimiter, 'has_header' => false, 'truncated' => false];
        }

        $col_map = self::detect_columns($raw_rows[0], $mode);
        if ($col_map['has_header']) {
            array_shift($raw_rows);
        }

        $truncated = count($raw_rows) > self::MAX_ROWS;
        if ($truncated) {
            $raw_rows = array_slice($raw_rows, 0, self::MAX_ROWS);
        }

        $mapped = [];
        $row_num = $col_map['has_header'] ? 2 : 1;
        foreach ($raw_rows as $cols) {
            $primary = isset($cols[$col_map['primary']]) ? trim($cols[$col_map['primary']]) : '';
            $target  = ($col_map['target'] >= 0 && isset($cols[$col_map['target']])) ? trim($cols[$col_map['target']]) : '';

            $mapped[] = [
                'row'     => $row_num,
                'primary' => $primary,
                'target'  => $target,
            ];
            $row_num++;
        }

        return [
            'rows'       => $mapped,
            'delimiter'  => $delimiter,
            'has_header' => $col_map['has_header'],
            'truncated'  => $truncated,
        ];
    }

    /**
     * Detect header columns or fallback to positional indices (0 and 1).
     *
     * @param array  $first_row First non-empty CSV row.
     * @param string $mode 'search' or 'redirects'.
     * @return array ['has_header' => bool, 'primary' => int, 'target' => int]
     */
    private static function detect_columns($first_row, $mode) {
        $primary_aliases = ('redirects' === $mode)
            ? ['source_url', 'source', 'old_url', 'from', 'from_url', 'url', 'identifier']
            : ['identifier', 'sku', 'title', 'name', 'url', 'source', 'source_url', 'product', 'post', 'item'];

        $target_aliases = ('redirects' === $mode)
            ? ['target_url', 'target', 'redirect_url', 'redirect', 'destination', 'to', 'to_url', 'new_url']
            : ['redirect_url', 'redirect', 'target_url', 'target', 'destination', '301', 'new_url'];

        $normalized = array_map(static function ($header) {
            $clean = strtolower(trim((string) $header));
            $clean = preg_replace('/[^a-z0-9]+/', '_', $clean);
            return trim((string) $clean, '_');
        }, $first_row);

        $primary_idx = -1;
        $target_idx  = -1;

        foreach ($primary_aliases as $alias) {
            $found = array_search($alias, $normalized, true);
            if (false !== $found) {
                $primary_idx = intval($found);
                break;
            }
        }

        foreach ($target_aliases as $alias) {
            $found = array_search($alias, $normalized, true);
            if (false !== $found && intval($found) !== $primary_idx) {
                $target_idx = intval($found);
                break;
            }
        }

        if ($primary_idx >= 0 || $target_idx >= 0) {
            return [
                'has_header' => true,
                'primary'    => ($primary_idx >= 0) ? $primary_idx : 0,
                'target'     => $target_idx,
            ];
        }

        return [
            'has_header' => false,
            'primary'    => 0,
            'target'     => (count($first_row) > 1) ? 1 : -1,
        ];
    }

    /**
     * Normalize and strictly validate a redirect URL (supports root-relative '/path' and http/https URLs).
     *
     * @param string $raw_url Raw URL string.
     * @return string Normalized valid URL, or '' if invalid/empty.
     */
    public static function normalize_redirect_url($raw_url) {
        $url = trim(sanitize_text_field((string) $raw_url));
        if ('' === $url) {
            return '';
        }

        // Convert root-relative paths ('/category/sofas/') to full home_url, rejecting '//host' protocol-relative bypasses.
        if (0 === strpos($url, '/') && 0 !== strpos($url, '//')) {
            $url = home_url($url);
        }

        $scheme = wp_parse_url($url, PHP_URL_SCHEME);
        if (!in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
            return '';
        }

        $url = esc_url_raw($url);
        if ('' === $url || empty(wp_parse_url($url, PHP_URL_HOST))) {
            return '';
        }

        return $url;
    }
}
