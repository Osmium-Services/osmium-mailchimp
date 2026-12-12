<?php

declare(strict_types=1);

namespace Osmium\Services\Mailchimp\Controllers;

use Osmium\Modules\Admin\Core\AdminController;
use Osmium\Services\Mailchimp\Models\MailchimpConfig;

/**
 * Mailchimp settings controller - full-page form POST/redirect, same shape as
 * TurnstileController.
 *
 * Routes:
 *   - index() → /admin/settings/mailchimp/  (GET shows the form, POST saves it)
 */
class MailchimpController extends AdminController
{
    private const CONFIG_FILE_PATH = 'app/config/services/mailchimp.json.php';

    public function index(): void
    {
        $isPost = $this->isPost();
        if ($isPost) $this->handleSubmit();

        $this->data['admin']['config']['mailchimp'] = (array) MailchimpConfig::get();
        $this->data['admin']['settingsSaved'] = $_SESSION['mailchimp_settings_saved'] ?? false;
        $this->data['admin']['settingsError'] = $_SESSION['mailchimp_settings_error'] ?? false;
        unset($_SESSION['mailchimp_settings_saved'], $_SESSION['mailchimp_settings_error']);

        $this->setView('mailchimp/index.phtml');
    }

    private function handleSubmit(): void
    {
        $csrfValid = $this->admin->auth->validateCsrf();
        if (!$csrfValid) {
            $_SESSION['mailchimp_settings_error'] = 'Invalid form submission. Please try again.';
            $this->redirect('settings/mailchimp/');
        }

        $config = $this->postedConfig();
        $this->saveConfig($config);

        $this->admin->model->changelog->log(
            description: 'Updated Mailchimp settings',
            recordType: 'settings',
        );

        MailchimpConfig::clearCache();

        $_SESSION['mailchimp_settings_saved'] = true;
        $this->redirect('settings/mailchimp/');
    }

    /** @return array{apiKey: string, newsletterEnabled: bool, audienceId: string, doubleOptIn: bool, requireConsent: bool, botCheck: bool} */
    private function postedConfig(): array
    {
        $postedApiKey = \trim($_POST['api_key'] ?? '');
        $apiKey = $postedApiKey === '' ? (string) MailchimpConfig::get()->apiKey : $postedApiKey; // Blank keeps the stored secret

        return [
            'apiKey' => $apiKey,
            'newsletterEnabled' => !empty($_POST['newsletter_enabled']),
            'audienceId' => \trim((string) ($_POST['audience_id'] ?? '')),
            'doubleOptIn' => !empty($_POST['double_opt_in']),
            'requireConsent' => !empty($_POST['require_consent']),
            'botCheck' => !empty($_POST['bot_check']),
        ];
    }

    /** @param array{apiKey: string, newsletterEnabled: bool, audienceId: string, doubleOptIn: bool, requireConsent: bool, botCheck: bool} $config */
    private function saveConfig(array $config): void
    {
        $configExists = \file_exists(self::CONFIG_FILE_PATH);
        if (!$configExists) $this->ensureConfigDirectoryExists();

        $newJson = \json_encode(
            value: ['mailchimp' => $config],
            flags: JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        \file_put_contents(self::CONFIG_FILE_PATH, "<?php exit(); ?>\n" . $newJson . "\n");
    }

    private function ensureConfigDirectoryExists(): void
    {
        $dir = \dirname(self::CONFIG_FILE_PATH);
        $alreadyExists = \is_dir($dir);
        if (!$alreadyExists) \mkdir(directory: $dir, permissions: 0755, recursive: true);
    }

    private function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }
}
