<?php

declare(strict_types=1);

namespace Osmium\Services\Mailchimp\Models;

/**
 * A newsletter signup as the form sends it, checked. Free of the database and of Mailchimp.
 */
class NewsletterRequest
{
    /**
     * @param array{email?: mixed, name?: mixed, consent?: mixed} $input
     * @return array{status: string, email?: string, name?: string} status is ok, invalid (bad email) or no_consent
     */
    public static function parse(array $input, bool $requireConsent = true): array
    {
        $email = \trim((string) ($input['email'] ?? ''));
        $emailUsable = \filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        if (!$emailUsable) return ['status' => 'invalid'];

        $refused = $requireConsent && empty($input['consent']);
        if ($refused) return ['status' => 'no_consent'];

        $name = \trim((string) ($input['name'] ?? ''));

        return ['status' => 'ok', 'email' => $email, 'name' => $name];
    }
}
