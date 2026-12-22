<?php
/**
 * One place that answers, for every catalog: which interop profile does a stored
 * value mean, and where is it shown?
 *
 * The answer comes from the profile data this plugin already holds (the last
 * GitHub copy, else the bundled snapshot). Nothing is requested while another
 * plugin renders its page. Catalogs call the functions below only when they
 * exist, so without this plugin a value stays plain text.
 *
 * © 2026 FIDES Labs BV
 */

if (!defined('ABSPATH')) {
    exit;
}

final class FIDES_Interop_Links {

    const SHORTCODE = 'fides_interop_matrix';
    /** Page chosen for the links; the design-review installer stores its own choice in the second option. */
    const PAGE_OPTIONS = array('fides_interop_matrix_page_id', 'fides_design_review_interop_page_id');
    const PAGE_CACHE = 'fides_interop_matrix_page';

    /** @var array<string,string>|null normalized profile name => id */
    private static $ids = null;
    /** @var array{url:string, profiles:string[]}|null */
    private static $page = null;

    public static function register(): void {
        add_action('save_post_page', array(__CLASS__, 'flush'));
        add_action('trashed_post', array(__CLASS__, 'flush'));
        add_action('deleted_post', array(__CLASS__, 'flush'));
    }

    public static function flush(): void {
        delete_transient(self::PAGE_CACHE);
        self::$page = null;
        self::$ids = null;
    }

    private static function normalize(string $value): string {
        return strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));
    }

    /** Stable profile id for a stored value ("HAIP v1"), or '' when there is no such profile. */
    public static function profile_id(string $value): string {
        if (self::$ids === null) {
            self::$ids = array();
            foreach (FIDES_Interop_Data::cached_profiles() as $entry) {
                $profile = $entry['profile'];
                $id = sanitize_key((string) $profile['id']);
                foreach (array($id, FIDES_Interop_View::profile_name($entry)) as $name) {
                    self::$ids[self::normalize($name)] = $id;
                }
            }
        }
        return self::$ids[self::normalize($value)] ?? '';
    }

    private static function usable_page(int $id): ?WP_Post {
        $post = $id > 0 ? get_post($id) : null;
        return $post && $post->post_type === 'page' && $post->post_status === 'publish' && $post->post_password === ''
            && has_shortcode((string) $post->post_content, self::SHORTCODE) ? $post : null;
    }

    private static function find_page(): ?WP_Post {
        foreach (self::PAGE_OPTIONS as $option) {
            $post = self::usable_page((int) get_option($option));
            if ($post) {
                return $post;
            }
        }
        $cached = get_transient(self::PAGE_CACHE);
        if ($cached !== false) {
            return self::usable_page((int) $cached);
        }
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID", '%' . $wpdb->esc_like('[' . self::SHORTCODE) . '%'));
        $found = null;
        foreach ($ids as $id) {
            $post = self::usable_page((int) $id);
            // With several pages, the one named after the plugin is the public one.
            if ($post && (!$found || $post->post_name === 'interop-profiles')) {
                $found = $post;
            }
        }
        set_transient(self::PAGE_CACHE, $found ? $found->ID : 0, HOUR_IN_SECONDS);
        return $found;
    }

    /** @return array{url:string, profiles:string[]} the page and the profiles its shortcode is limited to */
    private static function page(): array {
        if (self::$page === null) {
            $post = self::find_page();
            $profiles = array();
            if ($post && preg_match('/' . get_shortcode_regex(array(self::SHORTCODE)) . '/', $post->post_content, $match)) {
                $atts = (array) shortcode_parse_atts($match[3]);
                $profiles = array_values(array_filter(array_map('sanitize_key', explode(',', (string) ($atts['profiles'] ?? '')))));
            }
            self::$page = array('url' => $post ? (string) get_permalink($post) : '', 'profiles' => $profiles);
        }
        return self::$page;
    }

    /** Link to the comparison with this profile selected, or '' when the value cannot be linked. */
    public static function profile_url(string $value): string {
        $id = self::profile_id($value);
        if ($id === '') {
            return '';
        }
        $page = self::page();
        $url = $page['url'] !== '' && (!$page['profiles'] || in_array($id, $page['profiles'], true))
            ? add_query_arg('profile', $id, $page['url'])
            : '';
        return (string) apply_filters('fides_interop_profile_url', $url, $id);
    }

    /**
     * A profile value on a catalog page: an underlined link, plus a separate (i)
     * for the glossary definition. A value without a profile here is plain text
     * with the same (i). '' when this site has no page to link to, so the caller
     * keeps its own rendering.
     *
     * @param array<string,mixed> $entry glossary entry of the value, if the catalog has one
     */
    public static function value_html(string $value, string $label, string $key = '', array $entry = array()): string {
        $url = self::profile_url($value);
        if ($url === '' && (self::profile_id($value) !== '' || self::page()['url'] === '')) {
            return '';
        }

        $info = '';
        // term() registers the definition that the catalog page prints; only its own (i) button is used here.
        if ($key !== '' && class_exists('Fides_DS_Glossary') && strpos(Fides_DS_Glossary::term($label, $key, $entry), '<button') === 0) {
            /* translators: %s: profile name */
            $name = sprintf(__('Definition of %s', 'fides-interop-matrix'), $label);
            $info = '<button type="button" class="fides-cx-info" data-fides-ds-term="' . esc_attr(Fides_DS_Glossary::template_id($key)) . '" aria-haspopup="dialog" aria-label="' . esc_attr($name) . '">'
                . '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="6.5" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M8 7v4.2M8 4.6v.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg></button>';
        }
        if ($url === '' && $info === '') {
            return '';
        }
        wp_enqueue_style('fides-interop-profile-link', plugins_url('assets/profile-link.css', __DIR__), array(), FIDES_INTEROP_MATRIX_VERSION);
        $text = $url !== '' ? '<a class="fides-interop-link" href="' . esc_url($url) . '">' . esc_html($label) . '</a>' : esc_html($label);
        return '<span class="fides-interop-ref">' . $text . $info . '</span>';
    }
}

/** Stable profile id for a stored profile value, or ''. */
function fides_interop_profile_id(string $value): string {
    return FIDES_Interop_Links::profile_id($value);
}

/** URL of the comparison with that profile selected, or ''. */
function fides_interop_profile_url(string $value): string {
    return FIDES_Interop_Links::profile_url($value);
}

/** Linked profile value for catalog pages, or '' to keep the catalog's own rendering. */
function fides_interop_profile_value_html(string $value, string $label, string $key = '', array $entry = array()): string {
    return FIDES_Interop_Links::value_html($value, $label, $key, $entry);
}
