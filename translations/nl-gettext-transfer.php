<?php
/**
 * Dutch (nl_NL) TranslatePress gettext strings of the Interop Profiles plugin.
 * Same conventions as the design-pilot nl-translations-transfer tool: the key is
 * the English source, only EMPTY rows are filled, existing translations are kept.
 * Exception: an entry may list "replaces", wording an earlier package of ours shipped; only that exact text is updated.
 *
 *   wp eval-file nl-gettext-transfer.php status       <nl_NL.json>                 dry run, changes nothing
 *   wp eval-file nl-gettext-transfer.php import-apply <nl_NL.json> <state.json>    fill empty rows; adds missing rows first
 *   wp eval-file nl-gettext-transfer.php verify       <nl_NL.json>                 exit 1 when a string has no translation
 *   wp eval-file nl-gettext-transfer.php revert       <nl_NL.json> <state.json>    blank what import-apply wrote, unless edited since
 *
 * Reads and writes only rows of the fides-interop-matrix domain in the TranslatePress gettext tables.
 */

if (! defined('ABSPATH')) {
    exit;
}

$mode  = isset($args[0]) ? (string) $args[0] : 'status';
$file  = isset($args[1]) ? (string) $args[1] : __DIR__ . '/nl_NL.json';
$state = isset($args[2]) ? (string) $args[2] : '';
$fail  = static function (string $message): void {
    fwrite(STDERR, "STOP: $message\n");
    exit(1);
};

if (! in_array($mode, array('status', 'import-apply', 'verify', 'revert'), true)) {
    $fail("unknown mode '$mode'");
}
if (in_array($mode, array('import-apply', 'revert'), true) && $state === '') {
    $fail("$mode needs a state file path");
}
$doc = json_decode((string) file_get_contents($file), true);
if (! is_array($doc) || empty($doc['entries']) || ($doc['language'] ?? '') !== 'nl_NL') {
    $fail("not a nl_NL transfer file: $file");
}
if (! class_exists('TRP_Translate_Press')) {
    $fail('TranslatePress is not active on this site');
}

global $wpdb;
$domain = (string) $doc['domain'];
$table  = $wpdb->prefix . 'trp_gettext_nl_nl';
if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) {
    $fail("no $table: add Dutch as a language in TranslatePress first");
}
$rows_for = static function (string $original) use ($wpdb, $table, $domain): array {
    return $wpdb->get_results($wpdb->prepare("SELECT id, translated, status FROM $table WHERE domain = %s AND BINARY original = %s", $domain, $original)); // phpcs:ignore
};

if ($mode === 'revert') {
    $written = json_decode((string) file_get_contents($state), true);
    if (! is_array($written)) {
        $fail("cannot read state file $state");
    }
    $reverted = 0;
    $kept     = 0;
    foreach ($written as $id => $record) {
        $translation = is_array($record) ? (string) $record['new'] : (string) $record;
        $current = $wpdb->get_var($wpdb->prepare("SELECT translated FROM $table WHERE id = %d AND domain = %s", $id, $domain)); // phpcs:ignore
        if ($current === $translation) {
            $previous = is_array($record) ? (string) ($record['old'] ?? '') : '';
            $wpdb->update($table, array('translated' => $previous, 'status' => $previous === '' ? 0 : 2), array('id' => (int) $id));
            $reverted++;
        } else {
            $kept++;
        }
    }
    wp_cache_flush();
    echo "reverted: $reverted, changed since import (kept): $kept\n";
    return;
}

$stat    = array('add' => 0, 'same' => 0, 'differs' => array(), 'missing_row' => 0, 'untranslated' => array());
$written = $state !== '' && is_file($state) ? (array) json_decode((string) file_get_contents($state), true) : array();

foreach ($doc['entries'] as $entry) {
    $original    = (string) $entry['original'];
    $translation = (string) $entry['translation'];
    $rows        = $rows_for($original);

    if (! $rows) {
        $stat['missing_row']++;
        if ($mode === 'verify') {
            $stat['untranslated'][] = $original;
            continue;
        }
        if ($mode === 'status') {
            $stat['add']++;
            continue;
        }
        // A string TranslatePress has not met yet (for example an outage notice): register it the way TranslatePress does.
        $query = TRP_Translate_Press::get_trp_instance()->get_component('query')->get_query_component('gettext_insert_update');
        $query->insert_gettext_strings(
            array(
                array(
                    'original'        => $original,
                    'translated'      => '',
                    'domain'          => $domain,
                    'context'         => 'trp_context',
                    'original_plural' => '',
                    'plural_form'     => 0,
                ),
            ),
            'nl_NL'
        );
        $rows = $rows_for($original);
        if (! $rows) {
            $fail("could not add a row for: $original");
        }
    }

    foreach ($rows as $row) {
        $old = (string) $row->translated;
        if (trim($old) === '' || in_array($old, (array) ($entry['replaces'] ?? array()), true)) {
            $stat['add']++;
            if ($mode === 'verify') {
                $stat['untranslated'][] = $original;
            } elseif ($mode === 'import-apply') {
                $wpdb->update($table, array('translated' => $translation, 'status' => 2), array('id' => (int) $row->id));
                $written[ (int) $row->id ] = array('new' => $translation, 'old' => trim($old) === '' ? '' : $old);
            }
        } elseif ((string) $row->translated === $translation) {
            $stat['same']++;
        } else {
            $stat['differs'][] = $original . ' => ' . $row->translated;
        }
    }
}

if ($mode === 'import-apply') {
    file_put_contents($state, wp_json_encode((object) $written, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    wp_cache_flush();
}

echo ($mode === 'import-apply' ? 'APPLIED' : 'CHECK (nothing changed)') . ': ' . count($doc['entries']) . " strings\n";
echo "  empty or new rows: {$stat['add']}" . ($mode === 'import-apply' ? ' [written]' : '') . "\n";
echo "  same translation: {$stat['same']}\n";
echo '  existing translation differs (kept): ' . count($stat['differs']) . "\n";
foreach ($stat['differs'] as $line) {
    echo "    $line\n";
}
if ($mode === 'verify') {
    echo '  without translation: ' . count($stat['untranslated']) . "\n";
    foreach ($stat['untranslated'] as $line) {
        echo "    $line\n";
    }
    if ($stat['untranslated']) {
        exit(1);
    }
}
