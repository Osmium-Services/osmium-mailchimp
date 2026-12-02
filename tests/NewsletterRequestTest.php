<?php

declare(strict_types=1);

namespace Tests\Services\Mailchimp;

use Osmium\Services\Mailchimp\Models\NewsletterRequest;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../models/NewsletterRequest.php';

/**
 * A newsletter signup as the form sends it.
 */
final class NewsletterRequestTest extends TestCase
{
    public function test_a_valid_email_with_consent_is_accepted(): void
    {
        $this->assertSame(
            ['status' => 'ok', 'email' => 'sam@example.com', 'name' => 'Sam'],
            NewsletterRequest::parse(['email' => ' sam@example.com ', 'name' => ' Sam ', 'consent' => '1']),
        );
    }

    public function test_a_bad_or_missing_email_is_invalid(): void
    {
        $this->assertSame(['status' => 'invalid'], NewsletterRequest::parse(['email' => 'not-an-email', 'consent' => '1']));
        $this->assertSame(['status' => 'invalid'], NewsletterRequest::parse(['consent' => '1']));
    }

    public function test_an_unticked_consent_box_is_refused_when_required(): void
    {
        $this->assertSame(['status' => 'no_consent'], NewsletterRequest::parse(['email' => 'sam@example.com']));
    }

    public function test_consent_can_be_switched_off(): void
    {
        $this->assertSame('ok', NewsletterRequest::parse(input: ['email' => 'sam@example.com'], requireConsent: false)['status']);
    }
}
