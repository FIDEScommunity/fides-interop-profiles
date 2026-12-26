<?php
/**
 * Server-rendered comparison. Every profile is printed as a column and the
 * unselected ones are hidden, so the default comparison reads without
 * JavaScript and interface text stays translatable in the page HTML.
 *
 * © 2026 FIDES Labs BV
 */

if (!defined('ABSPATH')) {
    exit;
}

final class FIDES_Interop_View {

    const MAX_SELECTED = 3;
    const DEFAULT_IDS = array('diip-v5', 'eudi-arf', 'haip-v1');
    const REPOSITORY_URL = 'https://github.com/FIDEScommunity/fides-interop-profiles';

    /** Matrix rows whose vocabulary entry has another key. */
    const VOCAB_ALIASES = array(
        'oid4vci' => 'OpenID4VCI',
        'oid4vp'  => 'OpenID4VP',
        'sdJwtVc' => 'SD-JWT-VC',
        'isoMdoc' => 'mDL/mDoc',
    );

    /** Rows whose supported cells show a version: capability key => protocol name. */
    const PROTOCOLS = array('oid4vci' => 'OpenID4VCI', 'oid4vp' => 'OpenID4VP');

    /** 18px status icons: circle colour, stroke colour, path. */
    const ICONS = array(
        'yes'     => array('#E4F5EB', '#107348', 'M4.7 9.2L7.6 12L13.3 6'),
        'no'      => array('#E8EDF4', '#475F79', 'M5.2 9H12.8'),
        'unknown' => array('#F3F5F8', '#475F79', 'M6.5 6.7a2.5 2.5 0 1 1 4.1 1.8Q9 9.4 9 10.5M9 13h.01'),
    );

    /** Note and definition templates collected while rendering. */
    private $templates = '';
    private $noscript_notes = array();
    private $vocabulary = array();
    private $note_count = 0;

    private static function groups(): array {
        $d = 'fides-interop-matrix';
        return array(
            'issuanceProtocol' => array(__('Issuance protocol', $d), array(
                'oid4vci'    => 'OpenID4VCI',
                'iso18013_5' => 'ISO 18013-5',
            )),
            'remotePresentationProtocol' => array(__('Remote presentation protocol', $d), array(
                'oid4vp'     => 'OpenID4VP',
                'iso18013_7' => 'ISO 18013-7',
            )),
            'credentialFormat' => array(__('Credential format', $d), array(
                'vcdm20'  => 'VCDM 2.0',
                'sdJwtVc' => 'SD-JWT VC',
                'isoMdoc' => 'ISO mdoc',
            )),
            'credentialStatus' => array(__('Credential status', $d), array(
                'jwtValidity'         => 'JWT Validity',
                'pkiCertValidity'     => 'PKI Cert Validity',
                'ietfTokenStatusList' => 'IETF Token Status List',
            )),
            'identifiers' => array(__('Identifiers', $d), array(
                'didWeb'          => 'did:web',
                'didWebvh'        => 'did:webvh',
                'didJwk'          => 'did:jwk',
                'httpsIss'        => 'HTTPS ISS',
                'openidClientId'  => 'OpenID Client ID',
                'x509Certificate' => 'X.509 Certificate',
            )),
            'signatureScheme' => array(__('Signature scheme', $d), array(
                'joseJws' => 'JOSE JWS',
                'cose'    => 'COSE',
            )),
            'signatureAlgorithm' => array(__('Signature algorithm', $d), array(
                'ecdsaEs256' => 'ECDSA ES256',
            )),
        );
    }

    public static function profile_name(array $profile): string {
        $p = $profile['profile'];
        return (string) (!empty($p['shortName']) ? $p['shortName'] : trim(($p['name'] ?? '') . ' ' . ($p['version'] ?? '')));
    }

    /**
     * Default comparison for the available profiles.
     *
     * @param string[] $available
     * @return string[]
     */
    public static function default_ids(array $available): array {
        $defaults = array_values(array_intersect(self::DEFAULT_IDS, $available));
        return $defaults ? $defaults : array_slice($available, 0, self::MAX_SELECTED);
    }

    /**
     * Selection for the first paint: a valid ?profile= link first, completed with the defaults.
     *
     * @param string[] $available
     * @return string[]
     */
    private static function initial_ids(array $available): array {
        $defaults = self::default_ids($available);
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $linked = isset($_GET['profile']) && is_string($_GET['profile']) ? sanitize_key(wp_unslash($_GET['profile'])) : '';
        if ($linked === '' || !in_array($linked, $available, true)) {
            return $defaults;
        }
        return array_slice(array_values(array_unique(array_merge(array($linked), $defaults))), 0, self::MAX_SELECTED);
    }

    /**
     * @param array<int, array<string, mixed>> $profiles
     * @param array{title:string, intro_html:string, stale:bool, theme:string, catalog_urls:array<string,string>, vocabulary:array} $args
     */
    public function render(array $profiles, array $args): string {
        $d = 'fides-interop-matrix';
        $this->vocabulary = $args['vocabulary'];
        $ids = array();
        foreach ($profiles as $profile) {
            $ids[] = (string) $profile['profile']['id'];
        }
        $selected = self::initial_ids($ids);
        $count = count($selected);
        $crumb_url = (string) ($args['tools_url'] ?? '');
        $learn_url = (string) ($args['learn_url'] ?? '');

        ob_start();
        ?>
<div id="fides-interop-matrix-root" class="fides-ds fides-cx fides-cx__page fides-ip fides-interop-matrix"
    data-theme="<?php echo esc_attr($args['theme']); ?>"
    data-defaults="<?php echo esc_attr(implode(',', self::default_ids($ids))); ?>">
  <header class="fides-ip__header">
    <?php // Same breadcrumb markup as the catalog pages; the first step stays visible without a link. ?>
    <nav class="fides-ph__crumbs fides-cx-crumbs" aria-label="<?php esc_attr_e('Breadcrumb', $d); ?>">
      <ol>
        <li><?php if ($crumb_url !== '') : ?><a href="<?php echo esc_url($crumb_url); ?>"><?php esc_html_e('Tools & API', $d); ?></a><?php else : ?><span><?php esc_html_e('Tools & API', $d); ?></span><?php endif; ?></li>
        <li><span aria-current="page"><?php echo esc_html($args['title']); ?></span></li>
      </ol>
    </nav>
    <div class="fides-cx-intro fides-ip__intro">
      <h1 class="fides-cx-title"><?php echo esc_html($args['title']); ?></h1>
      <div class="fides-cx-intro__row">
        <div class="fides-cx-intro__text fides-ip__lead"><?php echo wp_kses_post($args['intro_html']); ?></div>
        <?php if ($learn_url !== '') : ?>
        <div class="fides-cx-intro__actions">
          <a class="fides-cx-btn fides-cx-btn--outline fides-cx-learn-link" href="<?php echo esc_url($learn_url); ?>"><span><?php esc_html_e('Learn more', $d); ?></span><span class="fides-ds-visually-hidden"> <?php esc_html_e('about formats and protocols', $d); ?></span> <span aria-hidden="true">→</span></a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </header>
        <?php if ($args['stale']) : ?>
  <p class="fides-ip__notice" role="status"><?php esc_html_e('Live catalog data is temporarily unavailable. This list may not include the latest entries.', $d); ?></p>
        <?php endif; ?>
        <?php if (!$profiles) : ?>
  <p class="fides-ip__notice" role="status"><?php esc_html_e('No interop profiles found.', $d); ?></p>
</div>
            <?php
            return (string) ob_get_clean();
        endif;
        ?>
  <div class="fides-ip__controls">
    <p class="fides-ip__count fides-ip__wide" data-ip-count="desktop"><?php echo esc_html(sprintf(/* translators: 1: selected count, 2: maximum */ __('Compare profiles · %1$d of %2$d', $d), $count, self::MAX_SELECTED)); ?></p>
    <fieldset class="fides-ip__checks fides-ip__wide">
      <legend class="fides-ds-visually-hidden"><?php esc_html_e('Compare profiles', $d); ?></legend>
      <?php echo $this->checkboxes($profiles, $selected, 'data-ip-check'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    </fieldset>
    <button type="button" class="fides-ip__textbtn fides-ip__wide" data-ip-reset><?php esc_html_e('Reset', $d); ?></button>
    <button type="button" class="fides-ip__select fides-ip__open fides-ip__narrow" data-ip-open aria-haspopup="dialog">
      <span data-ip-count="mobile"><?php echo esc_html(sprintf(/* translators: 1: selected count, 2: maximum */ __('Profiles · %1$d of %2$d', $d), $count, self::MAX_SELECTED)); ?></span>
    </button>
    <select class="fides-ip__select fides-ip__rows" data-ip-rows aria-label="<?php esc_attr_e('Visible rows', $d); ?>" autocomplete="off">
      <option value="all"><?php esc_html_e('All rows', $d); ?></option>
      <option value="supported"><?php esc_html_e('Supported rows only', $d); ?></option>
      <option value="differences"<?php echo $count < 2 ? ' disabled' : ''; ?>><?php esc_html_e('Differences only', $d); ?></option>
    </select>
    <p class="fides-ip__limit fides-ip__wide" id="fides-ip-limit" data-ip-limit role="status"<?php echo $count >= self::MAX_SELECTED ? '' : ' hidden'; ?>><?php esc_html_e('Deselect a profile to choose another.', $d); ?></p>
    <div class="fides-ip__pager" data-ip-pager hidden>
      <p data-ip-range role="status"></p>
      <button type="button" data-ip-prev aria-label="<?php esc_attr_e('Previous profile', $d); ?>"><span aria-hidden="true">←</span></button>
      <button type="button" data-ip-next aria-label="<?php esc_attr_e('Next profile', $d); ?>"><span aria-hidden="true">→</span></button>
    </div>
    <p class="fides-ip__scope fides-ip__narrow" data-ip-scope hidden><?php esc_html_e('Differences are based on all selected profiles, including those outside the current view.', $d); ?></p>
  </div>
  <div class="fides-ip__empty" data-ip-empty>
    <p data-ip-empty-text role="status"></p>
    <button type="button" class="fides-ip__textbtn" data-ip-show-all hidden><?php esc_html_e('Show all rows', $d); ?></button>
  </div>
  <ul class="fides-ip__legend">
    <li><?php echo self::icon('yes'); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e('Supported', $d); ?></li>
    <li><?php echo self::icon('no'); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e('Not supported', $d); ?></li>
    <li><?php echo self::icon('unknown'); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e('Not provided', $d); ?></li>
  </ul>
        <?php echo $this->table($profiles, $selected, $args['catalog_urls']); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <?php if (($args['about'] ?? '') === 'note') : // The page has its own heading and repository link. ?>
  <p class="fides-ip__footnote"><?php esc_html_e('Support may depend on specific conditions. Open ⓘ for details or read the profile specification.', $d); ?></p>
        <?php else : ?>
  <section class="fides-ip__about" aria-labelledby="fides-ip-about-title">
    <h2 id="fides-ip-about-title"><?php esc_html_e('About the comparison', $d); ?></h2>
    <p><?php esc_html_e('Support may depend on specific conditions. Open ⓘ for details or read the profile specification.', $d); ?></p>
    <p><a href="<?php echo esc_url(self::REPOSITORY_URL); ?>" target="_blank" rel="noopener"><?php esc_html_e('View the GitHub repository', $d); ?><span aria-hidden="true"> ↗</span><span class="fides-ds-visually-hidden"> <?php esc_html_e('(opens in a new tab)', $d); ?></span></a></p>
  </section>
        <?php endif; ?>

  <dialog class="fides-ip-dialog" data-ip-dialog aria-labelledby="fides-ip-dialog-title">
    <div class="fides-ip-dialog__head">
      <h2 id="fides-ip-dialog-title"><?php esc_html_e('Compare profiles', $d); ?></h2>
      <button type="button" class="fides-ip__textbtn" data-ip-close><?php esc_html_e('Close', $d); ?> <span aria-hidden="true">×</span></button>
    </div>
    <p class="fides-ip-dialog__help" role="status"><span data-ip-count="dialog"><?php echo esc_html(sprintf(/* translators: 1: selected count, 2: maximum */ __('%1$d of %2$d selected.', $d), $count, self::MAX_SELECTED)); ?></span> <span data-ip-limit<?php echo $count >= self::MAX_SELECTED ? '' : ' hidden'; ?>><?php esc_html_e('Deselect a profile to choose another.', $d); ?></span></p>
    <fieldset class="fides-ip-dialog__list">
      <legend class="fides-ds-visually-hidden"><?php esc_html_e('Profiles', $d); ?></legend>
      <?php echo $this->checkboxes($profiles, $selected, 'data-ip-draft'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    </fieldset>
    <div class="fides-ip-dialog__foot">
      <button type="button" class="fides-ip__textbtn" data-ip-draft-reset><?php esc_html_e('Reset', $d); ?></button>
      <button type="button" class="fides-cx-btn fides-cx-btn--primary" data-ip-apply><?php esc_html_e('Compare profiles', $d); ?></button>
    </div>
  </dialog>

  <div hidden>
    <span data-ip-string="desktop"><?php /* translators: {n}: selected count, {max}: maximum */ esc_html_e('Compare profiles · {n} of {max}', $d); ?></span>
    <span data-ip-string="mobile"><?php esc_html_e('Profiles · {n} of {max}', $d); ?></span>
    <span data-ip-string="dialog"><?php esc_html_e('{n} of {max} selected.', $d); ?></span>
    <span data-ip-string="range"><?php esc_html_e('Profiles {from}–{to} of {total}', $d); ?></span>
    <span data-ip-string="single"><?php esc_html_e('Profile {from} of {total}', $d); ?></span>
    <span data-ip-string="minimum"><?php esc_html_e('Keep at least one profile selected.', $d); ?></span>
    <span data-ip-string="limit"><?php esc_html_e('Deselect a profile to choose another.', $d); ?></span>
    <span data-ip-string="nodiff"><?php esc_html_e('No differences in support or protocol versions were found between the selected profiles.', $d); ?></span>
  </div>
        <?php
        echo $this->templates; // phpcs:ignore WordPress.Security.EscapeOutput
        if (class_exists('Fides_DS_Glossary')) {
            echo Fides_DS_Glossary::templates(); // phpcs:ignore WordPress.Security.EscapeOutput
        }
        if ($this->noscript_notes) {
            echo '<noscript><section class="fides-ip__about"><h2>' . esc_html__('Profile notes', $d) . '</h2><ul>';
            foreach ($this->noscript_notes as $note) {
                echo '<li><strong>' . esc_html($note[0]) . ':</strong> ' . esc_html($note[1]) . '</li>';
            }
            echo '</ul></section></noscript>';
        }
        ?>
  <noscript><style>.fides-ip .fides-ip__controls, .fides-ip .fides-ip__info { display: none !important; }</style></noscript>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /** @param string[] $selected */
    private function checkboxes(array $profiles, array $selected, string $attribute): string {
        $html = '';
        foreach ($profiles as $profile) {
            $id = (string) $profile['profile']['id'];
            $html .= '<label class="fides-cx-option"><input type="checkbox" ' . $attribute . ' value="' . esc_attr($id) . '"'
                . checked(in_array($id, $selected, true), true, false) . ' autocomplete="off">'
                . '<span class="fides-cx-option__label">' . esc_html(self::profile_name($profile)) . '</span></label>';
        }
        return $html;
    }

    private function term(string $label, string $key): string {
        $vocab_key = self::VOCAB_ALIASES[$key] ?? $key;
        $entry = $this->vocabulary[$vocab_key] ?? null;
        if (!is_array($entry) || !class_exists('Fides_DS_Glossary') || !class_exists('Fides_DS_Gallery')) {
            return esc_html($label);
        }
        return Fides_DS_Glossary::term($label, $vocab_key, $entry);
    }

    private static function icon(string $status): string {
        list($fill, $stroke, $path) = self::ICONS[$status];
        return '<svg class="fides-ip__icon fides-ip__icon--' . $status . '" width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" focusable="false">'
            . '<circle cx="9" cy="9" r="9" fill="' . $fill . '"/><path d="' . $path . '" fill="none" stroke="' . $stroke . '" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    /** Only an explicit boolean says anything about support. */
    private static function status($capability): string {
        $supported = is_array($capability) ? ($capability['supported'] ?? null) : null;
        if ($supported === true) {
            return 'yes';
        }
        return $supported === false ? 'no' : 'unknown';
    }

    private static function version($capability, string $key): string {
        if (!isset(self::PROTOCOLS[$key]) || self::status($capability) !== 'yes') {
            return '';
        }
        return trim((string) ($capability['version'] ?? ''));
    }

    /** What "Differences only" compares: status and protocol version, never the note. */
    private static function signature($capability, string $key): string {
        // "Draft 15" and "draft-15" are the same version, as are "v1.0" and "1.0".
        $version = preg_replace('/^v(?=\d)/', '', preg_replace('/[\s_-]+/', '', strtolower(self::version($capability, $key))));
        return self::status($capability) . ($version === '' ? '' : ':' . $version);
    }

    private function cell(array $profile, string $group, string $key, string $label): string {
        $d = 'fides-interop-matrix';
        $capability = $profile['capabilities'][$group][$key] ?? null;
        $status = self::status($capability);
        $labels = array(
            'yes'     => __('Supported', $d),
            'no'      => __('Not supported', $d),
            'unknown' => __('Not provided', $d),
        );
        $version = self::version($capability, $key);
        if ($version !== '') {
            // The protocol name is left out on phones, where the row header carries it.
            $text = '<span class="fides-ds-visually-hidden">' . esc_html($labels['yes']) . ': </span>'
                . '<span class="fides-ip__protocol">' . esc_html(self::PROTOCOLS[$key]) . ' </span>' . esc_html($version);
        } else {
            $text = esc_html($labels[$status]);
        }
        $html = '<span class="fides-ip__value">' . self::icon($status) . '<span class="fides-ip__text' . ($version !== '' ? ' fides-ip__text--version' : '')
            . ($status === 'yes' ? '' : ' fides-ip__no') . '">' . $text . '</span></span>';

        $note = trim((string) ($capability['note'] ?? ''));
        if ($note === '') {
            return '<span class="fides-ip__cell">' . $html . '</span>';
        }

        $title = self::profile_name($profile) . ' · ' . $label;
        $this->noscript_notes[] = array($title, $note);
        if (!class_exists('Fides_DS_Glossary')) {
            return '<span class="fides-ip__cell">' . $html . '</span><span class="fides-ip__inline-note">' . esc_html($note) . '</span>';
        }

        $id = 'fides-ip-note-' . (++$this->note_count);
        $this->templates .= '<template id="' . esc_attr($id) . '" data-fides-ds-term-title="' . esc_attr($title) . '"><p>' . esc_html($note) . '</p></template>';

        return '<span class="fides-ip__cell">' . $html . '<button type="button" class="fides-ip__info" data-fides-ds-term="' . esc_attr($id) . '" aria-haspopup="dialog" aria-label="'
            . esc_attr(sprintf(/* translators: %s: profile and capability */ __('Note for %s', $d), $title)) . '"><span aria-hidden="true">ⓘ</span></button></span>';
    }

    /**
     * @param string[] $selected
     * @param array<string,string> $catalog_urls
     */
    private function table(array $profiles, array $selected, array $catalog_urls): string {
        $d = 'fides-interop-matrix';
        $span = count($selected) + 1;
        $hidden = static function (array $profile) use ($selected): string {
            $id = (string) $profile['profile']['id'];
            return ' data-ip-col="' . esc_attr($id) . '"' . (in_array($id, $selected, true) ? '' : ' hidden');
        };

        $html = '<div class="fides-ip__matrix" data-ip-matrix><table class="fides-ip__table">'
            . '<caption class="fides-ds-visually-hidden">' . esc_html__('Comparison of interoperability profiles by capability', $d) . '</caption>'
            . '<thead><tr><th scope="col" class="fides-ip__cap">' . esc_html__('Capability', $d) . '</th>';

        foreach ($profiles as $profile) {
            $p = $profile['profile'];
            $html .= '<th scope="col"' . $hidden($profile) . '><span class="fides-ip__name">' . esc_html(self::profile_name($profile)) . '</span>';
            if (!empty($p['publisher'])) {
                $html .= '<span class="fides-ip__publisher">' . esc_html($p['publisher']) . '</span>';
            }
            if (!empty($p['specUrl'])) {
                $html .= '<a class="fides-ip__spec" href="' . esc_url($p['specUrl']) . '" target="_blank" rel="noopener">' . esc_html__('Specification', $d)
                    . '<span aria-hidden="true"> ↗</span><span class="fides-ds-visually-hidden"> ' . esc_html(self::profile_name($profile)) . ' ' . esc_html__('(opens in a new tab)', $d) . '</span></a>';
            }
            $html .= '</th>';
        }
        $html .= '</tr></thead>';

        foreach (self::groups() as $group => $definition) {
            list($group_label, $items) = $definition;
            $html .= '<tbody data-ip-group><tr class="fides-ip__group"><th scope="colgroup" colspan="' . $span . '" data-ip-span>' . $this->term($group_label, $group) . '</th></tr>';
            foreach ($items as $key => $label) {
                $supported = array();
                $cells = '';
                foreach ($profiles as $profile) {
                    if (($profile['capabilities'][$group][$key]['supported'] ?? null) === true) {
                        $supported[] = (string) $profile['profile']['id'];
                    }
                    $cells .= '<td' . $hidden($profile) . ' data-ip-sig="' . esc_attr(self::signature($profile['capabilities'][$group][$key] ?? null, $key)) . '">'
                        . $this->cell($profile, $group, $key, $label) . '</td>';
                }
                $head = $this->term($label, $key);
                $html .= '<tr data-ip-row' . (isset(self::PROTOCOLS[$key]) ? ' class="fides-ip__versions"' : '') . ' data-supported="' . esc_attr(implode(' ', $supported)) . '"><th scope="row" class="fides-ip__cap">' . $head . '</th>' . $cells . '</tr>';
            }
            $html .= '</tbody>';
        }

        $links = array(
            'personalWallets' => __('Personal wallets', $d),
            'businessWallets' => __('Business wallets', $d),
            'relyingParties'  => __('Relying parties', $d),
        );
        if (array_filter($catalog_urls)) {
            $html .= '<tbody class="fides-ip__listings"><tr class="fides-ip__group"><th scope="colgroup" colspan="' . $span . '" data-ip-span>' . esc_html__('Explore catalog listings', $d) . '</th></tr>'
                . '<tr><th scope="row" class="fides-ip__cap">' . esc_html__('Filter by this profile', $d) . '</th>';
            foreach ($profiles as $profile) {
                $name = self::profile_name($profile);
                $html .= '<td' . $hidden($profile) . '><ul>';
                foreach ($links as $type => $label) {
                    if (empty($catalog_urls[$type])) {
                        continue;
                    }
                    $html .= '<li><a href="' . esc_url(self::catalog_url($catalog_urls[$type], $name)) . '">' . esc_html($label)
                        . '<span class="fides-ds-visually-hidden"> (' . esc_html($name) . ')</span><span class="fides-ip__arrow" aria-hidden="true"> →</span></a></li>';
                }
                $html .= '</ul></td>';
            }
            $html .= '</tr></tbody>';
        }

        return $html . '</table></div>';
    }

    /** The catalogs filter on the profile name, so that is what replaces {profile}. */
    private static function catalog_url(string $template, string $name): string {
        $encoded = rawurlencode($name);
        if (strpos($template, '{profile}') !== false) {
            return str_replace('{profile}', $encoded, $template);
        }
        return $template . (strpos($template, '?') === false ? '?' : '&') . 'profile=' . $encoded;
    }
}
