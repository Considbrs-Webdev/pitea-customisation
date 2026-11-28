<?php

declare(strict_types=1);

namespace PiteaCustomisation\Admin\Tabs;

use PiteaCustomisation\Admin\SettingsTabInterface;

/**
 * Class MatomoTab
 *
 * Settings tab for Cookiebot (consent banner) and Matomo Tag Manager.
 *
 * The fields accept either the bare value (Cookiebot ID / container URL) or the
 * full install snippet pasted from Cookiebot / Matomo; the value is extracted on
 * save, so no raw script markup is ever stored or echoed.
 */
class MatomoTab implements SettingsTabInterface
{
    private const OPTION_GROUP = 'pitea_customisation_matomo';
    private const GROUP_PAGE   = 'pitea_customisation_group_matomo';

    public const OPTION_COOKIEBOT_ID            = 'pitea_customisation_cookiebot_id';
    public const OPTION_COOKIEBOT_BLOCKING_MODE = 'pitea_customisation_cookiebot_blocking_mode';
    public const OPTION_MTM_URL                 = 'pitea_customisation_matomo_container_url';

    private const UUID_PATTERN = '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i';

    // -------------------------------------------------------------------------
    // SettingsTabInterface
    // -------------------------------------------------------------------------

    public function getId(): string
    {
        return 'matomo';
    }

    public function getTitle(): string
    {
        return __('Matomo & Cookiebot', 'pitea-customisation');
    }

    public function getOptionGroup(): string
    {
        return self::OPTION_GROUP;
    }

    public function register(): void
    {
        $args = ['type' => 'string', 'default' => '', 'show_in_rest' => false];

        register_setting(self::OPTION_GROUP, self::OPTION_COOKIEBOT_ID, $args + ['sanitize_callback' => [$this, 'extractCookiebotId']]);
        register_setting(self::OPTION_GROUP, self::OPTION_COOKIEBOT_BLOCKING_MODE, $args + ['sanitize_callback' => [$this, 'sanitizeBlockingMode']]);
        register_setting(self::OPTION_GROUP, self::OPTION_MTM_URL, $args + ['sanitize_callback' => [$this, 'extractContainerUrl']]);

        add_settings_section('pitea_customisation_cookiebot', '', '__return_empty_string', self::GROUP_PAGE . '_cookiebot');
        add_settings_field(self::OPTION_COOKIEBOT_ID, __('Cookiebot', 'pitea-customisation'), [$this, 'renderCookiebotIdField'], self::GROUP_PAGE . '_cookiebot', 'pitea_customisation_cookiebot');
        add_settings_field(self::OPTION_COOKIEBOT_BLOCKING_MODE, __('Blocking mode', 'pitea-customisation'), [$this, 'renderBlockingModeField'], self::GROUP_PAGE . '_cookiebot', 'pitea_customisation_cookiebot');

        add_settings_section('pitea_customisation_mtm', '', '__return_empty_string', self::GROUP_PAGE . '_mtm');
        add_settings_field(self::OPTION_MTM_URL, __('Container', 'pitea-customisation'), [$this, 'renderContainerField'], self::GROUP_PAGE . '_mtm', 'pitea_customisation_mtm');
    }

    // -------------------------------------------------------------------------
    // Rendering
    // -------------------------------------------------------------------------

    public function render(): void
    {
        $this->renderCard(
            __('Cookiebot', 'pitea-customisation'),
            __('Consent banner. Output as the first script in the page head. Leave empty to disable.', 'pitea-customisation'),
            self::GROUP_PAGE . '_cookiebot'
        );
        $this->renderCard(
            __('Matomo Tag Manager', 'pitea-customisation'),
            __('Matomo Analytics is started by the trigger "Custom Event – cookie_consent_statistics", which is fired when the visitor accepts statistics cookies in Cookiebot. The container is loaded regardless of consent; the tags decide what runs. The container entered here applies to this installation only. Leave empty to disable.', 'pitea-customisation'),
            self::GROUP_PAGE . '_mtm'
        );
    }

    private function renderCard(string $title, string $description, string $page): void
    {
        ?>
        <div class="pitea-settings__card">
            <div class="pitea-settings__card-header">
                <h2 class="pitea-settings__card-title"><?php echo esc_html($title); ?></h2>
            </div>
            <div class="pitea-settings__card-body">
                <p class="pitea-settings__section-desc"><?php echo esc_html($description); ?></p>
                <?php do_settings_sections($page); ?>
            </div>
        </div>
        <?php
    }

    public function renderCookiebotIdField(): void
    {
        $this->renderTextField(
            self::OPTION_COOKIEBOT_ID,
            self::getCookiebotId(),
            __('Paste the Cookiebot domain group ID (data-cbid) or the whole banner script. Only the ID is stored.', 'pitea-customisation')
        );
    }

    public function renderBlockingModeField(): void
    {
        $mode = self::getBlockingMode();
        ?>
        <div class="pitea-settings__field">
            <select name="<?php echo esc_attr(self::OPTION_COOKIEBOT_BLOCKING_MODE); ?>" class="pitea-settings__input">
                <option value="auto" <?php selected($mode, 'auto'); ?>><?php esc_html_e('Automatic (data-blockingmode="auto")', 'pitea-customisation'); ?></option>
                <option value="manual" <?php selected($mode, 'manual'); ?>><?php esc_html_e('Manual', 'pitea-customisation'); ?></option>
            </select>
        </div>
        <?php
    }

    public function renderContainerField(): void
    {
        $this->renderTextField(
            self::OPTION_MTM_URL,
            self::getContainerUrl(),
            __('Paste the container JS URL (https://…/js/container_XXXX.js) or the whole Matomo Tag Manager install code. Only the URL is stored.', 'pitea-customisation')
        );
    }

    private function renderTextField(string $name, string $value, string $description): void
    {
        ?>
        <div class="pitea-settings__field">
            <input type="text" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>" class="pitea-settings__input" autocomplete="off" />
            <p class="pitea-settings__field-desc"><?php echo esc_html($description); ?></p>
        </div>
        <?php
    }

    // -------------------------------------------------------------------------
    // Save / sanitizing
    // -------------------------------------------------------------------------

    public function save(array $data): true|\WP_Error
    {
        $fields = [
            self::OPTION_COOKIEBOT_ID            => [$this, 'extractCookiebotId'],
            self::OPTION_COOKIEBOT_BLOCKING_MODE => [$this, 'sanitizeBlockingMode'],
            self::OPTION_MTM_URL                 => [$this, 'extractContainerUrl'],
        ];

        $values = [];

        foreach ($fields as $option => $sanitizer) {
            $raw       = isset($data[$option]) ? wp_unslash((string) $data[$option]) : '';
            $clean     = $sanitizer($raw);
            $hadInput  = trim($raw) !== '';

            if ($hadInput && $clean === '') {
                return new \WP_Error('invalid_value', __('Could not find a valid value in one of the fields. Nothing was saved.', 'pitea-customisation'));
            }

            $values[$option] = $clean;
        }

        foreach ($values as $option => $value) {
            update_option($option, $value);
        }

        return true;
    }

    public function extractCookiebotId(mixed $value): string
    {
        return preg_match(self::UUID_PATTERN, (string) $value, $m) ? strtolower($m[0]) : '';
    }

    public function sanitizeBlockingMode(mixed $value): string
    {
        return $value === 'manual' ? 'manual' : 'auto';
    }

    public function extractContainerUrl(mixed $value): string
    {
        if (!preg_match('~https://[^\s\'"<>]+?\.js(?=[\s\'"<>]|$)~i', (string) $value, $m)) {
            return '';
        }

        return esc_url_raw($m[0], ['https']);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public static function getCookiebotId(): string
    {
        return (string) get_option(self::OPTION_COOKIEBOT_ID, '');
    }

    public static function getBlockingMode(): string
    {
        return get_option(self::OPTION_COOKIEBOT_BLOCKING_MODE, 'auto') === 'manual' ? 'manual' : 'auto';
    }

    public static function getContainerUrl(): string
    {
        return (string) get_option(self::OPTION_MTM_URL, '');
    }
}
