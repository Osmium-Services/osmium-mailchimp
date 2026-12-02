<?php

declare(strict_types=1);

namespace Tests\Services\Mailchimp;

use Osmium\Services\Mailchimp\Models\MailchimpConfig;
use Osmium\Services\Mailchimp\Models\MailchimpContacts;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../models/MailchimpConfig.php';
require_once __DIR__ . '/../models/MailchimpContacts.php';

/**
 * The member request.
 */
final class MailchimpContactsTest extends TestCase
{
    public function test_the_data_centre_comes_from_the_end_of_the_key(): void
    {
        $this->assertSame('us21', MailchimpConfig::dataCentre('abc123-us21'));
        $this->assertSame('', MailchimpConfig::dataCentre('abc123'));
        $this->assertSame('', MailchimpConfig::dataCentre('abc123-evil.example/'));
    }

    public function test_the_member_address_hashes_the_lowercased_email(): void
    {
        $this->assertSame(
            'https://us21.api.mailchimp.com/3.0/lists/a1b2/members/' . \md5('sam@example.com') . '?skip_merge_validation=true',
            MailchimpContacts::memberUrl(dataCentre: 'us21', audienceId: 'a1b2', email: 'Sam@Example.com'),
        );
    }

    public function test_a_new_contact_is_subscribed_or_pending_and_existing_status_is_left_alone(): void
    {
        $this->assertSame(
            ['email_address' => 'sam@example.com', 'status_if_new' => 'subscribed'],
            MailchimpContacts::payload(email: 'sam@example.com', name: '', doubleOptIn: false),
        );
        $this->assertSame(
            ['email_address' => 'sam@example.com', 'status_if_new' => 'pending', 'merge_fields' => ['FNAME' => 'Sam']],
            MailchimpContacts::payload(email: 'sam@example.com', name: 'Sam', doubleOptIn: true),
        );
    }

    public function test_only_people_who_left_must_confirm_again(): void
    {
        $this->assertTrue(MailchimpContacts::needsReconfirmation('unsubscribed'));
        $this->assertTrue(MailchimpContacts::needsReconfirmation('archived'));
        $this->assertFalse(MailchimpContacts::needsReconfirmation('subscribed'));
        $this->assertFalse(MailchimpContacts::needsReconfirmation('cleaned'));
    }
}
