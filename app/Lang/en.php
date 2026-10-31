<?php
declare(strict_types=1);

/**
 * English catalogue. It is intentionally empty: every t() key is the English sentence itself, so
 * the language that invented the wording needs no translation table, and a missing entry in any
 * other catalogue falls back to exactly this text rather than to a blank or a marker.
 *
 * The other language catalogues are optional at runtime and currently fall back to these English
 * source strings when a translation is not present.
 */
return [];
