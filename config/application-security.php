<?php

function application_csrf_valid($submitted, $expected): bool {
    return is_string($submitted) && is_string($expected) && strlen($expected) === 64 && hash_equals($expected, $submitted);
}

function application_text(array $input, string $key, int $limit, array &$errors): string {
    $value = $input[$key] ?? '';
    if (!is_string($value) || strlen($value) > $limit || !preg_match('//u', $value) || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
        $errors[] = 'Invalid or oversized value for ' . str_replace('_', ' ', $key) . '.';
        return '';
    }
    return trim($value);
}

function application_facebook_url(string $value): bool {
    if (!filter_var($value, FILTER_VALIDATE_URL)) return false;
    $parts = parse_url($value);
    return $parts !== false
        && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        && in_array(strtolower($parts['host'] ?? ''), ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com'], true)
        && !isset($parts['user']) && !isset($parts['pass'])
        && !isset($parts['port']);
}

function application_upload_valid($file, int $limit): bool {
    if (!is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_OK
        || !is_string($file['tmp_name'] ?? null) || !is_string($file['name'] ?? null)
        || !is_int($file['size'] ?? null) || $file['size'] <= 0 || $file['size'] > $limit
        || !is_uploaded_file($file['tmp_name'])) return false;
    $size = filesize($file['tmp_name']);
    return $size !== false && $size > 0 && $size <= $limit;
}
