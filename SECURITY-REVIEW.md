# Themovation OptionTree fork — candidate, not a release

Status: initial hardening implemented; broader audit and WordPress/Stratus qualification remain. Do not use this branch as a production download yet. No assertion that all security issues have been found or fixed.

## Baseline and reason

Upstream valendesigns/option-tree master 09881be, plugin 2.7.3, GPL-2.0-or-later. Copyright and license retained. WordPress.org plugin-information API reports closure September 3, 2026, reason Security Issue. Patchstack advisory CVE-2026-66620 covers <=2.7.3 authenticated Editor PHP object injection, no official patch. Public advisory does not identify the exact vulnerable function; these source findings are independently verified, not confirmed CVE endpoint attribution.

Sources:
- https://wordpress.org/plugins/option-tree/
- https://patchstack.com/database/wordpress/plugin/option-tree/vulnerability/wordpress-optiontree-plugin-2-7-3-php-object-injection-vulnerability
- https://wpscan.com/plugin/option-tree/

## Candidate changes

- Both deserialization paths now use allowed_classes=false and reject non-array roots, nested objects and arrays beyond depth 64. Decode fails closed before PHP 7.0, where class-disabled decoding is unavailable. Plain defaults and serialized scalar defaults retain legacy behavior. No switch to JSON that would invalidate legacy array exports.
- A namespaced probe object executes __wakeup in upstream ot_filter_std_value; candidate prevents that execution. This independently demonstrates a regex bypass in the source.
- Require metabox nonce presence and scalar shape, in addition to existing edit-post capability check.
- Explicit theme-options capability gate before import, export, settings save and layout changes.
- Reset checks the selected settings page's capability before deletion, in addition to its nonce.
- Correct one deprecated PHP string interpolation noticed during syntax checks.

## Verification

PHP 8.5.13, offline only:

    php tests/security/regression.php
    php tests/security/object-probe.php "$PWD/includes/ot-functions-admin.php"
    php -l includes/ot-functions-admin.php
    php -l includes/class-ot-meta-box.php
    php -l includes/class-ot-settings.php
    git diff --check

29 actual-function boundary checks pass. Probe: upstream magic_method_calls=1/exit1 expected negative; candidate magic_method_calls=0/exit0. Tests use WordPress is_serialized source and boundary stubs, not a real WordPress runtime. Initial test incorrectly expected [] rather than the public default helper's empty-string fallback; corrected expectation, no production change for that correction.

## Remaining before production

1. Complete historical advisory regression review (older object-injection bypasses and XSS), all admin authorization paths, cleanup operations, field validation/output escaping, filesystem/CSS writes and direct-entry paths. This initial patch is not a complete audit.
2. Native WordPress role/nonce tests; Stratus fresh install, options import/export, metabox saving, layouts, reset, demo import and existing-site upgrade. Verify no data loss and no PHP log notices. No native runtime was started for this task.
3. Qualify supported PHP versions. PHP <7 fails closed for serialized-array decoding, so declare an explicit supported minimum before a release.
4. Choose a fork version/update identity, stable release ZIP with option-tree folder, checksum and update policy. Current plugin header remains upstream 2.7.3 while candidate is under review.
5. Only then change theme TGMPA source from WordPress.org to the stable fork release URL, build and smoke-test every affected theme.

No production installer, update manifest, hosted vendor ZIP or customer site was modified.
