<?php

namespace PiteaCustomisation\Customisations;

use PiteaCustomisation\Admin\Tabs\MatomoTab;

/**
 * Outputs the Cookiebot consent banner as the very first script in <head>.
 *
 * Cookiebot has a built-in Matomo Tag Manager integration: it pushes
 * cookie_consent_preferences / _statistics / _marketing / _update events to
 * the _mtm data layer by itself, so nothing needs to be forwarded here. The
 * "Matomo Analytics" tag is triggered by the cookie_consent_statistics event.
 *
 * Must be registered before Matomo in App::registerInstances(), as both hook
 * wp_head at PHP_INT_MIN and run in registration order.
 */
class Cookiebot
{
    public function __construct()
    {
        add_action('wp_head', [$this, 'outputBanner'], PHP_INT_MIN);
    }

    public function outputBanner(): void
    {
        $cbid = MatomoTab::getCookiebotId();
        if ($cbid === '') {
            return;
        }
        ?>
<script id="Cookiebot" src="https://consent.cookiebot.com/uc.js" data-cbid="<?php echo esc_attr($cbid); ?>" data-blockingmode="<?php echo esc_attr(MatomoTab::getBlockingMode()); ?>" type="text/javascript"></script>
        <?php
    }
}
