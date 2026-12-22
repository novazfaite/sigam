<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class Smtp2GoService
{
    public function send(array $to, string $subject, string $textBody, ?string $htmlBody = null): array
    {
        $payload = [
            "api_key"   => env("SMTP2GO_API_KEY"),
            "to"        => $to,
            "sender"    => env("SMTP2GO_SENDER"),
            "subject"   => $subject,
            "text_body" => $textBody,
        ];

        if (!empty($htmlBody)) {
            $payload["html_body"] = $htmlBody;
        }

        $resp = Http::timeout(20)->post("https://api.smtp2go.com/v3/email/send", $payload);

        return [
            "ok" => $resp->successful(),
            "status" => $resp->status(),
            "json" => $resp->json(),
        ];
    }
}
