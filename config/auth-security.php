<?php

function auth_text(array $input, string $key, int $limit): string {
    $value = $input[$key] ?? '';
    return is_string($value) && strlen($value) <= $limit && !str_contains($value, "\0") ? $value : '';
}

function auth_csrf_valid($value, $expected): bool {
    return is_string($value) && is_string($expected) && strlen($expected) === 64 && hash_equals($expected, $value);
}
