<?php
/** FloraSelector display localization. Stored source values never change. */
if (!defined('ABSPATH')) exit;

function tbpa_translation_data($file) {
    static $cache = array();
    if (!isset($cache[$file])) {
        $path = TBPA_DIR . 'data/' . $file . '.json';
        $raw = is_readable($path) ? file_get_contents($path) : false;
        $value = $raw !== false ? json_decode($raw, true) : null;
        $cache[$file] = is_array($value) ? $value : array();
    }
    return $cache[$file];
}
function tbpa_ui_dictionary($section, $lang) {
    $data = tbpa_translation_data('ui-i18n');
    return isset($data[$section][$lang]) ? $data[$section][$lang] : ($data[$section]['en'] ?? array());
}
function tbpa_display_phrase_map($lang) {
    static $cache = array();
    if (isset($cache[$lang])) return $cache[$lang];
    $rows = tbpa_translation_data('display-i18n');
    $out = array();
    foreach ($rows as $source => $translations) {
        $out[$source] = isset($translations[$lang]) ? $translations[$lang] : $source;
    }
    return $cache[$lang] = $out;
}
/** One pass, Unicode word boundaries; never translate a fragment inside a name. */
function tbpa_translate_display_piece($piece, $map, $pattern_key = null) {
    if ($piece === '' || !$map) return $piece;
    $trimmed = trim($piece);
    if (array_key_exists($trimmed, $map)) {
        $offset = strpos($piece, $trimmed);
        return substr_replace($piece, $map[$trimmed], $offset, strlen($trimmed));
    }
    static $patterns = array();
    $key = $pattern_key ?? md5(serialize($map));
    if (!isset($patterns[$key])) {
        $keys = array_keys($map);
        usort($keys, static function($a, $b) { return strlen($b) <=> strlen($a); });
        $patterns[$key] = array(); $parts = array(); $size = 0;
        foreach ($keys as $source) {
            if ($source === '') continue;
            $left = preg_match('/^[\p{L}\p{N}_]/u', $source) ? '(?<![\p{L}\p{N}_])' : '';
            $right = preg_match('/[\p{L}\p{N}_]$/u', $source) ? '(?![\p{L}\p{N}_])' : '';
            $part = $left . preg_quote($source, '~') . $right;
            // PCRE has a compiled-pattern size limit. Gather all matches against
            // the original string before replacing, so chunks cannot cascade.
            if ($size + strlen($part) > 10000 && $parts) {
                $patterns[$key][] = '~(?:' . implode('|', $parts) . ')~u';
                $parts = array(); $size = 0;
            }
            $parts[] = $part; $size += strlen($part) + 1;
        }
        if ($parts) $patterns[$key][] = '~(?:' . implode('|', $parts) . ')~u';
    }
    $found = array();
    foreach ($patterns[$key] as $pattern) {
        preg_match_all($pattern, $piece, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as $match) $found[] = array($match[1], strlen($match[0]), $match[0]);
    }
    usort($found, static function($a, $b) { return ($a[0] <=> $b[0]) ?: ($b[1] <=> $a[1]); });
    $result = ''; $cursor = 0;
    foreach ($found as $match) {
        if ($match[0] < $cursor) continue;
        $result .= substr($piece, $cursor, $match[0] - $cursor) . $map[$match[2]];
        $cursor = $match[0] + $match[1];
    }
    return $result . substr($piece, $cursor);
}
/** Skip scripts, styles and editable source content. Translate only UI attributes. */
function tbpa_translate_display_html($html, $map) {
    $pattern_key = md5(serialize($map));
    $protected = array();
    $html = preg_replace_callback('~<(script|style|textarea|code|pre)\b[^>]*>[\s\S]*?</\1>|<span\b[^>]*data-tbpa-localized[^>]*>[\s\S]*?</span>~i', static function($m) use (&$protected) {
        $key = "\x1A" . count($protected) . "\x1A";
        $protected[$key] = $m[0];
        return $key;
    }, (string)$html);
    $parts = preg_split('/(<[^>]+>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as &$part) {
        if ($part === '') continue;
        if ($part[0] !== '<') {
            $decoded = html_entity_decode($part, ENT_QUOTES, 'UTF-8');
            $translated = tbpa_translate_display_piece($decoded, $map, $pattern_key);
            if ($translated !== $decoded) $part = htmlspecialchars($translated, ENT_NOQUOTES, 'UTF-8');
            continue;
        }
        $part = preg_replace_callback('/\b(placeholder|aria-label|title|alt)=(["\'])(.*?)\2/is', static function($m) use ($map, $pattern_key) {
            $text = html_entity_decode($m[3], ENT_QUOTES, 'UTF-8');
            $text = tbpa_translate_display_piece($text, $map, $pattern_key);
            return $m[1] . '=' . $m[2] . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . $m[2];
        }, $part);
        if (preg_match('/^<input\b/i', $part) && preg_match('/\btype=["\'](?:submit|button)["\']/i', $part)) {
            $part = preg_replace_callback('/\bvalue=(["\'])(.*?)\1/is', static function($m) use ($map, $pattern_key) {
                return 'value=' . $m[1] . htmlspecialchars(tbpa_translate_display_piece(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'), $map, $pattern_key), ENT_QUOTES, 'UTF-8') . $m[1];
            }, $part);
        }
    }
    unset($part);
    return strtr(implode('', $parts), $protected);
}
function tbpa_plant_translation_record($plant) {
    if (!is_array($plant) || empty($plant['name'])) return array();
    if (!empty($plant['source']) && $plant['source'] === 'custom') return array();
    // Explicit botanical/pack identity never falls back to a core common name.
    if (!empty($plant['_floraselector_addon']) || !empty($plant['_source_package'])) return array();
    $rows = tbpa_translation_data('plant-i18n');
    $key = isset($plant['_tbpa_i18n_id']) ? (string)$plant['_tbpa_i18n_id'] : '';
    if ($key !== '' && isset($rows[$key])) return $rows[$key];
    // Backward compatible fallback only for legacy core records with no species.
    if (!empty($plant['latin_name'])) return array();
    foreach ($rows as $row) {
        if (($row['sourceName'] ?? '') === $plant['name']) return $row;
    }
    return array();
}
function tbpa_localize_plant($plant, $lang) {
    if (!is_array($plant)) return $plant;
    $out = $plant;
    $out['_tbpaSourceName'] = $plant['_tbpaSourceName'] ?? ($plant['name'] ?? '');
    $row = tbpa_plant_translation_record($plant);
    $field = 'name_' . $lang;
    // Shipped core dictionary is authoritative, including stale imported name columns.
    if (!empty($row['name'][$lang])) $out['name'] = $row['name'][$lang];
    elseif (!empty($plant[$field])) $out['name'] = $plant[$field];
    elseif ($lang !== 'nl' && ($plant['source'] ?? '') !== 'custom' && !empty($plant['latin_name'])) $out['name'] = $plant['latin_name'];
    // Regional common names may describe a genus; always show the exact species.
    if ((!empty($plant['_floraselector_addon']) || !empty($plant['_source_package'])) && !empty($plant['latin_name']) && stripos($out['name'], $plant['latin_name']) === false) {
        $out['name'] .= ' (' . $plant['latin_name'] . ')';
    }
    foreach (array('note', 'source_note', 'best_place') as $key) {
        if (isset($plant[$key . '_' . $lang]) && $plant[$key . '_' . $lang] !== '') {
            $out[$key] = $plant[$key . '_' . $lang];
        } elseif (isset($row['values'][$key][$lang]) && isset($row['values'][$key]['nl']) && ($plant[$key] ?? '') === $row['values'][$key]['nl']) {
            // Only use a shipped translation while its source content still matches.
            $out[$key] = $row['values'][$key][$lang];
        }
    }
    $aliases = isset($row['name']) ? array_values($row['name']) : array();
    foreach (array('nl','en','fr','de','sv','nb','da','es') as $code) if (!empty($plant['name_' . $code])) $aliases[] = $plant['name_' . $code];
    $out['_tbpaAliases'] = array_values(array_unique(array_merge($aliases, array($plant['name'] ?? ''))));
    $out['_tbpaLocalized'] = $lang;
    return $out;
}
function tbpa_frontend_localized_plants() {
    $lang = tbpa_current_language('frontend');
    return array_map(static function($p) use ($lang) { return tbpa_localize_plant($p, $lang); }, tbpa_all_plants_for_admin());
}
function tbpa_admin_plant_name($plant) {
    $p = tbpa_localize_plant($plant, tbpa_current_language('admin'));
    return '<span data-tbpa-localized="1">' . esc_html($p['name'] ?? '') . '</span>';
}
function tbpa_month_labels($context = 'admin') {
    $data = tbpa_translation_data('ui-i18n');
    $lang = tbpa_current_language($context);
    return array_combine(range(1,12), $data['months'][$lang] ?? $data['months']['en']);
}
function tbpa_flowering_label($plant, $context = 'admin') {
    $labels = tbpa_month_labels($context);
    $months = $plant['flowering_months'] ?? array();
    if (!is_array($months)) $months = preg_split('/[,;\s]+/', (string)$months);
    $months = array_values(array_unique(array_filter(array_map('intval', $months), static function($n) { return $n >= 1 && $n <= 12; })));
    if (!$months) return tbpa_admin_display_value($plant['flowering'] ?? '—');
    sort($months);
    $parts = array(); $start = $last = $months[0];
    foreach (array_slice($months,1) as $n) {
        if ($n === $last + 1) { $last = $n; continue; }
        $parts[] = $labels[$start] . ($start !== $last ? '–' . $labels[$last] : '');
        $start = $last = $n;
    }
    $parts[] = $labels[$start] . ($start !== $last ? '–' . $labels[$last] : '');
    return implode(', ', $parts);
}
function tbpa_climate_region_label($id, $fallback, $context = 'frontend') {
    $rows = tbpa_translation_data('regions-i18n');
    $lang = tbpa_current_language($context);
    return $rows[$id][$lang] ?? $fallback;
}
function tbpa_localized_region_labels($context = 'frontend') {
    $lang = tbpa_current_language($context);
    $out = array();
    foreach (tbpa_translation_data('regions-i18n') as $id => $labels) $out[$id] = $labels[$lang] ?? $id;
    return $out;
}

function tbpa_localized_country_labels($context = 'frontend') {
    $rows = tbpa_translation_data('countries-i18n');
    $lang = tbpa_current_language($context === 'admin' ? 'admin' : 'frontend');
    $out = array();
    foreach ($rows as $code => $labels) if (!empty($labels[$lang])) $out[$code] = $labels[$lang];
    return $out;
}
