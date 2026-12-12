<?php

declare(strict_types=1);

namespace Osmium\Services\Mailchimp\Models;

/**
 * Adds a contact to a Mailchimp audience through the Marketing API (PUT, so a repeat signup is not an error).
 * Plain curl, so there is no SDK to install.
 */
class MailchimpContacts
{
    /**
     * The member address. Merge validation is skipped so that an audience with required fields (such as a first
     * name) still accepts a form that does not ask for them.
     */
    public static function memberUrl(string $dataCentre, string $audienceId, string $email): string
    {
        $lowerCaseEmail = \strtolower($email);
        $hash = \md5($lowerCaseEmail);
        $audience = \rawurlencode($audienceId);

        return "https://{$dataCentre}.api.mailchimp.com/3.0/lists/{$audience}/members/{$hash}?skip_merge_validation=true";
    }

    /**
     * The request body. status_if_new only applies to a new contact, so an existing one keeps its status.
     *
     * @return array{email_address: string, status_if_new: string, merge_fields?: array{FNAME: string}}
     */
    public static function payload(string $email, string $name, bool $doubleOptIn): array
    {
        $payload = ['email_address' => $email, 'status_if_new' => $doubleOptIn ? 'pending' : 'subscribed'];

        $hasName = $name !== '';
        if ($hasName) $payload['merge_fields'] = ['FNAME' => $name];

        return $payload;
    }

    /**
     * Someone who left and has signed up again must confirm by email: they are never switched back on silently.
     */
    public static function needsReconfirmation(string $status): bool
    {
        return \in_array($status, ['unsubscribed', 'archived'], true);
    }

    /**
     * @return array{success: bool, confirm?: bool, error?: string} confirm is true when an email must be clicked
     */
    public static function subscribe(string $email, string $name): array
    {
        try {
            $doubleOptIn = !empty(MailchimpConfig::get()->doubleOptIn);
            $payload = self::payload(email: $email, name: $name, doubleOptIn: $doubleOptIn);
            $status = self::put(email: $email, payload: $payload);

            $left = self::needsReconfirmation($status);
            if ($left) $status = self::put(email: $email, payload: [...$payload, 'status' => 'pending']);

            $bounced = $status === 'cleaned'; // Mailchimp will not email this address again
            if ($bounced) return ['success' => false, 'error' => 'The address is marked as cleaned in Mailchimp'];

            return ['success' => true, 'confirm' => $status === 'pending'];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return string The contact's status after the call
     * @param array{email_address: string, status_if_new: string, merge_fields?: array{FNAME: string}} $payload
     */
    private static function put(string $email, array $payload): string
    {
        $config = MailchimpConfig::get();
        $dataCentre = MailchimpConfig::dataCentre((string) $config->apiKey);
        $url = self::memberUrl(dataCentre: $dataCentre, audienceId: (string) $config->audienceId, email: $email);
        $json = \json_encode($payload);

        $ch = \curl_init($url);
        /** @var array<int, mixed> $options */
        $options = [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_USERPWD => 'osmium:' . $config->apiKey,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ];
        \curl_setopt_array($ch, $options);
        $response = (string) \curl_exec($ch);
        $curlError = \curl_error($ch);
        $httpCode = \curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($curlError) throw new \RuntimeException("Mailchimp curl error: {$curlError}");

        return self::readStatus(response: $response, httpCode: $httpCode);
    }

    private static function readStatus(string $response, int $httpCode): string
    {
        $decoded = \json_decode(json: $response, associative: true);
        $failed = $httpCode < 200 || $httpCode >= 300;
        if (!$failed) return (string) ($decoded['status'] ?? '');

        $error = $decoded['detail'] ?? "HTTP {$httpCode}";
        throw new \RuntimeException("Mailchimp signup failed ({$httpCode}): {$error}");
    }
}
