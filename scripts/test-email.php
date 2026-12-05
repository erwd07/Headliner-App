<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/email.php';
function email_expect(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
putenv('RESEND_API_KEY=test-key-not-real');
putenv('HEADLINER_EMAIL_FROM=The Campus Headliner <headliner@example.com>');
$notice = ['id' => 123, 'recipient' => 'applicant@example.com', 'title' => 'Interview', 'message' => 'Tomorrow at 10 AM PHT.'];
$request = email_request($notice);
email_expect($request['body']['from'] === 'The Campus Headliner <headliner@example.com>', 'Sender invalid');
email_expect($request['body']['to'] === ['applicant@example.com'] && str_contains($request['body']['text'], $notice['message']), 'Recipient or message lost');
email_expect($request['url'] === 'https://api.resend.com/emails' && in_array('Idempotency-Key: headliner-notice-123', $request['headers'], true), 'Resend compatibility failed');
putenv('HEADLINER_EMAIL_FROM=invalid');
try { email_request($notice); throw new Exception('Invalid sender accepted'); } catch (RuntimeException $e) {}
putenv('RESEND_API_KEY');
try { email_settings(); throw new Exception('Missing API key accepted'); } catch (RuntimeException $e) {}
email_check_response('{"messageId":"test"}', 201);
try { email_check_response('{}', 429); throw new Exception('Rate limit accepted'); } catch (EmailRateLimitException $e) {}
foreach ([0, 400, 401, 500] as $status) {
    try { email_check_response(false, $status); throw new Exception('Provider error accepted'); } catch (RuntimeException $e) {}
}
echo "Passed: Resend sender, recipient, message and idempotency mapping; invalid configuration; provider success, failure and rate limits. No network requests made.\n";
