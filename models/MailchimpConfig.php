<?php

declare(strict_types=1);

namespace Osmium\Services\Mailchimp\Models;

/**
 * Mailchimp configuration, file-based (app/config/services/mailchimp.json.php) like the other services.
 */
class MailchimpConfig
{
    /** @var \stdClass|null */
    private static ?object $config = null;
    private static string $configPath = 'app/config/services/mailchimp.json.php';

    /** @return \stdClass */
    public static function get(): object
    {
        $cachedConfig = self::$config;
        $configLoaded = $cachedConfig !== null;
        if ($configLoaded) return $cachedConfig;

        $defaults = self::defaults();
        $stored = self::stored();
        self::$config = (object) \array_merge($defaults, $stored);

        return self::$config;
    }

    public static function clearCache(): void
    {
        self::$config = null;
    }

    /**
     * Can signups be taken right now - switched on, with a usable API key and an audience to add them to.
     */
    public static function isNewsletterReady(): bool
    {
        $config = self::get();
        $hasDataCentre = self::dataCentre((string) $config->apiKey) !== '';
        $hasAudience = (string) $config->audienceId !== '';

        return !empty($config->newsletterEnabled) && $hasDataCentre && $hasAudience;
    }

    /**
     * The data centre named at the end of an API key ("...-us21" gives "us21"), or '' when there is none.
     */
    public static function dataCentre(string $apiKey): string
    {
        $found = \preg_match(pattern: '/-([a-z]+[0-9]+)$/', subject: $apiKey, matches: $matches);

        return $found ? $matches[1] : '';
    }

    /** @return array<string, mixed> */
    private static function stored(): array
    {
        $exists = \file_exists(self::$configPath);
        if (!$exists) return [];

        $content = (string) \file_get_contents(self::$configPath);
        $jsonStart = \strpos(haystack: $content, needle: '{');
        $noJsonFound = $jsonStart === false;
        if ($noJsonFound) return [];

        $json = \substr(string: $content, offset: $jsonStart);
        $decoded = \json_decode(json: $json, associative: true);

        return $decoded['mailchimp'] ?? [];
    }

    /** @return array{apiKey: string, newsletterEnabled: bool, audienceId: string, doubleOptIn: bool, requireConsent: bool, botCheck: bool} */
    private static function defaults(): array
    {
        return [
            'apiKey' => '',
            'newsletterEnabled' => false,
            'audienceId' => '',
            'doubleOptIn' => false,
            'requireConsent' => true,
            'botCheck' => true,
        ];
    }
}
