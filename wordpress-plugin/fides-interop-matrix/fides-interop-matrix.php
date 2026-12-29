<?php
/**
 * Plugin Name: FIDES Interop Profile Matrix
 * Plugin URI: https://fides.community
 * Description: Compare interoperability profiles (DIIP, EUDI Wallet ARF, HAIP, Swiyu)
 * Version: 1.5.4
 * Author: FIDES Labs BV
 * Author URI: https://fides.community
 * License: Apache-2.0
 * License URI: https://www.apache.org/licenses/LICENSE-2.0
 * 
 * © 2026 FIDES Labs BV
 * Developed and maintained by FIDES Labs BV
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FIDES_INTEROP_MATRIX_VERSION', '1.5.4');

require_once __DIR__ . '/includes/class-fides-interop-data.php';
require_once __DIR__ . '/includes/class-fides-interop-view.php';
require_once __DIR__ . '/includes/class-fides-interop-links.php';

FIDES_Interop_Links::register();

class FIDES_Interop_Matrix {
    
    const LEARN_PATH = '/learn/topics/technology/credential-formats-and-interoperability/';
    const TOOLS_PATH = '/community-tools/';

    private static $instance = null;
    private $plugin_url;
    private $plugin_path;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->plugin_url = plugin_dir_url(__FILE__);
        $this->plugin_path = plugin_dir_path(__FILE__);
        
        add_action('init', array($this, 'register_shortcode'));
        add_action('wp_enqueue_scripts', array($this, 'register_assets'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));

        // Optional site shell; see uses_site_shell().
        add_filter('template_include', array($this, 'template_include'), 100);
        add_filter('body_class', array($this, 'body_class'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_page_assets'), 20);

        // Page title and description. Values an editor set in the SEO plugin win.
        add_filter('document_title_parts', array($this, 'document_title_parts'), 20);
        add_filter('wpseo_title', array($this, 'seo_title'), 20);
        add_filter('wpseo_opengraph_title', array($this, 'seo_title'), 20);
        add_filter('wpseo_metadesc', array($this, 'seo_description'), 20);
        add_filter('wpseo_opengraph_desc', array($this, 'seo_description'), 20);
        // After 100, where TranslatePress starts translating gettext strings.
        add_action('wp_head', array($this, 'print_meta_description'), 101);
    }
    
    /**
     * Register the shortcode
     */
    public function register_shortcode() {
        add_shortcode('fides_interop_matrix', array($this, 'render_shortcode'));
    }
    
    /**
     * Register CSS and JS assets
     */
    public function register_assets() {
        // Always use non-minified assets for easier development
        wp_register_style(
            'fides-interop-matrix',
            $this->plugin_url . 'assets/style.css',
            array(),
            FIDES_INTEROP_MATRIX_VERSION
        );

        wp_register_script(
            'fides-interop-matrix',
            $this->plugin_url . 'assets/interop-matrix.js',
            array(),
            FIDES_INTEROP_MATRIX_VERSION,
            true
        );
    }

    /** The queried page when it holds the shortcode, otherwise null. */
    private function matrix_page() {
        if (!is_singular('page')) {
            return null;
        }
        $post = get_post(get_queried_object_id());
        return $post && has_shortcode((string) $post->post_content, 'fides_interop_matrix') ? $post : null;
    }

    /**
     * Off by default so the active theme keeps its own header, navigation and
     * footer. Return true from the filter to use the FIDES site shell instead.
     */
    private function uses_site_shell() {
        return $this->matrix_page() && class_exists('Fides_DS_Site_Shell')
            && (bool) apply_filters('fides_interop_matrix_use_site_shell', false, (int) get_queried_object_id());
    }

    public function template_include($template) {
        if (!$this->uses_site_shell()) {
            return $template;
        }
        $shell = WP_PLUGIN_DIR . '/fides-community-tools-tiles/templates/site-shell.php';
        return file_exists($shell) ? $shell : $template;
    }

    public function body_class($classes) {
        if ($this->uses_site_shell()) {
            $classes[] = 'fides-ds-shell-body';
        }
        return $classes;
    }

    /** Load styles in the head of matrix pages; the shortcode enqueues them elsewhere. */
    public function enqueue_page_assets() {
        if ($this->matrix_page()) {
            $this->enqueue_assets();
        }
    }

    private function enqueue_assets() {
        $style = 'fides-interop-matrix';
        $deps = array();
        if (class_exists('FIDES_Community_Tools_Tiles')) {
            FIDES_Community_Tools_Tiles::register_design_system_assets();
            wp_enqueue_style('fides-design-system');
            // Opens glossary definitions and profile notes.
            wp_enqueue_script('fides-design-system');
            $deps[] = 'fides-design-system';
        }
        if (class_exists('Fides_Cx_Shell') && Fides_Cx_Shell::available()) {
            wp_enqueue_style(Fides_Cx_Shell::STYLE);
            $deps[] = Fides_Cx_Shell::STYLE;
        }
        $styles = wp_styles();
        if (isset($styles->registered[$style])) {
            $styles->registered[$style]->deps = $deps;
        }
        wp_enqueue_style($style);
        wp_enqueue_script('fides-interop-matrix');
    }

    /** Title, intro and description of the page's shortcode. */
    private function page_texts() {
        $post = $this->matrix_page();
        $atts = array();
        if ($post && preg_match('/' . get_shortcode_regex(array('fides_interop_matrix')) . '/', $post->post_content, $match)) {
            $atts = (array) shortcode_parse_atts($match[3]);
        }
        return array(
            'title' => $this->title_text($atts['title'] ?? ''),
            'intro' => $this->intro_text($atts['intro'] ?? ''),
        );
    }

    /** Permalink of a published page of this site at $path, or ''. Keeps the current language. */
    private function site_page($path) {
        $page = get_page_by_path(trim($path, '/'));
        return $page && $page->post_status === 'publish' ? (string) get_permalink($page) : '';
    }

    /** Catalog overview of this site while no address is saved, else the public FIDES address. */
    private function default_catalog_url($slug) {
        $local = $this->site_page('/ecosystem-explorer/' . $slug . '/');
        return $local !== ''
            ? $local . '?profile={profile}'
            : 'https://fides.community/ecosystem-explorer/' . $slug . '/?profile={profile}';
    }

    private function learn_url() {
        return (string) apply_filters('fides_interop_matrix_learn_url', $this->site_page(self::LEARN_PATH));
    }

    /** The Tools & API overview, when this site has one; the breadcrumb step is plain text otherwise. */
    private function tools_url() {
        return (string) apply_filters('fides_interop_matrix_tools_url', $this->site_page(self::TOOLS_PATH));
    }

    private function title_text($title) {
        $title = trim((string) $title);
        return $title !== '' ? $title : __('Interop Profiles', 'fides-interop-matrix');
    }

    private function intro_text($intro) {
        $intro = trim((string) $intro);
        return $intro !== '' ? $intro : __('Compare up to three profiles to see which protocols and credential formats they support.', 'fides-interop-matrix');
    }

    public function document_title_parts($parts) {
        if ($this->matrix_page()) {
            $parts['title'] = $this->page_texts()['title'];
        }
        return $parts;
    }

    public function seo_title($title) {
        $post = $this->matrix_page();
        if (!$post || get_post_meta($post->ID, '_yoast_wpseo_title', true)) {
            return $title;
        }
        return $this->page_texts()['title'] . ' - ' . get_bloginfo('name');
    }

    public function seo_description($description) {
        if (!$this->matrix_page() || trim((string) $description) !== '') {
            return $description;
        }
        return $this->page_texts()['intro'];
    }

    public function print_meta_description() {
        if (defined('WPSEO_VERSION') || !$this->matrix_page()) {
            return;
        }
        printf('<meta name="description" content="%s">' . "\n", esc_attr($this->page_texts()['intro']));
    }

    /**
     * Render the shortcode. Enclosed content replaces the intro.
     */
    public function render_shortcode($atts, $content = '') {
        $atts = shortcode_atts(array(
            'profiles' => '', // Comma-separated list: diip-v5,haip-v1
            'theme' => 'fides', // fides, light, or dark
            'title' => '',
            'intro' => '',
            'learn' => '', // Destination of the Learn more button; an editor's choice wins over the default page
            'about' => '', // "note" when the page already has its own "About the comparison" text
        ), $atts, 'fides_interop_matrix');

        // Validate theme against whitelist
        $allowed_themes = array('fides', 'light', 'dark');
        $theme = in_array($atts['theme'], $allowed_themes, true) ? $atts['theme'] : 'fides';

        // Sanitize profiles parameter (alphanumeric, hyphens, commas only)
        $filter = array_filter(explode(',', preg_replace('/[^a-z0-9,\-]/i', '', (string) $atts['profiles'])));

        $this->enqueue_assets();

        $data = FIDES_Interop_Data::profiles();
        $profiles = $data['profiles'];
        if ($filter) {
            $profiles = array_values(array_filter($profiles, function ($entry) use ($filter) {
                return in_array($entry['profile']['id'], $filter, true);
            }));
        }

        $content = trim((string) $content);
        $intro_html = $content !== ''
            ? wpautop(do_shortcode(shortcode_unautop($content)))
            : '<p>' . esc_html($this->intro_text($atts['intro'])) . '</p>';

        // A page that still carries its own Learn more link keeps that one, so it never shows twice.
        $post = $this->matrix_page();
        // The shortcode tag itself does not count: its learn attribute feeds the button.
        $body = preg_replace('/\[fides_interop_matrix\b[^\]]*\]/', '', $post ? $post->post_content : '');
        $own_link = strpos($content . $body, trim(self::LEARN_PATH, '/')) !== false;
        $learn = trim((string) $atts['learn']);

        if (class_exists('Fides_Catalog_Closing')) {
            Fides_Catalog_Closing::register('interop', array(
                'title'        => 'Contribute to this comparison',
                'about_title'  => 'About this comparison',
                'anchor'       => 'help-us-make-the-catalog-better',
                'about_anchor' => 'about-the-comparison',
                'external'     => true,
            ));
            Fides_Catalog_Closing::set_actions('interop', array(
                array(
                    'url'      => FIDES_Interop_View::REPOSITORY_URL,
                    'label'    => 'Contribute on GitHub',
                    'external' => '1',
                ),
            ));
        }
        $about = $atts['about'];
        if (class_exists('Fides_Catalog_Closing') && Fides_Catalog_Closing::replaces('about', 'interop')) {
            $about = 'note';
        }

        $view = new FIDES_Interop_View();
        return $view->render($profiles, array(
            'title' => $this->title_text($atts['title']),
            'intro_html' => $intro_html,
            'stale' => $data['stale'],
            'theme' => $theme,
            'vocabulary' => FIDES_Interop_Data::vocabulary(),
            'learn_url' => $learn !== '' ? $learn : ($own_link ? '' : $this->learn_url()),
            'about' => $about,
            'tools_url' => $this->tools_url(),
            'catalog_urls' => array(
                'personalWallets' => get_option('fides_interop_personal_wallets_url', $this->default_catalog_url('personal-wallets')),
                'businessWallets' => get_option('fides_interop_business_wallets_url', $this->default_catalog_url('organizational-wallets')),
                'relyingParties' => get_option('fides_interop_relying_parties_url', $this->default_catalog_url('relying-party-catalog')),
            ),
        ));
    }

    /**
     * Admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            'FIDES Interop Matrix',
            'FIDES Interop Matrix',
            'manage_options',
            'fides-interop-matrix',
            array($this, 'render_admin_page')
        );
    }
    
    /**
     * Sanitize catalog URL while preserving {profile} placeholder
     */
    public function sanitize_catalog_url($url) {
        // Temporarily replace {profile} placeholder to protect it
        $placeholder = '___PROFILE_PLACEHOLDER___';
        $url = str_replace('{profile}', $placeholder, $url);
        
        // Sanitize the URL
        $url = esc_url_raw($url);
        
        // Restore the placeholder
        $url = str_replace($placeholder, '{profile}', $url);
        
        return $url;
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('fides_interop_matrix_settings', 'fides_interop_personal_wallets_url', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_catalog_url'),
            'default' => $this->default_catalog_url('personal-wallets'),
        ));
        
        register_setting('fides_interop_matrix_settings', 'fides_interop_business_wallets_url', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_catalog_url'),
            'default' => $this->default_catalog_url('organizational-wallets'),
        ));
        
        register_setting('fides_interop_matrix_settings', 'fides_interop_relying_parties_url', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_catalog_url'),
            'default' => $this->default_catalog_url('relying-party-catalog'),
        ));
        
        add_settings_section(
            'fides_interop_catalog_urls',
            'Catalog URLs',
            array($this, 'render_catalog_urls_section'),
            'fides-interop-matrix'
        );
        
        add_settings_field(
            'fides_interop_personal_wallets_url',
            'Personal Wallets URL',
            array($this, 'render_url_field'),
            'fides-interop-matrix',
            'fides_interop_catalog_urls',
            array('field' => 'fides_interop_personal_wallets_url', 'placeholder' => $this->default_catalog_url('personal-wallets'))
        );
        
        add_settings_field(
            'fides_interop_business_wallets_url',
            'Business Wallets URL',
            array($this, 'render_url_field'),
            'fides-interop-matrix',
            'fides_interop_catalog_urls',
            array('field' => 'fides_interop_business_wallets_url', 'placeholder' => $this->default_catalog_url('organizational-wallets'))
        );
        
        add_settings_field(
            'fides_interop_relying_parties_url',
            'Relying Party Websites URL',
            array($this, 'render_url_field'),
            'fides-interop-matrix',
            'fides_interop_catalog_urls',
            array('field' => 'fides_interop_relying_parties_url', 'placeholder' => $this->default_catalog_url('relying-party-catalog'))
        );
    }
    
    /**
     * Render catalog URLs section description
     */
    public function render_catalog_urls_section() {
        echo '<p>Configure the URLs for the wallet and relying party catalogs. Use <code>{profile}</code> as a placeholder for the profile name (for example DIIP v5 or HAIP v1). Use the query parameter the target catalog reads.</p>';
    }
    
    /**
     * Render URL input field
     */
    public function render_url_field($args) {
        $field = $args['field'];
        $value = get_option($field, $args['placeholder']);
        printf(
            '<input type="url" name="%s" value="%s" class="regular-text" placeholder="%s" />',
            esc_attr($field),
            esc_attr($value),
            esc_attr($args['placeholder'])
        );
        echo '<p class="description">The placeholder <code>{profile}</code> will be replaced with the profile name.</p>';
    }
    
    /**
     * Admin page
     */
    public function render_admin_page() {
        // Check user permissions
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Show settings saved message
        if (isset($_GET['settings-updated'])) {
            add_settings_error('fides_interop_messages', 'fides_interop_message', 'Settings Saved', 'updated');
        }
        
        settings_errors('fides_interop_messages');
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <p>This plugin displays an interactive comparison matrix for interoperability profiles. Data is automatically loaded from the <a href="https://github.com/FIDEScommunity/fides-interop-profiles" target="_blank">FIDES GitHub repository</a>.</p>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('fides_interop_matrix_settings');
                do_settings_sections('fides-interop-matrix');
                submit_button('Save Settings');
                ?>
            </form>
            
            <hr />
            
            <h2>Shortcode Usage</h2>
            <p>Use the following shortcode to display the interop profile matrix:</p>
            <code>[fides_interop_matrix]</code>
            
            <h3>Profile Selection</h3>
            <p>Users can compare up to <strong>3 profiles at a time</strong>. They can:</p>
            <ul>
                <li>Check/uncheck profiles to compare (maximum 3 selected)</li>
                <li>Use "Reset" to restore the default selection (DIIP v5, EUDI Wallet ARF, HAIP v1)</li>
                <li>Their selection is automatically saved and restored on next visit</li>
            </ul>
            <p><strong>Note:</strong> On phones the matrix shows the columns that fit; arrows and swiping move between the selected profiles. A link with <code>?profile=haip-v1</code> opens that profile without changing the visitor's saved selection.</p>
            
            <h3>Shortcode Options</h3>
            <table class="widefat" style="max-width: 800px;">
                <thead>
                    <tr>
                        <th>Attribute</th>
                        <th>Values</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>profiles</code></td>
                        <td>diip-v4,diip-v5,haip-v1</td>
                        <td>Pre-filter specific profiles (comma-separated). Users can still select from these filtered profiles using the selector. Leave empty to show all available profiles.</td>
                    </tr>
                    <tr>
                        <td><code>title</code>, <code>intro</code></td>
                        <td>Text</td>
                        <td>Page heading and introduction. Enclosed content replaces the introduction.</td>
                    </tr>
                    <tr>
                        <td><code>theme</code></td>
                        <td>fides, light, dark</td>
                        <td>Accepted for existing pages. The redesigned matrix has one light theme.</td>
                    </tr>
                </tbody>
            </table>
            
            <h3>Examples</h3>
            <p><code>[fides_interop_matrix]</code> - Show all available profiles with profile selector (default: DIIP v5, EUDI Wallet ARF, HAIP v1)</p>
            <p><code>[fides_interop_matrix profiles="diip-v5,haip-v1"]</code> - Pre-filter to only show DIIP v5 and HAIP v1 in the selector</p>
            <p><code>[fides_interop_matrix intro="Compare interoperability profiles."]</code> - Use another introduction</p>
            
            <h2>Available Profiles</h2>
            <p>Current profiles in the matrix:</p>
            <ul>
                <li><strong>DIIP v4</strong> - Digital Identity Interoperability Profile v4</li>
                <li><strong>DIIP v5</strong> - Digital Identity Interoperability Profile v5</li>
                <li><strong>HAIP v1</strong> - OpenID4VC High Assurance Interoperability Profile 1.0</li>
                <li><strong>EUDI Wallet ARF</strong> - HAIP 1.0 as applied by ARF 3.0.0 and Implementing Regulation (EU) 2026/1731</li>
                <li><strong>Swiyu beta</strong> - swiyu Trust Infrastructure Interoperability Profile (public beta)</li>
            </ul>
        </div>
        <?php
    }
}

// Initialize plugin
FIDES_Interop_Matrix::get_instance();
