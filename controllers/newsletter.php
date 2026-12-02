<?php

use Osmium\Core\Features\IpRateLimiter;
use Osmium\Core\Library\ServiceHooks;
use Osmium\Core\Library\ServiceLoader;
use Osmium\Core\Models\ServiceModel;
use Osmium\Services\Mailchimp\Models\MailchimpConfig;
use Osmium\Services\Mailchimp\Models\MailchimpContacts;
use Osmium\Services\Mailchimp\Models\NewsletterRequest;

/**
 * Newsletter signup endpoint (POST /api/mailchimp-newsletter). Fields: email, optional name, consent (required unless
 * switched off in the settings), plus the form's token and the zip honeypot. The visitor is always sent back to the page they came from
 * (or the home page) with ?newsletter=subscribed (or confirm, when the visitor must click the link in their email), invalid, no_consent or failed, for the theme to show.
 * No cookie and no session notice: the result travels in that query string.
 */

$sg = $this->osmium->superGlobal;

$requestMethod = $sg->get(type: 'SERVER', name: 'REQUEST_METHOD');
$notPost = $requestMethod !== 'POST';
if ($notPost) {
    $this->osmium->header->redirect(targetURL: '/', statusCode: 302);
}

$referrer = $_SERVER['HTTP_REFERER'] ?? '/';
$path = \parse_url(url: $referrer, component: PHP_URL_PATH) ?: '/'; // Only the path: never send a visitor to another site
$back = fn(string $status) => $this->osmium->header->redirect(targetURL: $path . '?newsletter=' . $status, statusCode: 302);

$notEnabled = !MailchimpConfig::isNewsletterReady();
if ($notEnabled) $back('failed');

$honeyPot = $sg->get(type: 'POST', name: 'zip');
$botDetected = !empty($honeyPot);

$submittedToken = $sg->get(type: 'POST', name: 'token');
$sessionToken = $sg->get(type: 'SESSION', name: 'token');
$tokenIsValid = !empty($submittedToken)
    && !empty($sessionToken)
    && \hash_equals(known_string: $sessionToken, user_string: $submittedToken);

$tokenIssuedAt = $sg->get(type: 'SESSION', name: 'token_issued_at');
$secondsSinceTokenIssued = $tokenIssuedAt ? (\time() - (int) $tokenIssuedAt) : 0;
$submittedTooFast = $secondsSinceTokenIssued < 4;

unset($_SESSION['token'], $_SESSION['token_issued_at']); // One token, one submission

// Any installed bot protection answers the form.verify hook; this service never names one. Switched off for a form
// that shows no widget, which would otherwise fail every visitor
$useBotCheck = !empty(MailchimpConfig::get()->botCheck);
$protectionAnswers = $useBotCheck
    ? (new ServiceHooks(new ServiceLoader(new ServiceModel($this->osmium->dataSource))))
        ->collect('form.verify', ['form' => 'newsletter', 'post' => $_POST, 'dataSource' => $this->osmium->dataSource])
    : [];
$protectionFailed = \in_array(false, $protectionAnswers, true);

// Each accepted attempt counts: 5 per 10 minutes per visitor, on top of core's general API limit
$rateLimited = fn(): bool => (new IpRateLimiter(namespace: 'mailchimp-submit', maxAttempts: 5, windowSeconds: 600))
    ->tooManyRequests($this->osmium->ipAddress->getVisitorIP($this->osmium->config->site->trustProxyHeaders ?? false));

$looksLikeABot = $botDetected || !$tokenIsValid || $submittedTooFast || $protectionFailed || $rateLimited();
if ($looksLikeABot) $back('failed');

$input = [
    'email' => $sg->get(type: 'POST', name: 'email'),
    'name' => $sg->get(type: 'POST', name: 'name'),
    'consent' => $sg->get(type: 'POST', name: 'consent'),
];
$requireConsent = !empty(MailchimpConfig::get()->requireConsent);
$request = NewsletterRequest::parse(input: $input, requireConsent: $requireConsent);
$refused = $request['status'] !== 'ok';
if ($refused) $back($request['status']);

$result = MailchimpContacts::subscribe(email: $request['email'], name: $request['name']);
$added = $result['success'];
if (!$added) \error_log('Mailchimp newsletter signup failed: ' . ($result['error'] ?? 'unknown'));
if (!$added) $back('failed');

$back($result['confirm'] ? 'confirm' : 'subscribed');
