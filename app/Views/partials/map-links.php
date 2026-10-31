<?php
// Shared "open this address in a map" links, required by listings/index.php and listings/show.php.
// $map_address is the raw address string; the helper maps_url() url-encodes it, and e() escapes
// the finished URL on the way out, so the link can carry nothing but an address.
// Both vendors are offered on every listing because the app stores no map choice; the visible text
// stays untranslated, in the same way the brand name does in layout.php.
?>
<span class="map-links">
    <?php // One pin SVG, reused for both links, hidden from assistive technology behind the text ?>
    <?php $pin = '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>'; ?>
    <a class="map-link" title="<?= e(t('Open in Google Maps')) ?>" href="<?= e(maps_url($map_address, 'google')) ?>" target="_blank" rel="noopener noreferrer"><?= $pin ?><span>Google</span></a>
    <a class="map-link" title="<?= e(t('Open in Apple Maps')) ?>" href="<?= e(maps_url($map_address, 'apple')) ?>" target="_blank" rel="noopener noreferrer"><?= $pin ?><span>Apple</span></a>
</span>
