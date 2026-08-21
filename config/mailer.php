<?php

function sendPasswordResetEmail(string $recipientEmail, string $recipientName, string $resetUrl): bool {
    $apiKey = getenv('ZAMSTAY_BREVO_API_KEY');
    $senderEmail = getenv('ZAMSTAY_BREVO_SENDER_EMAIL') ?: 'milimomoya031@gmail.com';
    $senderName = getenv('ZAMSTAY_BREVO_SENDER_NAME') ?: 'ZAMSTAY';

    if (!$apiKey) {
        error_log('ZAMSTAY email is not configured: set ZAMSTAY_BREVO_API_KEY.');
        return false;
    }

    $safeName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
    $payload = [
        'sender' => ['name' => $senderName, 'email' => $senderEmail],
        'to' => [['email' => $recipientEmail, 'name' => $recipientName]],
        'subject' => 'Reset your ZAMSTAY password',
        'htmlContent' => "<html><body><p>Hello {$safeName},</p><p>Use the link below to reset your ZAMSTAY password. It expires in one hour.</p><p><a href=\"{$safeUrl}\">Reset my password</a></p><p>If you did not request this, you can safely ignore this email.</p></body></html>",
        'textContent' => "Hello {$recipientName},\n\nReset your ZAMSTAY password: {$resetUrl}\n\nThis link expires in one hour. If you did not request it, you can ignore this email.",
    ];

    $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
    $status = 0;
    $error = '';
    if (function_exists('curl_init')) {
        $curl = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['accept: application/json', 'api-key: ' . $apiKey, 'content-type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
    } else {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "accept: application/json\r\napi-key: {$apiKey}\r\ncontent-type: application/json\r\n",
            'content' => $body,
            'timeout' => 20,
            'ignore_errors' => true,
        ]]);
        $response = @file_get_contents('https://api.brevo.com/v3/smtp/email', false, $context);
        $headers = $http_response_header ?? [];
        if (isset($headers[0]) && preg_match('/\\s(\\d{3})\\s/', $headers[0], $matches)) {
            $status = (int) $matches[1];
        }
        $error = $response === false ? (error_get_last()['message'] ?? 'HTTPS request failed') : '';
    }

    if ($status >= 200 && $status < 300) {
        $messageId = json_decode((string) $response, true)['messageId'] ?? 'unknown';
        error_log('ZAMSTAY password-reset email queued: ' . $messageId);
        return true;
    }

    error_log('ZAMSTAY Brevo email error (' . $status . '): ' . $error);
    return false;
}
