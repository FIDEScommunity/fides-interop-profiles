<?php
/**
 * Profile and vocabulary data for the matrix.
 *
 * Sources and order are the ones the plugin always used: the GitHub aggregate
 * first, the bundled snapshot as fallback (reversed on *.local development
 * hosts). The last successful GitHub copy is kept, so a short outage does not
 * immediately fall back to the bundled snapshot.
 *
 * © 2026 FIDES Labs BV
 */

if (!defined('ABSPATH')) {
    exit;
}

final class FIDES_Interop_Data {

    const PROFILES_URL = 'https://raw.githubusercontent.com/FIDEScommunity/fides-interop-profiles/main/data/aggregated.json';
    const VOCABULARY_URL = 'https://raw.githubusercontent.com/FIDEScommunity/fides-interop-profiles/main/data/vocabulary.json';

    /** How long a GitHub response is reused before it is requested again. */
    const FRESH_SECONDS = 900;
    /** How long to wait before a failed request is retried. */
    const RETRY_SECONDS = 300;
    /** A last good copy older than this is shown with the outage notice. */
    const STALE_SECONDS = 43200;

    /**
     * @return array{profiles: array<int, array<string, mixed>>, stale: bool}
     */
    public static function profiles(): array {
        $result = self::load('profiles', self::PROFILES_URL, 'aggregated.json', 'profiles');
        $profiles = array();
        foreach ((array) ($result['data']['profiles'] ?? array()) as $entry) {
            if (is_array($entry) && !empty($entry['profile']['id'])) {
                $profiles[] = $entry;
            }
        }
        return array('profiles' => $profiles, 'stale' => $result['stale']);
    }

    /**
     * Profiles without any request: the last GitHub copy, else the bundled snapshot. For links from other pages.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cached_profiles(): array {
        $good = get_option('fides_interop_profiles_last_good');
        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
        $data = substr($host, -6) !== '.local' && is_array($good) && !empty($good['data']['profiles']) ? $good['data'] : null;
        if ($data === null) {
            $path = dirname(__DIR__) . '/assets/aggregated.json';
            $data = is_readable($path) ? json_decode((string) file_get_contents($path), true) : null;
        }
        return array_values(array_filter((array) ($data['profiles'] ?? array()), static function ($entry) {
            return is_array($entry) && !empty($entry['profile']['id']);
        }));
    }

    /** @return array<string, array<string, mixed>> */
    public static function vocabulary(): array {
        $result = self::load('vocabulary', self::VOCABULARY_URL, 'vocabulary.json', 'terms');
        $terms = $result['data']['terms'] ?? array();
        return is_array($terms) ? $terms : array();
    }

    /**
     * @return array{data: array<string, mixed>, stale: bool}
     */
    private static function load(string $name, string $url, string $file, string $required): array {
        $bundled = static function () use ($file, $required): array {
            $path = dirname(__DIR__) . '/assets/' . $file;
            $data = is_readable($path) ? json_decode((string) file_get_contents($path), true) : null;
            return is_array($data) && !empty($data[$required]) ? $data : array();
        };

        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
        if (substr($host, -6) === '.local') {
            $data = $bundled();
            if ($data) {
                return array('data' => $data, 'stale' => false);
            }
        }

        $key = 'fides_interop_' . $name;
        $good = get_option($key . '_last_good');
        $good = is_array($good) && !empty($good['data']) ? $good : null;

        if ($good && get_transient($key . '_fresh')) {
            return array('data' => $good['data'], 'stale' => false);
        }

        if (!get_transient($key . '_failed')) {
            $response = wp_remote_get($url, array('timeout' => 4));
            if (!is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200) {
                $data = json_decode((string) wp_remote_retrieve_body($response), true);
                if (is_array($data) && !empty($data[$required])) {
                    update_option($key . '_last_good', array('time' => time(), 'data' => $data), false);
                    set_transient($key . '_fresh', 1, self::FRESH_SECONDS);
                    return array('data' => $data, 'stale' => false);
                }
            }
            set_transient($key . '_failed', 1, self::RETRY_SECONDS);
        }

        if ($good) {
            return array('data' => $good['data'], 'stale' => (time() - (int) $good['time']) > self::STALE_SECONDS);
        }

        return array('data' => $bundled(), 'stale' => true);
    }
}
