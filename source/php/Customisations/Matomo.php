<?php

namespace PiteaCustomisation\Customisations;

use PiteaCustomisation\Admin\Tabs\MatomoTab;

class Matomo
{
    public function __construct()
    {
        add_action('wp_head', [$this, 'outputTagManager'], PHP_INT_MIN);
    }

    public function outputTagManager(): void
    {
        $src = esc_url(MatomoTab::getContainerUrl());
        if ($src === '') {
            return;
        }
        ?>
<!-- Matomo Tag Manager -->
<script data-cookieconsent="ignore">
  var _mtm = window._mtm = window._mtm || [];
  _mtm.push({'mtm.startTime': (new Date().getTime()), 'event': 'mtm.Start'});
  (function() {
    var d=document, g=d.createElement('script'), s=d.getElementsByTagName('script')[0];
    g.async=true; g.setAttribute('data-cookieconsent','ignore'); g.src='<?php echo $src; ?>'; s.parentNode.insertBefore(g,s);
  })();
</script>
<!-- End Matomo Tag Manager -->
        <?php
    }
}
