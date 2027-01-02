<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;
use App\Core\Validator;
use App\Models\SettingModel;

/**
 * Manages global SEO default and WhatsApp floating widget settings.
 */
class AdminSettingController extends Controller
{
    private SettingModel $settingModel;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->settingModel = new SettingModel($pdo);
    }

    public function index(): void
    {
        $this->requireRoot();

        $rows = $this->settingModel->findAll('setting_key ASC');

        $settings = [];
        foreach ($rows as $row) {
            if (isset($row['setting_key'])) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }

        $this->view('dashboard/settings/index', [
            'pageTitle' => 'SEO Defaults & Settings',
            'metaDescription' => 'Manage SEO Defaults and WhatsApp Widget',
            'currentPage' => 'settings',
            'settings' => $settings,
        ]);
    }

    public function update(): void
    {
        $this->requireRoot();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/settings');
            return;
        }

        CsrfProtection::requireValidToken();

        $fields = [
            'default_schema',
            'default_custom_head',
            'default_custom_body',
            'default_custom_footer',
            'default_og_desc',
            'default_twitter_desc',
        ];

        foreach ($fields as $field) {
            $rawValue = isset($_POST[$field]) ? (string) $_POST[$field] : '';
            $value = Validator::sanitize($rawValue, 5000, true);
            $this->settingModel->saveSetting($field, $value);
        }

        $waEnabled = (isset($_POST['wa_float_enabled']) && $_POST['wa_float_enabled'] === '1') ? '1' : '0';
        $waNumber = preg_replace('/\D+/', '', (string) ($_POST['wa_float_number'] ?? ''));
        if (str_starts_with($waNumber, '0')) {
            $waNumber = '62' . substr($waNumber, 1);
        }
        $waLabel = Validator::sanitize((string) ($_POST['wa_float_label'] ?? 'Chat via WhatsApp'), 80);
        $waMessage = Validator::sanitize((string) ($_POST['wa_float_message'] ?? ''), 500);

        $this->settingModel->saveSetting('wa_float_enabled', $waEnabled);
        $this->settingModel->saveSetting('wa_float_number', $waNumber);
        $this->settingModel->saveSetting('wa_float_label', $waLabel);
        $this->settingModel->saveSetting('wa_float_message', $waMessage);

        $aiEnabled = (isset($_POST['ai_float_enabled']) && $_POST['ai_float_enabled'] === '1') ? '1' : '0';
        $aiLabel = Validator::sanitize((string) ($_POST['ai_float_label'] ?? 'Tanya OneBuild'), 80);
        if ($aiLabel === '') {
            $aiLabel = 'Tanya OneBuild';
        }
        $this->settingModel->saveSetting('ai_float_enabled', $aiEnabled);
        $this->settingModel->saveSetting('ai_float_label', $aiLabel);

        $_SESSION['success'] = 'Settings updated successfully.';
        $this->redirect('/dashboard/settings');
    }
}