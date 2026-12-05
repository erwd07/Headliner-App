<?php
class EmailRateLimitException extends RuntimeException {}

function email_settings(): array {
    $key = getenv('RESEND_API_KEY');
    $from = getenv('HEADLINER_EMAIL_FROM');
    if (!$key || !$from) throw new RuntimeException('Email API is not configured.');
    $address = trim($from);
    if (preg_match('/^([^<>]+)<([^<>]+)>$/', $address, $match)) {
        $address = trim($match[2]);
    }
    if (!filter_var($address, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $from . $key)) throw new RuntimeException('Enter a valid verified sender email.');
    return compact('key', 'from');
}

function email_request(array $notice): array {
    $settings = email_settings();
    if (!filter_var($notice['recipient'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Applicant email is unavailable or invalid.');
    $subject = 'The Campus Headliner — ' . $notice['title'];
    $text = $notice['message'] . "\n\nSign in to the Campus Headliner applicant portal to view your application.\nSLSU Sogod Campus";
    $safeTitle = htmlspecialchars($notice['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMessage = nl2br(htmlspecialchars($notice['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    $html = '<div style="background:#f5f7fb;padding:32px;font-family:Arial,sans-serif;color:#0f172a">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:auto;background:#fff;border-radius:12px;overflow:hidden">'
        . '<tr><td style="background:#0b1f3a;padding:24px 32px;color:#fff;font-size:18px;font-weight:700">The Campus Headliner</td></tr>'
        . '<tr><td style="padding:32px"><h1 style="margin:0 0 16px;font-size:24px;color:#0b1f3a">' . $safeTitle . '</h1>'
        . '<div style="font-size:15px;line-height:1.7">' . $safeMessage . '</div>'
        . '<p style="margin:28px 0 0;font-size:13px;color:#64748b">Sign in to the Campus Headliner applicant portal to view your application.</p>'
        . '<p style="margin:24px 0 0;font-size:12px;color:#64748b">Southern Leyte State University — Sogod Campus</p></td></tr></table></div>';
    return ['url' => 'https://api.resend.com/emails',
        'headers' => ['Authorization: Bearer ' . $settings['key'], 'Content-Type: application/json', 'Idempotency-Key: headliner-notice-' . $notice['id']],
        'body' => ['from' => $settings['from'], 'to' => [$notice['recipient']], 'subject' => $subject, 'text' => $text, 'html' => $html]];
}

function email_check_response($response, int $status): void {
    if ($status === 429) throw new EmailRateLimitException('Email provider rate limit reached. Delivery will retry on the next worker run.');
    if ($response === false || $status < 200 || $status >= 300) {
        throw new RuntimeException('Email provider request failed (HTTP ' . $status . ').');
    }
}

function email_send(array $notice): void {
    $data = email_request($notice);
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is required.');
    $request = curl_init($data['url']);
    curl_setopt_array($request, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => $data['headers'],
        CURLOPT_POSTFIELDS => json_encode($data['body'], JSON_THROW_ON_ERROR)]);
    $response = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
    curl_close($request);
    email_check_response($response, $status);
}
