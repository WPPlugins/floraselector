<?php
/**
 * Plugin Name: FloraSelector
 * Plugin URI: https://floraselector.com/
 * Description: Free plant advisor for gardens, balconies and planters, with climate-based recommendations.
 * Version: 2.1.11
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Ollicom Belgium
 * Author URI: https://ollicom.eu/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: floraselector
 */

if (!defined('ABSPATH')) exit;

define('TBPA_PRO_VERSION', false);
define('TBPA_VERSION', '2.1.11');
// Asset build changes with each release to refresh browser/CDN caches.
define('TBPA_BUILD', '2.1.11');
define('TBPA_DIR', plugin_dir_path(__FILE__));
define('TBPA_URL', plugin_dir_url(__FILE__));
require_once TBPA_DIR . 'includes/localization.php';


function tbpa_safe_put_contents($path, $data) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    global $wp_filesystem;
    if (!WP_Filesystem() || !$wp_filesystem) return false;
    return $wp_filesystem->put_contents($path, $data, FS_CHMOD_FILE);
}
/* ---------- FloraSelector multilingual framework ---------- */
function tbpa_supported_languages() {
    return array(
        'en' => 'English',
        'nl' => 'Nederlands',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'sv' => 'Svenska',
        'nb' => 'Norsk (bokmål)',
        'da' => 'Dansk',
        'es' => 'Español',
    );
}


/*
 * Core countries remain available in every FloraSelector edition.
 * Active regional add-ons extend this list; they never replace the Core set.
 */
function tbpa_core_countries() {
    return array('NL','BE','DE','FR','LU','AT','CH','ES','PT','IT','GB','IE','DK','NO','SE','FI');
}
function tbpa_supported_countries() {
    $countries = tbpa_core_countries();
    if (function_exists('tbpa_addon_countries')) {
        $countries = array_merge($countries, array_keys(tbpa_addon_countries()));
    }
    return array_values(array_unique(array_map('strtoupper', $countries)));
}

/*
 * Free edition: no artificial country quota. Administrators may expose any
 * subset of the countries for which this build actually contains climate data.
 */
function tbpa_enabled_countries() {
    $supported = tbpa_supported_countries();
    $saved = get_option('tbpa_enabled_countries', null);
    if (!is_array($saved)) return $supported; // Preserve existing installs: all available countries remain visible.

    $enabled = array_values(array_intersect($supported, array_map('strtoupper', array_map('sanitize_key', $saved))));
    return $enabled ? $enabled : $supported;
}

function tbpa_country_label($code, $context = 'frontend') {
    $lang = tbpa_current_language($context === 'admin' ? 'admin' : 'frontend');
    $code = strtoupper((string) $code);
    // Core owns the known country names, including countries from older add-ons.
    $labels = tbpa_translation_data('countries-i18n');
    if (!empty($labels[$code][$lang])) return $labels[$code][$lang];
    if (function_exists('tbpa_addon_country_label')) {
        $label = tbpa_addon_country_label($code, $lang);
        if ($label !== '') return $label;
    }
    return $code;
}

function tbpa_country_settings_text($key) {
    $lang = tbpa_current_language('admin');
    $texts = array(
        'title' => array(
            'nl'=>'Beschikbare landen in FloraSelector',
            'en'=>'Countries available in FloraSelector',
            'fr'=>'Pays disponibles dans FloraSelector',
            'de'=>'In FloraSelector verfügbare Länder',
            'sv'=>'Tillgängliga länder i FloraSelector',
            'nb'=>'Tilgjengelige land i FloraSelector',
            'da'=>'Tilgængelige lande i FloraSelector',
            'es'=>'Países disponibles en FloraSelector',
        ),
        'help' => array(
            'nl'=>'Bepaal welke ondersteunde landen bezoekers in het landkeuzeveld van FloraSelector kunnen kiezen. Deze instelling geldt alleen voor de FloraSelector-plugin en niet voor de rest van de website.',
            'en'=>'Choose which supported countries visitors can select in FloraSelector’s country field. This setting applies only to the FloraSelector plugin and not to the rest of the website.',
            'fr'=>'Choisissez les pays pris en charge que les visiteurs peuvent sélectionner dans le champ pays de FloraSelector. Ce réglage s’applique uniquement à l’extension FloraSelector et non au reste du site.',
            'de'=>'Legen Sie fest, welche unterstützten Länder Besucher im Länderfeld von FloraSelector auswählen können. Diese Einstellung gilt nur für das FloraSelector-Plugin und nicht für den Rest der Website.',
            'sv'=>'Välj vilka länder som stöds och som besökare kan välja i FloraSelectors landfält. Inställningen gäller endast FloraSelector, inte resten av webbplatsen.',
            'nb'=>'Velg hvilke støttede land besøkende kan velge i landfeltet i FloraSelector. Denne innstillingen gjelder bare FloraSelector, ikke resten av nettstedet.',
            'da'=>'Vælg, hvilke understøttede lande besøgende kan vælge i FloraSelectors landefelt. Indstillingen gælder kun FloraSelector og ikke resten af webstedet.',
            'es'=>'Elige qué países compatibles pueden seleccionar los visitantes en el campo de país de FloraSelector. Este ajuste solo se aplica a FloraSelector, no al resto del sitio web.',
        ),
        'climate' => array(
            'nl'=>'Alleen landen waarvoor deze FloraSelector-versie postcode- en klimaatdata bevat, kunnen worden geselecteerd.',
            'en'=>'Only countries for which this FloraSelector version contains postcode and climate data can be selected.',
            'fr'=>'Seuls les pays pour lesquels cette version de FloraSelector contient des données de codes postaux et de climat peuvent être sélectionnés.',
            'de'=>'Es können nur Länder ausgewählt werden, für die diese FloraSelector-Version Postleitzahl- und Klimadaten enthält.',
            'sv'=>'Endast länder som den här versionen av FloraSelector har postnummer- och klimatdata för kan väljas.',
            'nb'=>'Bare land som denne versjonen av FloraSelector har postnummer- og klimadata for, kan velges.',
            'da'=>'Kun lande, som denne version af FloraSelector indeholder postnummer- og klimadata for, kan vælges.',
            'es'=>'Solo se pueden seleccionar los países para los que esta versión de FloraSelector contiene datos de códigos postales y clima.',
        ),
        'free' => array(
            'nl'=>'FloraSelector Free legt geen maximum op: je kunt één, meerdere of alle beschikbare landen activeren.',
            'en'=>'FloraSelector Free has no country limit: you can enable one, several, or all available countries.',
            'fr'=>'FloraSelector Free n’impose aucune limite de pays : vous pouvez activer un, plusieurs ou tous les pays disponibles.',
            'de'=>'FloraSelector Free hat keine Länderbegrenzung: Sie können ein, mehrere oder alle verfügbaren Länder aktivieren.',
            'sv'=>'FloraSelector Free har ingen landsgräns: du kan aktivera ett, flera eller alla tillgängliga länder.',
            'nb'=>'FloraSelector Free har ingen landegrense: du kan aktivere ett, flere eller alle tilgjengelige land.',
            'da'=>'FloraSelector Free har ingen landegrænse: Du kan aktivere ét, flere eller alle tilgængelige lande.',
            'es'=>'FloraSelector Free no tiene límite de países: puedes activar uno, varios o todos los países disponibles.',
        ),
        'required' => array(
            'nl'=>'Selecteer minimaal één land.',
            'en'=>'Select at least one country.',
            'fr'=>'Sélectionnez au moins un pays.',
            'de'=>'Wählen Sie mindestens ein Land aus.',
            'sv'=>'Välj minst ett land.',
            'nb'=>'Velg minst ett land.',
            'da'=>'Vælg mindst ét land.',
            'es'=>'Selecciona al menos un país.',
        ),
    );
    return isset($texts[$key][$lang]) ? $texts[$key][$lang] : (isset($texts[$key]['en']) ? $texts[$key]['en'] : $key);
}

function tbpa_language_mode($context = 'frontend') {
    $allowed = array_merge(array('auto'), array_keys(tbpa_supported_languages()));

    if ($context === 'admin') {
        $mode = (string) get_option('tbpa_admin_language_mode', 'auto');
        return in_array($mode, $allowed, true) ? $mode : 'auto';
    }

    // Backward compatibility: the original shared option becomes the
    // FloraSelector visitor/frontend language until the new setting is saved.
    $mode = get_option('tbpa_frontend_language_mode', null);
    if ($mode === null) {
        $mode = get_option('tbpa_language_mode', 'auto');
    }
    $mode = (string) $mode;
    return in_array($mode, $allowed, true) ? $mode : 'auto';
}

function tbpa_language_from_locale($locale) {
    $locale = strtolower(str_replace('_', '-', (string) $locale));
    if ($locale === 'no' || strpos($locale, 'no-') === 0) return 'nb';
    foreach (array('en','nl','fr','de','sv','nb','da','es') as $code) {
        if ($locale === $code || strpos($locale, $code . '-') === 0) return $code;
    }
    return 'en';
}

/**
 * Resolve the active FloraSelector language.
 * A forced plugin language wins. In automatic mode the frontend checks
 * common multilingual plugins first, then falls back to the WordPress locale.
 */
function tbpa_current_language($context = 'frontend', $ignore_visitor = false) {
    $forced = tbpa_language_mode($context === 'admin' ? 'admin' : 'frontend');

    // Frontend visitor language preference. "Automatic" removes this cookie
    // and falls back to the configured/site language detection below.
    // A visitor cookie is intentionally considered only in Automatic mode. A
    // fixed administrator setting must always win, including for visitors who
    // previously selected another language.
    if (!$ignore_visitor && $context === 'frontend' && $forced === 'auto' && isset($_COOKIE['tbpa_frontend_lang']) && is_string($_COOKIE['tbpa_frontend_lang'])) {
        $visitor_lang = sanitize_key(wp_unslash($_COOKIE['tbpa_frontend_lang']));
        if (in_array($visitor_lang, array_keys(tbpa_supported_languages()), true)) {
            return $visitor_lang;
        }
    }

    if ($forced !== 'auto' && !($context === 'frontend' && $ignore_visitor)) return $forced;
    // The translated page's language is sent by the cacheable shell. AJAX has no page locale.
    if (!$ignore_visitor && $context === 'frontend' && wp_doing_ajax()) {
        $action = isset($_POST['action']) && is_string($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
        $lang = isset($_POST['tbpa_page_language']) && is_string($_POST['tbpa_page_language']) ? sanitize_key(wp_unslash($_POST['tbpa_page_language'])) : '';
        if (in_array($action, array('tbpa_advisor_bootstrap','tbpa_advisor_catalogue','tbpa_climate_lookup'), true)
            && in_array($lang, array_keys(tbpa_supported_languages()), true)) return $lang;
    }

    if ($context === 'frontend' && !is_admin()) {
        if (function_exists('pll_current_language')) {
            $pll = pll_current_language('slug');
            if ($pll) return tbpa_language_from_locale($pll);
        }

        if (has_filter('wpml_current_language')) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public hook name defined by WPML; FloraSelector cannot rename it.
            $wpml = apply_filters('wpml_current_language', null);
            if ($wpml) return tbpa_language_from_locale($wpml);
        }

        if (function_exists('trp_get_current_language')) {
            $trp = trp_get_current_language();
            if ($trp) return tbpa_language_from_locale($trp);
        }
    }

    if ($context === 'admin') {
        // In automatic mode the FloraSelector backend follows the current
        // WordPress user's interface language. Fall back to the site locale.
        $locale = function_exists('get_user_locale') ? get_user_locale() : get_locale();
        return tbpa_language_from_locale($locale);
    }

    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
    return tbpa_language_from_locale($locale);
}

function tbpa_i18n_catalog() {
    return array(
        'sv' => array(
            'petSafety' => 'Säkerhet för husdjur',
            'childSafety' => 'Säkerhet för barn',
            'safe' => 'Säker',
            'caution' => 'Försiktighet',
            'toxic' => 'Giftig',
            'unknownSafety' => 'Okänd',
            'safetyNoKnownRisk' => 'Ingen känd risk',
            'safetyCaution' => 'Var försiktig',
            'safetyToxicIfIngested' => 'Giftig vid förtäring',
            'language_settings' => 'FloraSelector-språk',
            'flora_only_title' => 'Dessa inställningar gäller endast FloraSelector.',
            'flora_only_help' => 'De ändrar inte språket i WordPress, ditt tema, andra tillägg eller resten av webbplatsen.',
            'visitor_language_title' => 'FloraSelector-språk för besökare',
            'visitor_language_label' => 'Tilläggets språk för besökare',
            'visitor_language_help' => 'Styr endast språket i FloraSelector som visas för webbplatsens besökare.',
            'visitor_language_auto_help' => 'Automatiskt läge följer sidans eller webbplatsens aktiva språk när det är tillgängligt. Besökare kan fortfarande ändra språk i FloraSelector.',
            'admin_language_title' => 'FloraSelector-språk för administration',
            'admin_language_label' => 'Tilläggets administratörsspråk',
            'admin_language_help' => 'Styr endast språket på FloraSelectors administrationssidor i WordPress.',
            'admin_language_auto_help' => 'Automatiskt läge följer den aktuella WordPress-användarens gränssnittsspråk, med webbplatsens språk som reserv.',
            'automatic_frontend' => 'Automatiskt / Följ sidans eller webbplatsens språk',
            'automatic_admin' => 'Automatiskt / Följ WordPress-användarens språk',
            'currently_active_plugin_language' => 'Aktuellt FloraSelector-språk för besökare',
            'currently_active_admin_language' => 'Aktuellt administratörsspråk i FloraSelector',
            'language_mode' => 'Språkläge',
            'automatic' => 'Automatiskt / Följ webbplatsens språk',
            'automatic_help' => 'På webbplatsen följer FloraSelector sidans eller webbplatsens språk. I WordPress-administrationen följer det användarens eller webbplatsens språk.',
            'forced_help' => 'Välj ett fast språk endast om FloraSelector ska ignorera webbplatsens aktiva språk.',
            'save_language' => 'Spara språkinställningar',
            'language_saved' => 'Språkinställningarna har sparats.',
            'detected_language' => 'Identifierat språk',
            'invalid_country' => 'Välj ett giltigt land.',
            'invalid_postcode' => 'Ange ett giltigt postnummer.',
            'invalid_postcode_country' => 'Ange ett giltigt postnummer för det valda landet.',
            'postcode_not_found' => 'Postnumret hittades inte i den lokala postnummer- och klimatdatabasen.',
            'climate_db_unreadable' => 'Den lokala klimatdatabasen kunde inte läsas.',
            'postcode_outside_climate_db' => 'Postnumret omfattas ännu inte av den lokala klimatdatabasen.',
            'local_climate_database' => 'Lokal klimatdatabas',
            'regional_climate_profile' => 'Regional klimatprofil',
            'climate_determination' => 'Klimatbestämning',
            'advisor_title' => 'Växtrådgivare',
            'advisor_intro' => 'Hitta växter som passar din trädgård, balkong eller planteringslåda.',
            'country' => 'Land',
            'select_country' => 'Välj land',
            'postcode' => 'Postnummer',
            'continue' => 'Fortsätt',
            'back' => 'Tillbaka',
            'next' => 'Nästa',
            'results' => 'Resultat',
            'your_advice' => 'Dina växtråd',
            'no_results' => 'Inga matchande växter hittades.',
            'loading' => 'Läser in…',
            'search' => 'Sök',
            'filter' => 'Filtrera',
            'clear_filters' => 'Rensa filter',
            'sun' => 'Sol',
            'partial_shade' => 'Halvskugga',
            'shade' => 'Skugga',
            'moisture' => 'Fuktighet',
            'dry' => 'Torr',
            'normal' => 'Normal',
            'moist' => 'Fuktig',
            'soil' => 'Jord',
            'height' => 'Höjd',
            'flowering' => 'Blomningstid',
            'hardiness' => 'Vinterhärdighet',
            'evergreen' => 'Vintergrön',
            'yes' => 'Ja',
            'no' => 'Nej',
            'details' => 'Detaljer',
            'show_details' => 'Visa detaljer',
            'hide_details' => 'Dölj detaljer',
            'plant_name' => 'Växtnamn',
            'botanical_name' => 'Botaniskt namn',
            'location' => 'Plats',
            'garden' => 'Trädgård',
            'balcony' => 'Balkong',
            'planter' => 'Planteringslåda',
            'exposure' => 'Ljusförhållanden',
            'water' => 'Vattenbehov',
            'pollinators' => 'Gynnar pollinatörer',
            'native' => 'Inhemsk',
            'pet_safe' => 'Säker för husdjur',
            'unknown' => 'Okänd',
            'close' => 'Stäng',
            'print' => 'Skriv ut',
            'download' => 'Ladda ner',
            'advice_summary' => 'Sammanfattning av råden',
            'climate_zone' => 'Klimatzon',
            'region' => 'Region',
            'invalid_selection' => 'Välj ett giltigt alternativ.',
            'try_again' => 'Försök igen.',
            'ollicom_created_by' => 'Skapad av Ollicom Belgium',
        ),
        'nb' => array(
            'petSafety' => 'Sikkerhet for kjæledyr',
            'childSafety' => 'Sikkerhet for barn',
            'safe' => 'Trygg',
            'caution' => 'Forsiktighet',
            'toxic' => 'Giftig',
            'unknownSafety' => 'Ukjent',
            'safetyNoKnownRisk' => 'Ingen kjent risiko',
            'safetyCaution' => 'Vær forsiktig',
            'safetyToxicIfIngested' => 'Giftig ved inntak',
            'language_settings' => 'FloraSelector-språk',
            'flora_only_title' => 'Disse innstillingene gjelder bare FloraSelector.',
            'flora_only_help' => 'De endrer ikke språket i WordPress, temaet ditt, andre utvidelser eller resten av nettstedet.',
            'visitor_language_title' => 'FloraSelector-språk for besøkende',
            'visitor_language_label' => 'Utvidelsens språk for besøkende',
            'visitor_language_help' => 'Styrer bare språket i FloraSelector som vises til besøkende på nettstedet.',
            'visitor_language_auto_help' => 'Automatisk modus følger sidens eller nettstedets aktive språk når det er tilgjengelig. Besøkende kan fortsatt endre språk i FloraSelector.',
            'admin_language_title' => 'FloraSelector-språk for administrasjon',
            'admin_language_label' => 'Utvidelsens administrasjonsspråk',
            'admin_language_help' => 'Styrer bare språket på FloraSelectors administrasjonssider i WordPress.',
            'admin_language_auto_help' => 'Automatisk modus følger grensesnittspråket til den gjeldende WordPress-brukeren, med nettstedets språk som reserve.',
            'automatic_frontend' => 'Automatisk / Følg sidens eller nettstedets språk',
            'automatic_admin' => 'Automatisk / Følg WordPress-brukerens språk',
            'currently_active_plugin_language' => 'Aktivt FloraSelector-språk for besøkende',
            'currently_active_admin_language' => 'Aktivt administrasjonsspråk i FloraSelector',
            'language_mode' => 'Språkmodus',
            'automatic' => 'Automatisk / Følg nettstedets språk',
            'automatic_help' => 'På nettstedet følger FloraSelector sidens eller nettstedets språk. I WordPress-administrasjonen følger det brukerens eller nettstedets språk.',
            'forced_help' => 'Velg et fast språk bare hvis FloraSelector skal ignorere nettstedets aktive språk.',
            'save_language' => 'Lagre språkinnstillinger',
            'language_saved' => 'Språkinnstillingene er lagret.',
            'detected_language' => 'Registrert språk',
            'invalid_country' => 'Velg et gyldig land.',
            'invalid_postcode' => 'Skriv inn et gyldig postnummer.',
            'invalid_postcode_country' => 'Skriv inn et gyldig postnummer for det valgte landet.',
            'postcode_not_found' => 'Postnummeret ble ikke funnet i den lokale postnummer- og klimadatabasen.',
            'climate_db_unreadable' => 'Den lokale klimadatabasen kunne ikke leses.',
            'postcode_outside_climate_db' => 'Postnummeret er ennå ikke dekket av den lokale klimadatabasen.',
            'local_climate_database' => 'Lokal klimadatabase',
            'regional_climate_profile' => 'Regional klimaprofil',
            'climate_determination' => 'Klimaberegning',
            'advisor_title' => 'Planterådgiver',
            'advisor_intro' => 'Finn planter som passer til hagen, balkongen eller plantekassen din.',
            'country' => 'Land',
            'select_country' => 'Velg land',
            'postcode' => 'Postnummer',
            'continue' => 'Fortsett',
            'back' => 'Tilbake',
            'next' => 'Neste',
            'results' => 'Resultater',
            'your_advice' => 'Ditt planteråd',
            'no_results' => 'Fant ingen planter som passer.',
            'loading' => 'Laster inn…',
            'search' => 'Søk',
            'filter' => 'Filtrer',
            'clear_filters' => 'Nullstill filtre',
            'sun' => 'Sol',
            'partial_shade' => 'Halvskygge',
            'shade' => 'Skygge',
            'moisture' => 'Fuktighet',
            'dry' => 'Tørr',
            'normal' => 'Normal',
            'moist' => 'Fuktig',
            'soil' => 'Jord',
            'height' => 'Høyde',
            'flowering' => 'Blomstringstid',
            'hardiness' => 'Vinterherdighet',
            'evergreen' => 'Eviggrønn',
            'yes' => 'Ja',
            'no' => 'Nei',
            'details' => 'Detaljer',
            'show_details' => 'Vis detaljer',
            'hide_details' => 'Skjul detaljer',
            'plant_name' => 'Plantenavn',
            'botanical_name' => 'Botanisk navn',
            'location' => 'Plassering',
            'garden' => 'Hage',
            'balcony' => 'Balkong',
            'planter' => 'Plantekasse',
            'exposure' => 'Lysforhold',
            'water' => 'Vannbehov',
            'pollinators' => 'Pollinatorvennlig',
            'native' => 'Stedegen',
            'pet_safe' => 'Trygg for kjæledyr',
            'unknown' => 'Ukjent',
            'close' => 'Lukk',
            'print' => 'Skriv ut',
            'download' => 'Last ned',
            'advice_summary' => 'Oppsummering av rådene',
            'climate_zone' => 'Klimasone',
            'region' => 'Region',
            'invalid_selection' => 'Velg et gyldig alternativ.',
            'try_again' => 'Prøv igjen.',
            'ollicom_created_by' => 'Laget av Ollicom Belgium',
        ),
        'da' => array(
            'petSafety' => 'Sikkerhed for kæledyr',
            'childSafety' => 'Sikkerhed for børn',
            'safe' => 'Sikker',
            'caution' => 'Forsigtighed',
            'toxic' => 'Giftig',
            'unknownSafety' => 'Ukendt',
            'safetyNoKnownRisk' => 'Ingen kendt risiko',
            'safetyCaution' => 'Vær forsigtig',
            'safetyToxicIfIngested' => 'Giftig ved indtagelse',
            'language_settings' => 'FloraSelector-sprog',
            'flora_only_title' => 'Disse indstillinger gælder kun FloraSelector.',
            'flora_only_help' => 'De ændrer ikke sproget i WordPress, dit tema, andre plugins eller resten af webstedet.',
            'visitor_language_title' => 'FloraSelector-sprog for besøgende',
            'visitor_language_label' => 'Pluginets sprog for besøgende',
            'visitor_language_help' => 'Styrer kun sproget i FloraSelector, som vises til besøgende på webstedet.',
            'visitor_language_auto_help' => 'Automatisk tilstand følger sidens eller webstedets aktive sprog, når det er tilgængeligt. Besøgende kan stadig ændre sprog i FloraSelector.',
            'admin_language_title' => 'FloraSelector-sprog til administration',
            'admin_language_label' => 'Pluginets administrationssprog',
            'admin_language_help' => 'Styrer kun sproget på FloraSelectors administrationssider i WordPress.',
            'admin_language_auto_help' => 'Automatisk tilstand følger den aktuelle WordPress-brugers grænsefladesprog med webstedets sprog som reserve.',
            'automatic_frontend' => 'Automatisk / Følg sidens eller webstedets sprog',
            'automatic_admin' => 'Automatisk / Følg WordPress-brugerens sprog',
            'currently_active_plugin_language' => 'Aktuelt FloraSelector-sprog for besøgende',
            'currently_active_admin_language' => 'Aktuelt administrationssprog i FloraSelector',
            'language_mode' => 'Sprogtilstand',
            'automatic' => 'Automatisk / Følg webstedets sprog',
            'automatic_help' => 'På webstedet følger FloraSelector sidens eller webstedets sprog. I WordPress-administrationen følger det brugerens eller webstedets sprog.',
            'forced_help' => 'Vælg kun et fast sprog, hvis FloraSelector skal ignorere webstedets aktive sprog.',
            'save_language' => 'Gem sprogindstillinger',
            'language_saved' => 'Sprogindstillingerne er gemt.',
            'detected_language' => 'Registreret sprog',
            'invalid_country' => 'Vælg et gyldigt land.',
            'invalid_postcode' => 'Indtast et gyldigt postnummer.',
            'invalid_postcode_country' => 'Indtast et gyldigt postnummer for det valgte land.',
            'postcode_not_found' => 'Postnummeret blev ikke fundet i den lokale postnummer- og klimadatabase.',
            'climate_db_unreadable' => 'Den lokale klimadatabase kunne ikke læses.',
            'postcode_outside_climate_db' => 'Postnummeret er endnu ikke dækket af den lokale klimadatabase.',
            'local_climate_database' => 'Lokal klimadatabase',
            'regional_climate_profile' => 'Regional klimaprofil',
            'climate_determination' => 'Klimabestemmelse',
            'advisor_title' => 'Planterådgiver',
            'advisor_intro' => 'Find planter, der passer til din have, altan eller plantekasse.',
            'country' => 'Land',
            'select_country' => 'Vælg land',
            'postcode' => 'Postnummer',
            'continue' => 'Fortsæt',
            'back' => 'Tilbage',
            'next' => 'Næste',
            'results' => 'Resultater',
            'your_advice' => 'Din planteanbefaling',
            'no_results' => 'Ingen passende planter fundet.',
            'loading' => 'Indlæser…',
            'search' => 'Søg',
            'filter' => 'Filtrer',
            'clear_filters' => 'Ryd filtre',
            'sun' => 'Sol',
            'partial_shade' => 'Halvskygge',
            'shade' => 'Skygge',
            'moisture' => 'Fugtighed',
            'dry' => 'Tør',
            'normal' => 'Normal',
            'moist' => 'Fugtig',
            'soil' => 'Jord',
            'height' => 'Højde',
            'flowering' => 'Blomstringstid',
            'hardiness' => 'Vinterhårdførhed',
            'evergreen' => 'Stedsegrøn',
            'yes' => 'Ja',
            'no' => 'Nej',
            'details' => 'Detaljer',
            'show_details' => 'Vis detaljer',
            'hide_details' => 'Skjul detaljer',
            'plant_name' => 'Plantenavn',
            'botanical_name' => 'Botanisk navn',
            'location' => 'Placering',
            'garden' => 'Have',
            'balcony' => 'Altan',
            'planter' => 'Plantekasse',
            'exposure' => 'Lysforhold',
            'water' => 'Vandbehov',
            'pollinators' => 'Bestøvervenlig',
            'native' => 'Hjemmehørende',
            'pet_safe' => 'Sikker for kæledyr',
            'unknown' => 'Ukendt',
            'close' => 'Luk',
            'print' => 'Udskriv',
            'download' => 'Download',
            'advice_summary' => 'Opsummering af anbefalingen',
            'climate_zone' => 'Klimazone',
            'region' => 'Region',
            'invalid_selection' => 'Vælg en gyldig mulighed.',
            'try_again' => 'Prøv igen.',
            'ollicom_created_by' => 'Udviklet af Ollicom Belgium',
        ),
        'es' => array(
            'petSafety' => 'Seguridad para mascotas',
            'childSafety' => 'Seguridad infantil',
            'safe' => 'Segura',
            'caution' => 'Precaución',
            'toxic' => 'Tóxica',
            'unknownSafety' => 'Desconocida',
            'safetyNoKnownRisk' => 'Sin riesgos conocidos',
            'safetyCaution' => 'Proceder con precaución',
            'safetyToxicIfIngested' => 'Tóxica si se ingiere',
            'language_settings' => 'Idiomas de FloraSelector',
            'flora_only_title' => 'Estos ajustes solo se aplican a FloraSelector.',
            'flora_only_help' => 'No cambian el idioma de WordPress, del tema, de otros plugins ni del resto del sitio web.',
            'visitor_language_title' => 'Idioma de FloraSelector para visitantes',
            'visitor_language_label' => 'Idioma del plugin para visitantes',
            'visitor_language_help' => 'Controla únicamente el idioma de FloraSelector que ven los visitantes del sitio web.',
            'visitor_language_auto_help' => 'El modo automático sigue el idioma activo de la página o del sitio cuando está disponible. Los visitantes pueden seguir cambiando el idioma en FloraSelector.',
            'admin_language_title' => 'Idioma de FloraSelector para administración',
            'admin_language_label' => 'Idioma del plugin en administración',
            'admin_language_help' => 'Controla únicamente el idioma de las páginas de administración de FloraSelector en WordPress.',
            'admin_language_auto_help' => 'El modo automático sigue el idioma de interfaz del usuario actual de WordPress y utiliza el idioma del sitio como alternativa.',
            'automatic_frontend' => 'Automático / Seguir el idioma de la página o del sitio',
            'automatic_admin' => 'Automático / Seguir el idioma del usuario de WordPress',
            'currently_active_plugin_language' => 'Idioma actual de FloraSelector para visitantes',
            'currently_active_admin_language' => 'Idioma actual de administración de FloraSelector',
            'language_mode' => 'Modo de idioma',
            'automatic' => 'Automático / Seguir el idioma del sitio',
            'automatic_help' => 'En el sitio, FloraSelector sigue el idioma de la página o del sitio. En la administración de WordPress sigue el idioma del usuario o del sitio.',
            'forced_help' => 'Elige un idioma fijo solo si FloraSelector debe ignorar el idioma activo del sitio.',
            'save_language' => 'Guardar ajustes de idioma',
            'language_saved' => 'Se han guardado los ajustes de idioma.',
            'detected_language' => 'Idioma detectado',
            'invalid_country' => 'Selecciona un país válido.',
            'invalid_postcode' => 'Introduce un código postal válido.',
            'invalid_postcode_country' => 'Introduce un código postal válido para el país seleccionado.',
            'postcode_not_found' => 'No se ha encontrado este código postal en la base de datos local de códigos postales y clima.',
            'climate_db_unreadable' => 'No se ha podido leer la base de datos climática local.',
            'postcode_outside_climate_db' => 'Este código postal todavía no está incluido en la base de datos climática local.',
            'local_climate_database' => 'Base de datos climática local',
            'regional_climate_profile' => 'Perfil climático regional',
            'climate_determination' => 'Determinación del clima',
            'advisor_title' => 'Asesor de plantas',
            'advisor_intro' => 'Encuentra plantas adecuadas para tu jardín, balcón o jardinera.',
            'country' => 'País',
            'select_country' => 'Seleccionar país',
            'postcode' => 'Código postal',
            'continue' => 'Continuar',
            'back' => 'Atrás',
            'next' => 'Siguiente',
            'results' => 'Resultados',
            'your_advice' => 'Tu recomendación de plantas',
            'no_results' => 'No se han encontrado plantas que coincidan.',
            'loading' => 'Cargando…',
            'search' => 'Buscar',
            'filter' => 'Filtrar',
            'clear_filters' => 'Borrar filtros',
            'sun' => 'Sol',
            'partial_shade' => 'Semisombra',
            'shade' => 'Sombra',
            'moisture' => 'Humedad',
            'dry' => 'Seco',
            'normal' => 'Normal',
            'moist' => 'Húmedo',
            'soil' => 'Suelo',
            'height' => 'Altura',
            'flowering' => 'Época de floración',
            'hardiness' => 'Resistencia al frío',
            'evergreen' => 'Perenne',
            'yes' => 'Sí',
            'no' => 'No',
            'details' => 'Detalles',
            'show_details' => 'Mostrar detalles',
            'hide_details' => 'Ocultar detalles',
            'plant_name' => 'Nombre de la planta',
            'botanical_name' => 'Nombre botánico',
            'location' => 'Ubicación',
            'garden' => 'Jardín',
            'balcony' => 'Balcón',
            'planter' => 'Jardinera',
            'exposure' => 'Condiciones de luz',
            'water' => 'Necesidades de agua',
            'pollinators' => 'Favorece a los polinizadores',
            'native' => 'Autóctona',
            'pet_safe' => 'Segura para mascotas',
            'unknown' => 'Desconocido',
            'close' => 'Cerrar',
            'print' => 'Imprimir',
            'download' => 'Descargar',
            'advice_summary' => 'Resumen de la recomendación',
            'climate_zone' => 'Zona climática',
            'region' => 'Región',
            'invalid_selection' => 'Selecciona una opción válida.',
            'try_again' => 'Inténtalo de nuevo.',
            'ollicom_created_by' => 'Creado por Ollicom Belgium',
        ),
        'en' => array(
            'petSafety'=>'Pet safety',
            'childSafety'=>'Child safety',
            'safe'=>'Safe',
            'caution'=>'Caution',
            'toxic'=>'Toxic',
            'unknownSafety'=>'Unknown',
            'safetyNoKnownRisk'=>'No known risk',
            'safetyCaution'=>'Use caution',
            'safetyToxicIfIngested'=>'Toxic if ingested',
            'language_settings' => 'FloraSelector languages',
            'flora_only_title' => 'These settings apply only to FloraSelector.',
            'flora_only_help' => 'They do not change the language of WordPress, your theme, other plugins or the rest of the website.',
            'visitor_language_title' => 'FloraSelector language for visitors',
            'visitor_language_label' => 'Visitor plugin language',
            'visitor_language_help' => 'Controls only the language of the FloraSelector plugin shown to visitors on the website.',
            'visitor_language_auto_help' => 'Automatic follows the active page/site language when available. Visitors can still change the language inside FloraSelector.',
            'admin_language_title' => 'FloraSelector language for administration',
            'admin_language_label' => 'Admin plugin language',
            'admin_language_help' => 'Controls only the language of FloraSelector administration pages in WordPress.',
            'admin_language_auto_help' => 'Automatic follows the interface language of the current WordPress user, with the site locale as fallback.',
            'automatic_frontend' => 'Automatic / Follow page or site language',
            'automatic_admin' => 'Automatic / Follow WordPress user language',
            'currently_active_plugin_language' => 'Currently active FloraSelector visitor language',
            'currently_active_admin_language' => 'Currently active FloraSelector admin language',
            'language_mode' => 'Language mode',
            'automatic' => 'Automatic / Follow site language',
            'automatic_help' => 'On the frontend FloraSelector follows the current site/page language. In the WordPress admin it follows the current WordPress user/site locale.',
            'forced_help' => 'Choose a fixed language only when FloraSelector should ignore the active site language.',
            'save_language' => 'Save language settings',
            'language_saved' => 'Language settings saved.',
            'detected_language' => 'Currently detected language',
            'invalid_country' => 'Choose a valid country.',
            'invalid_postcode' => 'Enter a valid postal code.',
            'invalid_postcode_country' => 'Enter a valid postcode for the selected country.',
            'postcode_not_found' => 'This postcode was not found in the local postcode and climate database.',
            'climate_db_unreadable' => 'The local climate database could not be read.',
            'postcode_outside_climate_db' => 'This postcode is not yet covered by the local climate database.',
            'local_climate_database' => 'Local climate database',
            'regional_climate_profile' => 'Regional climate profile',
            'climate_determination' => 'Climate determination',
            'advisor_title' => 'Plant advisor',
            'advisor_intro' => 'Find plants that match your garden, balcony or planter.',
            'country' => 'Country',
            'select_country' => 'Select country',
            'postcode' => 'Postal code',
            'continue' => 'Continue',
            'back' => 'Back',
            'next' => 'Next',
            'results' => 'Results',
            'your_advice' => 'Your plant advice',
            'no_results' => 'No matching plants found.',
            'loading' => 'Loading…',
            'search' => 'Search',
            'filter' => 'Filter',
            'clear_filters' => 'Clear filters',
            'sun' => 'Sun',
            'partial_shade' => 'Partial shade',
            'shade' => 'Shade',
            'moisture' => 'Moisture',
            'dry' => 'Dry',
            'normal' => 'Normal',
            'moist' => 'Moist',
            'soil' => 'Soil',
            'height' => 'Height',
            'flowering' => 'Flowering period',
            'hardiness' => 'Hardiness',
            'evergreen' => 'Evergreen',
            'yes' => 'Yes',
            'no' => 'No',
            'details' => 'Details',
            'show_details' => 'Show details',
            'hide_details' => 'Hide details',
            'plant_name' => 'Plant name',
            'botanical_name' => 'Botanical name',
            'location' => 'Location',
            'garden' => 'Garden',
            'balcony' => 'Balcony',
            'planter' => 'Planter',
            'exposure' => 'Light conditions',
            'water' => 'Water needs',
            'pollinators' => 'Pollinator friendly',
            'native' => 'Native',
            'pet_safe' => 'Pet safe',
            'toxic' => 'Toxicity',
            'unknown' => 'Unknown',
            'close' => 'Close',
            'print' => 'Print',
            'download' => 'Download',
            'advice_summary' => 'Advice summary',
            'climate_zone' => 'Climate zone',
            'region' => 'Region',
            'invalid_selection' => 'Choose a valid option.',
            'try_again' => 'Please try again.',

        
            'ollicom_created_by' => 'Created by Ollicom Belgium',),
        'nl' => array(
            'petSafety'=>'Veiligheid voor dieren',
            'childSafety'=>'Veiligheid voor kinderen',
            'safe'=>'Veilig',
            'caution'=>'Voorzichtig',
            'toxic'=>'Giftig',
            'unknownSafety'=>'Onbekend',
            'safetyNoKnownRisk'=>'Geen bekend risico',
            'safetyCaution'=>'Voorzichtig gebruiken',
            'safetyToxicIfIngested'=>'Giftig bij inname',
            'language_settings' => 'FloraSelector-talen',
            'flora_only_title' => 'Deze instellingen gelden alleen voor FloraSelector.',
            'flora_only_help' => 'Ze wijzigen niet de taal van WordPress, het thema, andere plugins of de rest van de website.',
            'visitor_language_title' => 'FloraSelector-taal voor bezoekers',
            'visitor_language_label' => 'Taal van de plugin voor bezoekers',
            'visitor_language_help' => 'Bepaalt uitsluitend de taal van de FloraSelector-plugin die bezoekers op de website zien.',
            'visitor_language_auto_help' => 'Automatisch volgt waar mogelijk de actieve taal van de pagina/site. Bezoekers kunnen de taal in FloraSelector zelf blijven wijzigen.',
            'admin_language_title' => 'FloraSelector-taal voor beheer',
            'admin_language_label' => 'Taal van de plugin in beheer',
            'admin_language_help' => 'Bepaalt uitsluitend de taal van de FloraSelector-beheerpagina’s in WordPress.',
            'admin_language_auto_help' => 'Automatisch volgt de interfacetaal van de huidige WordPress-gebruiker, met de sitetaal als fallback.',
            'automatic_frontend' => 'Automatisch / Volg pagina- of sitetaal',
            'automatic_admin' => 'Automatisch / Volg taal van WordPress-gebruiker',
            'currently_active_plugin_language' => 'Momenteel actieve FloraSelector-taal voor bezoekers',
            'currently_active_admin_language' => 'Momenteel actieve FloraSelector-taal voor beheer',
            'language_mode' => 'Taalmodus',
            'automatic' => 'Automatisch / Volg de taal van de site',
            'automatic_help' => 'Op de frontend volgt FloraSelector de actieve taal van de site/pagina. In WordPress-beheer volgt de plugin de huidige WordPress-gebruikers- of sitetaal.',
            'forced_help' => 'Kies alleen een vaste taal wanneer FloraSelector de actieve sitetaal moet negeren.',
            'save_language' => 'Taalinstellingen opslaan',
            'language_saved' => 'Taalinstellingen opgeslagen.',
            'detected_language' => 'Momenteel gedetecteerde taal',
            'invalid_country' => 'Kies een geldig land.',
            'invalid_postcode' => 'Vul een geldige postcode in.',
            'invalid_postcode_country' => 'Vul een geldige postcode in voor het geselecteerde land.',
            'postcode_not_found' => 'Deze postcode is niet gevonden in de lokale postcode- en klimaatdatabase.',
            'climate_db_unreadable' => 'De lokale klimaatdatabase kan niet worden gelezen.',
            'postcode_outside_climate_db' => 'Deze postcode valt nog niet binnen de lokale klimaatdatabase.',
            'local_climate_database' => 'Lokale klimaatdatabase',
            'regional_climate_profile' => 'Regionaal klimaatprofiel',
            'climate_determination' => 'Klimaatbepaling',
            'advisor_title' => 'Plantenadviseur',
            'advisor_intro' => 'Vind planten die passen bij je tuin, balkon of plantenbak.',
            'country' => 'Land',
            'select_country' => 'Selecteer land',
            'postcode' => 'Postcode',
            'continue' => 'Doorgaan',
            'back' => 'Terug',
            'next' => 'Volgende',
            'results' => 'Resultaten',
            'your_advice' => 'Jouw plantenadvies',
            'no_results' => 'Geen passende planten gevonden.',
            'loading' => 'Laden…',
            'search' => 'Zoeken',
            'filter' => 'Filter',
            'clear_filters' => 'Filters wissen',
            'sun' => 'Zon',
            'partial_shade' => 'Halfschaduw',
            'shade' => 'Schaduw',
            'moisture' => 'Vochtigheid',
            'dry' => 'Droog',
            'normal' => 'Normaal',
            'moist' => 'Vochtig',
            'soil' => 'Grondsoort',
            'height' => 'Hoogte',
            'flowering' => 'Bloeiperiode',
            'hardiness' => 'Winterhardheid',
            'evergreen' => 'Wintergroen',
            'yes' => 'Ja',
            'no' => 'Nee',
            'details' => 'Details',
            'show_details' => 'Details tonen',
            'hide_details' => 'Details verbergen',
            'plant_name' => 'Plantnaam',
            'botanical_name' => 'Botanische naam',
            'location' => 'Locatie',
            'garden' => 'Tuin',
            'balcony' => 'Balkon',
            'planter' => 'Plantenbak',
            'exposure' => 'Lichtomstandigheden',
            'water' => 'Waterbehoefte',
            'pollinators' => 'Insectvriendelijk',
            'native' => 'Inheems',
            'pet_safe' => 'Huisdiervriendelijk',
            'toxic' => 'Giftigheid',
            'unknown' => 'Onbekend',
            'close' => 'Sluiten',
            'print' => 'Afdrukken',
            'download' => 'Downloaden',
            'advice_summary' => 'Samenvatting advies',
            'climate_zone' => 'Klimaatzone',
            'region' => 'Regio',
            'invalid_selection' => 'Kies een geldige optie.',
            'try_again' => 'Probeer het opnieuw.',

        
            'ollicom_created_by' => 'Gemaakt door Ollicom Belgium',),
        'fr' => array(
            'petSafety'=>'Sécurité des animaux',
            'childSafety'=>'Sécurité des enfants',
            'safe'=>'Sans danger',
            'caution'=>'Prudence',
            'toxic'=>'Toxique',
            'unknownSafety'=>'Inconnu',
            'safetyNoKnownRisk'=>'Aucun risque connu',
            'safetyCaution'=>'Prudence recommandée',
            'safetyToxicIfIngested'=>'Toxique en cas d’ingestion',
            'language_settings' => 'Langues FloraSelector',
            'flora_only_title' => 'Ces réglages s’appliquent uniquement à FloraSelector.',
            'flora_only_help' => 'Ils ne modifient pas la langue de WordPress, du thème, des autres extensions ou du reste du site.',
            'visitor_language_title' => 'Langue FloraSelector pour les visiteurs',
            'visitor_language_label' => 'Langue de l’extension pour les visiteurs',
            'visitor_language_help' => 'Détermine uniquement la langue de l’extension FloraSelector affichée aux visiteurs du site.',
            'visitor_language_auto_help' => 'Automatique suit la langue active de la page ou du site lorsqu’elle est disponible. Les visiteurs peuvent toujours changer la langue dans FloraSelector.',
            'admin_language_title' => 'Langue FloraSelector pour l’administration',
            'admin_language_label' => 'Langue de l’extension dans l’administration',
            'admin_language_help' => 'Détermine uniquement la langue des pages d’administration de FloraSelector dans WordPress.',
            'admin_language_auto_help' => 'Automatique suit la langue de l’interface de l’utilisateur WordPress actuel, avec la langue du site comme solution de repli.',
            'automatic_frontend' => 'Automatique / Suivre la langue de la page ou du site',
            'automatic_admin' => 'Automatique / Suivre la langue de l’utilisateur WordPress',
            'currently_active_plugin_language' => 'Langue FloraSelector actuellement active pour les visiteurs',
            'currently_active_admin_language' => 'Langue FloraSelector actuellement active pour l’administration',
            'language_mode' => 'Mode de langue',
            'automatic' => 'Automatique / Suivre la langue du site',
            'automatic_help' => 'Sur le site public, FloraSelector suit la langue active du site/de la page. Dans l’administration WordPress, il suit la langue actuelle de l’utilisateur ou du site.',
            'forced_help' => 'Choisissez une langue fixe uniquement si FloraSelector doit ignorer la langue active du site.',
            'save_language' => 'Enregistrer les paramètres de langue',
            'language_saved' => 'Paramètres de langue enregistrés.',
            'detected_language' => 'Langue actuellement détectée',
            'invalid_country' => 'Choisissez un pays valide.',
            'invalid_postcode' => 'Saisissez un code postal valide.',
            'invalid_postcode_country' => 'Saisissez un code postal valide pour le pays sélectionné.',
            'postcode_not_found' => 'Ce code postal est introuvable dans la base locale des codes postaux et du climat.',
            'climate_db_unreadable' => 'La base de données climatiques locale ne peut pas être lue.',
            'postcode_outside_climate_db' => 'Ce code postal n’est pas encore couvert par la base de données climatiques locale.',
            'local_climate_database' => 'Base de données climatiques locale',
            'regional_climate_profile' => 'Profil climatique régional',
            'climate_determination' => 'Détermination du climat',
            'advisor_title' => 'Conseiller de plantes',
            'advisor_intro' => 'Trouvez des plantes adaptées à votre jardin, balcon ou bac.',
            'country' => 'Pays',
            'select_country' => 'Sélectionnez le pays',
            'postcode' => 'Code postal',
            'continue' => 'Continuer',
            'back' => 'Retour',
            'next' => 'Suivant',
            'results' => 'Résultats',
            'your_advice' => 'Votre conseil de plantes',
            'no_results' => 'Aucune plante correspondante trouvée.',
            'loading' => 'Chargement…',
            'search' => 'Rechercher',
            'filter' => 'Filtrer',
            'clear_filters' => 'Effacer les filtres',
            'sun' => 'Soleil',
            'partial_shade' => 'Mi-ombre',
            'shade' => 'Ombre',
            'moisture' => 'Humidité',
            'dry' => 'Sec',
            'normal' => 'Normal',
            'moist' => 'Humide',
            'soil' => 'Sol',
            'height' => 'Hauteur',
            'flowering' => 'Période de floraison',
            'hardiness' => 'Rusticité',
            'evergreen' => 'Persistant',
            'yes' => 'Oui',
            'no' => 'Non',
            'details' => 'Détails',
            'show_details' => 'Afficher les détails',
            'hide_details' => 'Masquer les détails',
            'plant_name' => 'Nom de la plante',
            'botanical_name' => 'Nom botanique',
            'location' => 'Emplacement',
            'garden' => 'Jardin',
            'balcony' => 'Balcon',
            'planter' => 'Bac',
            'exposure' => 'Exposition',
            'water' => 'Besoins en eau',
            'pollinators' => 'Favorable aux pollinisateurs',
            'native' => 'Indigène',
            'pet_safe' => 'Sans danger pour les animaux',
            'toxic' => 'Toxicité',
            'unknown' => 'Inconnu',
            'close' => 'Fermer',
            'print' => 'Imprimer',
            'download' => 'Télécharger',
            'advice_summary' => 'Résumé du conseil',
            'climate_zone' => 'Zone climatique',
            'region' => 'Région',
            'invalid_selection' => 'Choisissez une option valide.',
            'try_again' => 'Veuillez réessayer.',

        
            'ollicom_created_by' => 'Créé par Ollicom Belgium',),
        'de' => array(
            'petSafety'=>'Haustiersicherheit',
            'childSafety'=>'Kindersicherheit',
            'safe'=>'Sicher',
            'caution'=>'Vorsicht',
            'toxic'=>'Giftig',
            'unknownSafety'=>'Unbekannt',
            'safetyNoKnownRisk'=>'Kein bekanntes Risiko',
            'safetyCaution'=>'Vorsicht empfohlen',
            'safetyToxicIfIngested'=>'Giftig bei Verzehr',
            'language_settings' => 'FloraSelector-Sprachen',
            'flora_only_title' => 'Diese Einstellungen gelten nur für FloraSelector.',
            'flora_only_help' => 'Sie ändern nicht die Sprache von WordPress, dem Theme, anderen Plugins oder der übrigen Website.',
            'visitor_language_title' => 'FloraSelector-Sprache für Besucher',
            'visitor_language_label' => 'Plugin-Sprache für Besucher',
            'visitor_language_help' => 'Bestimmt ausschließlich die Sprache des FloraSelector-Plugins, die Besucher auf der Website sehen.',
            'visitor_language_auto_help' => 'Automatisch folgt, wenn verfügbar, der aktiven Seiten- oder Website-Sprache. Besucher können die Sprache in FloraSelector weiterhin selbst ändern.',
            'admin_language_title' => 'FloraSelector-Sprache für die Verwaltung',
            'admin_language_label' => 'Plugin-Sprache in der Verwaltung',
            'admin_language_help' => 'Bestimmt ausschließlich die Sprache der FloraSelector-Verwaltungsseiten in WordPress.',
            'admin_language_auto_help' => 'Automatisch folgt der Oberflächensprache des aktuellen WordPress-Benutzers, mit der Website-Sprache als Fallback.',
            'automatic_frontend' => 'Automatisch / Seiten- oder Website-Sprache folgen',
            'automatic_admin' => 'Automatisch / WordPress-Benutzersprache folgen',
            'currently_active_plugin_language' => 'Aktuell aktive FloraSelector-Sprache für Besucher',
            'currently_active_admin_language' => 'Aktuell aktive FloraSelector-Sprache für die Verwaltung',
            'language_mode' => 'Sprachmodus',
            'automatic' => 'Automatisch / Seitensprache übernehmen',
            'automatic_help' => 'Im Frontend folgt FloraSelector der aktiven Sprache der Website/Seite. Im WordPress-Backend folgt das Plugin der aktuellen Benutzer- oder Websitesprache.',
            'forced_help' => 'Wählen Sie nur dann eine feste Sprache, wenn FloraSelector die aktive Seitensprache ignorieren soll.',
            'save_language' => 'Spracheinstellungen speichern',
            'language_saved' => 'Spracheinstellungen gespeichert.',
            'detected_language' => 'Aktuell erkannte Sprache',
            'invalid_country' => 'Wählen Sie ein gültiges Land.',
            'invalid_postcode' => 'Geben Sie eine gültige Postleitzahl ein.',
            'invalid_postcode_country' => 'Geben Sie eine gültige Postleitzahl für das ausgewählte Land ein.',
            'postcode_not_found' => 'Diese Postleitzahl wurde in der lokalen Postleitzahl- und Klimadatenbank nicht gefunden.',
            'climate_db_unreadable' => 'Die lokale Klimadatenbank konnte nicht gelesen werden.',
            'postcode_outside_climate_db' => 'Diese Postleitzahl wird von der lokalen Klimadatenbank noch nicht abgedeckt.',
            'local_climate_database' => 'Lokale Klimadatenbank',
            'regional_climate_profile' => 'Regionales Klimaprofil',
            'climate_determination' => 'Klimabestimmung',
            'advisor_title' => 'Pflanzenberater',
            'advisor_intro' => 'Finden Sie Pflanzen für Garten, Balkon oder Pflanzgefäß.',
            'country' => 'Land',
            'select_country' => 'Land auswählen',
            'postcode' => 'Postleitzahl',
            'continue' => 'Weiter',
            'back' => 'Zurück',
            'next' => 'Weiter',
            'results' => 'Ergebnisse',
            'your_advice' => 'Ihre Pflanzenempfehlung',
            'no_results' => 'Keine passenden Pflanzen gefunden.',
            'loading' => 'Laden…',
            'search' => 'Suchen',
            'filter' => 'Filter',
            'clear_filters' => 'Filter löschen',
            'sun' => 'Sonne',
            'partial_shade' => 'Halbschatten',
            'shade' => 'Schatten',
            'moisture' => 'Feuchtigkeit',
            'dry' => 'Trocken',
            'normal' => 'Normal',
            'moist' => 'Feucht',
            'soil' => 'Boden',
            'height' => 'Höhe',
            'flowering' => 'Blütezeit',
            'hardiness' => 'Winterhärte',
            'evergreen' => 'Immergrün',
            'yes' => 'Ja',
            'no' => 'Nein',
            'details' => 'Details',
            'show_details' => 'Details anzeigen',
            'hide_details' => 'Details ausblenden',
            'plant_name' => 'Pflanzenname',
            'botanical_name' => 'Botanischer Name',
            'location' => 'Standort',
            'garden' => 'Garten',
            'balcony' => 'Balkon',
            'planter' => 'Pflanzgefäß',
            'exposure' => 'Lichtverhältnisse',
            'water' => 'Wasserbedarf',
            'pollinators' => 'Bestäuberfreundlich',
            'native' => 'Heimisch',
            'pet_safe' => 'Haustierfreundlich',
            'toxic' => 'Giftigkeit',
            'unknown' => 'Unbekannt',
            'close' => 'Schließen',
            'print' => 'Drucken',
            'download' => 'Herunterladen',
            'advice_summary' => 'Zusammenfassung',
            'climate_zone' => 'Klimazone',
            'region' => 'Region',
            'invalid_selection' => 'Wählen Sie eine gültige Option.',
            'try_again' => 'Bitte versuchen Sie es erneut.',

        
            'ollicom_created_by' => 'Erstellt von Ollicom Belgium',),
    );
}

function tbpa_t($key, $context = 'frontend') {
    static $resolving = false;
    static $catalog = null;
    if ($resolving) return (string) $key;
    $resolving = true;
    if ($catalog === null) $catalog = tbpa_i18n_catalog();
    $lang = tbpa_current_language($context);
    $value = isset($catalog[$lang][$key])
        ? $catalog[$lang][$key]
        : (isset($catalog['en'][$key]) ? $catalog['en'][$key] : $key);
    $resolving = false;
    return $value;
}




function tbpa_renderer_i18n() { return tbpa_ui_dictionary('renderer', tbpa_current_language('frontend')); }

function tbpa_plant_i18n_for_frontend() {
    // Records are localized by stable identity before being sent to JavaScript.
    return array();
}

function tbpa_frontend_phrase_map() { return tbpa_display_phrase_map(tbpa_current_language('frontend')); }

function tbpa_language_settings_page() {
    if (!current_user_can('manage_options')) return;
    $frontend_mode = tbpa_language_mode('frontend');
    $admin_mode = tbpa_language_mode('admin');
    $detected_frontend = tbpa_current_language('frontend');
    $detected_admin = tbpa_current_language('admin');
    $languages = tbpa_supported_languages();
    $enabled_countries = tbpa_enabled_countries();
    $supported_countries = tbpa_supported_countries();
    $language_saved = sanitize_key((string) filter_input(INPUT_GET, 'tbpa_language_saved', FILTER_UNSAFE_RAW));
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(tbpa_t('language_settings', 'admin')); ?></h1>
        <?php if ($language_saved === '1'): ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html(tbpa_t('language_saved', 'admin')); ?></p></div>
        <?php endif; ?>

        <div class="notice notice-info inline"><p><strong><?php echo esc_html(tbpa_t('flora_only_title', 'admin')); ?></strong><br><?php echo esc_html(tbpa_t('flora_only_help', 'admin')); ?></p></div>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('tbpa_save_language'); ?>
            <input type="hidden" name="action" value="tbpa_save_language">

            <h2><?php echo esc_html(tbpa_t('visitor_language_title', 'admin')); ?></h2>
            <p><?php echo esc_html(tbpa_t('visitor_language_help', 'admin')); ?></p>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="tbpa_frontend_language_mode"><?php echo esc_html(tbpa_t('visitor_language_label', 'admin')); ?></label></th>
                    <td>
                        <select name="tbpa_frontend_language_mode" id="tbpa_frontend_language_mode">
                            <option value="auto" <?php selected($frontend_mode, 'auto'); ?>><?php echo esc_html(tbpa_t('automatic_frontend', 'admin')); ?></option>
                            <?php foreach ($languages as $code => $label): ?>
                                <option value="<?php echo esc_attr($code); ?>" <?php selected($frontend_mode, $code); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php echo esc_html(tbpa_t('visitor_language_auto_help', 'admin')); ?></p>
                        <p><strong><?php echo esc_html(tbpa_t('currently_active_plugin_language', 'admin')); ?>:</strong> <?php echo esc_html(strtoupper($detected_frontend)); ?></p>
                    </td>
                </tr>
            </table>

            <hr>

            <h2><?php echo esc_html(tbpa_t('admin_language_title', 'admin')); ?></h2>
            <p><?php echo esc_html(tbpa_t('admin_language_help', 'admin')); ?></p>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="tbpa_admin_language_mode"><?php echo esc_html(tbpa_t('admin_language_label', 'admin')); ?></label></th>
                    <td>
                        <select name="tbpa_admin_language_mode" id="tbpa_admin_language_mode">
                            <option value="auto" <?php selected($admin_mode, 'auto'); ?>><?php echo esc_html(tbpa_t('automatic_admin', 'admin')); ?></option>
                            <?php foreach ($languages as $code => $label): ?>
                                <option value="<?php echo esc_attr($code); ?>" <?php selected($admin_mode, $code); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php echo esc_html(tbpa_t('admin_language_auto_help', 'admin')); ?></p>
                        <p><strong><?php echo esc_html(tbpa_t('currently_active_admin_language', 'admin')); ?>:</strong> <?php echo esc_html(strtoupper($detected_admin)); ?></p>
                    </td>
                </tr>
            </table>

            <hr>

            <h2><?php echo esc_html(tbpa_country_settings_text('title')); ?></h2>
            <p><?php echo esc_html(tbpa_country_settings_text('help')); ?></p>
            <p class="description"><?php echo esc_html(tbpa_country_settings_text('climate')); ?></p>
            <p class="description"><strong><?php echo esc_html(tbpa_country_settings_text('free')); ?></strong></p>
            <fieldset style="margin:16px 0 8px">
                <legend class="screen-reader-text"><?php echo esc_html(tbpa_country_settings_text('title')); ?></legend>
                <?php foreach ($supported_countries as $country_code): ?>
                    <label style="display:block;margin:7px 0">
                        <input type="checkbox" name="tbpa_enabled_countries[]" value="<?php echo esc_attr($country_code); ?>" <?php checked(in_array($country_code, $enabled_countries, true)); ?>>
                        <?php echo esc_html(tbpa_country_label($country_code, 'admin')); ?> <code><?php echo esc_html($country_code); ?></code>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <p class="description"><?php echo esc_html(tbpa_country_settings_text('required')); ?></p>

            <?php submit_button(tbpa_t('save_language', 'admin')); ?>
        </form>
    </div>
    <?php
}

function tbpa_save_language_settings() {
    if (!current_user_can('manage_options')) wp_die(esc_html__('You are not allowed to do this.', 'floraselector'));
    check_admin_referer('tbpa_save_language');
    $allowed = array_merge(array('auto'), array_keys(tbpa_supported_languages()));

    $frontend_mode = isset($_POST['tbpa_frontend_language_mode']) ? sanitize_key(wp_unslash($_POST['tbpa_frontend_language_mode'])) : 'auto';
    if (!in_array($frontend_mode, $allowed, true)) $frontend_mode = 'auto';

    $admin_mode = isset($_POST['tbpa_admin_language_mode']) ? sanitize_key(wp_unslash($_POST['tbpa_admin_language_mode'])) : 'auto';
    if (!in_array($admin_mode, $allowed, true)) $admin_mode = 'auto';

    update_option('tbpa_frontend_language_mode', $frontend_mode, false);
    update_option('tbpa_admin_language_mode', $admin_mode, false);

    $posted_countries = isset($_POST['tbpa_enabled_countries']) && is_array($_POST['tbpa_enabled_countries'])
        ? array_map('sanitize_key', wp_unslash($_POST['tbpa_enabled_countries']))
        : array();
    $posted_countries = array_map('strtoupper', $posted_countries);
    $posted_countries = array_values(array_intersect(tbpa_supported_countries(), $posted_countries));
    // Country availability is data-driven, not license-limited. Free, Affiliate and Pro
    // can use all countries supplied by Core and active add-ons.
    if ($posted_countries) update_option('tbpa_enabled_countries', $posted_countries, false);

    // Keep the legacy option synchronized for downgrade/backward compatibility.
    update_option('tbpa_language_mode', $frontend_mode, false);

    wp_safe_redirect(admin_url('admin.php?page=tbpa-language&tbpa_language_saved=1'));
    exit;
}
add_action('admin_post_tbpa_save_language', 'tbpa_save_language_settings');



/* ---------- FloraSelector Free limits ---------- */
function tbpa_license_plan(){ return 'free'; }
function tbpa_license_can($feature){ return false; }
function tbpa_license_limit($feature){
    return -1;
}

function tbpa_custom_image_count() {
    $keys = array();
    foreach (tbpa_get_custom_plants() as $plant) {
        if (!is_array($plant)) continue;
        $has = !empty($plant['image_attachment_id']) || !empty($plant['image_file']) || !empty($plant['image_url']) || !empty($plant['image']);
        if (!$has) continue;
        $key = strtolower(trim((string)($plant['name'] ?? $plant['id'] ?? '')));
        if ($key !== '') $keys[$key] = true;
    }
    foreach (tbpa_get_custom_images() as $key => $image) {
        if (!is_array($image) || (empty($image['url']) && empty($image['file']))) continue;
        $key = strtolower(trim((string)$key));
        if ($key !== '') $keys[$key] = true;
    }
    return count($keys);
}
function tbpa_plant_has_custom_image($plant_name) {
    $needle = strtolower(trim((string)$plant_name));
    foreach (tbpa_get_custom_plants() as $plant) {
        if (!is_array($plant) || strtolower(trim((string)($plant['name'] ?? ''))) !== $needle) continue;
        return !empty($plant['image_attachment_id']) || !empty($plant['image_file']) || !empty($plant['image_url']) || !empty($plant['image']);
    }
    $images = tbpa_get_custom_images();
    return !empty($images[$needle]['url']) || !empty($images[$needle]['file']);
}

function tbpa_ensure_selector_page() {
    $pages = get_pages(array(
        'post_status' => array('publish', 'draft', 'pending', 'private'),
        'number' => 0,
    ));
    foreach ($pages as $page) {
        if (has_shortcode((string) $page->post_content, 'tuin_plantenadviseur')) {
            return (int) $page->ID;
        }
    }

    $slug = get_page_by_path('floraselector') ? 'floraselector-planten' : 'floraselector';
    $page_id = wp_insert_post(array(
        'post_title' => 'FloraSelector',
        'post_name' => $slug,
        'post_content' => '[tuin_plantenadviseur]',
        'post_status' => 'publish',
        'post_type' => 'page',
    ), true);

    return is_wp_error($page_id) ? 0 : (int) $page_id;
}

register_activation_hook(__FILE__, function() {
    // Pexels integration was permanently removed; discard any old API key.
    delete_option('tbpa_pexels_api_key');
    // Create the public selector page only when no existing page already uses
    // the shortcode. Existing pages, titles and slugs are never renamed.
    tbpa_ensure_selector_page();
});

function tbpa_load_seed_plants() {
    static $seed = null;
    if ($seed !== null) return $seed;
    $file = TBPA_DIR . 'assets/plants.json';
    if (!file_exists($file)) return array();
    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data)) return array();
    foreach ($data as $id => &$plant) $plant['_tbpa_i18n_id'] = (string)$id;
    unset($plant);
    return $seed = $data;
}

function tbpa_normalize_safety_name($value) {
    $value = strtolower(trim(wp_strip_all_tags(html_entity_decode((string)$value, ENT_QUOTES, 'UTF-8'))));
    $value = preg_replace('/\s+/u', ' ', $value);
    return trim($value);
}

/**
 * Safety registry is authoritative for safety fields only.
 * Plant metadata itself remains editable in tbpa_plants.
 */
function tbpa_load_safety_registry() {
    static $registry = null;
    if ($registry !== null) return $registry;
    $file = TBPA_DIR . 'data/plant-safety-registry.json';
    $registry = array();
    if (!file_exists($file)) return $registry;
    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data)) return $registry;
    foreach ($data as $row) {
        if (!is_array($row) || empty($row['plant_name'])) continue;
        $name = tbpa_normalize_safety_name($row['plant_name']);
        if ($name === '') continue;
        $registry[$name] = array(
            'pet_safety' => array(
                'dog' => strtolower((string)($row['pet_safety']['dog'] ?? 'unknown')),
                'cat' => strtolower((string)($row['pet_safety']['cat'] ?? 'unknown')),
                'other' => strtolower((string)($row['pet_safety']['other'] ?? 'unknown')),
            ),
            'child_safety' => strtolower((string)($row['child_safety'] ?? 'unknown')),
            'sources' => $row['sources'] ?? array(),
        );
    }
    return $registry;
}

function tbpa_apply_authoritative_safety($plants) {
    if (!is_array($plants)) return array();
    $registry = tbpa_load_safety_registry();
    if (!$registry) return $plants;
    foreach ($plants as $i => $plant) {
        if (!is_array($plant)) continue;
        $raw_name = '';
        foreach (array('name','title','plant_name','common_name') as $key) {
            if (isset($plant[$key]) && trim((string)$plant[$key]) !== '') {
                $raw_name = (string)$plant[$key];
                break;
            }
        }
        $name = tbpa_normalize_safety_name($raw_name);
        if ($name === '' || !isset($registry[$name])) continue;
        $r = $registry[$name];
        $plants[$i]['pet_safety'] = $r['pet_safety'];
        $plants[$i]['child_safety'] = $r['child_safety'];
        $source_names = array();
        foreach ($r['sources'] as $src) {
            if (is_array($src) && !empty($src['url'])) $source_names[] = (string)$src['url'];
        }
        if ($source_names) {
            $plants[$i]['safety_registry_sources'] = $source_names;
            $plants[$i]['safety_source'] = implode(' | ', $source_names);
            $plants[$i]['safety_source_children'] = implode(' | ', $source_names);
        }
    }
    return $plants;
}


function tbpa_custom_image_dir() {
    $uploads = wp_upload_dir();
    return trailingslashit($uploads['basedir']) . 'floraselector/';
}
function tbpa_custom_image_url() {
    $uploads = wp_upload_dir();
    return trailingslashit($uploads['baseurl']) . 'floraselector/';
}
function tbpa_get_custom_images() {
    $data = get_option('tbpa_custom_images', array());
    return is_array($data) ? $data : array();
}

function tbpa_get_custom_plants() {
    $data = get_option('tbpa_custom_plants', array());
    return is_array($data) ? $data : array();
}
function tbpa_save_custom_plants($plants) {
    update_option('tbpa_custom_plants', array_values($plants), false);
}
function tbpa_normalize_custom_plant_for_engine($plant) {
    if (!is_array($plant)) return $plant;
    $map = function($value, $fallback) {
        if (is_numeric($value)) return (int)$value;
        $v = strtolower(trim((string)$value));
        if ($v === 'laag' || $v === 'schaduw' || $v === 'laag / schaduw') return 1;
        if ($v === 'gemiddeld' || $v === 'middel' || $v === 'halfschaduw' || $v === 'zon/halfschaduw') return 2;
        if ($v === 'hoog' || $v === 'volle zon' || $v === 'beschut') return 3;
        return $fallback;
    };
    $plant['sun'] = $map($plant['sun'] ?? '', 2);
    $plant['water'] = $map($plant['water'] ?? '', 2);
    $plant['maintenance'] = $map($plant['maintenance'] ?? '', 2);
    $plant['wind'] = $map($plant['wind'] ?? '', 2);
    if (!isset($plant['hardiness']) || $plant['hardiness'] === '') $plant['hardiness'] = (string)($plant['winter_hardy'] ?? '');
    foreach (array('pot','balcony','full_ground','bee_friendly','butterfly_friendly','evergreen','pet_safe') as $field) {
        $plant[$field] = !empty($plant[$field]) ? 'Ja' : 'Nee';
    }
    if (!isset($plant['pollinators']) || $plant['pollinators'] === '') $plant['pollinators'] = ($plant['bee_friendly'] === 'Ja' || $plant['butterfly_friendly'] === 'Ja') ? 'Ja' : 'Nee';
    if (!isset($plant['edible']) || $plant['edible'] === '') $plant['edible'] = 'Nee';
    if (!isset($plant['privacy']) || $plant['privacy'] === '') $plant['privacy'] = 'Nee';
    if (!isset($plant['color']) || $plant['color'] === '') $plant['color'] = '';
    if (!isset($plant['area']) || !is_numeric($plant['area'])) {
        $distance = (float)str_replace(',', '.', preg_replace('/[^0-9.,]/', '', (string)($plant['plant_distance'] ?? '')));
        $plant['area'] = $distance > 0 ? max(0.05, ($distance/100)*($distance/100)) : 1;
    }
    if (!isset($plant['mature_height_cm']) || !is_numeric($plant['mature_height_cm'])) {
        $h = (float)str_replace(',', '.', preg_replace('/[^0-9.,]/', '', (string)($plant['height'] ?? '')));
        if ($h > 0) $plant['mature_height_cm'] = $h;
    }
    if (!isset($plant['mature_width_cm']) || !is_numeric($plant['mature_width_cm'])) {
        $w = (float)str_replace(',', '.', preg_replace('/[^0-9.,]/', '', (string)($plant['width'] ?? '')));
        if ($w > 0) $plant['mature_width_cm'] = $w;
    }
    if (!isset($plant['height_category']) || $plant['height_category'] === '') {
        $h = (float)($plant['mature_height_cm'] ?? 0);
        $plant['height_category'] = $h >= 120 ? 'hoog' : ($h >= 50 ? 'midden' : 'laag');
    }
    // Custom plant images can be stored either as a copied local file or as
    // a direct WordPress Media Library attachment. Prefer the attachment
    // when present so changing a custom plant image is reliable.
    $attachment_id = absint($plant['image_attachment_id'] ?? 0);
    if ($attachment_id && get_post_type($attachment_id) === 'attachment') {
        $attachment_url = wp_get_attachment_image_url($attachment_id, 'full');
        if ($attachment_url) {
            $plant['image_url'] = $attachment_url;
            $plant['image'] = $attachment_url;
            $plant['image_source'] = 'custom';
        }
    }
    $plant['source'] = 'custom';
    $plant['is_custom'] = true;
    return $plant;
}
function tbpa_all_plants_for_admin() {
    // Always start with the complete bundled plant catalogue, then merge
    // stored/enriched data and custom Pro plants. Custom plants must never
    // replace the bundled catalogue.
    $base = tbpa_get_plants();
    if (!is_array($base) || !$base) {
        $base = tbpa_load_seed_plants();
    }
    if (!is_array($base)) $base = array();

    $custom = tbpa_get_custom_plants();
    if (!is_array($custom)) $custom = array();

    $out = array();
    $seen = array();

    foreach (array_merge($base, $custom) as $plant) {
        if (!is_array($plant) || empty($plant['name'])) continue;
        if (($plant['source'] ?? '') === 'custom') { $plant = tbpa_normalize_custom_plant_for_engine($plant); $plant['_tbpa_custom'] = true; $ckey = strtolower(trim(wp_strip_all_tags((string)$plant['name']))); $cimgs = tbpa_get_custom_images(); if (!empty($cimgs[$ckey]['url'])) { $plant['image_url'] = $cimgs[$ckey]['url']; $plant['image_source'] = 'custom'; } elseif (!empty($plant['image_file'])) { $plant['image_url'] = tbpa_custom_image_url().rawurlencode(sanitize_file_name($plant['image_file'])); $plant['image_source'] = 'custom'; } } else { $plant['_tbpa_custom'] = false; }
        $key = strtolower(trim(wp_strip_all_tags((string)$plant['name'])));
        if ($key === '' || isset($seen[$key])) continue;
        $seen[$key] = true;
        $out[] = $plant;
    }
    return $out;
}
function tbpa_get_approved_bundled_images() {
    // Backward-compatible function name. Standard images now come from the
    // local Image Repository attachments, not from files bundled in the plugin.
    $out = array();
    foreach (tbpa_get_repository_standard_images() as $name => $info) {
        if (!empty($info['url'])) $out[$name] = $info['url'];
    }
    return $out;
}

function tbpa_get_repository_standard_images() {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = array();

    global $wpdb;
    $table = $wpdb->prefix . 'floraselector_repo_images';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
    if ($exists !== $table) return $cache;

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Read-only access to FloraSelector's internally named repository table; live attachment state must not be cached.
    $rows = $wpdb->get_results("SELECT plant_id, plant_name, local_attachment_id, local_status FROM {$table} WHERE local_status = 'standard' AND local_attachment_id IS NOT NULL", ARRAY_A);
    foreach ((array)$rows as $row) {
        $attachment_id = (int)($row['local_attachment_id'] ?? 0);
        if (!$attachment_id || get_post_type($attachment_id) !== 'attachment') continue;
        $url = wp_get_attachment_url($attachment_id);
        if (!$url) continue;
        $plant_id = trim((string)($row['plant_id'] ?? ''));
        $name = strtolower(trim(wp_strip_all_tags((string)($row['plant_name'] ?? ''))));
        $info = array('url' => $url, 'plant_id' => $plant_id, 'attachment_id' => $attachment_id);
        if ($name !== '') $cache[$name] = $info;
        $slug = sanitize_title($name);
        if ($slug !== '') $cache['__slug__' . $slug] = $info;
        // Also index by stable Plant ID. This prevents Plant Profiles from
        // failing when a repository plant name differs slightly from the
        // name stored in plants.json (spacing, punctuation, variant label).
        if ($plant_id !== '') $cache['__id__' . $plant_id] = $info;
    }

    // Fallback: use the attachment metadata written by Image Repository.
    // This keeps Plant Profiles independent from the repository table's
    // display names and also works after a repository table migration.
    $attachments = get_posts(array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_query' => array(
            array('key' => '_floraselector_plant_id', 'compare' => 'EXISTS'),
            array('relation' => 'OR', array('key' => '_floraselector_image_status', 'value' => 'standard', 'compare' => '='), array('key' => '_floraselector_image_type', 'value' => 'standard', 'compare' => '='))
        )
    ));
    foreach ((array)$attachments as $attachment_id) {
        $attachment_id = (int)$attachment_id;
        if (!$attachment_id || get_post_type($attachment_id) !== 'attachment') continue;
        $url = wp_get_attachment_url($attachment_id);
        if (!$url) continue;
        $plant_id = trim((string)get_post_meta($attachment_id, '_floraselector_plant_id', true));
        if ($plant_id === '') continue;
        $info = array('url' => $url, 'plant_id' => $plant_id, 'attachment_id' => $attachment_id);
        $cache['__id__' . $plant_id] = $info;
        $title = strtolower(trim(wp_strip_all_tags((string)get_the_title($attachment_id))));
        if ($title !== '') {
            $cache[$title] = $info;
            $slug = sanitize_title($title);
            if ($slug !== '') $cache['__slug__' . $slug] = $info;
        }
    }
    return $cache;
}

function tbpa_repository_filename_index($reset = false) {
    static $index = null;
    static $hooks_registered = false;
    if ($reset === true) { $index = null; return array(); }
    if ($index !== null) return $index;
    $index = array();
    $attachments = get_posts(array(
        'post_type' => 'attachment', 'post_status' => 'inherit',
        'posts_per_page' => -1, 'fields' => 'ids',
        'meta_query' => array(array('key' => '_floraselector_image_status', 'value' => 'standard', 'compare' => '='))
    ));
    foreach ((array)$attachments as $attachment_id) {
        $attachment_id = (int)$attachment_id;
        $attached = get_attached_file($attachment_id);
        if (!$attached) continue;
        $filename = strtolower(pathinfo(wp_basename($attached), PATHINFO_FILENAME));
        $filename = preg_replace('/^\d{3}-/', '', $filename);
        // Keep all candidate IDs in their original query order.
        $index[$filename][] = $attachment_id;
    }
    // A media edit in the same request must not reuse stale filenames.
    if (!$hooks_registered) {
        $hooks_registered = true;
        foreach (array('added_post_meta','updated_post_meta','deleted_post_meta') as $hook) {
            add_action($hook, 'tbpa_repository_filename_meta_changed', 10, 4);
        }
        foreach (array('add_attachment','edit_attachment','delete_attachment','deleted_post') as $hook) {
            add_action($hook, 'tbpa_repository_filename_index_reset', 10, 0);
        }
    }
    return $index;
}
function tbpa_repository_filename_index_reset() {
    tbpa_repository_filename_index(true);
}
function tbpa_repository_filename_meta_changed($meta_id, $object_id, $meta_key, $value = null) {
    if (in_array($meta_key, array('_wp_attached_file','_floraselector_image_status','_floraselector_plant_id'), true)) {
        tbpa_repository_filename_index_reset();
    }
}

function tbpa_repository_image_for_plant($plant) {
    if (!is_array($plant)) return array();
    $map = tbpa_get_repository_standard_images();
    $plant_id = trim((string)($plant['plant_id'] ?? ''));
    if ($plant_id !== '' && isset($map['__id__' . $plant_id])) return $map['__id__' . $plant_id];
    if (empty($plant['name'])) return array();
    $key = strtolower(trim(wp_strip_all_tags((string)$plant['name'])));
    if (isset($map[$key])) return $map[$key];
    $slug = sanitize_title((string)$plant['name']);
    if ($slug !== '' && isset($map['__slug__' . $slug])) return $map['__slug__' . $slug];
    $image_file = trim((string)($plant['image_file'] ?? ''));
    if ($image_file !== '') {
        $base = preg_replace('/^fs-/', '', strtolower(pathinfo($image_file, PATHINFO_FILENAME)));
        $base = sanitize_title($base);
        if ($base !== '' && isset($map['__slug__' . $base])) return $map['__slug__' . $base];

        // Final direct lookup: Repository imports standard images as
        // 001-lavendel.webp while the legacy catalogue stores
        // fs-lavendel.webp. Match the actual imported attachment filename.
        $index = tbpa_repository_filename_index();
        foreach ($index[$base] ?? array() as $attachment_id) {
            $url = wp_get_attachment_url($attachment_id);
            if ($url) return array('url'=>$url, 'plant_id'=>(string)get_post_meta($attachment_id, '_floraselector_plant_id', true), 'attachment_id'=>$attachment_id);
        }
    }
    return array();
}

function tbpa_master_image_file($plant) {
    $info = tbpa_repository_image_for_plant($plant);
    if (!$info) return '';
    $file = get_attached_file((int)$info['attachment_id']);
    return $file ? wp_basename($file) : '';
}

function tbpa_master_image_url($plant) {
    $info = tbpa_repository_image_for_plant($plant);
    return !empty($info['url']) ? $info['url'] : '';
}

function tbpa_apply_approved_bundled_image($plant, $info = null) {
    if (!is_array($plant) || empty($plant['name'])) return $plant;
    if ($info === null) $info = tbpa_repository_image_for_plant($plant);
    if (!empty($info['url'])) {
        $plant['image_url'] = $info['url'];
        $plant['image_source'] = 'repository_standard';
        $plant['repository_attachment_id'] = (int)$info['attachment_id'];
        if (!empty($info['plant_id'])) $plant['plant_id'] = (string)$info['plant_id'];
        $plant['image_credit'] = 'FloraSelector';
        unset($plant['image']);
    }
    return $plant;
}

function tbpa_get_plants() {
    // Bundled plants are the base catalogue. Stored plants are merged into it
    // so imported/previously saved plants that are no longer in the bundled
    // seed file are not lost from Plant Profiles.
    $seed = tbpa_load_seed_plants();
    if (!is_array($seed)) $seed = array();

    $stored = get_option('tbpa_plants', array());
    if (!is_array($stored)) $stored = array();

    $stored_by_name = array();
    foreach ($stored as $old) {
        if (!is_array($old) || empty($old['name'])) continue;
        $key = strtolower(trim(wp_strip_all_tags((string)$old['name'])));
        if ($key !== '') $stored_by_name[$key] = $old;
    }

    // Approved bundled images are the single source of truth for the plants
    // that have been reviewed. They live inside the plugin and are deliberately
    // not imported into the WordPress Media Library.
    $clean = array();
    $seen = array();

    // 1. Bundled catalogue, enriched with stored data.
    foreach ($seed as $plant) {
        if (!is_array($plant) || empty($plant['name'])) continue;
        if (strtolower(trim((string)($plant['type'] ?? ''))) === '') continue;

        $key = strtolower(trim(wp_strip_all_tags((string)$plant['name'])));
        if ($key === '' || isset($seen[$key])) continue;

        if (isset($stored_by_name[$key])) {
            foreach ($stored_by_name[$key] as $field => $value) {
                if (!in_array($field, array('name','_tbpa_i18n_id'), true) && $value !== '' && $value !== null) {
                    $plant[$field] = $value;
                }
            }
        }

        $repo_info = tbpa_repository_image_for_plant($plant);
        if (!empty($repo_info['plant_id']) && (string)($plant['plant_id'] ?? '') !== (string)$repo_info['plant_id']) {
            // Preserve the original second lookup if the resolved ID changes.
            $plant['plant_id'] = (string)$repo_info['plant_id'];
            $repo_info = tbpa_repository_image_for_plant($plant);
        }
        $plant = tbpa_apply_approved_bundled_image($plant, $repo_info);

        $seen[$key] = true;
        $clean[] = $plant;
    }

    // 2. Append stored/imported plants that are not present in the current
    // bundled seed. This preserves older imported catalogues after upgrades.
    foreach ($stored as $plant) {
        if (!is_array($plant) || empty($plant['name'])) continue;
        $key = strtolower(trim(wp_strip_all_tags((string)$plant['name'])));
        if ($key === '' || isset($seen[$key])) continue;
        if (isset($plant['type']) && trim((string)$plant['type']) === '') continue;

        $seen[$key] = true;
        $clean[] = $plant;
    }

    return $clean;
}
function tbpa_save_plants($plants) {
    update_option('tbpa_plants', array_values($plants), false);
}

function tbpa_plant_value($p, $key, $default = '') {
    return isset($p[$key]) ? $p[$key] : $default;
}

function tbpa_get_local_image_map() {
    $out = array();
    foreach (tbpa_get_repository_standard_images() as $key => $info) {
        if (empty($info['url'])) continue;
        if (strpos($key, '__id__') === 0) {
            $out[$key] = $info['url'];
        } else {
            $out[$key] = $info['url'];
        }
        if (!empty($info['plant_id'])) $out['__id__' . (string)$info['plant_id']] = $info['url'];
    }
    return $out;
}

require_once TBPA_DIR . 'includes/advisor-cache.php';

function tbpa_register_assets() {
    $build_version = defined('TBPA_BUILD') ? TBPA_BUILD : TBPA_VERSION;
    if (!wp_style_is('tbpa-style', 'registered')) {
        wp_register_style('tbpa-style', TBPA_URL . 'assets/style.css', array(), $build_version);
    }
    if (!wp_script_is('tbpa-advisor-loader', 'registered')) {
        wp_register_script('tbpa-advisor-loader', TBPA_URL . 'assets/advisor-loader.js', array(), $build_version, true);
    }
    if (!wp_script_is('tbpa-app', 'registered')) {
        wp_register_script('tbpa-app', TBPA_URL . 'assets/app.js', array('tbpa-advisor-loader'), $build_version, true);
    }
}
function tbpa_page_contains_advisor_shortcode() {
    if (!is_singular()) return false;
    $post = get_queried_object();
    return $post instanceof WP_Post && has_shortcode($post->post_content, 'tuin_plantenadviseur');
}
function tbpa_prepare_assets() {
    tbpa_register_assets();
    if (tbpa_page_contains_advisor_shortcode()) wp_enqueue_style('tbpa-style');
}
function tbpa_enqueue_assets() {
    tbpa_register_assets();
    wp_enqueue_style('tbpa-style');
    wp_enqueue_script('tbpa-app');
}
function tbpa_advisor_frontend_config() {
    return array(
        'monthNames' => tbpa_month_labels('frontend'),
        'licensePlan' => 'free',
        'regionLabels' => tbpa_localized_region_labels('frontend'),
        'countryLabels' => tbpa_localized_country_labels('frontend'),
        'plantImagesBaseUrl' => '',
        'customImageBaseUrl' => tbpa_custom_image_url(),
                'imageVersion' => TBPA_VERSION,
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('tbpa_click'),
        'climateNonce' => wp_create_nonce('tbpa_climate'),
        'engineVersion' => '1.3.67',
        'shopSettings' => array('disclosure' => ''),
        'shopLinks' => array(),
        'pdfLogoUrl' => '',
        'branding' => array(),
        'projects' => array('enabled' => false),
        'insights' => array('enabled' => false),
        'language' => tbpa_current_language('frontend'),
        'languageMode' => tbpa_language_mode('frontend'),
        'frontendPhrases' => tbpa_frontend_phrase_map(),
        'plantI18n' => tbpa_plant_i18n_for_frontend(),
        'rendererI18n' => tbpa_renderer_i18n(),
        'i18n' => array(
            'invalidCountry' => tbpa_t('invalid_country', 'frontend'),
            'invalidPostcode' => tbpa_t('invalid_postcode', 'frontend'),
            'advisorTitle' => tbpa_t('advisor_title', 'frontend'),
            'advisorIntro' => tbpa_t('advisor_intro', 'frontend'),
            'country' => tbpa_t('country', 'frontend'),
            'selectCountry' => tbpa_t('select_country', 'frontend'),
            'postcode' => tbpa_t('postcode', 'frontend'),
            'continue' => tbpa_t('continue', 'frontend'),
            'back' => tbpa_t('back', 'frontend'),
            'next' => tbpa_t('next', 'frontend'),
            'results' => tbpa_t('results', 'frontend'),
            'yourAdvice' => tbpa_t('your_advice', 'frontend'),
            'noResults' => tbpa_t('no_results', 'frontend'),
            'loading' => tbpa_t('loading', 'frontend'),
            'yes' => tbpa_t('yes', 'frontend'),
            'no' => tbpa_t('no', 'frontend'),
            'close' => tbpa_t('close', 'frontend'),
            'location' => tbpa_t('location', 'frontend'),
        ),

    );
}
add_action('wp_enqueue_scripts', 'tbpa_prepare_assets');

function tbpa_climate_profiles_registry() {
    $profiles=array();
    $base_path=plugin_dir_path(__FILE__).'data/climate-regions.json';
    if(is_readable($base_path)){
        $base=json_decode((string)file_get_contents($base_path),true);
        if(is_array($base) && !empty($base['profiles']) && is_array($base['profiles'])) $profiles=$base['profiles'];
    }
    if(function_exists('tbpa_addon_climate_profiles')) $profiles=array_merge($profiles,tbpa_addon_climate_profiles());
    return $profiles;
}

function tbpa_climate_profiles_for_country($country) {
    $country=strtoupper((string)$country);
    $out=array();
    foreach(tbpa_climate_profiles_registry() as $id=>$profile){
        if(!is_array($profile)) continue;
        $pcountry=!empty($profile['country']) ? strtoupper((string)$profile['country']) : strtoupper(substr((string)$id,0,2));
        if($pcountry===$country) $out[$id]=$profile;
    }
    return $out;
}

function tbpa_climate_country_referenced_profile_ids($country,$db=null) {
    if($db===null) $db=tbpa_climate_country_db($country);
    $ids=array();
    if(is_array($db)){
        if(!empty($db['records']) && is_array($db['records'])) foreach($db['records'] as $r) if(is_array($r)&&!empty($r['profile_id'])) $ids[]=(string)$r['profile_id'];
        if(!empty($db['prefix_rules']) && is_array($db['prefix_rules'])) foreach($db['prefix_rules'] as $r) if(is_array($r)&&!empty($r['profile_id'])) $ids[]=(string)$r['profile_id'];
        if(!empty($db['default_profile'])) $ids[]=(string)$db['default_profile'];
    }
    return array_values(array_unique(array_filter($ids)));
}

function tbpa_postcode_match_db($country, $postcode, $db) {
    if (!$db) return null;
    $raw = strtoupper(trim((string)$postcode));
    $clean = preg_replace('/[^A-Z0-9]/','',$raw);
    if ($clean === '') return null;
    if (!empty($db['validation_regex']) && is_string($db['validation_regex'])) {
        $pattern='~'.$db['validation_regex'].'~i';
        if (@preg_match($pattern,$raw)!==1 && @preg_match($pattern,$clean)!==1) return null;
    }
    // Strip optional international prefixes only where the regional format permits them.
    $prefixes=array('LU'=>'L','AT'=>'A','CH'=>'CH','DK'=>'DK','FI'=>'FI');
    if(isset($prefixes[$country])) $clean=preg_replace('/^'.$prefixes[$country].'(?=[0-9])/','',$clean);
    if (!empty($db['records']) && is_array($db['records'])) {
        if(isset($db['records'][$clean]) && is_array($db['records'][$clean])) return $db['records'][$clean];
        // Dutch bundled data is indexed by the four-digit postal district.
        if($country==='NL' && preg_match('/^[0-9]{4}[A-Z]{2}$/D',$clean)) {
            $district=substr($clean,0,4);
            if(isset($db['records'][$district]) && is_array($db['records'][$district])) return $db['records'][$district];
        }
    }
    $rules = !empty($db['prefix_rules']) && is_array($db['prefix_rules']) ? $db['prefix_rules'] : array();
    usort($rules,function($x,$y){ return strlen((string)($y['prefix']??'')) <=> strlen((string)($x['prefix']??'')); });
    foreach ($rules as $rule) {
        if (!is_array($rule) || !isset($rule['prefix']) || (string)$rule['prefix']==='' || empty($rule['profile_id'])) continue;
        $prefix=preg_replace('/[^A-Z0-9]/','',strtoupper((string)$rule['prefix']));
        if ($prefix!=='' && strpos($clean,$prefix)===0) {
            return array(
                'postcode'=>$raw,
                'place'=>isset($rule['place'])?(string)$rule['place']:(isset($db['country_name'])?(string)$db['country_name']:$country),
                'region'=>isset($rule['region'])?(string)$rule['region']:'',
                'admin2'=>'',
                'lat'=>isset($rule['lat'])?(float)$rule['lat']:0,
                'lon'=>isset($rule['lon'])?(float)$rule['lon']:0,
                'profile_id'=>(string)$rule['profile_id']
            );
        }
    }
    if (!empty($db['default_profile'])) return array('postcode'=>$raw,'place'=>isset($db['country_name'])?$db['country_name']:$country,'region'=>'','admin2'=>'','lat'=>isset($db['lat'])?(float)$db['lat']:0,'lon'=>isset($db['lon'])?(float)$db['lon']:0,'profile_id'=>(string)$db['default_profile']);
    return null;
}

function tbpa_europe_postcode_match($country,$postcode) {
    return tbpa_postcode_match_db($country,$postcode,tbpa_climate_country_db($country));
}

function tbpa_europe_lookup($country,$postcode) {
    $path=TBPA_DIR.'data/europe-postcodes/'.$country.'.json';
    if (!is_readable($path)) return;
    $e=tbpa_europe_postcode_match($country,$postcode);
    if (!$e) wp_send_json_error(array('message'=>tbpa_t('invalid_postcode','frontend')));
    $db=json_decode(file_get_contents(TBPA_DIR.'data/climate-regions.json'),true);
    $id=$e['profile_id']; $p=$db['profiles'][$id]??null;
    if (!$p) return;
    $t=(float)$p['temperature_mean']; $rain=(float)$p['precipitation'];
    $profile=$t<6?'Koel klimaat':($t<11?'Gematigd koel klimaat':($t<14?($rain<650?'Gematigd en droger klimaat':'Gematigd klimaat'):($rain<650?'Warm en droog klimaat':($rain<900?'Warm klimaat':'Warm en vochtig klimaat'))));
    wp_send_json_success(array('location'=>array('name'=>$e['place'],'region'=>tbpa_climate_region_label($id,$p['region']),'country'=>$country,'latitude'=>$e['lat'],'longitude'=>$e['lon'],'elevation'=>null),'climate'=>array('profile'=>$profile,'temperature_mean'=>$t,'temperature_min'=>(float)$p['temperature_min'],'temperature_max'=>(float)$p['temperature_max'],'precipitation'=>$rain,'wind'=>(float)$p['wind'],'profile_id'=>$id,'weather_error'=>'','data_source'=>'Local climate database','data_period'=>'Regional climate profile'),'privacy'=>array('postcode_stored'=>false)));
}

function tbpa_climate_lookup() {
    check_ajax_referer('tbpa_climate', 'nonce');
    $country = isset($_POST['country']) ? strtoupper(sanitize_text_field(wp_unslash($_POST['country']))) : '';
    $postcode = isset($_POST['postcode']) ? trim(sanitize_text_field(wp_unslash($_POST['postcode']))) : '';
    if (!in_array($country, tbpa_enabled_countries(), true)) wp_send_json_error(array('message'=>tbpa_t('invalid_country','frontend')));
    if ($postcode === '' || strlen($postcode) < 2 || strlen($postcode) > 12) wp_send_json_error(array('message'=>tbpa_t('invalid_postcode','frontend')));

    // Exact local postcode lookup. No external request. Add-ons may also provide
    // validated postcode-prefix rules and their own climate profiles.
    $base_path=plugin_dir_path(__FILE__).'data/climate-regions.json';
    $base=is_readable($base_path)?json_decode((string)file_get_contents($base_path),true):array();
    if(!is_array($base)) $base=array();
    if(empty($base['rules']) || !is_array($base['rules'])) $base['rules']=array();
    $base['profiles']=tbpa_climate_profiles_registry();

    $exact_db=tbpa_climate_country_db($country);
    $e=tbpa_postcode_match_db($country,$postcode,$exact_db);
    if(is_array($e) && !empty($e['profile_id'])){
        $profile_id=$e['profile_id'];
        if(isset($base['profiles'][$profile_id])){
            $p=$base['profiles'][$profile_id];
            $t=(float)$p['temperature_mean']; $rain=(float)$p['precipitation'];
            if($t<6) $profile='Koel klimaat';
            elseif($t<11) $profile='Gematigd koel klimaat';
            elseif($t<14) $profile=($rain<650)?'Gematigd en droger klimaat':'Gematigd klimaat';
            elseif($rain<650) $profile='Warm en droog klimaat';
            elseif($rain<900) $profile='Warm klimaat';
            else $profile='Warm en vochtig klimaat';
            wp_send_json_success(array(
                'location'=>array('name'=>isset($e['place'])?$e['place']:$country,'region'=>tbpa_climate_region_label($profile_id, $p['region'] ?? ($e['region'] ?? ''), 'frontend'),'country'=>$country,'latitude'=>isset($e['lat'])?(float)$e['lat']:null,'longitude'=>isset($e['lon'])?(float)$e['lon']:null,'elevation'=>null),
                'climate'=>array('profile'=>$profile,'temperature_mean'=>(float)$p['temperature_mean'],'temperature_min'=>(float)$p['temperature_min'],'temperature_max'=>(float)$p['temperature_max'],'precipitation'=>(float)$p['precipitation'],'wind'=>(float)$p['wind'],'data_source'=>tbpa_t('local_climate_database','frontend'),'data_period'=>tbpa_t('regional_climate_profile','frontend'),'weather_error'=>'','profile_id'=>$profile_id),
                'privacy'=>array('postcode_stored'=>false,'purpose'=>tbpa_t('climate_determination','frontend'))
            ));
        }
    }

    if(is_array($exact_db) && $exact_db){
        wp_send_json_error(array('message'=>tbpa_t('postcode_not_found','frontend')));
    }

    // Fallback to the compact built-in regional prefix database.
    $db=$base;
    if(!is_array($db) || empty($db['rules']) || empty($db['profiles'])) wp_send_json_error(array('message'=>tbpa_t('climate_db_unreadable','frontend')));

    $clean=preg_replace('/[^A-Z0-9]/','',strtoupper($postcode));
    $prefix=substr($clean,0,2);
    $profile_id=null;
    foreach($db['rules'] as $rule){
        if($rule['country']===$country && $rule['prefix']===$prefix){ $profile_id=$rule['profile_id']; break; }
    }
    if(!$profile_id || empty($db['profiles'][$profile_id])) wp_send_json_error(array('message'=>tbpa_t('postcode_outside_climate_db','frontend')));

    $p=$db['profiles'][$profile_id];
    $t=(float)$p['temperature_mean']; $rain=(float)$p['precipitation'];
    if($t<6) $profile='Koel klimaat';
    elseif($t<11) $profile='Gematigd koel klimaat';
    elseif($t<14) $profile=($rain<650)?'Gematigd en droger klimaat':'Gematigd klimaat';
    elseif($rain<650) $profile='Warm en droog klimaat';
    elseif($rain<900) $profile='Warm klimaat';
    else $profile='Warm en vochtig klimaat';

    wp_send_json_success(array(
        'location'=>array(
            'name'=>tbpa_climate_region_label($profile_id, $p['region'], 'frontend'),
            'region'=>tbpa_climate_region_label($profile_id, $p['region'], 'frontend'),
            'country'=>$country,
            'latitude'=>null,
            'longitude'=>null,
            'elevation'=>null
        ),
        'climate'=>array(
            'profile'=>$profile,
            'temperature_mean'=>(float)$p['temperature_mean'],
            'temperature_min'=>(float)$p['temperature_min'],
            'temperature_max'=>(float)$p['temperature_max'],
            'precipitation'=>(float)$p['precipitation'],
            'wind'=>(float)$p['wind'],
            'data_source'=>tbpa_t('local_climate_database','frontend'),
            'data_period'=>tbpa_t('regional_climate_profile','frontend'),
            'weather_error'=>'',
            'profile_id'=>$profile_id
        ),
        'privacy'=>array('postcode_stored'=>false,'purpose'=>tbpa_t('climate_determination','frontend'))
    ));
}

add_action('wp_ajax_tbpa_climate_lookup', 'tbpa_climate_lookup');
add_action('wp_ajax_nopriv_tbpa_climate_lookup', 'tbpa_climate_lookup');


function tbpa_pages_page() {
    if (!current_user_can('manage_options')) return;

    $pages = get_pages(array('post_status'=>'publish,draft','number'=>100));
    $selector = null;

    foreach ($pages as $page) {
        if (!$selector && has_shortcode($page->post_content, 'tuin_plantenadviseur')) $selector = $page;
    }
    ?>
    <div class="wrap">
      <h1>📄 Pagina's maken</h1>
      <p>Maak en beheer hier de twee openbare pagina's van de FloraSelector.</p>

      <div class="tbpa-admin-card" style="max-width:900px;margin-top:18px">
        <h2>🌿 FloraSelector / Selector</h2>
        <p>De interactieve vragenlijst waarmee bezoekers passende planten kunnen vinden.</p>
        <p><strong>Shortcode:</strong> <code>[tuin_plantenadviseur]</code></p>
        <?php if ($selector): ?>
          <p class="notice notice-success inline"><strong>Pagina gevonden:</strong>
            <a href="<?php echo esc_url(get_permalink($selector)); ?>" target="_blank" rel="noopener"><?php echo esc_html($selector->post_title); ?> ↗</a>
            &nbsp;
            <a class="button" href="<?php echo esc_url(get_edit_post_link($selector->ID, '')); ?>">Pagina bewerken</a>
          </p>
        <?php else: ?>
          <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('tbpa_create_selector_page'); ?>
            <input type="hidden" name="action" value="tbpa_create_selector_page">
            <p><button class="button button-primary">Maak pagina “FloraSelector”</button></p>
          </form>
        <?php endif; ?>
      </div>

    </div>
    <?php
}

function tbpa_selector_page() {
    if (!current_user_can('manage_options')) return;

    // First-install onboarding. Plant data is bundled with FloraSelector;
    // only the standard images need to be imported from the repository.
    global $wpdb;

    $repo_table = $wpdb->prefix . 'floraselector_repo_images';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
    $repo_exists = ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $repo_table)) === $repo_table);
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Read-only count from FloraSelector's internally named table; onboarding needs current state.
    $repo_total = $repo_exists ? (int)$wpdb->get_var("SELECT COUNT(*) FROM {$repo_table}") : 0;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Read-only count from FloraSelector's internally named table; onboarding needs current state.
    $repo_imported = $repo_exists ? (int)$wpdb->get_var("SELECT COUNT(*) FROM {$repo_table} WHERE local_attachment_id IS NOT NULL") : 0;
    $repo_ready = ($repo_total > 0 && $repo_imported >= $repo_total);

    $pages = get_pages(array('post_status'=>'publish,draft','number'=>100));
    $selector = null;
    foreach ($pages as $page) {
        if (!$selector && has_shortcode($page->post_content, 'tuin_plantenadviseur')) $selector = $page;
    }

    $step1_url = admin_url('admin.php?page=tbpa-image-repository');
    $step2_url = admin_url('admin.php?page=tbpa-pages');
    ?>
    <div class="wrap">
      <h1>🌿 FloraSelector</h1>
      <p style="font-size:16px;max-width:900px">Welkom bij FloraSelector. Volg onderstaande <strong>2 stappen</strong> na installatie om de plugin klaar te maken voor gebruik.</p>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:20px;max-width:1100px;margin-top:22px">
        <div class="tbpa-admin-card" style="border:2px solid <?php echo $repo_ready ? '#2271b1' : '#d63638'; ?>;padding:24px;background:#fff">
          <div style="font-size:14px;font-weight:700;color:<?php echo $repo_ready ? '#2271b1' : '#b32d2e'; ?>;text-transform:uppercase;letter-spacing:.04em">Stap 1</div>
          <h2 style="margin-top:8px">🖼️ Afbeeldingen importeren</h2>
          <p style="font-size:15px;line-height:1.6">Importeer de standaardafbeeldingen van de planten vanuit de <strong>FloraSelector Repository</strong>. De planten zelf zijn al onderdeel van de plugin en hoeven hier niet opnieuw te worden geïmporteerd.</p>
          <p><strong>Status:</strong> <?php echo esc_html($repo_ready ? '✅ '.$repo_imported.' / '.$repo_total.' afbeeldingen geïmporteerd' : ($repo_total > 0 ? '⚠️ '.$repo_imported.' / '.$repo_total.' geïmporteerd' : '⚠️ Repository nog niet gescand')); ?></p>
          <p><a class="button button-primary button-hero" href="<?php echo esc_url($step1_url); ?>">Stap 1: Afbeeldingen importeren →</a></p>
          <p class="description">Scan de repository en kies daarna <strong>Importeer missende afbeeldingen</strong>.</p>
        </div>

        <div class="tbpa-admin-card" style="border:2px solid <?php echo $repo_ready ? '#2271b1' : '#dba617'; ?>;padding:24px;background:#fff">
          <div style="font-size:14px;font-weight:700;color:<?php echo $repo_ready ? '#2271b1' : '#996800'; ?>;text-transform:uppercase;letter-spacing:.04em">Stap 2</div>
          <h2 style="margin-top:8px">📄 Pagina maken</h2>
          <p style="font-size:15px;line-height:1.6">Maak daarna de openbare <strong>FloraSelector-pagina</strong>. Deze pagina bevat de selector die bezoekers gebruiken om plantenadvies te krijgen.</p>
          <p><strong>Status:</strong> <?php echo $selector ? '✅ Pagina bestaat: '.esc_html($selector->post_title) : '⚠️ Pagina moet nog worden gemaakt'; ?></p>
          <p><a class="button <?php echo $repo_ready ? 'button-primary' : ''; ?> button-hero" href="<?php echo esc_url($step2_url); ?>">Stap 2: Pagina maken →</a></p>
          <p class="description">Na het maken van de pagina kun je deze publiceren en de FloraSelector testen.</p>
        </div>
      </div>

      <div class="tbpa-admin-card" style="max-width:1100px;margin-top:22px;padding:20px;background:#f6f7f7">
        <h2>Daarna kun je FloraSelector verder instellen</h2>
        <p>Na deze twee stappen kun je de plantendatabase, eigen planten, afbeeldingen en overige instellingen beheren. De postcode- en standaard klimaatdata zijn al ingebouwd en direct beschikbaar.</p>
      </div>

      <div class="tbpa-admin-card" style="max-width:1100px;margin-top:16px;padding:20px;background:#fff;border-left:4px solid #2271b1">
        <h2>📦 Standaard bestanden downloaden</h2>
        <p style="font-size:15px;line-height:1.6">Heb je standaard bestanden nodig, zoals <strong>postcodes</strong>, <strong>standaard plantendata</strong> of het <strong>Excel-bestand voor Planten importeren</strong>? Deze bestanden kun je downloaden via de FloraSelector downloadpagina.</p>
        <p><a class="button" href="https://floraselector.com/files" target="_blank" rel="noopener noreferrer">Standaard bestanden downloaden →</a></p>
      </div>
    </div>
    <?php
}
add_action('admin_post_tbpa_create_selector_page', 'tbpa_create_selector_page');

function tbpa_create_selector_page() {
    if (!current_user_can('manage_options')) wp_die('Geen toegang.');
    check_admin_referer('tbpa_create_selector_page');
    $id = tbpa_ensure_selector_page();
    if (!$id) wp_die(esc_html__('The FloraSelector page could not be created.', 'floraselector'));
    wp_safe_redirect(get_edit_post_link($id, ''));
    exit;
}

/**
 * Translate the shortcode's initial HTML on the server. JavaScript still
 * translates content that is added later by the recommendation engine.
 */
function tbpa_translate_frontend_html($html) {
    return tbpa_translate_display_html($html, tbpa_frontend_phrase_map());
}

function tbpa_shortcode($atts = array()) {
    tbpa_enqueue_assets();
    // Public, cacheable shell. No nonces, account data, licence features,
    // catalogue, or visitor-language cookie values are rendered here.
    $language = tbpa_current_language('frontend', true);
    return '<div class="tbpa-advisor-shell" data-tbpa-shell data-page-language="' . esc_attr($language)
        . '" data-ajax-url="' . esc_url(admin_url('admin-ajax.php')) . '" aria-busy="true">'
        . '<p class="tbpa-advisor-loading" role="status">FloraSelector…</p>'
        . '<noscript>FloraSelector requires JavaScript.</noscript></div>';
}
function tbpa_render_advisor_html() {
    // Only rendered by the private bootstrap endpoint, never in page cache.
    ob_start(); ?>
    <div class="tbpa-app" data-tbpa data-language="<?php echo esc_attr(tbpa_current_language('frontend')); ?>" data-license-plan="free" data-build="<?php echo esc_attr(defined('TBPA_BUILD') ? TBPA_BUILD : TBPA_VERSION); ?>">
      <div class="tbpa-language-selector" data-tbpa-language-selector><label for="tbpa-language-select"><strong><?php echo esc_html(tbpa_t('language_settings','frontend')); ?></strong></label><select id="tbpa-language-select"><option value=""><?php echo esc_html(tbpa_t('automatic','frontend')); ?></option><?php foreach (tbpa_supported_languages() as $tbpa_language_code => $tbpa_language_name): ?><option data-tbpa-localized="1" value="<?php echo esc_attr($tbpa_language_code); ?>"><?php echo esc_html($tbpa_language_name); ?></option><?php endforeach; ?></select><span class="tbpa-language-brand">FloraSelector</span></div>
      <div class="tbpa-progress"><span class="tbpa-progress-bar"></span></div>
      <section class="tbpa-step is-active" data-step="1">
        <p class="tbpa-kicker">🌿 Tuin & Balkon Plantenadviseur</p>
        <h2>Vertel iets over je ruimte</h2>
        <p class="tbpa-intro">Beantwoord de vragen zo goed mogelijk. Je antwoorden bepalen welke planten het beste bij jouw situatie passen.</p>
        <div class="tbpa-grid">
          <label>In welk land bevindt je tuin of balkon zich?
            <small>Deze keuze gebruiken we straks om de beschikbare planten en verkooplinks per land te bepalen.</small>
            <select name="country">
              <option value=""><?php echo esc_html(tbpa_t('select_country','frontend')); ?></option>
              <?php foreach (tbpa_enabled_countries() as $tbpa_country_code): ?>
                <option data-tbpa-localized="1" value="<?php echo esc_attr($tbpa_country_code); ?>"><?php echo esc_html(tbpa_country_label($tbpa_country_code,'frontend')); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Postcode
            <small>Alleen nodig om het klimaat van jouw regio te bepalen. Je postcode wordt niet voor andere doeleinden gebruikt.</small>
            <input type="text" name="postcode" value="" autocomplete="postal-code" inputmode="text" maxlength="12" placeholder="bijv. 1234 AB">
          </label>
          <p class="tbpa-privacy-note">📍 <strong>Waarom vragen we je postcode?</strong><br>We gebruiken je postcode uitsluitend om het klimaat in jouw regio te bepalen. De postcode wordt niet opgeslagen als onderdeel van je tuinadvies en niet voor andere doeleinden gebruikt.</p>
          <div id="tbpa-climate-status" class="tbpa-climate-status" aria-live="polite"></div>
          <label>Waar komen de planten?
            <small>Zo weten we of we rekening moeten houden met een tuin, balkon of plantenbak.</small>
            <select name="space_type"><option value="garden">Tuin</option><option value="balcony">Balkon</option><option value="planter">Plantenbak</option></select>
          </label>
          <label>Lengte van de ruimte (meter)
            <small>De lengte van het deel dat je wilt beplanten.</small>
            <input name="length" type="number" min="0.1" step="0.1" value="4">
          </label>
          <label>Breedte van de ruimte (meter)
            <small>De breedte van het deel dat je wilt beplanten.</small>
            <input name="width" type="number" min="0.1" step="0.1" value="2">
          </label>
          <label>Welke richting ligt je tuin of balkon op?
            <small>Kies de ligging van de plek: noord, noordoost, oost, zuidoost, zuid, zuidwest, west of noordwest.</small>
            <select name="direction"><option value="north">Noord</option><option value="northeast">Noordoost</option><option value="east">Oost</option><option value="southeast">Zuidoost</option><option value="south">Zuid</option><option value="southwest">Zuidwest</option><option value="west">West</option><option value="northwest">Noordwest</option></select>
          </label>
        </div>
        <button class="tbpa-next">Volgende →</button>
      </section>

      <section class="tbpa-step" data-step="2">
        <p class="tbpa-kicker">2 · Klimaat & omstandigheden</p><h2>Wat zijn de omstandigheden op deze plek?</h2>
        <div class="tbpa-grid">
          <label>Hoeveel zon krijgt deze plek?
            <small>Maak een inschatting van de hoeveelheid direct zonlicht.</small>
            <select name="sun_pref"><option value="3">Veel zon</option><option value="2">Halfschaduw</option><option value="1">Weinig zon / schaduw</option></select>
          </label>
          <label>Hoe vochtig is de grond?
            <small>Kies wat meestal geldt voor deze plek.</small>
            <select name="water_pref"><option value="1">Droog</option><option value="2">Gemiddeld</option><option value="3">Vochtig</option></select>
          </label>
          <label>Hoeveel wind krijgt deze plek?
            <small>Is de plek beschut of staat er vaak veel wind?</small>
            <select name="wind_pref"><option value="1">Winderig</option><option value="2">Gemiddeld</option><option value="3">Beschut</option></select>
          </label>
          <label>Waar worden de planten geplant?
            <small>Kies volle grond of een pot/plantenbak.</small>
            <select name="ground"><option value="ground">Volle grond</option><option value="pot">Pot / plantenbak</option></select>
          </label>
          <label>Hoe belangrijk is winterhardheid?
            <small>Kies alleen een voorkeur als dit voor jou belangrijk is.</small>
            <select name="hardiness"><option value="any">Geen voorkeur</option><option value="Normaal gematigd">Normaal gematigd</option><option value="Hard">Extra winterhard</option></select>
          </label>
          <label>Wanneer wil je vooral bloemen?
            <small>Kies de periode waarin je graag bloei in de tuin of op het balkon ziet.</small>
            <select name="flowering_pref">
              <option value="any">Geen voorkeur</option>
              <option value="winter_spring">Winter / vroege voorjaar</option>
              <option value="spring">Voorjaar</option>
              <option value="summer">Zomer</option>
              <option value="autumn">Najaar</option>
              <option value="multiple">Meerdere seizoenen</option>
            </select>
          </label>
        </div>
        <div class="tbpa-actions"><button class="tbpa-back">← Terug</button><button class="tbpa-next">Volgende →</button></div>
      </section>

      <section class="tbpa-step" data-step="3">
        <p class="tbpa-kicker">3 · Jouw voorkeuren</p><h2>Welke planten passen bij jouw wensen?</h2>
        <div class="tbpa-grid">
          <label>Hoeveel onderhoud wil je doen?
            <small>Kies hoeveel tijd je aan onderhoud wilt besteden.</small>
            <select name="maintenance_pref"><option value="1">Weinig</option><option value="2" selected>Gemiddeld</option><option value="3">Veel</option></select>
          </label>
          <label>Wil je planten voor bijen en vlinders?
            <small>Kies dit als bestuivers belangrijk voor je zijn.</small>
            <select name="pollinators"><option value="">Geen voorkeur</option><option value="Ja">Ja, graag</option></select>
          </label>
          <label>Wil je eetbare planten?
            <small>Denk aan kruiden, groenten, fruit of eetbare bessen.</small>
            <select name="edible"><option value="">Geen voorkeur</option><option value="Ja">Ja, graag</option></select>
          </label>
          <label>Hoe belangrijk is privacy?
            <small>Kies dit als je planten wilt gebruiken voor meer afscherming.</small>
            <select name="privacy"><option value="">Geen voorkeur</option><option value="Hoog">Veel privacy</option><option value="Laag">Weinig privacy nodig</option></select>
          </label>
          <label>Zijn er huisdieren aanwezig?
            <small>We gebruiken dit later om planten die mogelijk schadelijk zijn voor je huisdieren te kunnen uitsluiten of markeren.</small>
            <select name="pets">
              <option value="">Nee</option>
              <option value="dog">Hond</option>
              <option value="cat">Kat</option>
              <option value="dog_cat">Hond en kat</option>
              <option value="other">Andere huisdieren</option>
            </select>
          </label>
          <label>Zijn er kleine kinderen die toegang hebben tot de tuin of het balkon?
            <small>We gebruiken dit later om rekening te houden met planten die mogelijk schadelijk zijn bij inname.</small>
            <select name="children">
              <option value="">Nee</option>
              <option value="yes">Ja</option>
            </select>
          </label>
          <label>Heb je een voorkeur voor kleur?
            <small>Kies een kleur als je die graag in je beplanting terugziet.</small>
            <select name="color"><option value="">Geen voorkeur</option></select>
          </label>
          <label>Hoe dicht wil je de planten zetten?
            <small>Dit bepaalt mede hoeveel planten we adviseren voor de beschikbare ruimte.</small>
            <select name="density"><option value="1">Ruim</option><option value="2" selected>Gemiddeld</option><option value="3">Vol</option></select>
          </label>
        </div>
        <div class="tbpa-actions"><button class="tbpa-back">← Terug</button><button class="tbpa-results">🌿 Bekijk mijn advies</button></div>
      </section>

      <section class="tbpa-step tbpa-results-screen" data-step="4">
        <div class="tbpa-result-head"><div><p class="tbpa-kicker">Jouw persoonlijke plantenadvies</p><h2>Geschikte planten voor jouw situatie</h2><p class="tbpa-summary"></p></div><div class="tbpa-result-head-actions"><button class="tbpa-reset">Nieuwe berekening</button></div></div>
        <div class="tbpa-quantity-explainer">
          <strong>🌱 Hoeveel planten heb ik nodig?</strong>
          <p>Het aantal bij iedere plant is een richtlijn voor wanneer je deze plantensoort als hoofdbeplanting van jouw ruimte gebruikt.</p>
          <p><strong>Je hoeft dus niet alle weergegeven planten te kopen.</strong> Kies een combinatie van planten die je mooi vindt. De gekozen plantdichtheid (ruim, gemiddeld of vol) beïnvloedt het aanbevolen aantal.</p>
        </div>
        <div class="tbpa-combination-panel">
          <div>
            <strong>🌿 Maak een beplantingscombinatie</strong>
            <p>Stel zelf een beplantingscombinatie samen uit de top 20, of laat de tool automatisch een passende combinatie voor je kiezen.</p>
          </div>
          <div class="tbpa-combination-picker">
            <strong>Kies zelf uit de top 20 <span class="tbpa-combination-selected-count">0 geselecteerd</span></strong>
            <p>Kies 1 tot 20 planten uit de top 20. Zodra je zelf planten kiest, bepaalt jouw selectie het aantal plantsoorten. FloraSelector berekent vervolgens per gekozen soort het aantal planten en de plaatsingszone. Het selectievoorstel-aantal geldt alleen voor de automatische selectie.</p>
            <div class="tbpa-top20-picker" aria-live="polite"></div>
          </div>
          <div class="tbpa-combination-controls">
            <label>Aantal verschillende planten (automatische selectie)
              <select name="combination_count">
                <option value="1">1 plant</option>
                <option value="2">2 planten</option>
                <option value="3">3 planten</option>
                <option value="4" selected>4 planten</option>
                <option value="5">5 planten</option>
                <option value="6">6 planten</option>
                <option value="7">7 planten</option>
                <option value="8">8 planten</option>
                <option value="9">9 planten</option>
                <option value="10">10 planten</option>
                <option value="11">11 planten</option>
                <option value="12">12 planten</option>
                <option value="13">13 planten</option>
                <option value="14">14 planten</option>
                <option value="15">15 planten</option>
                <option value="16">16 planten</option>
                <option value="17">17 planten</option>
                <option value="18">18 planten</option>
                <option value="19">19 planten</option>
                <option value="20">20 planten</option>
              </select>
            </label>
            <button type="button" class="tbpa-combination-button">🌿 Maak combinatie</button>
          </div>
          <div class="tbpa-combination-result" aria-live="polite"></div>
        </div>
        <div class="tbpa-results-list"></div>
        <p class="tbpa-disclaimer">De scores zijn een hulpmiddel. Bodem, microklimaat en lokale omstandigheden kunnen afwijken. Controleer altijd de specifieke plantvereisten.</p>
      </section>
    </div>
    <?php return tbpa_translate_frontend_html(ob_get_clean());
}

/* ---------- Plant CSV import ---------- */
/* ---------- Plant database backend ---------- */

/* ---------- Local climate postcode import ---------- */
function tbpa_climate_data_dir() {
    $upload = wp_upload_dir();
    if (!empty($upload['error'])) return '';
    $dir = trailingslashit($upload['basedir']) . 'floraselector/postcodes/';
    if (!file_exists($dir)) wp_mkdir_p($dir);
    return $dir;
}
function tbpa_climate_country_file($country) {
    $dir = tbpa_climate_data_dir();
    return $dir ? $dir.strtoupper($country).'.json' : '';
}
function tbpa_climate_country_option($country) {
    return 'tbpa_climate_postcodes_'.strtoupper($country);
}
function tbpa_climate_db_available($db) {
    return is_array($db) && (!empty($db['records']) || !empty($db['prefix_rules']) || !empty($db['default_profile']));
}
function tbpa_climate_country_db($country) {
    $country=strtoupper((string)$country);
    if(!preg_match('/^[A-Z]{2}$/D',$country)) return array();

    // Preserve active add-on and previously imported data; the bundled data is
    // always available without installing an add-on or importing a database.
    if(function_exists('tbpa_addon_postcode_db')) {
        $db=tbpa_addon_postcode_db($country);
        if(tbpa_climate_db_available($db)) { $db['_tbpa_origin']='addon'; return $db; }
    }
    $db=get_option(tbpa_climate_country_option($country),null);
    if(tbpa_climate_db_available($db)) { $db['_tbpa_origin']='stored'; return $db; }

    foreach(array('postcodes','europe-postcodes','standard/postcodes') as $dir) {
        $path=TBPA_DIR.'data/'.$dir.'/'.$country.'.json';
        if(!is_readable($path)) continue;
        $db=json_decode((string)file_get_contents($path),true);
        if(tbpa_climate_db_available($db)) { $db['_tbpa_origin']='core'; return $db; }
    }
    $legacy=tbpa_climate_country_file($country);
    if($legacy && is_readable($legacy)){
        $db=json_decode((string)file_get_contents($legacy),true);
        if(tbpa_climate_db_available($db)){ $db['_tbpa_origin']='stored'; return $db; }
    }
    return array();
}
function tbpa_climate_db_source_label($db) {
    if(!tbpa_climate_db_available($db)) return 'Niet beschikbaar';
    $source=(string)($db['source']??'');
    if(($db['_tbpa_origin']??'')==='core' && empty($db['records'])) return 'FloraSelector Core – regionale postcodekoppeling';
    return $source!==''?$source:'Lokale postcodegegevens';
}
function tbpa_climate_db_mapping_label($db) {
    $records=is_array($db['records']??null)?count($db['records']):0;
    $rules=is_array($db['prefix_rules']??null)?count($db['prefix_rules']):0;
    if($records) return number_format_i18n($records).' postcode-records';
    if($rules) return number_format_i18n($rules).' regionale prefixregels';
    if(!empty($db['default_profile'])) return 'Landprofiel (regionale benadering)';
    return 'Niet beschikbaar';
}
function tbpa_climate_profile_from_record($country,$lat,$admin1,$admin2) {
    $lat=(float)$lat;
    $a=strtoupper(trim((string)$admin1));
    if($country==='NL'){
        if($lat>=52.8) return 'NL_NORTH';
        if($lat>=52.0) return 'NL_WEST';
        if($lat<51.5) return 'NL_SOUTH';
        return 'NL_EAST';
    }
    if($country==='BE'){
        if($lat<50.7) return 'BE_ARDENNES';
        return 'BE_CENTER';
    }
    if($country==='DE'){
        if($lat<47.8) return 'DE_ALPINE';
        if($lat<49.0) return 'DE_SOUTHEAST';
        if($lat<50.5) return 'DE_SOUTHWEST';
        if($lat>=53.5) return 'DE_NORTH';
        if($lat>=52.0) return 'DE_NORTHWEST';
        if($lat>=51.0) return 'DE_WEST';
        return 'DE_CENTER';
    }
    if($country==='FR'){
        if($lat<43.5) return 'FR_MEDITERRANEAN';
        if($lat<45.5) return 'FR_SOUTHEAST';
        if($lat<47.0) return 'FR_SOUTHWEST';
        if($lat>=49.5) return 'FR_NORTH';
        if($lat>=48.0) return 'FR_NORTHWEST';
        return 'FR_CENTER';
    }
    return null;
}
function tbpa_import_postcode_source($source_path,$country,$original_name='') {
    $country=strtoupper(sanitize_text_field($country));
    if(!in_array($country,array('NL','BE','DE','FR','LU','AT','CH','ES','PT','IT','GB','IE','DK','NO','SE','FI'),true)) return new WP_Error('country','Ongeldig land.');
    if(!file_exists($source_path)) return new WP_Error('file','Postcodebestand ontbreekt.');
    $ext=strtolower(pathinfo($original_name ?: $source_path,PATHINFO_EXTENSION));
    $raw_data=false; $tmp=null;
    if($ext==='zip'){
        $zip=new ZipArchive();
        if($zip->open($source_path)!==true) return new WP_Error('zip','ZIP-bestand kon niet worden geopend.');
        $candidate_index=-1; $candidate_name='';
        for($i=0;$i<$zip->numFiles;$i++){
            $n=$zip->getNameIndex($i); $base=strtoupper(basename($n));
            if($base===$country.'.TXT' || $base===$country.'.CSV'){ $candidate_index=$i; $candidate_name=$n; break; }
        }
        if($candidate_index<0){
            for($i=0;$i<$zip->numFiles;$i++){
                $n=$zip->getNameIndex($i);
                if(preg_match('/\.(txt|csv)$/i',$n) && stripos(basename($n),'readme')===false){ $candidate_index=$i; $candidate_name=$n; break; }
            }
        }
        if($candidate_index>=0){ $raw_data=$zip->getFromIndex($candidate_index); }
        $zip->close();
        if($raw_data===false) return new WP_Error('zipdata','Geen landdata-bestand gevonden in de ZIP. Verwacht bijvoorbeeld '.$country.'.txt.');
    } else {
        $raw_data=file_get_contents($source_path);
    }
    if($raw_data===false) return new WP_Error('read','Postcodebestand kon niet worden gelezen.');
    $map=array(); $lines=0; $country_matches=0;
    foreach(preg_split('/\r\n|\r|\n/', $raw_data) as $line){
        $lines++; $line=trim($line); if($line==='') continue;
        $line=preg_replace('/^\xEF\xBB\xBF/','',$line);
        $cols=str_getcsv($line,"\t", '"', "\\"); if(count($cols)<12) $cols=str_getcsv($line,",", '"', "\\");
        if(count($cols)<10) continue;
        $cc=strtoupper(trim((string)($cols[0]??''))); if($cc!==$country) continue; $country_matches++;
        $pc=trim((string)($cols[1]??'')); if($pc==='') continue;
        $lat=(float)str_replace(',','.',(string)($cols[9]??'')); $lon=(float)str_replace(',','.',(string)($cols[10]??''));
        if(!is_finite($lat)||!is_finite($lon)||($lat==0&&$lon==0)) continue;
        $place=sanitize_text_field((string)($cols[2]??'')); $admin1=sanitize_text_field((string)($cols[3]??'')); $admin2=sanitize_text_field((string)($cols[5]??''));
        $profile=tbpa_climate_profile_from_record($country,$lat,$admin1,$admin2); if(!$profile) continue;
        $key=preg_replace('/[^A-Z0-9]/','',strtoupper($pc)); if($key==='') continue;
        $map[$key]=array('postcode'=>$pc,'place'=>$place,'region'=>$admin1,'admin2'=>$admin2,'lat'=>$lat,'lon'=>$lon,'profile_id'=>$profile);
    }
    if($tmp) wp_delete_file($tmp);
    if(!$map) return new WP_Error('empty','Geen bruikbare postcode-records gevonden. Gelezen regels: '.$lines.'; landmatches: '.$country_matches.'.');
    $payload=array('version'=>'1.1','country'=>$country,'source'=>'GeoNames Postal Code Data','updated'=>gmdate('c'),'records'=>$map);
    $dest=tbpa_climate_country_file($country); $old_db=tbpa_climate_country_db($country);
    if(!empty($old_db['records'])){
        // Previous imported postcode data remains in WordPress options; no plugin-directory writes.
    }
    update_option(tbpa_climate_country_option($country),$payload,false);
    if ($dest) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        global $wp_filesystem; WP_Filesystem();
        if ($wp_filesystem) $wp_filesystem->put_contents($dest, wp_json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), FS_CHMOD_FILE);
    }
    return array('count'=>count($map),'country'=>$country);
}

function tbpa_climate_import_page() {
    if(!current_user_can('manage_options')) return;
    $countries=tbpa_supported_countries();
    usort($countries,static function($a,$b){return strnatcasecmp(tbpa_country_label($a,'admin'),tbpa_country_label($b,'admin'));});
    ?>
    <div class="wrap">
      <h1>Klimaat / postcodes</h1>
      <p>FloraSelector Core bevat standaard postcode- en klimaatkoppelingen voor 16 Europese landen. De overige landen kunnen via add-ons worden toegevoegd.</p>
      <div style="background:#fff;border:1px solid #dcdcde;padding:18px;margin:15px 0;max-width:900px">
        <h2 style="margin-top:0">Actieve postcodegegevens</h2>
        <?php if(!$countries): ?>
          <p>Er zijn geen postcodegegevens beschikbaar.</p>
        <?php else: ?>
        <table class="widefat striped"><thead><tr><th>Land</th><th>Status</th><th>Records / regels</th><th>Bron</th></tr></thead><tbody>
        <?php foreach($countries as $cc):
            $db=tbpa_climate_country_db($cc);
            $records=is_array($db)&&!empty($db['records'])&&is_array($db['records'])?count($db['records']):0;
            $rules=is_array($db)&&!empty($db['prefix_rules'])&&is_array($db['prefix_rules'])?count($db['prefix_rules']):0;
            $ok=$records>0 || $rules>0 || !empty($db['default_profile']);
            $count=tbpa_climate_db_mapping_label($db);
            $source=tbpa_climate_db_source_label($db);
        ?>
          <tr><td><?php echo esc_html(tbpa_country_label($cc,'admin')); ?></td><td><?php echo $ok ? '<span style="color:#008a20;font-weight:600">✓ Beschikbaar</span>' : '<span style="color:#b32d2e;font-weight:600">✗ Ontbreekt</span>'; ?></td><td><?php echo esc_html($count); ?></td><td><?php echo esc_html($source); ?></td></tr>
        <?php endforeach; ?></tbody></table>
        <?php endif; ?>
        <p><em>Bron: GeoNames Postal Code Data. GeoNames-attributie is vereist wanneer deze data wordt gebruikt.</em></p>
      </div>
      <div style="background:#f6f7f7;border-left:4px solid #2271b1;padding:14px 16px;max-width:900px">
        <strong>Geen losse postcode-import nodig</strong><br>
        Voor de 16 standaardlanden is geen add-on of import nodig. Nederland, België, Duitsland en Frankrijk gebruiken postcode-records; de overige standaardlanden gebruiken regionale prefixregels of een landprofiel.
      </div>
    </div>
    <?php
}

function tbpa_climate_manager_complete($p) {
    $fields=array('temp_profile','winter_profile','heat_tolerance','rain_profile','water_need',
                  'drought_tolerance','waterlogging_tolerance','wind_tolerance');
    foreach($fields as $f){
        if(!isset($p[$f]) || trim((string)$p[$f])==='') return false;
    }
    return true;
}


add_action('admin_post_tbpa_import_climate_csv', function() {
    if (!current_user_can('manage_options')) wp_die('Geen toegang.');
    check_admin_referer('tbpa_import_climate_csv');
    if (empty($_FILES['climate_csv']['tmp_name'])) wp_die('Geen CSV-bestand ontvangen.');

    $climate_tmp = isset($_FILES['climate_csv']['tmp_name']) ? sanitize_text_field(wp_unslash($_FILES['climate_csv']['tmp_name'])) : '';
    $raw=file_get_contents($climate_tmp);
    if ($raw===false) wp_die('CSV-bestand kon niet worden gelezen.');
    $raw=preg_replace('/^\xEF\xBB\xBF/','',$raw);
    $first=strtok($raw,"\r\n");
    $delimiter=(substr_count($first,';')>substr_count($first,','))?';':',';
    $csv_lines=preg_split('/\r\n|\r|\n/', $raw);
    $header=str_getcsv((string)array_shift($csv_lines),$delimiter, '"', "\\");
    if (!$header) wp_die('Geen geldige CSV-kop gevonden.');
    $header=array_map(function($v){return strtolower(trim((string)$v));},$header);
    $name_col=array_search('name',$header,true);
    if ($name_col===false) $name_col=array_search('naam',$header,true);
    if ($name_col===false) wp_die('De CSV bevat geen name/naam-kolom.');

    $fields=array('temp_profile','winter_profile','heat_start_profile','heat_tolerance',
                  'rain_profile','water_need','drought_tolerance','waterlogging_tolerance',
                  'wind_tolerance','climate_confidence','source_note');
    $rows=array();
    foreach($csv_lines as $csv_line){
        if(trim($csv_line)==='') continue;
        $row=str_getcsv($csv_line,$delimiter, '"', "\\");
        if(count($row)<2) continue;
        $name=trim((string)($row[$name_col]??''));
        if($name==='') continue;
        $item=array('name'=>$name);
        foreach($fields as $field){
            $idx=array_search($field,$header,true);
            if($idx!==false) $item[$field]=trim((string)($row[$idx]??''));
        }
        $rows[]=$item;
    }
    $plants=tbpa_get_plants(); $by_name=array();
    foreach($plants as $i=>$p){
        $key=strtolower(trim(wp_strip_all_tags((string)($p['name']??''))));
        if($key!=='') $by_name[$key]=$i;
    }
    $updated=0; $not_found=0;
    foreach($rows as $row){
        $key=strtolower(trim(wp_strip_all_tags($row['name'])));
        if(!isset($by_name[$key])) { $not_found++; continue; }
        $i=$by_name[$key];
        foreach($fields as $field){
            if(isset($row[$field]) && $row[$field]!=='') $plants[$i][$field]=$row[$field];
        }
        if(!empty($plants[$i]['temp_profile']) && !empty($plants[$i]['winter_profile']) &&
           !empty($plants[$i]['heat_tolerance']) && !empty($plants[$i]['rain_profile']) &&
           !empty($plants[$i]['water_need']) && !empty($plants[$i]['drought_tolerance']) &&
           !empty($plants[$i]['waterlogging_tolerance']) && !empty($plants[$i]['wind_tolerance'])){
            $plants[$i]['data_quality']='geverifieerd';
        }
        $updated++;
    }
    tbpa_save_plants($plants);
    wp_cache_delete('tbpa_plants','options');
    wp_safe_redirect(admin_url('admin.php?page=tbpa-climate-manager&tbpa_imported='.$updated.'&tbpa_not_found='.$not_found)); exit;
});

function tbpa_climate_manager_page() {
    if(!current_user_can('manage_options')) return;
    $plants=tbpa_get_plants();
    $message=''; $error='';

    if(isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['tbpa_save_climate_row'])){
        check_admin_referer('tbpa_save_climate_row');
        $idx=isset($_POST['plant_index']) ? absint( wp_unslash( $_POST['plant_index'] ) ) : -1;
        if(!isset($plants[$idx])){
            $error='De gekozen plant kon niet worden gevonden.';
        } else {
            $p=$plants[$idx];
            $fields=array('temp_profile','winter_profile','heat_start_profile','heat_tolerance',
                          'rain_profile','water_need','drought_tolerance','waterlogging_tolerance',
                          'wind_tolerance','climate_confidence','source_note');
            foreach($fields as $field){
                $p[$field]=isset($_POST[$field]) ? sanitize_text_field(wp_unslash($_POST[$field])) : '';
            }
            $p['data_quality']='geverifieerd';
            $plants[$idx]=$p;
            tbpa_save_plants($plants);
            $message='Klimaatgegevens van “'.sanitize_text_field($p['name']??'Plant').'” zijn opgeslagen.';
        }
    }

    $filter=isset($_GET['s'])?sanitize_text_field(wp_unslash($_GET['s'])):'';
    $status=isset($_GET['status'])?sanitize_key(wp_unslash($_GET['status'])):'incomplete';
    $sort=isset($_GET['sort'])?sanitize_key(wp_unslash($_GET['sort'])):'name_asc';
    $rows=array();
    foreach($plants as $i=>$p){
        if(strtolower(trim((string)($p['type']??'')))==='' || empty($p['name'])) continue;
        $hay=strtolower(($p['name']??'').' '.($p['latin_name']??''));
        if($filter!=='' && strpos($hay,strtolower($filter))===false) continue;
        $complete=tbpa_climate_manager_complete($p);
        if($status==='incomplete' && $complete) continue;
        if($status==='complete' && !$complete) continue;
        $rows[$i]=$p;
    }
    uasort($rows,function($a,$b) use($sort){
        $aa=mb_strtolower(trim((string)($a['name']??'')),'UTF-8');
        $bb=mb_strtolower(trim((string)($b['name']??'')),'UTF-8');
        $c=strcmp($aa,$bb);
        return $sort==='name_desc' ? -$c : $c;
    });

    ?>
    <div class="wrap">
      <h1>Klimaatdata planten</h1>
      <p><a class="button button-secondary" href="<?php echo esc_url(admin_url('admin.php?page=tbpa-climate-diagnostics')); ?>">🔎 Technische klimaatcontrole</a></p>
      <p>Vul hier de botanische klimaatvoorkeuren van de bestaande planten aan. Alleen volledig ingevulde records worden door de V3-klimaatscore meegenomen.</p>
      <div style="background:#fff;border:1px solid #dcdcde;padding:16px;margin:15px 0;max-width:900px">
        <h2 style="margin-top:0">Standaard klimaatdata</h2>
        <p>De klimaatvoorkeuren van de standaardplanten zijn al onderdeel van FloraSelector. Er hoeft bij een nieuwe installatie geen CSV te worden geïmporteerd.</p>
        <?php $seed_climate_count=0; foreach(tbpa_get_plants() as $sp){ if(tbpa_climate_manager_complete($sp)) $seed_climate_count++; } ?>
        <p><strong><?php echo esc_html($seed_climate_count); ?> van <?php echo esc_html(count(tbpa_get_plants())); ?></strong> standaardplanten hebben complete klimaatdata.</p>
      </div>

      
      <?php if($message): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html($message); ?></p></div><?php endif; ?>
      <?php if($error): ?><div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div><?php endif; ?>

      <div class="tbpa-admin-card" style="margin-top:18px">
        <form method="get">
          <input type="hidden" name="page" value="tbpa-climate-manager">
          <input type="search" name="s" value="<?php echo esc_attr($filter); ?>" placeholder="Zoek plant..." class="regular-text">
          <select name="status">
            <option value="incomplete" <?php selected('incomplete',$status); ?>>Alleen onvolledig</option>
            <option value="complete" <?php selected('complete',$status); ?>>Alleen compleet</option>
            <option value="all" <?php selected('all',$status); ?>>Alle planten</option>
          </select>
          <select name="sort">
            <option value="name_asc" <?php selected('name_asc',$sort); ?>>Naam A → Z</option>
            <option value="name_desc" <?php selected('name_desc',$sort); ?>>Naam Z → A</option>
          </select>
          <button class="button">Toepassen</button>
        </form>
      </div>

      <div class="tbpa-admin-card" style="margin-top:18px;overflow-x:auto">
        <table class="widefat striped">
          <thead><tr>
            <th>Plant</th><th>Status</th><th>Temperatuur</th><th>Winter</th><th>Hitte</th>
            <th>Neerslag</th><th>Water</th><th>Droogte</th><th>Wateroverlast</th><th>Wind</th>
            <th>Confidence</th><th>Bron</th><th></th>
          </tr></thead>
          <tbody>
          <?php foreach($rows as $i=>$p): $complete=tbpa_climate_manager_complete($p); ?>
            <tr>
              <form method="post">
              <td style="min-width:170px"><strong><?php echo tbpa_admin_plant_name($p); ?></strong><br><small><?php echo esc_html($p['latin_name']??''); ?></small></td>
              <td><?php echo $complete ? '<span class="tbpa-status ok">✓ compleet</span>' : '<span class="tbpa-status warn">Aanvullen</span>'; ?></td>
              <td><select name="temp_profile"><option value="">—</option><option <?php selected('koel',$p['temp_profile']??''); ?>>koel</option><option <?php selected('gematigd',$p['temp_profile']??''); ?>>gematigd</option><option <?php selected('warm',$p['temp_profile']??''); ?>>warm</option></select></td>
              <td><select name="winter_profile"><option value="">—</option><option <?php selected('warm',$p['winter_profile']??''); ?>>warm</option><option <?php selected('gematigd',$p['winter_profile']??''); ?>>gematigd</option><option <?php selected('streng',$p['winter_profile']??''); ?>>streng</option></select></td>
              <td><select name="heat_tolerance"><option value="">—</option><option <?php selected('laag',$p['heat_tolerance']??''); ?>>laag</option><option <?php selected('middel',$p['heat_tolerance']??''); ?>>middel</option><option <?php selected('hoog',$p['heat_tolerance']??''); ?>>hoog</option><option <?php selected('zeer hoog',$p['heat_tolerance']??''); ?>>zeer hoog</option></select></td>
              <td><select name="rain_profile"><option value="">—</option><option <?php selected('laag',$p['rain_profile']??''); ?>>laag</option><option <?php selected('middel',$p['rain_profile']??''); ?>>middel</option><option <?php selected('hoog',$p['rain_profile']??''); ?>>hoog</option></select></td>
              <td><select name="water_need"><option value="">—</option><option <?php selected('laag',$p['water_need']??''); ?>>laag</option><option <?php selected('gemiddeld',$p['water_need']??''); ?>>gemiddeld</option><option <?php selected('hoog',$p['water_need']??''); ?>>hoog</option></select></td>
              <td><select name="drought_tolerance"><option value="">—</option><option <?php selected('laag',$p['drought_tolerance']??''); ?>>laag</option><option <?php selected('middel',$p['drought_tolerance']??''); ?>>middel</option><option <?php selected('hoog',$p['drought_tolerance']??''); ?>>hoog</option><option <?php selected('zeer hoog',$p['drought_tolerance']??''); ?>>zeer hoog</option></select></td>
              <td><select name="waterlogging_tolerance"><option value="">—</option><option <?php selected('laag',$p['waterlogging_tolerance']??''); ?>>laag</option><option <?php selected('middel',$p['waterlogging_tolerance']??''); ?>>middel</option><option <?php selected('hoog',$p['waterlogging_tolerance']??''); ?>>hoog</option><option <?php selected('zeer hoog',$p['waterlogging_tolerance']??''); ?>>zeer hoog</option></select></td>
              <td><select name="wind_tolerance"><option value="">—</option><option <?php selected('laag',$p['wind_tolerance']??''); ?>>laag</option><option <?php selected('middel',$p['wind_tolerance']??''); ?>>middel</option><option <?php selected('hoog',$p['wind_tolerance']??''); ?>>hoog</option><option <?php selected('zeer hoog',$p['wind_tolerance']??''); ?>>zeer hoog</option></select></td>
              <td><select name="climate_confidence"><option value="">—</option><option <?php selected('hoog',$p['climate_confidence']??''); ?>>hoog</option><option <?php selected('middel',$p['climate_confidence']??''); ?>>middel</option><option <?php selected('laag',$p['climate_confidence']??''); ?>>laag</option></select></td>
              <td><input type="text" name="source_note" value="<?php echo esc_attr($p['source_note']??''); ?>" style="width:180px" placeholder="bron / notitie"></td>
              <td>
                <?php wp_nonce_field('tbpa_save_climate_row'); ?>
                <input type="hidden" name="plant_index" value="<?php echo esc_attr($i); ?>">
                <button class="button button-primary" name="tbpa_save_climate_row" value="1">Opslaan</button>
              </td>
              </form>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php if(!$rows): ?><p><strong>Geen planten gevonden voor deze selectie.</strong></p><?php endif; ?>
      </div>
    </div>
    <?php
}


function tbpa_climate_diagnostics_page() {
    if(!current_user_can('manage_options')) return;
    $countries=tbpa_supported_countries();
    usort($countries,static function($a,$b){return strnatcasecmp(tbpa_country_label($a,'admin'),tbpa_country_label($b,'admin'));});
    $samples=array(
        'NL'=>array('3011AA','9711'),'BE'=>array('1000','9000'),'DE'=>array('20095','80331'),'FR'=>array('75001','13001'),
        'LU'=>array('L-1234'),'AT'=>array('1010'),'CH'=>array('8001'),'ES'=>array('28001'),'PT'=>array('1000-001'),'IT'=>array('00100'),
        'GB'=>array('SW1A 1AA'),'IE'=>array('D02 X285'),'DK'=>array('1050'),'NO'=>array('0150'),'SE'=>array('111 20'),'FI'=>array('00100')
    );
    $rows=array(); $total=0; $total_rules=0;
    foreach($countries as $c){
        $db=tbpa_climate_country_db($c);
        $count=is_array($db)&&!empty($db['records'])&&is_array($db['records'])?count($db['records']):0;
        $rules=is_array($db)&&!empty($db['prefix_rules'])&&is_array($db['prefix_rules'])?count($db['prefix_rules']):0;
        $has_default=is_array($db)&&!empty($db['default_profile']);
        $defined=tbpa_climate_profiles_for_country($c);
        $refs=tbpa_climate_country_referenced_profile_ids($c,$db);
        $missing=array_values(array_filter($refs,function($id) use($defined){return !isset($defined[$id]);}));
        $status=($count||$rules||$has_default) && $defined && !$missing ? 'OK' : (($count||$rules||$has_default)?'Klimaatprofiel ontbreekt':'Postcodekoppeling ontbreekt');
        $tests=array();
        foreach(isset($samples[$c])?$samples[$c]:array() as $pc){
            $match=tbpa_postcode_match_db($c,$pc,$db);
            $found=is_array($match)&&!empty($match['profile_id'])&&isset($defined[$match['profile_id']]);
            $region=is_array($match)?($match['region']??($match['place']??'')):'';
            $tests[]=array('postcode'=>$pc,'found'=>$found,'region'=>$region,'profile_id'=>is_array($match)?($match['profile_id']??''):'');
        }
        $rows[$c]=array('count'=>$count,'rules'=>$rules,'default'=>$has_default,'status'=>$status,'profiles'=>count($defined),'referenced'=>count($refs),'missing'=>$missing,'tests'=>$tests,'source'=>tbpa_climate_db_source_label($db),'mapping'=>tbpa_climate_db_mapping_label($db));
        $total += $count; $total_rules += $rules;
    }

    $plants=tbpa_get_plants();
    $required=array('temp_profile','winter_profile','heat_tolerance','rain_profile','water_need','drought_tolerance','waterlogging_tolerance','wind_tolerance');
    $complete=0; $incomplete=0;
    foreach($plants as $p){
        $ok=!empty($p['name']);
        foreach($required as $f){ if(!$ok || !isset($p[$f]) || trim((string)$p[$f])===''){ $ok=false; break; } }
        $ok ? $complete++ : $incomplete++;
    }
    ?>
    <div class="wrap">
      <h1>🔎 Klimaat – technische controle</h1>
      <p>Controle van standaard en toegevoegde postcodegegevens, regionale klimaatprofielen en plant-klimaatdata.</p>

      <div class="tbpa-admin-card" style="margin-top:18px">
        <h2>Landen, postcodes en klimaatprofielen</h2>
        <table class="widefat striped">
          <thead><tr><th>Land</th><th>Status</th><th>Postcodes / regels</th><th>Profielen</th><th>Testpostcodes</th><th>Bron</th></tr></thead>
          <tbody>
          <?php foreach($rows as $c=>$r): ?>
            <tr>
              <td><strong><?php echo esc_html(tbpa_country_label($c,'admin')); ?></strong> <code><?php echo esc_html($c); ?></code></td>
              <td><?php echo $r['status']==='OK' ? '<span style="color:#008a20;font-weight:600">✓ OK</span>' : '<span style="color:#b32d2e;font-weight:600">⚠ '.esc_html($r['status']).'</span>'; ?><?php if($r['missing']): ?><br><small>Ontbrekend: <?php echo esc_html(implode(', ',$r['missing'])); ?></small><?php endif; ?></td>
              <td><?php echo esc_html($r['mapping']); ?></td>
              <td><?php echo esc_html($r['profiles']); ?> gedefinieerd<br><small><?php echo esc_html($r['referenced']); ?> gebruikt</small></td>
              <td>
                <?php foreach($r['tests'] as $t): ?>
                  <div><?php echo $t['found']?'✓':'✗'; ?> <?php echo esc_html($t['postcode']); ?><?php echo $t['region']?' — '.esc_html($t['region']):''; ?><?php echo $t['profile_id']?' ['.esc_html($t['profile_id']).']':''; ?></div>
                <?php endforeach; ?>
              </td>
              <td><small><?php echo esc_html($r['source']); ?></small></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p><strong>Totaal:</strong> <?php echo esc_html(number_format_i18n($total)); ?> exacte postcode-records · <?php echo esc_html(number_format_i18n($total_rules)); ?> regionale prefixregels · <?php echo esc_html(count(tbpa_climate_profiles_registry())); ?> actieve klimaatprofielen.</p>
      </div>

      <div class="tbpa-admin-card" style="margin-top:18px">
        <h2>Plant-klimaatdata</h2>
        <p><strong><?php echo esc_html($complete); ?></strong> compleet · <strong><?php echo esc_html($incomplete); ?></strong> onvolledig · <strong><?php echo esc_html(count($plants)); ?></strong> planten totaal.</p>
        <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=tbpa-climate-manager')); ?>">Klimaatdata planten openen</a></p>
      </div>

      <div class="tbpa-admin-card" style="margin-top:18px">
        <h2>Add-onarchitectuur</h2>
        <p>FloraSelector Core bevat standaard postcode- en klimaatkoppelingen voor 16 Europese landen. De overige landen kunnen via add-ons worden toegevoegd.</p>
      </div>
    </div>
    <?php
}


function tbpa_admin_lang() {
    // Respect the dedicated FloraSelector admin-language setting. In Automatic
    // mode tbpa_current_language('admin') follows the current WordPress user
    // interface language and falls back to the site locale.
    return tbpa_current_language('admin');
}

function tbpa_admin_translations() {
    $map = array(
        'Pagina\'s maken' => array('en'=>'Create pages','de'=>'Seiten erstellen','fr'=>'Créer des pages','nl'=>'Pagina\'s maken'),
        'Planten database' => array('en'=>'Plant database','de'=>'Pflanzendatenbank','fr'=>'Base de données des plantes','nl'=>'Planten database'),
        'Planten' => array('en'=>'Plants','de'=>'Pflanzen','fr'=>'Plantes','nl'=>'Planten'),
        'Webshops' => array('en'=>'Webshops','de'=>'Webshops','fr'=>'Boutiques en ligne','nl'=>'Webshops'),
        'Planten importeren' => array('en'=>'Import plants','de'=>'Pflanzen importieren','fr'=>'Importer des plantes','nl'=>'Planten importeren'),
        'Importeren' => array('en'=>'Import','de'=>'Import','fr'=>'Importer','nl'=>'Importeren'),
        'Klimaat / postcodes' => array('en'=>'Climate / postcodes','de'=>'Klima / Postleitzahlen','fr'=>'Climat / codes postaux','nl'=>'Klimaat / postcodes'),
        'Klimaatdata planten' => array('en'=>'Plant climate data','de'=>'Klimadaten der Pflanzen','fr'=>'Données climatiques des plantes','nl'=>'Klimaatdata planten'),
        'Klimaat technische controle' => array('en'=>'Climate diagnostics','de'=>'Klimaadiagnose','fr'=>'Diagnostic climatique','nl'=>'Klimaat technische controle'),
        'Technische controle' => array('en'=>'Diagnostics','de'=>'Technische Kontrolle','fr'=>'Contrôle technique','nl'=>'Technische controle'),
        'Eigen planten' => array('en'=>'Custom plants','de'=>'Eigene Pflanzen','fr'=>'Plantes personnalisées','nl'=>'Eigen planten'),
        'Afbeeldingen beheren' => array('en'=>'Manage images','de'=>'Bilder verwalten','fr'=>'Gérer les images','nl'=>'Afbeeldingen beheren'),
        'FloraSelector – Afbeeldingen beheren' => array('en'=>'FloraSelector – Manage images','de'=>'FloraSelector – Bilder verwalten','fr'=>'FloraSelector – Gérer les images','nl'=>'FloraSelector – Afbeeldingen beheren'),
        'FloraSelector – Eigen planten' => array('en'=>'FloraSelector – Custom plants','de'=>'FloraSelector – Eigene Pflanzen','fr'=>'FloraSelector – Plantes personnalisées','nl'=>'FloraSelector – Eigen planten'),
        'Nieuwe eigen afbeelding' => array('en'=>'New custom image','de'=>'Neues eigenes Bild','fr'=>'Nouvelle image personnalisée','nl'=>'Nieuwe eigen afbeelding'),
        'Kies uit mediabibliotheek' => array('en'=>'Choose from Media Library','de'=>'Aus Mediathek wählen','fr'=>'Choisir dans la médiathèque','nl'=>'Kies uit mediabibliotheek'),
        'Afbeelding opslaan' => array('en'=>'Save image','de'=>'Bild speichern','fr'=>'Enregistrer l’image','nl'=>'Afbeelding opslaan'),
        'Eigen afbeelding verwijderen' => array('en'=>'Remove custom image','de'=>'Eigenes Bild entfernen','fr'=>'Supprimer l’image personnalisée','nl'=>'Eigen afbeelding verwijderen'),
        'Standaardafbeelding' => array('en'=>'Default image','de'=>'Standardbild','fr'=>'Image par défaut','nl'=>'Standaardafbeelding'),
        'Eigen afbeelding' => array('en'=>'Custom image','de'=>'Eigenes Bild','fr'=>'Image personnalisée','nl'=>'Eigen afbeelding'),
        'Eigen afbeelding actief' => array('en'=>'Custom image active','de'=>'Eigenes Bild aktiv','fr'=>'Image personnalisée active','nl'=>'Eigen afbeelding actief'),
        'Standaardafbeelding wordt gebruikt' => array('en'=>'Default image is used','de'=>'Standardbild wird verwendet','fr'=>'L’image par défaut est utilisée','nl'=>'Standaardafbeelding wordt gebruikt'),
        'Optionele fotocredit' => array('en'=>'Optional photo credit','de'=>'Optionaler Bildnachweis','fr'=>'Crédit photo facultatif','nl'=>'Optionele fotocredit'),
        'Plantnaam' => array('en'=>'Plant name','de'=>'Pflanzenname','fr'=>'Nom de la plante','nl'=>'Plantnaam'),
        'Latijnse naam' => array('en'=>'Botanical name','de'=>'Botanischer Name','fr'=>'Nom botanique','nl'=>'Latijnse naam'),
        'Omschrijving' => array('en'=>'Description','de'=>'Beschreibung','fr'=>'Description','nl'=>'Omschrijving'),
        'Plant toevoegen / bewerken' => array('en'=>'Add / edit plant','de'=>'Pflanze hinzufügen / bearbeiten','fr'=>'Ajouter / modifier une plante','nl'=>'Plant toevoegen / bewerken'),
        'Plant opslaan' => array('en'=>'Save plant','de'=>'Pflanze speichern','fr'=>'Enregistrer la plante','nl'=>'Plant opslaan'),
        'Plant verwijderen' => array('en'=>'Delete plant','de'=>'Pflanze löschen','fr'=>'Supprimer la plante','nl'=>'Plant verwijderen'),
        'Klimaatdata herstellen via CSV' => array('en'=>'Restore climate data via CSV','de'=>'Klimadaten per CSV wiederherstellen','fr'=>'Restaurer les données climatiques via CSV','nl'=>'Klimaatdata herstellen via CSV'),
        'Klimaatdata importeren' => array('en'=>'Import climate data','de'=>'Klimadaten importieren','fr'=>'Importer les données climatiques','nl'=>'Klimaatdata importeren'),
        'Exporteer alle planten als CSV' => array('en'=>'Export all plants as CSV','de'=>'Alle Pflanzen als CSV exportieren','fr'=>'Exporter toutes les plantes en CSV','nl'=>'Exporteer alle planten als CSV'),
        'Zoek plant...' => array('en'=>'Search plant...','de'=>'Pflanze suchen...','fr'=>'Rechercher une plante...','nl'=>'Zoek plant...'),
        'Alleen onvolledig' => array('en'=>'Incomplete only','de'=>'Nur unvollständige','fr'=>'Incomplets uniquement','nl'=>'Alleen onvolledig'),
        'Toepassen' => array('en'=>'Apply','de'=>'Anwenden','fr'=>'Appliquer','nl'=>'Toepassen'),
        'Naam A → Z' => array('en'=>'Name A → Z','de'=>'Name A → Z','fr'=>'Nom A → Z','nl'=>'Naam A → Z'),
        'Status' => array('en'=>'Status','de'=>'Status','fr'=>'Statut','nl'=>'Status'),
        'Temperatuur' => array('en'=>'Temperature','de'=>'Temperatur','fr'=>'Température','nl'=>'Temperatuur'),
        'Winter' => array('en'=>'Winter','de'=>'Winter','fr'=>'Hiver','nl'=>'Winter'),
        'Hitte' => array('en'=>'Heat','de'=>'Hitze','fr'=>'Chaleur','nl'=>'Hitte'),
        'Neerslag' => array('en'=>'Rainfall','de'=>'Niederschlag','fr'=>'Précipitations','nl'=>'Neerslag'),
        'Water' => array('en'=>'Water','de'=>'Wasser','fr'=>'Eau','nl'=>'Water'),
        'Droogte' => array('en'=>'Drought','de'=>'Trockenheit','fr'=>'Sécheresse','nl'=>'Droogte'),
        'Wateroverlast' => array('en'=>'Waterlogging','de'=>'Staunässe','fr'=>'Engorgement','nl'=>'Wateroverlast'),
        'Wind' => array('en'=>'Wind','de'=>'Wind','fr'=>'Vent','nl'=>'Wind'),
        'Confidence' => array('en'=>'Confidence','de'=>'Konfidenz','fr'=>'Confiance','nl'=>'Confidence'),
        'Aanvullen' => array('en'=>'Complete','de'=>'Ergänzen','fr'=>'Compléter','nl'=>'Aanvullen'),
        'Geen toegang.' => array('en'=>'Access denied.','de'=>'Zugriff verweigert.','fr'=>'Accès refusé.','nl'=>'Geen toegang.'),
        'Afbeelding opgeslagen.' => array('en'=>'Image saved.','de'=>'Bild gespeichert.','fr'=>'Image enregistrée.','nl'=>'Afbeelding opgeslagen.'),
        'Eigen afbeelding verwijderd. De standaardafbeelding wordt weer gebruikt.' => array('en'=>'Custom image removed. The default image is used again.','de'=>'Eigenes Bild entfernt. Das Standardbild wird wieder verwendet.','fr'=>'Image personnalisée supprimée. L’image par défaut est utilisée.','nl'=>'Eigen afbeelding verwijderd. De standaardafbeelding wordt weer gebruikt.'),
        'Klimaat technische controle' => array('en'=>'Climate diagnostics','de'=>'Klimadiagnose','fr'=>'Diagnostic climatique','nl'=>'Klimaat technische controle'),
        'Technische controle' => array('en'=>'Diagnostics','de'=>'Technische Kontrolle','fr'=>'Contrôle technique','nl'=>'Technische controle'),
    );

    $extra = array(
        'Afbeeldingen Repository' => array('en'=>'Image Repository','de'=>'Bild-Repository','fr'=>'Répertoire d’images','nl'=>'Afbeeldingen Repository'),
        'Afbeeldingen importeren' => array('en'=>'Import images','de'=>'Bilder importieren','fr'=>'Importer des images','nl'=>'Afbeeldingen importeren'),
        'Backup & Restore' => array('en'=>'Backup & Restore','de'=>'Backup & Wiederherstellung','fr'=>'Sauvegarde et restauration','nl'=>'Backup & Restore'),
        'FloraSelector – Backup & Restore' => array('en'=>'FloraSelector – Backup & Restore','de'=>'FloraSelector – Backup & Wiederherstellung','fr'=>'FloraSelector – Sauvegarde et restauration','nl'=>'FloraSelector – Backup & Restore'),
        'Maak en beheer hier de twee openbare pagina\'s van de FloraSelector.' => array('en'=>'Create and manage the public FloraSelector pages here.','de'=>'Erstellen und verwalten Sie hier die öffentlichen FloraSelector-Seiten.','fr'=>'Créez et gérez ici les pages publiques de FloraSelector.','nl'=>'Maak en beheer hier de twee openbare pagina\'s van de FloraSelector.'),
        'De interactieve vragenlijst waarmee bezoekers passende planten kunnen vinden.' => array('en'=>'The interactive questionnaire that helps visitors find suitable plants.','de'=>'Der interaktive Fragebogen, mit dem Besucher passende Pflanzen finden können.','fr'=>'Le questionnaire interactif qui aide les visiteurs à trouver des plantes adaptées.','nl'=>'De interactieve vragenlijst waarmee bezoekers passende planten kunnen vinden.'),
        'Pagina gevonden:' => array('en'=>'Page found:','de'=>'Seite gefunden:','fr'=>'Page trouvée :','nl'=>'Pagina gevonden:'),
        'Pagina bewerken' => array('en'=>'Edit page','de'=>'Seite bearbeiten','fr'=>'Modifier la page','nl'=>'Pagina bewerken'),
        'Maak pagina “FloraSelector”' => array('en'=>'Create “FloraSelector” page','de'=>'Seite „FloraSelector“ erstellen','fr'=>'Créer la page « FloraSelector »','nl'=>'Maak pagina “FloraSelector”'),
        'Welkom bij FloraSelector. Volg onderstaande' => array('en'=>'Welcome to FloraSelector. Follow the','de'=>'Willkommen bei FloraSelector. Befolgen Sie die','fr'=>'Bienvenue dans FloraSelector. Suivez les','nl'=>'Welkom bij FloraSelector. Volg onderstaande'),
        '2 stappen' => array('en'=>'2 steps','de'=>'2 Schritte','fr'=>'2 étapes','nl'=>'2 stappen'),
        'na installatie om de plugin klaar te maken voor gebruik.' => array('en'=>'after installation to prepare the plugin for use.','de'=>'nach der Installation, um das Plugin einsatzbereit zu machen.','fr'=>'après l’installation pour préparer l’extension à l’utilisation.','nl'=>'na installatie om de plugin klaar te maken voor gebruik.'),
        'Stap 1' => array('en'=>'Step 1','de'=>'Schritt 1','fr'=>'Étape 1','nl'=>'Stap 1'),
        'Stap 2' => array('en'=>'Step 2','de'=>'Schritt 2','fr'=>'Étape 2','nl'=>'Stap 2'),
        'Importeer de standaardafbeeldingen van de planten vanuit de' => array('en'=>'Import the default plant images from the','de'=>'Importieren Sie die Standardbilder der Pflanzen aus dem','fr'=>'Importez les images de plantes par défaut depuis le','nl'=>'Importeer de standaardafbeeldingen van de planten vanuit de'),
        'Status:' => array('en'=>'Status:','de'=>'Status:','fr'=>'Statut :','nl'=>'Status:'),
        'Stap 1: Afbeeldingen importeren →' => array('en'=>'Step 1: Import images →','de'=>'Schritt 1: Bilder importieren →','fr'=>'Étape 1 : Importer les images →','nl'=>'Stap 1: Afbeeldingen importeren →'),
        'Scan de repository en kies daarna' => array('en'=>'Scan the repository and then choose','de'=>'Scannen Sie das Repository und wählen Sie anschließend','fr'=>'Analysez le répertoire puis choisissez','nl'=>'Scan de repository en kies daarna'),
        'Importeer missende afbeeldingen' => array('en'=>'Import missing images','de'=>'Fehlende Bilder importieren','fr'=>'Importer les images manquantes','nl'=>'Importeer missende afbeeldingen'),
        '📄 Pagina maken' => array('en'=>'📄 Create page','de'=>'📄 Seite erstellen','fr'=>'📄 Créer une page','nl'=>'📄 Pagina maken'),
        'Maak daarna de openbare' => array('en'=>'Then create the public','de'=>'Erstellen Sie anschließend die öffentliche','fr'=>'Créez ensuite la page publique','nl'=>'Maak daarna de openbare'),
        'FloraSelector-pagina' => array('en'=>'FloraSelector page','de'=>'FloraSelector-Seite','fr'=>'page FloraSelector','nl'=>'FloraSelector-pagina'),
        'Deze pagina bevat de selector die bezoekers gebruiken om plantenadvies te krijgen.' => array('en'=>'This page contains the selector visitors use to receive plant advice.','de'=>'Diese Seite enthält den Selector, mit dem Besucher Pflanzenempfehlungen erhalten.','fr'=>'Cette page contient le sélecteur utilisé par les visiteurs pour obtenir des conseils de plantation.','nl'=>'Deze pagina bevat de selector die bezoekers gebruiken om plantenadvies te krijgen.'),
        'Stap 2: Pagina maken →' => array('en'=>'Step 2: Create page →','de'=>'Schritt 2: Seite erstellen →','fr'=>'Étape 2 : Créer la page →','nl'=>'Stap 2: Pagina maken →'),
        'Na het maken van de pagina kun je deze publiceren en de FloraSelector testen.' => array('en'=>'After creating the page, you can publish it and test FloraSelector.','de'=>'Nach dem Erstellen können Sie die Seite veröffentlichen und FloraSelector testen.','fr'=>'Après avoir créé la page, vous pouvez la publier et tester FloraSelector.','nl'=>'Na het maken van de pagina kun je deze publiceren en de FloraSelector testen.'),
        'Daarna kun je FloraSelector verder instellen' => array('en'=>'You can then configure FloraSelector further','de'=>'Danach können Sie FloraSelector weiter konfigurieren','fr'=>'Vous pouvez ensuite poursuivre la configuration de FloraSelector','nl'=>'Daarna kun je FloraSelector verder instellen'),
        '📦 Standaard bestanden downloaden' => array('en'=>'📦 Download standard files','de'=>'📦 Standarddateien herunterladen','fr'=>'📦 Télécharger les fichiers standard','nl'=>'📦 Standaard bestanden downloaden'),
        'Heb je standaard bestanden nodig, zoals' => array('en'=>'If you need standard files, such as','de'=>'Wenn Sie Standarddateien benötigen, z. B.','fr'=>'Si vous avez besoin de fichiers standard, tels que','nl'=>'Heb je standaard bestanden nodig, zoals'),
        'postcodes' => array('en'=>'postcodes','de'=>'Postleitzahlen','fr'=>'codes postaux','nl'=>'postcodes'),
        'standaard plantendata' => array('en'=>'standard plant data','de'=>'Standard-Pflanzendaten','fr'=>'données standard des plantes','nl'=>'standaard plantendata'),
        'of het' => array('en'=>'or the','de'=>'oder die','fr'=>'ou le','nl'=>'of het'),
        'Excel-bestand voor Planten importeren' => array('en'=>'Excel file for importing plants','de'=>'Excel-Datei zum Importieren von Pflanzen','fr'=>'fichier Excel pour importer des plantes','nl'=>'Excel-bestand voor Planten importeren'),
        'Standaard bestanden downloaden →' => array('en'=>'Download standard files →','de'=>'Standarddateien herunterladen →','fr'=>'Télécharger les fichiers standard →','nl'=>'Standaard bestanden downloaden →'),
        'Standaard postcodegegevens' => array('en'=>'Standard postcode data','de'=>'Standard-Postleitzahldaten','fr'=>'Données standard des codes postaux','nl'=>'Standaard postcodegegevens'),
        'Land' => array('en'=>'Country','de'=>'Land','fr'=>'Pays','nl'=>'Land'),
        'Records' => array('en'=>'Records','de'=>'Datensätze','fr'=>'Enregistrements','nl'=>'Records'),
        '✓ Ingebouwd en actief' => array('en'=>'✓ Built in and active','de'=>'✓ Integriert und aktiv','fr'=>'✓ Intégré et actif','nl'=>'✓ Ingebouwd en actief'),
        '✗ Ontbreekt' => array('en'=>'✗ Missing','de'=>'✗ Fehlt','fr'=>'✗ Manquant','nl'=>'✗ Ontbreekt'),
        'Bron: GeoNames Postal Code Data. GeoNames-attributie is vereist wanneer deze data wordt gebruikt.' => array('en'=>'Source: GeoNames Postal Code Data. GeoNames attribution is required when this data is used.','de'=>'Quelle: GeoNames Postal Code Data. Bei Verwendung dieser Daten ist eine GeoNames-Namensnennung erforderlich.','fr'=>'Source : GeoNames Postal Code Data. L’attribution GeoNames est requise lorsque ces données sont utilisées.','nl'=>'Bron: GeoNames Postal Code Data. GeoNames-attributie is vereist wanneer deze data wordt gebruikt.'),
        'Geen import nodig' => array('en'=>'No import required','de'=>'Kein Import erforderlich','fr'=>'Aucun import nécessaire','nl'=>'Geen import nodig'),
        'Een actuele kopie van de standaardbestanden is beschikbaar via' => array('en'=>'A current copy of the standard files is available via','de'=>'Eine aktuelle Kopie der Standarddateien ist verfügbar unter','fr'=>'Une copie à jour des fichiers standard est disponible via','nl'=>'Een actuele kopie van de standaardbestanden is beschikbaar via'),
        'Standaard klimaatdata' => array('en'=>'Standard climate data','de'=>'Standard-Klimadaten','fr'=>'Données climatiques standard','nl'=>'Standaard klimaatdata'),
        'standaardplanten hebben complete klimaatdata.' => array('en'=>'standard plants have complete climate data.','de'=>'Standardpflanzen verfügen über vollständige Klimadaten.','fr'=>'plantes standard disposent de données climatiques complètes.','nl'=>'standaardplanten hebben complete klimaatdata.'),
        'Alleen compleet' => array('en'=>'Complete only','de'=>'Nur vollständige','fr'=>'Complets uniquement','nl'=>'Alleen compleet'),
        'Alle planten' => array('en'=>'All plants','de'=>'Alle Pflanzen','fr'=>'Toutes les plantes','nl'=>'Alle planten'),
        'Naam Z → A' => array('en'=>'Name Z → A','de'=>'Name Z → A','fr'=>'Nom Z → A','nl'=>'Naam Z → A'),
        'Plant' => array('en'=>'Plant','de'=>'Pflanze','fr'=>'Plante','nl'=>'Plant'),
        'Bron' => array('en'=>'Source','de'=>'Quelle','fr'=>'Source','nl'=>'Bron'),
        '✓ compleet' => array('en'=>'✓ complete','de'=>'✓ vollständig','fr'=>'✓ complet','nl'=>'✓ compleet'),
        'koel' => array('en'=>'cool','de'=>'kühl','fr'=>'frais','nl'=>'koel'),
        'gematigd' => array('en'=>'temperate','de'=>'gemäßigt','fr'=>'tempéré','nl'=>'gematigd'),
        'warm' => array('en'=>'warm','de'=>'warm','fr'=>'chaud','nl'=>'warm'),
        'streng' => array('en'=>'severe','de'=>'streng','fr'=>'rigoureux','nl'=>'streng'),
        'laag' => array('en'=>'low','de'=>'niedrig','fr'=>'faible','nl'=>'laag'),
        'middel' => array('en'=>'medium','de'=>'mittel','fr'=>'moyen','nl'=>'middel'),
        'gemiddeld' => array('en'=>'average','de'=>'durchschnittlich','fr'=>'moyen','nl'=>'gemiddeld'),
        'hoog' => array('en'=>'high','de'=>'hoch','fr'=>'élevé','nl'=>'hoog'),
        'zeer hoog' => array('en'=>'very high','de'=>'sehr hoch','fr'=>'très élevé','nl'=>'zeer hoog'),
        'Opslaan' => array('en'=>'Save','de'=>'Speichern','fr'=>'Enregistrer','nl'=>'Opslaan'),
        'Geen planten gevonden voor deze selectie.' => array('en'=>'No plants found for this selection.','de'=>'Für diese Auswahl wurden keine Pflanzen gefunden.','fr'=>'Aucune plante trouvée pour cette sélection.','nl'=>'Geen planten gevonden voor deze selectie.'),
        '🔎 Klimaat – technische controle' => array('en'=>'🔎 Climate – diagnostics','de'=>'🔎 Klima – technische Kontrolle','fr'=>'🔎 Climat – diagnostic technique','nl'=>'🔎 Klimaat – technische controle'),
        'Postcodebestanden' => array('en'=>'Postcode files','de'=>'Postleitzahldateien','fr'=>'Fichiers de codes postaux','nl'=>'Postcodebestanden'),
        'Postcodes' => array('en'=>'Postcodes','de'=>'Postleitzahlen','fr'=>'Codes postaux','nl'=>'Postcodes'),
        'Profielen' => array('en'=>'Profiles','de'=>'Profile','fr'=>'Profils','nl'=>'Profielen'),
        'Testpostcodes' => array('en'=>'Test postcodes','de'=>'Test-Postleitzahlen','fr'=>'Codes postaux de test','nl'=>'Testpostcodes'),
        'Totaal beschikbare postcode-records:' => array('en'=>'Total available postcode records:','de'=>'Gesamtzahl verfügbarer Postleitzahl-Datensätze:','fr'=>'Nombre total d’enregistrements de codes postaux disponibles :','nl'=>'Totaal beschikbare postcode-records:'),
        'Plant-klimaatdata' => array('en'=>'Plant climate data','de'=>'Pflanzen-Klimadaten','fr'=>'Données climatiques des plantes','nl'=>'Plant-klimaatdata'),
        'compleet ·' => array('en'=>'complete ·','de'=>'vollständig ·','fr'=>'complets ·','nl'=>'compleet ·'),
        'onvolledig.' => array('en'=>'incomplete.','de'=>'unvollständig.','fr'=>'incomplets.','nl'=>'onvolledig.'),
        'Klimaatdata planten openen' => array('en'=>'Open plant climate data','de'=>'Pflanzen-Klimadaten öffnen','fr'=>'Ouvrir les données climatiques des plantes','nl'=>'Klimaatdata planten openen'),
        'Importveiligheid' => array('en'=>'Import safety','de'=>'Importsicherheit','fr'=>'Sécurité de l’importation','nl'=>'Importveiligheid'),
        'De standaard postcodegegevens zijn ingebouwd in de plugin en worden lokaal gebruikt. Handmatige import is niet nodig voor een nieuwe installatie.' => array('en'=>'The standard postcode data is built into the plugin and used locally. Manual import is not required for a new installation.','de'=>'Die Standard-Postleitzahldaten sind in das Plugin integriert und werden lokal verwendet. Bei einer Neuinstallation ist kein manueller Import erforderlich.','fr'=>'Les données standard des codes postaux sont intégrées à l’extension et utilisées localement. Aucune importation manuelle n’est nécessaire pour une nouvelle installation.','nl'=>'De standaard postcodegegevens zijn ingebouwd in de plugin en worden lokaal gebruikt. Handmatige import is niet nodig voor een nieuwe installatie.'),
        'Backuplocatie:' => array('en'=>'Backup location:','de'=>'Backup-Speicherort:','fr'=>'Emplacement de sauvegarde :','nl'=>'Backuplocatie:'),
        'Backup is aangemaakt.' => array('en'=>'Backup created.','de'=>'Backup wurde erstellt.','fr'=>'Sauvegarde créée.','nl'=>'Backup is aangemaakt.'),
        'Backup is hersteld.' => array('en'=>'Backup restored.','de'=>'Backup wurde wiederhergestellt.','fr'=>'Sauvegarde restaurée.','nl'=>'Backup is hersteld.'),
        'Er is een fout opgetreden.' => array('en'=>'An error occurred.','de'=>'Ein Fehler ist aufgetreten.','fr'=>'Une erreur s’est produite.','nl'=>'Er is een fout opgetreden.'),
        'Backup maken' => array('en'=>'Create backup','de'=>'Backup erstellen','fr'=>'Créer une sauvegarde','nl'=>'Backup maken'),
        'Volledige backup maken' => array('en'=>'Create full backup','de'=>'Vollständiges Backup erstellen','fr'=>'Créer une sauvegarde complète','nl'=>'Volledige backup maken'),
        'Backup herstellen' => array('en'=>'Restore backup','de'=>'Backup wiederherstellen','fr'=>'Restaurer la sauvegarde','nl'=>'Backup herstellen'),
        'Maak eerst een backup van de huidige versie voordat je een restore uitvoert.' => array('en'=>'Create a backup of the current version before restoring.','de'=>'Erstellen Sie vor einer Wiederherstellung zuerst ein Backup der aktuellen Version.','fr'=>'Créez d’abord une sauvegarde de la version actuelle avant d’effectuer une restauration.','nl'=>'Maak eerst een backup van de huidige versie voordat je een restore uitvoert.'),
        'FloraSelector – Eigen planten' => array('en'=>'FloraSelector – Custom plants','de'=>'FloraSelector – Eigene Pflanzen','fr'=>'FloraSelector – Plantes personnalisées','nl'=>'FloraSelector – Eigen planten'),
        'Plant opgeslagen.' => array('en'=>'Plant saved.','de'=>'Pflanze gespeichert.','fr'=>'Plante enregistrée.','nl'=>'Plant opgeslagen.'),
        'Plant verwijderd.' => array('en'=>'Plant deleted.','de'=>'Pflanze gelöscht.','fr'=>'Plante supprimée.','nl'=>'Plant verwijderd.'),
        'De afbeelding kon niet worden opgeslagen. Gebruik JPG, PNG of WebP.' => array('en'=>'The image could not be saved. Use JPG, PNG or WebP.','de'=>'Das Bild konnte nicht gespeichert werden. Verwenden Sie JPG, PNG oder WebP.','fr'=>'L’image n’a pas pu être enregistrée. Utilisez JPG, PNG ou WebP.','nl'=>'De afbeelding kon niet worden opgeslagen. Gebruik JPG, PNG of WebP.'),
        'Eigen planten worden afzonderlijk opgeslagen en blijven behouden bij plugin-updates.' => array('en'=>'Custom plants are stored separately and remain available after plugin updates.','de'=>'Eigene Pflanzen werden separat gespeichert und bleiben bei Plugin-Updates erhalten.','fr'=>'Les plantes personnalisées sont stockées séparément et sont conservées lors des mises à jour de l’extension.','nl'=>'Eigen planten worden afzonderlijk opgeslagen en blijven behouden bij plugin-updates.'),
        'Plantnaam *' => array('en'=>'Plant name *','de'=>'Pflanzenname *','fr'=>'Nom de la plante *','nl'=>'Plantnaam *'),
        'Type' => array('en'=>'Type','de'=>'Typ','fr'=>'Type','nl'=>'Type'),
        '— Kies —' => array('en'=>'— Select —','de'=>'— Auswählen —','fr'=>'— Sélectionner —','nl'=>'— Kies —'),
        'Zon / licht' => array('en'=>'Sun / light','de'=>'Sonne / Licht','fr'=>'Soleil / lumière','nl'=>'Zon / licht'),
        'Waterbehoefte' => array('en'=>'Water requirement','de'=>'Wasserbedarf','fr'=>'Besoin en eau','nl'=>'Waterbehoefte'),
        'Hoogte' => array('en'=>'Height','de'=>'Höhe','fr'=>'Hauteur','nl'=>'Hoogte'),
        'Breedte' => array('en'=>'Width','de'=>'Breite','fr'=>'Largeur','nl'=>'Breedte'),
        'Plantafstand' => array('en'=>'Plant spacing','de'=>'Pflanzabstand','fr'=>'Distance de plantation','nl'=>'Plantafstand'),
        'Onderhoud' => array('en'=>'Maintenance','de'=>'Pflege','fr'=>'Entretien','nl'=>'Onderhoud'),
        'Bloeitijd / oogsttijd' => array('en'=>'Flowering / harvest period','de'=>'Blüte- / Erntezeit','fr'=>'Période de floraison / récolte','nl'=>'Bloeitijd / oogsttijd'),
        'Beschikbare seizoenen' => array('en'=>'Available seasons','de'=>'Verfügbare Jahreszeiten','fr'=>'Saisons disponibles','nl'=>'Beschikbare seizoenen'),
        'Winterhardheid' => array('en'=>'Hardiness','de'=>'Winterhärte','fr'=>'Rusticité','nl'=>'Winterhardheid'),
        'Geschikt voor' => array('en'=>'Suitable for','de'=>'Geeignet für','fr'=>'Convient pour','nl'=>'Geschikt voor'),
        'Balkon' => array('en'=>'Balcony','de'=>'Balkon','fr'=>'Balcon','nl'=>'Balkon'),
        'Pot' => array('en'=>'Pot','de'=>'Topf','fr'=>'Pot','nl'=>'Pot'),
        'Volle grond' => array('en'=>'Open ground','de'=>'Freiland','fr'=>'Pleine terre','nl'=>'Volle grond'),
        'Annuleren' => array('en'=>'Cancel','de'=>'Abbrechen','fr'=>'Annuler','nl'=>'Annuleren'),
        'Bewerken' => array('en'=>'Edit','de'=>'Bearbeiten','fr'=>'Modifier','nl'=>'Bewerken'),
        'Verwijderen' => array('en'=>'Delete','de'=>'Löschen','fr'=>'Supprimer','nl'=>'Verwijderen'),
        'Deze eigen plant verwijderen?' => array('en'=>'Delete this custom plant?','de'=>'Diese eigene Pflanze löschen?','fr'=>'Supprimer cette plante personnalisée ?','nl'=>'Deze eigen plant verwijderen?'),
        'FloraSelector – Planten database' => array('en'=>'FloraSelector – Plant database','de'=>'FloraSelector – Pflanzendatenbank','fr'=>'FloraSelector – Base de données des plantes','nl'=>'FloraSelector – Planten database'),
        'Zoeken' => array('en'=>'Search','de'=>'Suchen','fr'=>'Rechercher','nl'=>'Zoeken'),
        'Wis' => array('en'=>'Clear','de'=>'Zurücksetzen','fr'=>'Effacer','nl'=>'Wis'),
        'Acties' => array('en'=>'Actions','de'=>'Aktionen','fr'=>'Actions','nl'=>'Acties')
    );

    $deep = array(
        'Pagina\'s maken' => array('en'=>'Create pages','de'=>'Seiten erstellen','fr'=>'Créer des pages','nl'=>'Pagina\'s maken'),
        '1. Afbeeldingen importeren' => array('en'=>'1. Import images','de'=>'1. Bilder importieren','fr'=>'1. Importer des images','nl'=>'1. Afbeeldingen importeren'),
        '2. Pagina\'s maken' => array('en'=>'2. Create pages','de'=>'2. Seiten erstellen','fr'=>'2. Créer des pages','nl'=>'2. Pagina\'s maken'),
        'Tuin & Balkon Plantenadviseur' => array('en'=>'Garden & Balcony Plant Advisor','de'=>'Garten- & Balkon-Pflanzenberater','fr'=>'Conseiller de plantes pour jardin et balcon','nl'=>'Tuin & Balkon Plantenadviseur'),
        'Welkom bij FloraSelector. Volg onderstaande 2 stappen na installatie om de plugin klaar te maken voor gebruik.' => array('en'=>'Welcome to FloraSelector. Follow the 2 steps below after installation to prepare the plugin for use.','de'=>'Willkommen bei FloraSelector. Führen Sie nach der Installation die folgenden 2 Schritte aus, um das Plugin einsatzbereit zu machen.','fr'=>'Bienvenue dans FloraSelector. Suivez les 2 étapes ci-dessous après l’installation pour préparer l’extension à l’utilisation.','nl'=>'Welkom bij FloraSelector. Volg onderstaande 2 stappen na installatie om de plugin klaar te maken voor gebruik.'),
        'Importeer de standaardafbeeldingen van de planten vanuit de FloraSelector Repository. De planten zelf zijn al onderdeel van de plugin en hoeven hier niet opnieuw te worden geïmporteerd.' => array('en'=>'Import the default plant images from the FloraSelector Repository. The plants themselves are already included in the plugin and do not need to be imported again here.','de'=>'Importieren Sie die Standardbilder der Pflanzen aus dem FloraSelector Repository. Die Pflanzen selbst sind bereits Bestandteil des Plugins und müssen hier nicht erneut importiert werden.','fr'=>'Importez les images par défaut des plantes depuis le répertoire FloraSelector. Les plantes elles-mêmes font déjà partie de l’extension et ne doivent pas être réimportées ici.','nl'=>'Importeer de standaardafbeeldingen van de planten vanuit de FloraSelector Repository. De planten zelf zijn al onderdeel van de plugin en hoeven hier niet opnieuw te worden geïmporteerd.'),
        'Stap 1: Afbeeldingen importeren →' => array('en'=>'Step 1: Import images →','de'=>'Schritt 1: Bilder importieren →','fr'=>'Étape 1 : importer les images →','nl'=>'Stap 1: Afbeeldingen importeren →'),
        'Scan de repository en kies daarna Importeer missende afbeeldingen.' => array('en'=>'Scan the repository and then choose Import missing images.','de'=>'Scannen Sie das Repository und wählen Sie anschließend Fehlende Bilder importieren.','fr'=>'Analysez le répertoire puis choisissez Importer les images manquantes.','nl'=>'Scan de repository en kies daarna Importeer missende afbeeldingen.'),
        'Pagina maken' => array('en'=>'Create page','de'=>'Seite erstellen','fr'=>'Créer une page','nl'=>'Pagina maken'),
        'Stap 2: Pagina maken →' => array('en'=>'Step 2: Create page →','de'=>'Schritt 2: Seite erstellen →','fr'=>'Étape 2 : créer la page →','nl'=>'Stap 2: Pagina maken →'),
        'Deze pagina bevat de selector die bezoekers gebruiken om plantenadvies te krijgen.' => array('en'=>'This page contains the selector visitors use to receive plant recommendations.','de'=>'Diese Seite enthält den Selector, mit dem Besucher Pflanzenempfehlungen erhalten.','fr'=>'Cette page contient le sélecteur que les visiteurs utilisent pour obtenir des recommandations de plantes.','nl'=>'Deze pagina bevat de selector die bezoekers gebruiken om plantenadvies te krijgen.'),
        'Na deze twee stappen kun je de plantendatabase, eigen planten, afbeeldingen en overige instellingen beheren. De postcode- en standaard klimaatdata zijn al ingebouwd en direct beschikbaar.' => array('en'=>'After these two steps you can manage the plant database, custom plants, images and other settings. The postcode and standard climate data are already built in and immediately available.','de'=>'Nach diesen beiden Schritten können Sie die Pflanzendatenbank, eigene Pflanzen, Bilder und weitere Einstellungen verwalten. Postleitzahl- und Standard-Klimadaten sind bereits integriert und sofort verfügbar.','fr'=>'Après ces deux étapes, vous pouvez gérer la base de données des plantes, les plantes personnalisées, les images et les autres réglages. Les données de codes postaux et les données climatiques standard sont déjà intégrées et immédiatement disponibles.','nl'=>'Na deze twee stappen kun je de plantendatabase, eigen planten, afbeeldingen en overige instellingen beheren. De postcode- en standaard klimaatdata zijn al ingebouwd en direct beschikbaar.'),
        'afbeeldingen geïmporteerd' => array('en'=>'images imported','de'=>'Bilder importiert','fr'=>'images importées','nl'=>'afbeeldingen geïmporteerd'),
        'geïmporteerd' => array('en'=>'imported','de'=>'importiert','fr'=>'importées','nl'=>'geïmporteerd'),
        'Repository nog niet gescand' => array('en'=>'Repository not yet scanned','de'=>'Repository noch nicht gescannt','fr'=>'Répertoire pas encore analysé','nl'=>'Repository nog niet gescand'),
        'Maak en beheer hier de twee openbare pagina\'s van de FloraSelector.' => array('en'=>'Create and manage the two public FloraSelector pages here.','de'=>'Erstellen und verwalten Sie hier die beiden öffentlichen FloraSelector-Seiten.','fr'=>'Créez et gérez ici les deux pages publiques de FloraSelector.','nl'=>'Maak en beheer hier de twee openbare pagina\'s van de FloraSelector.'),
        'De interactieve vragenlijst waarmee bezoekers passende planten kunnen vinden.' => array('en'=>'The interactive questionnaire that helps visitors find suitable plants.','de'=>'Der interaktive Fragebogen, mit dem Besucher passende Pflanzen finden können.','fr'=>'Le questionnaire interactif qui aide les visiteurs à trouver des plantes adaptées.','nl'=>'De interactieve vragenlijst waarmee bezoekers passende planten kunnen vinden.'),
        'Pagina gevonden:' => array('en'=>'Page found:','de'=>'Seite gefunden:','fr'=>'Page trouvée :','nl'=>'Pagina gevonden:'),
        'Pagina bewerken' => array('en'=>'Edit page','de'=>'Seite bearbeiten','fr'=>'Modifier la page','nl'=>'Pagina bewerken'),
        'Maak pagina “FloraSelector”' => array('en'=>'Create “FloraSelector” page','de'=>'Seite „FloraSelector“ erstellen','fr'=>'Créer la page « FloraSelector »','nl'=>'Maak pagina “FloraSelector”'),
        'Klimaat / postcodes' => array('en'=>'Climate / postcodes','de'=>'Klima / Postleitzahlen','fr'=>'Climat / codes postaux','nl'=>'Klimaat / postcodes'),
        'Standaard postcodegegevens' => array('en'=>'Standard postcode data','de'=>'Standard-Postleitzahldaten','fr'=>'Données standard des codes postaux','nl'=>'Standaard postcodegegevens'),
        'De postcode- en klimaatdatabase is standaard onderdeel van FloraSelector. Er hoeft bij een nieuwe installatie niets te worden geïmporteerd.' => array('en'=>'The postcode and climate database is included with FloraSelector by default. Nothing needs to be imported on a new installation.','de'=>'Die Postleitzahl- und Klimadatenbank ist standardmäßig Bestandteil von FloraSelector. Bei einer Neuinstallation muss nichts importiert werden.','fr'=>'La base de données des codes postaux et du climat est incluse par défaut dans FloraSelector. Aucune importation n’est nécessaire lors d’une nouvelle installation.','nl'=>'De postcode- en klimaatdatabase is standaard onderdeel van FloraSelector. Er hoeft bij een nieuwe installatie niets te worden geïmporteerd.'),
        'De volledige lokale postcodegegevens voor de vier ondersteunde landen zijn al in de plugin opgenomen en worden automatisch gebruikt.' => array('en'=>'The complete local postcode data for the four supported countries is already included in the plugin and used automatically.','de'=>'Die vollständigen lokalen Postleitzahldaten für die vier unterstützten Länder sind bereits im Plugin enthalten und werden automatisch verwendet.','fr'=>'Les données locales complètes des codes postaux pour les quatre pays pris en charge sont déjà incluses dans l’extension et utilisées automatiquement.','nl'=>'De volledige lokale postcodegegevens voor de vier ondersteunde landen zijn al in de plugin opgenomen en worden automatisch gebruikt.'),
        'Geen import nodig' => array('en'=>'No import required','de'=>'Kein Import erforderlich','fr'=>'Aucune importation nécessaire','nl'=>'Geen import nodig'),
        'Postcodebestanden' => array('en'=>'Postcode files','de'=>'Postleitzahldateien','fr'=>'Fichiers de codes postaux','nl'=>'Postcodebestanden'),
        'Testpostcodes' => array('en'=>'Test postcodes','de'=>'Test-Postleitzahlen','fr'=>'Codes postaux de test','nl'=>'Testpostcodes'),
        'Totaal beschikbare postcode-records:' => array('en'=>'Total available postcode records:','de'=>'Insgesamt verfügbare Postleitzahl-Datensätze:','fr'=>'Nombre total d’enregistrements de codes postaux disponibles :','nl'=>'Totaal beschikbare postcode-records:'),
        'Bron: GeoNames Postal Code Data. GeoNames-attributie is vereist wanneer deze data wordt gebruikt.' => array('en'=>'Source: GeoNames Postal Code Data. GeoNames attribution is required when this data is used.','de'=>'Quelle: GeoNames Postal Code Data. Bei Verwendung dieser Daten ist eine GeoNames-Namensnennung erforderlich.','fr'=>'Source : GeoNames Postal Code Data. L’attribution à GeoNames est requise lorsque ces données sont utilisées.','nl'=>'Bron: GeoNames Postal Code Data. GeoNames-attributie is vereist wanneer deze data wordt gebruikt.'),
        'Een actuele kopie van de standaardbestanden is beschikbaar via' => array('en'=>'An up-to-date copy of the standard files is available via','de'=>'Eine aktuelle Kopie der Standarddateien ist verfügbar über','fr'=>'Une copie à jour des fichiers standard est disponible via','nl'=>'Een actuele kopie van de standaardbestanden is beschikbaar via'),
        'Klimaatdata planten' => array('en'=>'Plant climate data','de'=>'Pflanzen-Klimadaten','fr'=>'Données climatiques des plantes','nl'=>'Klimaatdata planten'),
        'Plant-klimaatdata' => array('en'=>'Plant climate data','de'=>'Pflanzen-Klimadaten','fr'=>'Données climatiques des plantes','nl'=>'Plant-klimaatdata'),
        'Vul hier de botanische klimaatvoorkeuren van de bestaande planten aan. Alleen volledig ingevulde records worden door de V3-klimaatscore meegenomen.' => array('en'=>'Complete the botanical climate preferences of the existing plants here. Only fully completed records are included in the V3 climate score.','de'=>'Ergänzen Sie hier die botanischen Klimapräferenzen der vorhandenen Pflanzen. Nur vollständig ausgefüllte Datensätze werden in die V3-Klimabewertung einbezogen.','fr'=>'Complétez ici les préférences climatiques botaniques des plantes existantes. Seuls les enregistrements entièrement complétés sont pris en compte dans le score climatique V3.','nl'=>'Vul hier de botanische klimaatvoorkeuren van de bestaande planten aan. Alleen volledig ingevulde records worden door de V3-klimaatscore meegenomen.'),
        'De klimaatvoorkeuren van de standaardplanten zijn al onderdeel van FloraSelector. Er hoeft bij een nieuwe installatie geen CSV te worden geïmporteerd.' => array('en'=>'The climate preferences of the standard plants are already included in FloraSelector. No CSV needs to be imported on a new installation.','de'=>'Die Klimapräferenzen der Standardpflanzen sind bereits Bestandteil von FloraSelector. Bei einer Neuinstallation muss keine CSV-Datei importiert werden.','fr'=>'Les préférences climatiques des plantes standard font déjà partie de FloraSelector. Aucun fichier CSV ne doit être importé lors d’une nouvelle installation.','nl'=>'De klimaatvoorkeuren van de standaardplanten zijn al onderdeel van FloraSelector. Er hoeft bij een nieuwe installatie geen CSV te worden geïmporteerd.'),
        'Alleen compleet' => array('en'=>'Complete only','de'=>'Nur vollständig','fr'=>'Complets uniquement','nl'=>'Alleen compleet'),
        'Geen planten gevonden voor deze selectie.' => array('en'=>'No plants found for this selection.','de'=>'Keine Pflanzen für diese Auswahl gefunden.','fr'=>'Aucune plante trouvée pour cette sélection.','nl'=>'Geen planten gevonden voor deze selectie.'),
        'Opslaan' => array('en'=>'Save','de'=>'Speichern','fr'=>'Enregistrer','nl'=>'Opslaan'),
        'Bron' => array('en'=>'Source','de'=>'Quelle','fr'=>'Source','nl'=>'Bron'),
        'Records' => array('en'=>'Records','de'=>'Datensätze','fr'=>'Enregistrements','nl'=>'Records'),
        'Profielen' => array('en'=>'Profiles','de'=>'Profile','fr'=>'Profils','nl'=>'Profielen'),
        'Postcodes' => array('en'=>'Postcodes','de'=>'Postleitzahlen','fr'=>'Codes postaux','nl'=>'Postcodes'),
        'Controle van de ingebouwde lokale postcodegegevens, klimaatprofielen en plantdata.' => array('en'=>'Check of the built-in local postcode data, climate profiles, plant data and external climate requests.','de'=>'Prüfung der integrierten lokalen Postleitzahldaten, Klimaprofile, Pflanzendaten und externen Klimaanfragen.','fr'=>'Contrôle des données locales intégrées de codes postaux, des profils climatiques, des données des plantes et des requêtes climatiques externes.','nl'=>'Controle van de ingebouwde lokale postcodegegevens, klimaatprofielen en plantdata.'),
        '✓ Ingebouwd en actief' => array('en'=>'✓ Built in and active','de'=>'✓ Integriert und aktiv','fr'=>'✓ Intégré et actif','nl'=>'✓ Ingebouwd en actief'),
        '✗ Ontbreekt' => array('en'=>'✗ Missing','de'=>'✗ Fehlt','fr'=>'✗ Manquant','nl'=>'✗ Ontbreekt'),
        '✓ compleet' => array('en'=>'✓ complete','de'=>'✓ vollständig','fr'=>'✓ complet','nl'=>'✓ compleet'),
        'compleet' => array('en'=>'complete','de'=>'vollständig','fr'=>'complet','nl'=>'compleet'),
        'onvolledig' => array('en'=>'incomplete','de'=>'unvollständig','fr'=>'incomplet','nl'=>'onvolledig'),
        'standaardplanten hebben complete klimaatdata.' => array('en'=>'standard plants have complete climate data.','de'=>'Standardpflanzen verfügen über vollständige Klimadaten.','fr'=>'plantes standard disposent de données climatiques complètes.','nl'=>'standaardplanten hebben complete klimaatdata.'),
        'Importveiligheid' => array('en'=>'Import safety','de'=>'Importsicherheit','fr'=>'Sécurité de l’importation','nl'=>'Importveiligheid'),
        'De standaard postcodegegevens zijn ingebouwd in de plugin en worden lokaal gebruikt. Handmatige import is niet nodig voor een nieuwe installatie.' => array('en'=>'The standard postcode data is built into the plugin and used locally. Manual import is not required for a new installation.','de'=>'Die Standard-Postleitzahldaten sind in das Plugin integriert und werden lokal verwendet. Bei einer Neuinstallation ist kein manueller Import erforderlich.','fr'=>'Les données standard des codes postaux sont intégrées à l’extension et utilisées localement. Aucune importation manuelle n’est nécessaire lors d’une nouvelle installation.','nl'=>'De standaard postcodegegevens zijn ingebouwd in de plugin en worden lokaal gebruikt. Handmatige import is niet nodig voor een nieuwe installatie.'),
        'Klimaatdata planten openen' => array('en'=>'Open plant climate data','de'=>'Pflanzen-Klimadaten öffnen','fr'=>'Ouvrir les données climatiques des plantes','nl'=>'Klimaatdata planten openen'),
        '🔎 Technische klimaatcontrole' => array('en'=>'🔎 Climate diagnostics','de'=>'🔎 Klimadiagnose','fr'=>'🔎 Diagnostic climatique','nl'=>'🔎 Technische klimaatcontrole'),
        '🔎 Klimaat – technische controle' => array('en'=>'🔎 Climate – diagnostics','de'=>'🔎 Klima – technische Kontrolle','fr'=>'🔎 Climat – diagnostic technique','nl'=>'🔎 Klimaat – technische controle'),
        'gematigd' => array('en'=>'temperate','de'=>'gemäßigt','fr'=>'tempéré','nl'=>'gematigd'),
        'gemiddeld' => array('en'=>'medium','de'=>'mittel','fr'=>'moyen','nl'=>'gemiddeld'),
        'koel' => array('en'=>'cool','de'=>'kühl','fr'=>'frais','nl'=>'koel'),
        'warm' => array('en'=>'warm','de'=>'warm','fr'=>'chaud','nl'=>'warm'),
        'streng' => array('en'=>'severe','de'=>'streng','fr'=>'rigoureux','nl'=>'streng'),
        'zeer hoog' => array('en'=>'very high','de'=>'sehr hoch','fr'=>'très élevé','nl'=>'zeer hoog'),
        'laag' => array('en'=>'low','de'=>'niedrig','fr'=>'faible','nl'=>'laag'),
        'middel' => array('en'=>'medium','de'=>'mittel','fr'=>'moyen','nl'=>'middel'),
        'hoog' => array('en'=>'high','de'=>'hoch','fr'=>'élevé','nl'=>'hoog'),
        'FloraSelector – Backup & Restore' => array('en'=>'FloraSelector – Backup & Restore','de'=>'FloraSelector – Backup & Wiederherstellung','fr'=>'FloraSelector – Sauvegarde et restauration','nl'=>'FloraSelector – Backup & Restore'),
        'Backup is aangemaakt.' => array('en'=>'Backup created.','de'=>'Backup wurde erstellt.','fr'=>'Sauvegarde créée.','nl'=>'Backup is aangemaakt.'),
        'Backup is hersteld.' => array('en'=>'Backup restored.','de'=>'Backup wurde wiederhergestellt.','fr'=>'Sauvegarde restaurée.','nl'=>'Backup is hersteld.'),
        'Er is een fout opgetreden.' => array('en'=>'An error occurred.','de'=>'Ein Fehler ist aufgetreten.','fr'=>'Une erreur s’est produite.','nl'=>'Er is een fout opgetreden.'),
        'Backup maken' => array('en'=>'Create backup','de'=>'Backup erstellen','fr'=>'Créer une sauvegarde','nl'=>'Backup maken'),
        'Maak een volledige FloraSelector-backup van de plugininstellingen, plantdata, eigen planten, afbeeldingen, klimaatdata en FloraSelector-bestanden.' => array('en'=>'Create a full FloraSelector backup of plugin settings, plant data, custom plants, images, climate data and FloraSelector files.','de'=>'Erstellen Sie ein vollständiges FloraSelector-Backup der Plugin-Einstellungen, Pflanzendaten, eigenen Pflanzen, Bilder, Klimadaten und FloraSelector-Dateien.','fr'=>'Créez une sauvegarde complète de FloraSelector contenant les réglages de l’extension, les données des plantes, les plantes personnalisées, les images, les données climatiques et les fichiers FloraSelector.','nl'=>'Maak een volledige FloraSelector-backup van de plugininstellingen, plantdata, eigen planten, afbeeldingen, klimaatdata en FloraSelector-bestanden.'),
        'Volledige backup maken' => array('en'=>'Create full backup','de'=>'Vollständiges Backup erstellen','fr'=>'Créer une sauvegarde complète','nl'=>'Volledige backup maken'),
        'Backup herstellen' => array('en'=>'Restore backup','de'=>'Backup wiederherstellen','fr'=>'Restaurer la sauvegarde','nl'=>'Backup herstellen'),
        'Upload hier een eerder door FloraSelector gemaakte backup. De huidige FloraSelector-gegevens worden eerst vervangen door de gegevens uit de backup.' => array('en'=>'Upload a backup previously created by FloraSelector here. The current FloraSelector data will first be replaced by the data from the backup.','de'=>'Laden Sie hier ein zuvor von FloraSelector erstelltes Backup hoch. Die aktuellen FloraSelector-Daten werden zunächst durch die Daten aus dem Backup ersetzt.','fr'=>'Téléversez ici une sauvegarde créée précédemment par FloraSelector. Les données FloraSelector actuelles seront d’abord remplacées par celles de la sauvegarde.','nl'=>'Upload hier een eerder door FloraSelector gemaakte backup. De huidige FloraSelector-gegevens worden eerst vervangen door de gegevens uit de backup.'),
        'Maak eerst een backup van de huidige versie voordat je een restore uitvoert.' => array('en'=>'Create a backup of the current version before restoring.','de'=>'Erstellen Sie vor einer Wiederherstellung zuerst ein Backup der aktuellen Version.','fr'=>'Créez d’abord une sauvegarde de la version actuelle avant d’effectuer une restauration.','nl'=>'Maak eerst een backup van de huidige versie voordat je een restore uitvoert.'),
        'Backuplocatie:' => array('en'=>'Backup location:','de'=>'Backup-Speicherort:','fr'=>'Emplacement de sauvegarde :','nl'=>'Backuplocatie:'),
        'Geen schrijfbare tijdelijke map beschikbaar.' => array('en'=>'No writable temporary directory available.','de'=>'Kein beschreibbares temporäres Verzeichnis verfügbar.','fr'=>'Aucun dossier temporaire accessible en écriture n’est disponible.','nl'=>'Geen schrijfbare tijdelijke map beschikbaar.'),
        'Backupbestand kon niet worden aangemaakt. Controleer of de server tijdelijke bestanden mag schrijven' => array('en'=>'Backup file could not be created. Check whether the server may write temporary files','de'=>'Die Backup-Datei konnte nicht erstellt werden. Prüfen Sie, ob der Server temporäre Dateien schreiben darf','fr'=>'Le fichier de sauvegarde n’a pas pu être créé. Vérifiez que le serveur peut écrire des fichiers temporaires','nl'=>'Backupbestand kon niet worden aangemaakt. Controleer of de server tijdelijke bestanden mag schrijven'),
        'FloraSelector databasegegevens konden niet aan de backup worden toegevoegd.' => array('en'=>'FloraSelector database data could not be added to the backup.','de'=>'FloraSelector-Datenbankdaten konnten dem Backup nicht hinzugefügt werden.','fr'=>'Les données de la base FloraSelector n’ont pas pu être ajoutées à la sauvegarde.','nl'=>'FloraSelector databasegegevens konden niet aan de backup worden toegevoegd.'),
        'Het backupbestand is leeg of kon niet worden opgeslagen.' => array('en'=>'The backup file is empty or could not be saved.','de'=>'Die Backup-Datei ist leer oder konnte nicht gespeichert werden.','fr'=>'Le fichier de sauvegarde est vide ou n’a pas pu être enregistré.','nl'=>'Het backupbestand is leeg of kon niet worden opgeslagen.'),
        'Het gemaakte backupbestand kan niet worden gelezen.' => array('en'=>'The created backup file cannot be read.','de'=>'Die erstellte Backup-Datei kann nicht gelesen werden.','fr'=>'Le fichier de sauvegarde créé ne peut pas être lu.','nl'=>'Het gemaakte backupbestand kan niet worden gelezen.'),
        'Geen geldig backupbestand geselecteerd.' => array('en'=>'No valid backup file selected.','de'=>'Keine gültige Backup-Datei ausgewählt.','fr'=>'Aucun fichier de sauvegarde valide sélectionné.','nl'=>'Geen geldig backupbestand geselecteerd.'),
        'PHP ZipArchive is niet beschikbaar.' => array('en'=>'PHP ZipArchive is not available.','de'=>'PHP ZipArchive ist nicht verfügbar.','fr'=>'PHP ZipArchive n’est pas disponible.','nl'=>'PHP ZipArchive is niet beschikbaar.'),
        'Backupbestand kan niet worden geopend.' => array('en'=>'Backup file cannot be opened.','de'=>'Die Backup-Datei kann nicht geöffnet werden.','fr'=>'Le fichier de sauvegarde ne peut pas être ouvert.','nl'=>'Backupbestand kan niet worden geopend.'),
        'Dit is geen geldige FloraSelector-backup.' => array('en'=>'This is not a valid FloraSelector backup.','de'=>'Dies ist kein gültiges FloraSelector-Backup.','fr'=>'Il ne s’agit pas d’une sauvegarde FloraSelector valide.','nl'=>'Dit is geen geldige FloraSelector-backup.'),
        'De backup bevat geen geldige databasegegevens.' => array('en'=>'The backup contains no valid database data.','de'=>'Das Backup enthält keine gültigen Datenbankdaten.','fr'=>'La sauvegarde ne contient aucune donnée de base valide.','nl'=>'De backup bevat geen geldige databasegegevens.'),
        'Afbeeldingsmap kan niet worden aangemaakt.' => array('en'=>'Image directory cannot be created.','de'=>'Das Bildverzeichnis kann nicht erstellt werden.','fr'=>'Le dossier des images ne peut pas être créé.','nl'=>'Afbeeldingsmap kan niet worden aangemaakt.'),
        'FloraSelector – Eigen planten' => array('en'=>'FloraSelector – Custom plants','de'=>'FloraSelector – Eigene Pflanzen','fr'=>'FloraSelector – Plantes personnalisées','nl'=>'FloraSelector – Eigen planten'),
        'Plant opgeslagen.' => array('en'=>'Plant saved.','de'=>'Pflanze gespeichert.','fr'=>'Plante enregistrée.','nl'=>'Plant opgeslagen.'),
        'Plant verwijderd.' => array('en'=>'Plant deleted.','de'=>'Pflanze gelöscht.','fr'=>'Plante supprimée.','nl'=>'Plant verwijderd.'),
        'De afbeelding kon niet worden opgeslagen. Gebruik JPG, PNG of WebP.' => array('en'=>'The image could not be saved. Use JPG, PNG or WebP.','de'=>'Das Bild konnte nicht gespeichert werden. Verwenden Sie JPG, PNG oder WebP.','fr'=>'L’image n’a pas pu être enregistrée. Utilisez JPG, PNG ou WebP.','nl'=>'De afbeelding kon niet worden opgeslagen. Gebruik JPG, PNG of WebP.'),
        'Eigen planten worden afzonderlijk opgeslagen en blijven behouden bij plugin-updates.' => array('en'=>'Custom plants are stored separately and remain available after plugin updates.','de'=>'Eigene Pflanzen werden separat gespeichert und bleiben bei Plugin-Updates erhalten.','fr'=>'Les plantes personnalisées sont stockées séparément et restent disponibles après les mises à jour de l’extension.','nl'=>'Eigen planten worden afzonderlijk opgeslagen en blijven behouden bij plugin-updates.'),
        'Plant bewerken' => array('en'=>'Edit plant','de'=>'Pflanze bearbeiten','fr'=>'Modifier la plante','nl'=>'Plant bewerken'),
        'Plant toevoegen' => array('en'=>'Add plant','de'=>'Pflanze hinzufügen','fr'=>'Ajouter une plante','nl'=>'Plant toevoegen'),
        'Plantnaam *' => array('en'=>'Plant name *','de'=>'Pflanzenname *','fr'=>'Nom de la plante *','nl'=>'Plantnaam *'),
        'Zon / licht' => array('en'=>'Sun / light','de'=>'Sonne / Licht','fr'=>'Soleil / lumière','nl'=>'Zon / licht'),
        'Waterbehoefte' => array('en'=>'Water requirement','de'=>'Wasserbedarf','fr'=>'Besoin en eau','nl'=>'Waterbehoefte'),
        'Plantafstand' => array('en'=>'Plant spacing','de'=>'Pflanzabstand','fr'=>'Distance de plantation','nl'=>'Plantafstand'),
        'Bloeitijd / oogsttijd' => array('en'=>'Flowering / harvest period','de'=>'Blüte- / Erntezeit','fr'=>'Période de floraison / récolte','nl'=>'Bloeitijd / oogsttijd'),
        'Beschikbare seizoenen' => array('en'=>'Available seasons','de'=>'Verfügbare Jahreszeiten','fr'=>'Saisons disponibles','nl'=>'Beschikbare seizoenen'),
        'Geschikt voor' => array('en'=>'Suitable for','de'=>'Geeignet für','fr'=>'Convient pour','nl'=>'Geschikt voor'),
        'Volle grond' => array('en'=>'Open ground','de'=>'Freiland','fr'=>'Pleine terre','nl'=>'Volle grond'),
        'Wijzigingen opslaan' => array('en'=>'Save changes','de'=>'Änderungen speichern','fr'=>'Enregistrer les modifications','nl'=>'Wijzigingen opslaan'),
        'Nog geen eigen planten toegevoegd.' => array('en'=>'No custom plants added yet.','de'=>'Noch keine eigenen Pflanzen hinzugefügt.','fr'=>'Aucune plante personnalisée ajoutée pour le moment.','nl'=>'Nog geen eigen planten toegevoegd.'),
        'Afbeelding' => array('en'=>'Image','de'=>'Bild','fr'=>'Image','nl'=>'Afbeelding'),
        'Actie' => array('en'=>'Action','de'=>'Aktion','fr'=>'Action','nl'=>'Actie'),
        'Deze eigen plant verwijderen?' => array('en'=>'Delete this custom plant?','de'=>'Diese eigene Pflanze löschen?','fr'=>'Supprimer cette plante personnalisée ?','nl'=>'Deze eigen plant verwijderen?'),
        'FloraSelector – Afbeeldingen beheren' => array('en'=>'FloraSelector – Manage images','de'=>'FloraSelector – Bilder verwalten','fr'=>'FloraSelector – Gérer les images','nl'=>'FloraSelector – Afbeeldingen beheren'),
        'Bekijk de standaardafbeelding en een eventuele eigen afbeelding naast elkaar. Bij een eigen plant wordt de afbeelding rechtstreeks aan die eigen plant gekoppeld; wijzigen via deze pagina en via Eigen planten blijft daardoor gesynchroniseerd.' => array('en'=>'Compare the default image and an optional custom image side by side. For a custom plant, the image is linked directly to that custom plant; changes made on this page and under Custom plants therefore remain synchronized.','de'=>'Vergleichen Sie das Standardbild und ein optionales eigenes Bild nebeneinander. Bei einer eigenen Pflanze wird das Bild direkt mit dieser Pflanze verknüpft; Änderungen auf dieser Seite und unter Eigene Pflanzen bleiben daher synchronisiert.','fr'=>'Comparez l’image par défaut et une éventuelle image personnalisée côte à côte. Pour une plante personnalisée, l’image est directement liée à cette plante ; les modifications effectuées sur cette page et dans Plantes personnalisées restent donc synchronisées.','nl'=>'Bekijk de standaardafbeelding en een eventuele eigen afbeelding naast elkaar. Bij een eigen plant wordt de afbeelding rechtstreeks aan die eigen plant gekoppeld; wijzigen via deze pagina en via Eigen planten blijft daardoor gesynchroniseerd.'),
        'Plantnaam ontbreekt.' => array('en'=>'Plant name is missing.','de'=>'Pflanzenname fehlt.','fr'=>'Le nom de la plante est manquant.','nl'=>'Plantnaam ontbreekt.'),
        'Geen afbeelding geselecteerd.' => array('en'=>'No image selected.','de'=>'Kein Bild ausgewählt.','fr'=>'Aucune image sélectionnée.','nl'=>'Geen afbeelding geselecteerd.'),
        'Ongeldig bestandstype.' => array('en'=>'Invalid file type.','de'=>'Ungültiger Dateityp.','fr'=>'Type de fichier non valide.','nl'=>'Ongeldig bestandstype.'),
        'Zoek plant' => array('en'=>'Search plant','de'=>'Pflanze suchen','fr'=>'Rechercher une plante','nl'=>'Zoek plant'),
        'Typ een plantnaam...' => array('en'=>'Type a plant name...','de'=>'Pflanzennamen eingeben...','fr'=>'Saisissez un nom de plante...','nl'=>'Typ een plantnaam...'),
        'De planten worden alfabetisch weergegeven. Zoeken filtert direct de lijst.' => array('en'=>'Plants are shown alphabetically. Search filters the list immediately.','de'=>'Die Pflanzen werden alphabetisch angezeigt. Die Suche filtert die Liste sofort.','fr'=>'Les plantes sont affichées par ordre alphabétique. La recherche filtre immédiatement la liste.','nl'=>'De planten worden alfabetisch weergegeven. Zoeken filtert direct de lijst.'),
        'Geen standaardafbeelding' => array('en'=>'No default image','de'=>'Kein Standardbild','fr'=>'Aucune image par défaut','nl'=>'Geen standaardafbeelding'),
        'Eigen afbeelding actief' => array('en'=>'Custom image active','de'=>'Eigenes Bild aktiv','fr'=>'Image personnalisée active','nl'=>'Eigen afbeelding actief'),
        'Standaardafbeelding wordt gebruikt' => array('en'=>'Default image is used','de'=>'Standardbild wird verwendet','fr'=>'L’image par défaut est utilisée','nl'=>'Standaardafbeelding wordt gebruikt'),
        'Nieuwe eigen afbeelding' => array('en'=>'New custom image','de'=>'Neues eigenes Bild','fr'=>'Nouvelle image personnalisée','nl'=>'Nieuwe eigen afbeelding'),
        'Kies uit mediabibliotheek' => array('en'=>'Choose from Media Library','de'=>'Aus Mediathek wählen','fr'=>'Choisir dans la médiathèque','nl'=>'Kies uit mediabibliotheek'),
        'Optionele fotocredit' => array('en'=>'Optional photo credit','de'=>'Optionaler Bildnachweis','fr'=>'Crédit photo facultatif','nl'=>'Optionele fotocredit'),
        'Afbeelding opslaan' => array('en'=>'Save image','de'=>'Bild speichern','fr'=>'Enregistrer l’image','nl'=>'Afbeelding opslaan'),
        'Eigen afbeelding verwijderen' => array('en'=>'Remove custom image','de'=>'Eigenes Bild entfernen','fr'=>'Supprimer l’image personnalisée','nl'=>'Eigen afbeelding verwijderen'),
        'Geen planten gevonden.' => array('en'=>'No plants found.','de'=>'Keine Pflanzen gefunden.','fr'=>'Aucune plante trouvée.','nl'=>'Geen planten gevonden.'),
        'Geselecteerd uit mediabibliotheek:' => array('en'=>'Selected from Media Library:','de'=>'Aus der Mediathek ausgewählt:','fr'=>'Sélectionnée depuis la médiathèque :','nl'=>'Geselecteerd uit mediabibliotheek:'),
        'Geselecteerd:' => array('en'=>'Selected:','de'=>'Ausgewählt:','fr'=>'Sélectionnée :','nl'=>'Geselecteerd:'),
        'Je hebt geen rechten om afbeeldingen te beheren.' => array('en'=>'You do not have permission to manage images.','de'=>'Sie haben keine Berechtigung, Bilder zu verwalten.','fr'=>'Vous n’avez pas l’autorisation de gérer les images.','nl'=>'Je hebt geen rechten om afbeeldingen te beheren.'),
        'De gekozen mediabibliotheekafbeelding is ongeldig. Gebruik JPG, PNG of WebP.' => array('en'=>'The selected Media Library image is invalid. Use JPG, PNG or WebP.','de'=>'Das ausgewählte Mediathekbild ist ungültig. Verwenden Sie JPG, PNG oder WebP.','fr'=>'L’image sélectionnée dans la médiathèque n’est pas valide. Utilisez JPG, PNG ou WebP.','nl'=>'De gekozen mediabibliotheekafbeelding is ongeldig. Gebruik JPG, PNG of WebP.'),
        'De afbeelding is te groot voor de serverinstellingen.' => array('en'=>'The image is too large for the server settings.','de'=>'Das Bild ist für die Servereinstellungen zu groß.','fr'=>'L’image est trop volumineuse pour les réglages du serveur.','nl'=>'De afbeelding is te groot voor de serverinstellingen.'),
        'De afbeelding is te groot.' => array('en'=>'The image is too large.','de'=>'Das Bild ist zu groß.','fr'=>'L’image est trop volumineuse.','nl'=>'De afbeelding is te groot.'),
        'De upload is niet volledig uitgevoerd.' => array('en'=>'The upload did not complete.','de'=>'Der Upload wurde nicht vollständig ausgeführt.','fr'=>'Le téléversement ne s’est pas terminé.','nl'=>'De upload is niet volledig uitgevoerd.'),
        'De tijdelijke uploadmap ontbreekt.' => array('en'=>'The temporary upload directory is missing.','de'=>'Das temporäre Upload-Verzeichnis fehlt.','fr'=>'Le dossier temporaire de téléversement est manquant.','nl'=>'De tijdelijke uploadmap ontbreekt.'),
        'De server kon de afbeelding niet opslaan.' => array('en'=>'The server could not save the image.','de'=>'Der Server konnte das Bild nicht speichern.','fr'=>'Le serveur n’a pas pu enregistrer l’image.','nl'=>'De server kon de afbeelding niet opslaan.'),
        'De upload werd door een serverextensie geblokkeerd.' => array('en'=>'The upload was blocked by a server extension.','de'=>'Der Upload wurde durch eine Servererweiterung blockiert.','fr'=>'Le téléversement a été bloqué par une extension du serveur.','nl'=>'De upload werd door een serverextensie geblokkeerd.'),
        'De afbeelding kon niet worden geüpload.' => array('en'=>'The image could not be uploaded.','de'=>'Das Bild konnte nicht hochgeladen werden.','fr'=>'L’image n’a pas pu être téléversée.','nl'=>'De afbeelding kon niet worden geüpload.'),
        'De map wp-content/uploads/floraselector is niet schrijfbaar.' => array('en'=>'The wp-content/uploads/floraselector directory is not writable.','de'=>'Das Verzeichnis wp-content/uploads/floraselector ist nicht beschreibbar.','fr'=>'Le dossier wp-content/uploads/floraselector n’est pas accessible en écriture.','nl'=>'De map wp-content/uploads/floraselector is niet schrijfbaar.'),
        'WordPress kon het bestandstype niet valideren.' => array('en'=>'WordPress could not validate the file type.','de'=>'WordPress konnte den Dateityp nicht validieren.','fr'=>'WordPress n’a pas pu valider le type de fichier.','nl'=>'WordPress kon het bestandstype niet valideren.'),
        'Het opgeslagen afbeeldingsbestand kon niet worden gecontroleerd.' => array('en'=>'The saved image file could not be verified.','de'=>'Die gespeicherte Bilddatei konnte nicht überprüft werden.','fr'=>'Le fichier image enregistré n’a pas pu être vérifié.','nl'=>'Het opgeslagen afbeeldingsbestand kon niet worden gecontroleerd.'),
        'De upload is mislukt.' => array('en'=>'The upload failed.','de'=>'Der Upload ist fehlgeschlagen.','fr'=>'Le téléversement a échoué.','nl'=>'De upload is mislukt.'),
        'De afbeelding kon niet worden opgeslagen.' => array('en'=>'The image could not be saved.','de'=>'Das Bild konnte nicht gespeichert werden.','fr'=>'L’image n’a pas pu être enregistrée.','nl'=>'De afbeelding kon niet worden opgeslagen.'),
        'De WordPress mediabibliotheek kon niet worden geladen. Laad de pagina opnieuw.' => array('en'=>'The WordPress Media Library could not be loaded. Reload the page.','de'=>'Die WordPress-Mediathek konnte nicht geladen werden. Laden Sie die Seite neu.','fr'=>'La médiathèque WordPress n’a pas pu être chargée. Rechargez la page.','nl'=>'De WordPress mediabibliotheek kon niet worden geladen. Laad de pagina opnieuw.'),
        'Kies een afbeelding voor FloraSelector' => array('en'=>'Choose an image for FloraSelector','de'=>'Bild für FloraSelector auswählen','fr'=>'Choisissez une image pour FloraSelector','nl'=>'Kies een afbeelding voor FloraSelector'),
        'Gebruik deze afbeelding' => array('en'=>'Use this image','de'=>'Dieses Bild verwenden','fr'=>'Utiliser cette image','nl'=>'Gebruik deze afbeelding'),
        'De WordPress mediabibliotheek kon niet worden geladen.' => array('en'=>'The WordPress Media Library could not be loaded.','de'=>'Die WordPress-Mediathek konnte nicht geladen werden.','fr'=>'La médiathèque WordPress n’a pas pu être chargée.','nl'=>'De WordPress mediabibliotheek kon niet worden geladen.'),
        '🌿 Planten database' => array('en'=>'🌿 Plant database','de'=>'🌿 Pflanzendatenbank','fr'=>'🌿 Base de données des plantes','nl'=>'🌿 Planten database'),
        'Beheer hier de botanische gegevens die door Mijn advies en de combinatietool worden gebruikt.' => array('en'=>'Manage the botanical data used by My advice and the combination tool here.','de'=>'Verwalten Sie hier die botanischen Daten, die von Meine Empfehlung und dem Kombinationstool verwendet werden.','fr'=>'Gérez ici les données botaniques utilisées par Mon conseil et l’outil de combinaison.','nl'=>'Beheer hier de botanische gegevens die door Mijn advies en de combinatietool worden gebruikt.'),
        'Mijn advies' => array('en'=>'My advice','de'=>'Meine Empfehlung','fr'=>'Mon conseil','nl'=>'Mijn advies'),
        'Alle planten' => array('en'=>'All plants','de'=>'Alle Pflanzen','fr'=>'Toutes les plantes','nl'=>'Alle planten'),
        'Sorteer planten' => array('en'=>'Sort plants','de'=>'Pflanzen sortieren','fr'=>'Trier les plantes','nl'=>'Sorteer planten'),
        'Huidige volgorde' => array('en'=>'Current order','de'=>'Aktuelle Reihenfolge','fr'=>'Ordre actuel','nl'=>'Huidige volgorde'),
        'Naam Z → A' => array('en'=>'Name Z → A','de'=>'Name Z → A','fr'=>'Nom Z → A','nl'=>'Naam Z → A'),
        'Datastatus' => array('en'=>'Data status','de'=>'Datenstatus','fr'=>'État des données','nl'=>'Datastatus'),
        'Bloei' => array('en'=>'Flowering','de'=>'Blüte','fr'=>'Floraison','nl'=>'Bloei'),
        'De gekozen plant kon niet worden gevonden.' => array('en'=>'The selected plant could not be found.','de'=>'Die ausgewählte Pflanze konnte nicht gefunden werden.','fr'=>'La plante sélectionnée est introuvable.','nl'=>'De gekozen plant kon niet worden gevonden.'),
        'Eigen planten worden beheerd via FloraSelector → Eigen planten.' => array('en'=>'Custom plants are managed via FloraSelector → Custom plants.','de'=>'Eigene Pflanzen werden über FloraSelector → Eigene Pflanzen verwaltet.','fr'=>'Les plantes personnalisées sont gérées via FloraSelector → Plantes personnalisées.','nl'=>'Eigen planten worden beheerd via FloraSelector → Eigen planten.'),
        'De plantgegevens zijn opgeslagen.' => array('en'=>'The plant data has been saved.','de'=>'Die Pflanzendaten wurden gespeichert.','fr'=>'Les données de la plante ont été enregistrées.','nl'=>'De plantgegevens zijn opgeslagen.'),
        'De plant “' => array('en'=>'The plant “','de'=>'Die Pflanze „','fr'=>'La plante « ','nl'=>'De plant “'),
        '” is verwijderd.' => array('en'=>'” has been deleted.','de'=>'“ wurde gelöscht.','fr'=>' » a été supprimée.','nl'=>'” is verwijderd.'),
        'Weet je zeker dat je deze plant wilt verwijderen? Dit kan niet ongedaan worden gemaakt.' => array('en'=>'Are you sure you want to delete this plant? This cannot be undone.','de'=>'Möchten Sie diese Pflanze wirklich löschen? Dies kann nicht rückgängig gemacht werden.','fr'=>'Voulez-vous vraiment supprimer cette plante ? Cette action est irréversible.','nl'=>'Weet je zeker dat je deze plant wilt verwijderen? Dit kan niet ongedaan worden gemaakt.'),
        'Weet je zeker dat je deze plant wilt verwijderen?' => array('en'=>'Are you sure you want to delete this plant?','de'=>'Möchten Sie diese Pflanze wirklich löschen?','fr'=>'Voulez-vous vraiment supprimer cette plante ?','nl'=>'Weet je zeker dat je deze plant wilt verwijderen?'),
        'Naam' => array('en'=>'Name','de'=>'Name','fr'=>'Nom','nl'=>'Naam'),
        'Planttype' => array('en'=>'Plant type','de'=>'Pflanzentyp','fr'=>'Type de plante','nl'=>'Planttype'),
        'Standplaats' => array('en'=>'Site conditions','de'=>'Standort','fr'=>'Exposition','nl'=>'Standplaats'),
        'Zonklasse (1–3)' => array('en'=>'Sun class (1–3)','de'=>'Sonnenklasse (1–3)','fr'=>'Classe d’ensoleillement (1–3)','nl'=>'Zonklasse (1–3)'),
        'Indicatie directe zon' => array('en'=>'Direct sun indication','de'=>'Angabe zur direkten Sonne','fr'=>'Indication d’ensoleillement direct','nl'=>'Indicatie directe zon'),
        'Waterklasse (1–3)' => array('en'=>'Water class (1–3)','de'=>'Wasserklasse (1–3)','fr'=>'Classe d’arrosage (1–3)','nl'=>'Waterklasse (1–3)'),
        'Windklasse (1–3)' => array('en'=>'Wind class (1–3)','de'=>'Windklasse (1–3)','fr'=>'Classe de vent (1–3)','nl'=>'Windklasse (1–3)'),
        'Windgevoeligheid (1 = laag, 3 = hoog)' => array('en'=>'Wind sensitivity (1 = low, 3 = high)','de'=>'Windempfindlichkeit (1 = niedrig, 3 = hoch)','fr'=>'Sensibilité au vent (1 = faible, 3 = élevée)','nl'=>'Windgevoeligheid (1 = laag, 3 = hoog)'),
        'Pot geschikt' => array('en'=>'Suitable for pot','de'=>'Für Topf geeignet','fr'=>'Adaptée à un pot','nl'=>'Pot geschikt'),
        'Afmetingen' => array('en'=>'Dimensions','de'=>'Abmessungen','fr'=>'Dimensions','nl'=>'Afmetingen'),
        'Volwassen hoogte (cm)' => array('en'=>'Mature height (cm)','de'=>'Ausgewachsene Höhe (cm)','fr'=>'Hauteur adulte (cm)','nl'=>'Volwassen hoogte (cm)'),
        'Volwassen breedte (cm)' => array('en'=>'Mature width (cm)','de'=>'Ausgewachsene Breite (cm)','fr'=>'Largeur adulte (cm)','nl'=>'Volwassen breedte (cm)'),
        'Hoogteklasse' => array('en'=>'Height class','de'=>'Höhenklasse','fr'=>'Classe de hauteur','nl'=>'Hoogteklasse'),
        'Seizoen' => array('en'=>'Season','de'=>'Saison','fr'=>'Saison','nl'=>'Seizoen'),
        'Bloeiperiode (tekst)' => array('en'=>'Flowering period (text)','de'=>'Blütezeit (Text)','fr'=>'Période de floraison (texte)','nl'=>'Bloeiperiode (tekst)'),
        'Bloeimaanden' => array('en'=>'Flowering months','de'=>'Blütemonate','fr'=>'Mois de floraison','nl'=>'Bloeimaanden'),
        '🌦 Klimaatprofiel' => array('en'=>'🌦 Climate profile','de'=>'🌦 Klimaprofil','fr'=>'🌦 Profil climatique','nl'=>'🌦 Klimaatprofiel'),
        'Botanische klimaatvoorkeuren voor de testfase. Deze velden veranderen de bestaande eindscore nog niet.' => array('en'=>'Botanical climate preferences for the test phase. These fields do not yet change the existing final score.','de'=>'Botanische Klimapräferenzen für die Testphase. Diese Felder ändern die bestehende Endbewertung noch nicht.','fr'=>'Préférences climatiques botaniques pour la phase de test. Ces champs ne modifient pas encore le score final existant.','nl'=>'Botanische klimaatvoorkeuren voor de testfase. Deze velden veranderen de bestaande eindscore nog niet.'),
        'Temperatuurprofiel' => array('en'=>'Temperature profile','de'=>'Temperaturprofil','fr'=>'Profil de température','nl'=>'Temperatuurprofiel'),
        'Winterprofiel' => array('en'=>'Winter profile','de'=>'Winterprofil','fr'=>'Profil hivernal','nl'=>'Winterprofiel'),
        'Hitte startprofiel' => array('en'=>'Heat start profile','de'=>'Hitze-Startprofil','fr'=>'Profil de déclenchement chaleur','nl'=>'Hitte startprofiel'),
        'Hittetolerantie' => array('en'=>'Heat tolerance','de'=>'Hitzetoleranz','fr'=>'Tolérance à la chaleur','nl'=>'Hittetolerantie'),
        'Neerslagprofiel' => array('en'=>'Rainfall profile','de'=>'Niederschlagsprofil','fr'=>'Profil de précipitations','nl'=>'Neerslagprofiel'),
        'Droogtetolerantie' => array('en'=>'Drought tolerance','de'=>'Trockenheitstoleranz','fr'=>'Tolérance à la sécheresse','nl'=>'Droogtetolerantie'),
        'Tolerantie wateroverlast' => array('en'=>'Waterlogging tolerance','de'=>'Staunässetoleranz','fr'=>'Tolérance à l’engorgement','nl'=>'Tolerantie wateroverlast'),
        'Windtolerantie' => array('en'=>'Wind tolerance','de'=>'Windtoleranz','fr'=>'Tolérance au vent','nl'=>'Windtolerantie'),
        'Betrouwbaarheid klimaatprofiel' => array('en'=>'Climate profile confidence','de'=>'Zuverlässigkeit des Klimaprofils','fr'=>'Fiabilité du profil climatique','nl'=>'Betrouwbaarheid klimaatprofiel'),
        'Nog niet beoordeeld' => array('en'=>'Not yet assessed','de'=>'Noch nicht bewertet','fr'=>'Pas encore évalué','nl'=>'Nog niet beoordeeld'),
        'Bron / notitie' => array('en'=>'Source / note','de'=>'Quelle / Notiz','fr'=>'Source / note','nl'=>'Bron / notitie'),
        'Gebruik & voorkeuren' => array('en'=>'Use & preferences','de'=>'Verwendung & Präferenzen','fr'=>'Utilisation et préférences','nl'=>'Gebruik & voorkeuren'),
        'Onderhoud (1–3)' => array('en'=>'Maintenance (1–3)','de'=>'Pflege (1–3)','fr'=>'Entretien (1–3)','nl'=>'Onderhoud (1–3)'),
        'Bestuivers' => array('en'=>'Pollinators','de'=>'Bestäuber','fr'=>'Pollinisateurs','nl'=>'Bestuivers'),
        'Bestuiverswaarde (0–3)' => array('en'=>'Pollinator value (0–3)','de'=>'Bestäuberwert (0–3)','fr'=>'Valeur pour les pollinisateurs (0–3)','nl'=>'Bestuiverswaarde (0–3)'),
        'Eetbaar' => array('en'=>'Edible','de'=>'Essbar','fr'=>'Comestible','nl'=>'Eetbaar'),
        'Kleur' => array('en'=>'Colour','de'=>'Farbe','fr'=>'Couleur','nl'=>'Kleur'),
        'Breedteklasse' => array('en'=>'Width class','de'=>'Breitenklasse','fr'=>'Classe de largeur','nl'=>'Breedteklasse'),
        'Datakwaliteit' => array('en'=>'Data quality','de'=>'Datenqualität','fr'=>'Qualité des données','nl'=>'Datakwaliteit'),
        'Geverifieerd' => array('en'=>'Verified','de'=>'Verifiziert','fr'=>'Vérifié','nl'=>'Geverifieerd'),
        'Basis/afgeleid' => array('en'=>'Basic/derived','de'=>'Basis/abgeleitet','fr'=>'Basique/dérivé','nl'=>'Basis/afgeleid'),
        '💾 Plantgegevens opslaan' => array('en'=>'💾 Save plant data','de'=>'💾 Pflanzendaten speichern','fr'=>'💾 Enregistrer les données de la plante','nl'=>'💾 Plantgegevens opslaan'),
        '🗑 Plant verwijderen' => array('en'=>'🗑 Delete plant','de'=>'🗑 Pflanze löschen','fr'=>'🗑 Supprimer la plante','nl'=>'🗑 Plant verwijderen'),
        'Selecteer links een plant om de botanische gegevens te bekijken en aan te vullen.' => array('en'=>'Select a plant on the left to view and complete its botanical data.','de'=>'Wählen Sie links eine Pflanze aus, um ihre botanischen Daten anzuzeigen und zu ergänzen.','fr'=>'Sélectionnez une plante à gauche pour afficher et compléter ses données botaniques.','nl'=>'Selecteer links een plant om de botanische gegevens te bekijken en aan te vullen.'),
        'Begin bij de planten met de status' => array('en'=>'Start with plants with the status','de'=>'Beginnen Sie mit Pflanzen mit dem Status','fr'=>'Commencez par les plantes ayant le statut','nl'=>'Begin bij de planten met de status'),
        'bijv. 6-8' => array('en'=>'e.g. 6-8','de'=>'z. B. 6-8','fr'=>'p. ex. 6-8','nl'=>'bijv. 6-8'),
        'bijv. juni - augustus' => array('en'=>'e.g. June - August','de'=>'z. B. Juni - August','fr'=>'p. ex. juin - août','nl'=>'bijv. juni - augustus'),
        'bijv. gematigd/warm' => array('en'=>'e.g. temperate/warm','de'=>'z. B. gemäßigt/warm','fr'=>'p. ex. tempéré/chaud','nl'=>'bijv. gematigd/warm'),
        'bijv. gematigd' => array('en'=>'e.g. temperate','de'=>'z. B. gemäßigt','fr'=>'p. ex. tempéré','nl'=>'bijv. gematigd'),
        'laag / middel / hoog' => array('en'=>'low / medium / high','de'=>'niedrig / mittel / hoch','fr'=>'faible / moyen / élevé','nl'=>'laag / middel / hoog'),
        'bijv. hoog' => array('en'=>'e.g. high','de'=>'z. B. hoch','fr'=>'p. ex. élevé','nl'=>'bijv. hoog'),
        'bijv. laag/middel' => array('en'=>'e.g. low/medium','de'=>'z. B. niedrig/mittel','fr'=>'p. ex. faible/moyen','nl'=>'bijv. laag/middel'),
        'laag / gemiddeld / hoog' => array('en'=>'low / medium / high','de'=>'niedrig / mittel / hoch','fr'=>'faible / moyen / élevé','nl'=>'laag / gemiddeld / hoog'),
        'bijv. zeer hoog' => array('en'=>'e.g. very high','de'=>'z. B. sehr hoch','fr'=>'p. ex. très élevé','nl'=>'bijv. zeer hoog'),
        'bijv. laag' => array('en'=>'e.g. low','de'=>'z. B. niedrig','fr'=>'p. ex. faible','nl'=>'bijv. laag'),
        'FloraSelector Image Repository' => array('en'=>'FloraSelector Image Repository','de'=>'FloraSelector Image Repository','fr'=>'Répertoire d’images FloraSelector','nl'=>'FloraSelector Image Repository'),
        'Instellingen' => array('en'=>'Settings','de'=>'Einstellungen','fr'=>'Réglages','nl'=>'Instellingen'),
        'De Piwigo ws.php endpoint.' => array('en'=>'The Piwigo ws.php endpoint.','de'=>'Der Piwigo-ws.php-Endpunkt.','fr'=>'Le point de terminaison Piwigo ws.php.','nl'=>'De Piwigo ws.php endpoint.'),
        'Voor de huidige repository is dit album ID 1.' => array('en'=>'For the current repository this is album ID 1.','de'=>'Für das aktuelle Repository ist dies Album-ID 1.','fr'=>'Pour le répertoire actuel, il s’agit de l’ID d’album 1.','nl'=>'Voor de huidige repository is dit album ID 1.'),
        'Repository volledig gereset.' => array('en'=>'Repository fully reset.','de'=>'Repository vollständig zurückgesetzt.','fr'=>'Répertoire entièrement réinitialisé.','nl'=>'Repository volledig gereset.'),
        'Database-records verwijderd:' => array('en'=>'Database records deleted:','de'=>'Datenbank-Datensätze gelöscht:','fr'=>'Enregistrements de base supprimés :','nl'=>'Database-records verwijderd:'),
        'Media Library attachments verwijderd:' => array('en'=>'Media Library attachments deleted:','de'=>'Mediathek-Anhänge gelöscht:','fr'=>'Pièces jointes de la médiathèque supprimées :','nl'=>'Media Library attachments verwijderd:'),
        'lokale bestanden verwijderd:' => array('en'=>'local files deleted:','de'=>'lokale Dateien gelöscht:','fr'=>'fichiers locaux supprimés :','nl'=>'lokale bestanden verwijderd:'),
        'Repository afbeeldingen' => array('en'=>'Repository images','de'=>'Repository-Bilder','fr'=>'Images du répertoire','nl'=>'Repository afbeeldingen'),
        'Lokaal geïmporteerd' => array('en'=>'Imported locally','de'=>'Lokal importiert','fr'=>'Importées localement','nl'=>'Lokaal geïmporteerd'),
        'Nog te importeren' => array('en'=>'Still to import','de'=>'Noch zu importieren','fr'=>'Encore à importer','nl'=>'Nog te importeren'),
        'Missende afbeeldingen' => array('en'=>'Missing images','de'=>'Fehlende Bilder','fr'=>'Images manquantes','nl'=>'Missende afbeeldingen'),
        'Importeer alle nieuwe' => array('en'=>'Import all new','de'=>'Alle neuen importieren','fr'=>'Importer toutes les nouvelles','nl'=>'Importeer alle nieuwe'),
        'Importeer missende afbeeldingen' => array('en'=>'Import missing images','de'=>'Fehlende Bilder importieren','fr'=>'Importer les images manquantes','nl'=>'Importeer missende afbeeldingen'),
        'Nog geen repository-scan uitgevoerd.' => array('en'=>'No repository scan has been run yet.','de'=>'Noch kein Repository-Scan durchgeführt.','fr'=>'Aucune analyse du répertoire n’a encore été effectuée.','nl'=>'Nog geen repository-scan uitgevoerd.'),
        'Controleer koppelingen' => array('en'=>'Check links','de'=>'Verknüpfungen prüfen','fr'=>'Vérifier les associations','nl'=>'Controleer koppelingen'),
        'RESET Repository volledig' => array('en'=>'RESET repository completely','de'=>'Repository vollständig ZURÜCKSETZEN','fr'=>'RÉINITIALISER complètement le répertoire','nl'=>'RESET Repository volledig'),
        'Scan Piwigo Repository' => array('en'=>'Scan Piwigo Repository','de'=>'Piwigo Repository scannen','fr'=>'Analyser le répertoire Piwigo','nl'=>'Scan Piwigo Repository'),
        'Importeer de huidige nieuwe afbeeldingen één voor één?' => array('en'=>'Import the currently new images one by one?','de'=>'Die aktuell neuen Bilder einzeln importieren?','fr'=>'Importer les nouvelles images actuelles une par une ?','nl'=>'Importeer de huidige nieuwe afbeeldingen één voor één?'),
        'Klaar.' => array('en'=>'Done.','de'=>'Fertig.','fr'=>'Terminé.','nl'=>'Klaar.'),
        'Import gestart...' => array('en'=>'Import started...','de'=>'Import gestartet...','fr'=>'Import démarré...','nl'=>'Import gestart...'),
        'missende afbeeldingen opnieuw geïmporteerd.' => array('en'=>'missing images re-imported.','de'=>'fehlende Bilder erneut importiert.','fr'=>'images manquantes réimportées.','nl'=>'missende afbeeldingen opnieuw geïmporteerd.'),
        'Gestopt bij' => array('en'=>'Stopped at','de'=>'Gestoppt bei','fr'=>'Arrêté à','nl'=>'Gestopt bij'),
        'afbeeldingen:' => array('en'=>'images:','de'=>'Bilder:','fr'=>'images :','nl'=>'afbeeldingen:'),
        'nog' => array('en'=>'remaining','de'=>'noch','fr'=>'restantes','nl'=>'nog'),
        'LET OP: hiermee worden alle door FloraSelector Image Repository beheerde standaardafbeeldingen, hun Media Library attachments, lokale bestanden en alle repositorydatabase-records verwijderd. Custom en legacy afbeeldingen worden niet verwijderd. Doorgaan?' => array('en'=>'WARNING: this removes all default images managed by FloraSelector Image Repository, their Media Library attachments, local files and all repository database records. Custom and legacy images are not removed. Continue?','de'=>'ACHTUNG: Dadurch werden alle vom FloraSelector Image Repository verwalteten Standardbilder, deren Mediathek-Anhänge, lokale Dateien und alle Repository-Datenbankeinträge entfernt. Eigene und Legacy-Bilder werden nicht entfernt. Fortfahren?','fr'=>'ATTENTION : cette action supprime toutes les images par défaut gérées par le répertoire d’images FloraSelector, leurs pièces jointes de la médiathèque, les fichiers locaux et tous les enregistrements de la base du répertoire. Les images personnalisées et héritées ne sont pas supprimées. Continuer ?','nl'=>'LET OP: hiermee worden alle door FloraSelector Image Repository beheerde standaardafbeeldingen, hun Media Library attachments, lokale bestanden en alle repositorydatabase-records verwijderd. Custom en legacy afbeeldingen worden niet verwijderd. Doorgaan?'),
        'FloraSelector – Controle koppelingen' => array('en'=>'FloraSelector – Check links','de'=>'FloraSelector – Verknüpfungen prüfen','fr'=>'FloraSelector – Vérifier les associations','nl'=>'FloraSelector – Controle koppelingen'),
        'Deze controle gebruikt alleen de Repository-plugin, WordPress Media Library en de repositorydatabase. De FloraSelector-hoofdplugin is hiervoor niet nodig.' => array('en'=>'This check uses only the Repository component, WordPress Media Library and the repository database. The main FloraSelector plugin is not required for this.','de'=>'Diese Prüfung verwendet nur die Repository-Komponente, die WordPress-Mediathek und die Repository-Datenbank. Das FloraSelector-Hauptplugin wird dafür nicht benötigt.','fr'=>'Ce contrôle utilise uniquement le composant Repository, la médiathèque WordPress et la base de données du répertoire. L’extension principale FloraSelector n’est pas nécessaire.','nl'=>'Deze controle gebruikt alleen de Repository-plugin, WordPress Media Library en de repositorydatabase. De FloraSelector-hoofdplugin is hiervoor niet nodig.'),
        'Bestand' => array('en'=>'File','de'=>'Datei','fr'=>'Fichier','nl'=>'Bestand'),
        'Bestand aanwezig' => array('en'=>'File present','de'=>'Datei vorhanden','fr'=>'Fichier présent','nl'=>'Bestand aanwezig'),
        'Bestandsnaam' => array('en'=>'Filename','de'=>'Dateiname','fr'=>'Nom du fichier','nl'=>'Bestandsnaam'),
        'Resultaat' => array('en'=>'Result','de'=>'Ergebnis','fr'=>'Résultat','nl'=>'Resultaat'),
        'FOUT' => array('en'=>'ERROR','de'=>'FEHLER','fr'=>'ERREUR','nl'=>'FOUT'),
        'Terug naar repository' => array('en'=>'Back to repository','de'=>'Zurück zum Repository','fr'=>'Retour au répertoire','nl'=>'Terug naar repository'),
        'Gecontroleerd' => array('en'=>'Checked','de'=>'Geprüft','fr'=>'Vérifié','nl'=>'Gecontroleerd'),
        'Fouten' => array('en'=>'Errors','de'=>'Fehler','fr'=>'Erreurs','nl'=>'Fouten'),
        'Alles OK' => array('en'=>'All OK','de'=>'Alles OK','fr'=>'Tout est OK','nl'=>'Alles OK'),
        'Lokale bestandsnaam' => array('en'=>'Local filename','de'=>'Lokaler Dateiname','fr'=>'Nom du fichier local','nl'=>'Lokale bestandsnaam'),
        'Beschermd' => array('en'=>'Protected','de'=>'Geschützt','fr'=>'Protégé','nl'=>'Beschermd'),
        'Piwigo-scan afgerond:' => array('en'=>'Piwigo scan completed:','de'=>'Piwigo-Scan abgeschlossen:','fr'=>'Analyse Piwigo terminée :','nl'=>'Piwigo-scan afgerond:'),
        'afbeeldingen aan een Plant ID gekoppeld.' => array('en'=>'images linked to a Plant ID.','de'=>'Bilder mit einer Plant-ID verknüpft.','fr'=>'images associées à un ID de plante.','nl'=>'afbeeldingen aan een Plant ID gekoppeld.'),
        'Bulk-import afgerond. Alle beschikbare afbeeldingen zijn verwerkt.' => array('en'=>'Bulk import completed. All available images have been processed.','de'=>'Bulk-Import abgeschlossen. Alle verfügbaren Bilder wurden verarbeitet.','fr'=>'Importation en masse terminée. Toutes les images disponibles ont été traitées.','nl'=>'Bulk-import afgerond. Alle beschikbare afbeeldingen zijn verwerkt.'),
        'Je hebt geen toestemming om de FloraSelector Image Repository te beheren.' => array('en'=>'You do not have permission to manage the FloraSelector Image Repository.','de'=>'Sie haben keine Berechtigung, das FloraSelector Image Repository zu verwalten.','fr'=>'Vous n’avez pas l’autorisation de gérer le répertoire d’images FloraSelector.','nl'=>'Je hebt geen toestemming om de FloraSelector Image Repository te beheren.'),
    );

    $deep2 = array(
        '📄 Pagina\'s maken' => array('en'=>'📄 Create pages','de'=>'📄 Seiten erstellen','fr'=>'📄 Créer des pages','nl'=>'📄 Pagina\'s maken'),
        '🖼️ Afbeeldingen importeren' => array('en'=>'🖼️ Import images','de'=>'🖼️ Bilder importieren','fr'=>'🖼️ Importer des images','nl'=>'🖼️ Afbeeldingen importeren'),
        '. De planten zelf zijn al onderdeel van de plugin en hoeven hier niet opnieuw te worden geïmporteerd.' => array('en'=>'. The plants themselves are already included in the plugin and do not need to be imported again here.','de'=>'. Die Pflanzen selbst sind bereits Bestandteil des Plugins und müssen hier nicht erneut importiert werden.','fr'=>'. Les plantes elles-mêmes font déjà partie de l’extension et ne doivent pas être réimportées ici.','nl'=>'. De planten zelf zijn al onderdeel van de plugin en hoeven hier niet opnieuw te worden geïmporteerd.'),
        '. Deze pagina bevat de selector die bezoekers gebruiken om plantenadvies te krijgen.' => array('en'=>'. This page contains the selector visitors use to receive plant recommendations.','de'=>'. Diese Seite enthält den Selector, mit dem Besucher Pflanzenempfehlungen erhalten.','fr'=>'. Cette page contient le sélecteur que les visiteurs utilisent pour obtenir des recommandations de plantes.','nl'=>'. Deze pagina bevat de selector die bezoekers gebruiken om plantenadvies te krijgen.'),
        '? Deze bestanden kun je downloaden via de FloraSelector downloadpagina.' => array('en'=>'? You can download these files from the FloraSelector download page.','de'=>'? Diese Dateien können Sie über die FloraSelector-Downloadseite herunterladen.','fr'=>'? Vous pouvez télécharger ces fichiers depuis la page de téléchargement FloraSelector.','nl'=>'? Deze bestanden kun je downloaden via de FloraSelector downloadpagina.'),
        'Bekijk de standaardafbeelding en een eventuele eigen afbeelding naast elkaar. Bij een' => array('en'=>'Compare the default image and an optional custom image side by side. For a','de'=>'Vergleichen Sie das Standardbild und ein optionales eigenes Bild nebeneinander. Bei einer','fr'=>'Comparez l’image par défaut et une éventuelle image personnalisée côte à côte. Pour une','nl'=>'Bekijk de standaardafbeelding en een eventuele eigen afbeelding naast elkaar. Bij een'),
        'eigen plant' => array('en'=>'custom plant','de'=>'eigene Pflanze','fr'=>'plante personnalisée','nl'=>'eigen plant'),
        'wordt de afbeelding rechtstreeks aan die eigen plant gekoppeld; wijzigen via deze pagina en via' => array('en'=>'the image is linked directly to that custom plant; changes made on this page and via','de'=>'wird das Bild direkt mit dieser eigenen Pflanze verknüpft; Änderungen auf dieser Seite und über','fr'=>'l’image est directement liée à cette plante personnalisée ; les modifications effectuées sur cette page et via','nl'=>'wordt de afbeelding rechtstreeks aan die eigen plant gekoppeld; wijzigen via deze pagina en via'),
        'blijft daardoor gesynchroniseerd.' => array('en'=>'therefore remains synchronized.','de'=>'bleibt dadurch synchronisiert.','fr'=>'reste ainsi synchronisé.','nl'=>'blijft daardoor gesynchroniseerd.'),
        'Beheer hier de botanische gegevens die door' => array('en'=>'Manage the botanical data used by','de'=>'Verwalten Sie hier die botanischen Daten, die von','fr'=>'Gérez ici les données botaniques utilisées par','nl'=>'Beheer hier de botanische gegevens die door'),
        'en de combinatietool worden gebruikt.' => array('en'=>'and the combination tool.','de'=>'und dem Kombinationstool verwendet werden.','fr'=>'et l’outil de combinaison.','nl'=>'en de combinatietool worden gebruikt.'),
        'Alle planten (' => array('en'=>'All plants (','de'=>'Alle Pflanzen (','fr'=>'Toutes les plantes (','nl'=>'Alle planten ('),
        'Geen' => array('en'=>'None','de'=>'Keine','fr'=>'Aucun','nl'=>'Geen'),
        'Ja' => array('en'=>'Yes','de'=>'Ja','fr'=>'Oui','nl'=>'Ja'),
        'Nee' => array('en'=>'No','de'=>'Nein','fr'=>'Non','nl'=>'Nee'),
        'Laag' => array('en'=>'Low','de'=>'Niedrig','fr'=>'Faible','nl'=>'Laag'),
        'Middel' => array('en'=>'Medium','de'=>'Mittel','fr'=>'Moyen','nl'=>'Middel'),
        'Hoog' => array('en'=>'High','de'=>'Hoch','fr'=>'Élevé','nl'=>'Hoog'),
        'Mrt' => array('en'=>'Mar','de'=>'Mär','fr'=>'Mars','nl'=>'Mrt'),
        'Mei' => array('en'=>'May','de'=>'Mai','fr'=>'Mai','nl'=>'Mei'),
        'Okt' => array('en'=>'Oct','de'=>'Okt','fr'=>'Oct','nl'=>'Okt'),
        'Repository volledig gereset. Database-records verwijderd:' => array('en'=>'Repository fully reset. Database records deleted:','de'=>'Repository vollständig zurückgesetzt. Datenbank-Datensätze gelöscht:','fr'=>'Répertoire entièrement réinitialisé. Enregistrements de base supprimés :','nl'=>'Repository volledig gereset. Database-records verwijderd:'),
        '· Media Library attachments verwijderd:' => array('en'=>'· Media Library attachments deleted:','de'=>'· Mediathek-Anhänge gelöscht:','fr'=>'· pièces jointes de la médiathèque supprimées :','nl'=>'· Media Library attachments verwijderd:'),
        '· lokale bestanden verwijderd:' => array('en'=>'· local files deleted:','de'=>'· lokale Dateien gelöscht:','fr'=>'· fichiers locaux supprimés :','nl'=>'· lokale bestanden verwijderd:'),
        'Piwigo-scan afgerond:' => array('en'=>'Piwigo scan completed:','de'=>'Piwigo-Scan abgeschlossen:','fr'=>'Analyse Piwigo terminée :','nl'=>'Piwigo-scan afgerond:'),
        'afbeeldingen aan een Plant ID gekoppeld.' => array('en'=>'images linked to a Plant ID.','de'=>'Bilder mit einer Plant-ID verknüpft.','fr'=>'images associées à un ID de plante.','nl'=>'afbeeldingen aan een Plant ID gekoppeld.'),
        'Plant ID meta' => array('en'=>'Plant ID meta','de'=>'Plant-ID-Meta','fr'=>'Méta ID de plante','nl'=>'Plant ID meta'),
        'Status meta' => array('en'=>'Status meta','de'=>'Status-Meta','fr'=>'Méta d’état','nl'=>'Status meta'),
        'Album:' => array('en'=>'Album:','de'=>'Album:','fr'=>'Album :','nl'=>'Album:'),
        'Versie:' => array('en'=>'Version:','de'=>'Version:','fr'=>'Version :','nl'=>'Versie:'),
    );

    $deep3 = array(
        'afbeeldingen geïmporteerd' => array('en'=>'images imported','de'=>'Bilder importiert','fr'=>'images importées','nl'=>'afbeeldingen geïmporteerd'),
        '⚠️ Repository nog niet gescand' => array('en'=>'⚠️ Repository not yet scanned','de'=>'⚠️ Repository noch nicht gescannt','fr'=>'⚠️ Répertoire pas encore analysé','nl'=>'⚠️ Repository nog niet gescand'),
        '✅ Pagina bestaat: ' => array('en'=>'✅ Page exists: ','de'=>'✅ Seite vorhanden: ','fr'=>'✅ Page existante : ','nl'=>'✅ Pagina bestaat: '),
        '⚠️ Pagina moet nog worden gemaakt' => array('en'=>'⚠️ Page still needs to be created','de'=>'⚠️ Seite muss noch erstellt werden','fr'=>'⚠️ La page doit encore être créée','nl'=>'⚠️ Pagina moet nog worden gemaakt'),
        'Geen CSV-bestand ontvangen.' => array('en'=>'No CSV file received.','de'=>'Keine CSV-Datei empfangen.','fr'=>'Aucun fichier CSV reçu.','nl'=>'Geen CSV-bestand ontvangen.'),
        'CSV-bestand kon niet worden gelezen.' => array('en'=>'CSV file could not be read.','de'=>'CSV-Datei konnte nicht gelesen werden.','fr'=>'Le fichier CSV n’a pas pu être lu.','nl'=>'CSV-bestand kon niet worden gelezen.'),
        'Geen geldige CSV-kop gevonden.' => array('en'=>'No valid CSV header found.','de'=>'Keine gültige CSV-Kopfzeile gefunden.','fr'=>'Aucun en-tête CSV valide trouvé.','nl'=>'Geen geldige CSV-kop gevonden.'),
        'De CSV bevat geen name/naam-kolom.' => array('en'=>'The CSV contains no name column.','de'=>'Die CSV-Datei enthält keine Namensspalte.','fr'=>'Le CSV ne contient aucune colonne de nom.','nl'=>'De CSV bevat geen name/naam-kolom.'),
        'Klimaatgegevens van “' => array('en'=>'Climate data for “','de'=>'Klimadaten für „','fr'=>'Données climatiques de « ','nl'=>'Klimaatgegevens van “'),
        '” zijn opgeslagen.' => array('en'=>'” have been saved.','de'=>'“ wurden gespeichert.','fr'=>' » ont été enregistrées.','nl'=>'” zijn opgeslagen.'),
        'bron / notitie' => array('en'=>'source / note','de'=>'Quelle / Notiz','fr'=>'source / note','nl'=>'bron / notitie'),
        'Ontbreekt' => array('en'=>'Missing','de'=>'Fehlt','fr'=>'Manquant','nl'=>'Ontbreekt'),
        'Kan niet worden gelezen' => array('en'=>'Cannot be read','de'=>'Kann nicht gelesen werden','fr'=>'Impossible à lire','nl'=>'Kan niet worden gelezen'),
        'PHP ZipArchive is niet beschikbaar op deze server.' => array('en'=>'PHP ZipArchive is not available on this server.','de'=>'PHP ZipArchive ist auf diesem Server nicht verfügbar.','fr'=>'PHP ZipArchive n’est pas disponible sur ce serveur.','nl'=>'PHP ZipArchive is niet beschikbaar op deze server.'),
        'WordPress uploadmap is niet beschikbaar: ' => array('en'=>'WordPress upload directory is not available: ','de'=>'WordPress-Upload-Verzeichnis ist nicht verfügbar: ','fr'=>'Le dossier de téléversement WordPress n’est pas disponible : ','nl'=>'WordPress uploadmap is niet beschikbaar: '),
        'Backupbestand kon niet worden aangemaakt. Controleer of de server tijdelijke bestanden mag schrijven (ZipArchive foutcode ' => array('en'=>'Backup file could not be created. Check whether the server may write temporary files (ZipArchive error code ','de'=>'Die Backup-Datei konnte nicht erstellt werden. Prüfen Sie, ob der Server temporäre Dateien schreiben darf (ZipArchive-Fehlercode ','fr'=>'Le fichier de sauvegarde n’a pas pu être créé. Vérifiez que le serveur peut écrire des fichiers temporaires (code d’erreur ZipArchive ','nl'=>'Backupbestand kon niet worden aangemaakt. Controleer of de server tijdelijke bestanden mag schrijven (ZipArchive foutcode '),
        'Manifest kon niet aan de backup worden toegevoegd.' => array('en'=>'Manifest could not be added to the backup.','de'=>'Das Manifest konnte dem Backup nicht hinzugefügt werden.','fr'=>'Le manifeste n’a pas pu être ajouté à la sauvegarde.','nl'=>'Manifest kon niet aan de backup worden toegevoegd.'),
        'FloraSelector pluginmap kon niet worden gevonden.' => array('en'=>'FloraSelector plugin directory could not be found.','de'=>'Das FloraSelector-Pluginverzeichnis konnte nicht gefunden werden.','fr'=>'Le dossier de l’extension FloraSelector est introuvable.','nl'=>'FloraSelector pluginmap kon niet worden gevonden.'),
        'De backup kon niet correct worden afgesloten.' => array('en'=>'The backup could not be finalized correctly.','de'=>'Das Backup konnte nicht korrekt abgeschlossen werden.','fr'=>'La sauvegarde n’a pas pu être finalisée correctement.','nl'=>'De backup kon niet correct worden afgesloten.'),
        'Plantnaam is verplicht.' => array('en'=>'Plant name is required.','de'=>'Pflanzenname ist erforderlich.','fr'=>'Le nom de la plante est obligatoire.','nl'=>'Plantnaam is verplicht.'),
        'vaste plant' => array('en'=>'perennial','de'=>'Staude','fr'=>'plante vivace','nl'=>'vaste plant'),
        'volle zon' => array('en'=>'full sun','de'=>'volle Sonne','fr'=>'plein soleil','nl'=>'volle zon'),
        'schaduw' => array('en'=>'shade','de'=>'Schatten','fr'=>'ombre','nl'=>'schaduw'),
        'zon/halfschaduw' => array('en'=>'sun/partial shade','de'=>'Sonne/Halbschatten','fr'=>'soleil/mi-ombre','nl'=>'zon/halfschaduw'),
        'niet winterhard' => array('en'=>'not hardy','de'=>'nicht winterhart','fr'=>'non rustique','nl'=>'niet winterhard'),
        'geverifieerd' => array('en'=>'verified','de'=>'verifiziert','fr'=>'vérifié','nl'=>'geverifieerd'),
        'basis/afgeleid' => array('en'=>'basic/derived','de'=>'Basis/abgeleitet','fr'=>'basique/dérivé','nl'=>'basis/afgeleid'),
        'Instellingen opslaan' => array('en'=>'Save settings','de'=>'Einstellungen speichern','fr'=>'Enregistrer les réglages','nl'=>'Instellingen opslaan'),
        'Klaar. ' => array('en'=>'Done. ','de'=>'Fertig. ','fr'=>'Terminé. ','nl'=>'Klaar. '),
        ' afbeeldingen geïmporteerd.' => array('en'=>' images imported.','de'=>' Bilder importiert.','fr'=>' images importées.','nl'=>' afbeeldingen geïmporteerd.'),
        ' geïmporteerd — nog ' => array('en'=>' imported — remaining ','de'=>' importiert — noch ','fr'=>' importées — restantes ','nl'=>' geïmporteerd — nog '),
        'Gestopt bij ' => array('en'=>'Stopped at ','de'=>'Gestoppt bei ','fr'=>'Arrêté à ','nl'=>'Gestopt bij '),
        ' afbeeldingen: ' => array('en'=>' images: ','de'=>' Bilder: ','fr'=>' images : ','nl'=>' afbeeldingen: '),
        ' missende afbeeldingen opnieuw geïmporteerd.' => array('en'=>' missing images re-imported.','de'=>' fehlende Bilder erneut importiert.','fr'=>' images manquantes réimportées.','nl'=>' missende afbeeldingen opnieuw geïmporteerd.'),
        ', nog ' => array('en'=>', remaining ','de'=>', noch ','fr'=>', restantes ','nl'=>', nog '),
        'Gestopt: ' => array('en'=>'Stopped: ','de'=>'Gestoppt: ','fr'=>'Arrêté : ','nl'=>'Gestopt: '),
        'bestand: ' => array('en'=>'file: ','de'=>'Datei: ','fr'=>'fichier : ','nl'=>'bestand: '),
        'meta Plant ID: ' => array('en'=>'meta Plant ID: ','de'=>'Meta-Plant-ID: ','fr'=>'méta ID de plante : ','nl'=>'meta Plant ID: '),
        'leeg' => array('en'=>'empty','de'=>'leer','fr'=>'vide','nl'=>'leeg'),
        'bestand: ontbreekt' => array('en'=>'file: missing','de'=>'Datei: fehlt','fr'=>'fichier : manquant','nl'=>'bestand: ontbreekt'),
        'verwacht Plant ID ' => array('en'=>'expected Plant ID ','de'=>'erwartete Plant-ID ','fr'=>'ID de plante attendu ','nl'=>'verwacht Plant ID '),
        'attachment ontbreekt' => array('en'=>'attachment missing','de'=>'Anhang fehlt','fr'=>'pièce jointe manquante','nl'=>'attachment ontbreekt'),
        'Onvoldoende rechten.' => array('en'=>'Insufficient permissions.','de'=>'Unzureichende Berechtigungen.','fr'=>'Autorisations insuffisantes.','nl'=>'Onvoldoende rechten.'),
        'Import van Plant ID ' => array('en'=>'Import of Plant ID ','de'=>'Import von Plant-ID ','fr'=>'Import de l’ID de plante ','nl'=>'Import van Plant ID '),
        ' mislukt: ' => array('en'=>' failed: ','de'=>' fehlgeschlagen: ','fr'=>' échoué : ','nl'=>' mislukt: '),
        'Geen geldige Piwigo URL.' => array('en'=>'No valid Piwigo URL.','de'=>'Keine gültige Piwigo-URL.','fr'=>'Aucune URL Piwigo valide.','nl'=>'Geen geldige Piwigo URL.'),
        'Bulk-import is gestopt bij repository-item ' => array('en'=>'Bulk import stopped at repository item ','de'=>'Bulk-Import bei Repository-Element gestoppt ','fr'=>'L’importation en masse s’est arrêtée à l’élément du répertoire ','nl'=>'Bulk-import is gestopt bij repository-item '),
        '. Fout: ' => array('en'=>'. Error: ','de'=>'. Fehler: ','fr'=>'. Erreur : ','nl'=>'. Fout: '),
        'Instellingen opgeslagen.' => array('en'=>'Settings saved.','de'=>'Einstellungen gespeichert.','fr'=>'Réglages enregistrés.','nl'=>'Instellingen opgeslagen.'),
        'Ongeldige instellingen.' => array('en'=>'Invalid settings.','de'=>'Ungültige Einstellungen.','fr'=>'Réglages non valides.','nl'=>'Ongeldige instellingen.'),
        'Piwigo repository gescand en mapping bijgewerkt.' => array('en'=>'Piwigo repository scanned and mapping updated.','de'=>'Piwigo Repository gescannt und Zuordnung aktualisiert.','fr'=>'Répertoire Piwigo analysé et correspondances mises à jour.','nl'=>'Piwigo repository gescand en mapping bijgewerkt.'),
        'Piwigo gaf afbeeldingen terug, maar geen enkele kon aan een Plant ID worden gekoppeld. Controleer de bestandsnamen.' => array('en'=>'Piwigo returned images, but none could be linked to a Plant ID. Check the filenames.','de'=>'Piwigo lieferte Bilder zurück, aber keines konnte mit einer Plant-ID verknüpft werden. Prüfen Sie die Dateinamen.','fr'=>'Piwigo a renvoyé des images, mais aucune n’a pu être associée à un ID de plante. Vérifiez les noms de fichiers.','nl'=>'Piwigo gaf afbeeldingen terug, maar geen enkele kon aan een Plant ID worden gekoppeld. Controleer de bestandsnamen.'),
        'Piwigo repository kon niet worden gescand.' => array('en'=>'Piwigo repository could not be scanned.','de'=>'Piwigo Repository konnte nicht gescannt werden.','fr'=>'Le répertoire Piwigo n’a pas pu être analysé.','nl'=>'Piwigo repository kon niet worden gescand.'),
        'Afbeelding succesvol geïmporteerd.' => array('en'=>'Image imported successfully.','de'=>'Bild erfolgreich importiert.','fr'=>'Image importée avec succès.','nl'=>'Afbeelding succesvol geïmporteerd.'),
        'Afbeelding kon niet worden geïmporteerd. Bekijk de repository-status voor de fout.' => array('en'=>'Image could not be imported. Check the repository status for the error.','de'=>'Bild konnte nicht importiert werden. Prüfen Sie den Repository-Status auf den Fehler.','fr'=>'L’image n’a pas pu être importée. Consultez l’état du répertoire pour l’erreur.','nl'=>'Afbeelding kon niet worden geïmporteerd. Bekijk de repository-status voor de fout.'),
        'Deze afbeelding is beschermd en is niet overschreven.' => array('en'=>'This image is protected and was not overwritten.','de'=>'Dieses Bild ist geschützt und wurde nicht überschrieben.','fr'=>'Cette image est protégée et n’a pas été écrasée.','nl'=>'Deze afbeelding is beschermd en is niet overschreven.'),
        'FOUT' => array('en'=>'ERROR','de'=>'FEHLER','fr'=>'ERREUR','nl'=>'FOUT'),
    );
    $map = array_replace($map, $extra, $deep, $deep2, $deep3);
    return $map;
}

/**
 * Complete backend translation overlay.
 *
 * The backend deliberately uses the same plant translation source as the
 * visitor interface. This keeps the 73 bundled plant names and their notes
 * identical in NL/EN/FR/DE without changing the underlying Dutch source data.
 */
function tbpa_admin_plant_translations() {
    static $map = null;
    if ($map !== null) return $map;
    $map = array();
    $file = plugin_dir_path(__FILE__) . 'data/plant-i18n.json';
    if (!is_readable($file)) return $map;
    $raw = file_get_contents($file);
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) return $map;
    foreach ($data as $row) {
        if (!is_array($row)) continue;
        $source_name = isset($row['sourceName']) ? (string) $row['sourceName'] : '';
        if ($source_name !== '' && !empty($row['name']) && is_array($row['name'])) {
            $map[$source_name] = $row['name'];
        }
        $notes = isset($row['values']['note']) && is_array($row['values']['note']) ? $row['values']['note'] : array();
        $source_note = isset($notes['nl']) ? (string) $notes['nl'] : '';
        if ($source_note !== '') $map[$source_note] = $notes;
    }
    return $map;
}

function tbpa_admin_complete_translations() { return tbpa_translation_data('display-i18n'); }

function tbpa_admin_translate_text($text) {
    $lang = tbpa_admin_lang();
    $map = tbpa_admin_complete_translations();
    return isset($map[$text][$lang]) ? $map[$text][$lang] : $text;
}

function tbpa_admin_display_value($value) {
    $value = (string) $value;
    if ($value === '') return $value;
    return tbpa_admin_translate_text($value);
}


function tbpa_admin_custom_option_label($field, $value) {
    $lang = tbpa_admin_lang();
    $labels = array(
        'type' => array(
            'vaste plant'=>array('nl'=>'Vaste plant','en'=>'Perennial','fr'=>'Plante vivace','de'=>'Staude','sv'=>'Perenner','nb'=>'Staude','da'=>'Staude','es'=>'Planta vivaz'),
            'groente'=>array('nl'=>'Groente','en'=>'Vegetable','fr'=>'Légume','de'=>'Gemüse','sv'=>'Grönsak','nb'=>'Grønnsak','da'=>'Grøntsag','es'=>'Hortaliza'),
            'kruid'=>array('nl'=>'Kruid','en'=>'Herb','fr'=>'Herbe aromatique','de'=>'Kraut','sv'=>'Ört','nb'=>'Urt','da'=>'Krydderurt','es'=>'Hierba aromática'),
            'struik'=>array('nl'=>'Struik','en'=>'Shrub','fr'=>'Arbuste','de'=>'Strauch','sv'=>'Buske','nb'=>'Busk','da'=>'Busk','es'=>'Arbusto'),
            'boom'=>array('nl'=>'Boom','en'=>'Tree','fr'=>'Arbre','de'=>'Baum','sv'=>'Träd','nb'=>'Tre','da'=>'Træ','es'=>'Árbol'),
            'bol/gewas'=>array('nl'=>'Bol/gewas','en'=>'Bulb/crop','fr'=>'Bulbe/culture','de'=>'Zwiebel/Nutzpflanze','sv'=>'Lökväxt/gröda','nb'=>'Løkvekst/nyttevekst','da'=>'Løgplante/afgrøde','es'=>'Bulbo/cultivo'),
            'eenjarige'=>array('nl'=>'Eenjarige','en'=>'Annual','fr'=>'Annuelle','de'=>'Einjährige','sv'=>'Ettårig','nb'=>'Ettårig','da'=>'Etårig','es'=>'Anual'),
            'fruit'=>array('nl'=>'Fruit','en'=>'Fruit','fr'=>'Fruit','de'=>'Obst','sv'=>'Frukt','nb'=>'Frukt','da'=>'Frugt','es'=>'Fruta'),
            'klimplant'=>array('nl'=>'Klimplant','en'=>'Climber','fr'=>'Plante grimpante','de'=>'Kletterpflanze','sv'=>'Klätterväxt','nb'=>'Klatreplante','da'=>'Klatreplante','es'=>'Trepadora'),
            'gras'=>array('nl'=>'Gras','en'=>'Grass','fr'=>'Graminée','de'=>'Gras','sv'=>'Gräs','nb'=>'Gress','da'=>'Græs','es'=>'Gramínea'),
            'varens'=>array('nl'=>'Varens','en'=>'Ferns','fr'=>'Fougères','de'=>'Farne','sv'=>'Ormbunkar','nb'=>'Bregner','da'=>'Bregner','es'=>'Helechos'),
            'sierplant'=>array('nl'=>'Sierplant','en'=>'Ornamental plant','fr'=>'Plante ornementale','de'=>'Zierpflanze','sv'=>'Prydnadsväxt','nb'=>'Prydplante','da'=>'Prydplante','es'=>'Planta ornamental'),
        ),
        'sun' => array(
            'volle zon'=>array('nl'=>'Volle zon','en'=>'Full sun','fr'=>'Plein soleil','de'=>'Volle Sonne','sv'=>'Full sol','nb'=>'Full sol','da'=>'Fuld sol','es'=>'Pleno sol'),
            'halfschaduw'=>array('nl'=>'Halfschaduw','en'=>'Partial shade','fr'=>'Mi-ombre','de'=>'Halbschatten','sv'=>'Halvskugga','nb'=>'Halvskygge','da'=>'Halvskygge','es'=>'Semisombra'),
            'schaduw'=>array('nl'=>'Schaduw','en'=>'Shade','fr'=>'Ombre','de'=>'Schatten','sv'=>'Skugga','nb'=>'Skygge','da'=>'Skygge','es'=>'Sombra'),
            'zon/halfschaduw'=>array('nl'=>'Zon / halfschaduw','en'=>'Sun / partial shade','fr'=>'Soleil / mi-ombre','de'=>'Sonne / Halbschatten','sv'=>'Sol/halvskugga','nb'=>'Sol/halvskygge','da'=>'Sol/halvskygge','es'=>'Sol/semisombra'),
        ),
        'water' => array(
            'laag'=>array('nl'=>'Laag','en'=>'Low','fr'=>'Faible','de'=>'Niedrig','sv'=>'Lågt','nb'=>'Lavt','da'=>'Lavt','es'=>'Bajo'),
            'gemiddeld'=>array('nl'=>'Gemiddeld','en'=>'Medium','fr'=>'Moyen','de'=>'Mittel','sv'=>'Medel','nb'=>'Middels','da'=>'Middel','es'=>'Medio'),
            'hoog'=>array('nl'=>'Hoog','en'=>'High','fr'=>'Élevé','de'=>'Hoch','sv'=>'Högt','nb'=>'Høyt','da'=>'Højt','es'=>'Alto'),
        ),
        'maintenance' => array(
            'laag'=>array('nl'=>'Laag','en'=>'Low','fr'=>'Faible','de'=>'Niedrig','sv'=>'Lågt','nb'=>'Lavt','da'=>'Lavt','es'=>'Bajo'),
            'gemiddeld'=>array('nl'=>'Gemiddeld','en'=>'Medium','fr'=>'Moyen','de'=>'Mittel','sv'=>'Medel','nb'=>'Middels','da'=>'Middel','es'=>'Medio'),
            'hoog'=>array('nl'=>'Hoog','en'=>'High','fr'=>'Élevé','de'=>'Hoch','sv'=>'Högt','nb'=>'Høyt','da'=>'Højt','es'=>'Alto'),
        ),
        'winter_hardy' => array(
            'niet winterhard'=>array('nl'=>'Niet winterhard','en'=>'Not winter hardy','fr'=>'Non rustique','de'=>'Nicht winterhart','sv'=>'Inte vinterhärdig','nb'=>'Ikke vinterherdig','da'=>'Ikke vinterhårdfør','es'=>'No resistente al frío'),
            'matig winterhard'=>array('nl'=>'Matig winterhard','en'=>'Moderately winter hardy','fr'=>'Moyennement rustique','de'=>'Mäßig winterhart','sv'=>'Måttligt vinterhärdig','nb'=>'Moderat vinterherdig','da'=>'Moderat vinterhårdfør','es'=>'Moderadamente resistente al frío'),
            'winterhard'=>array('nl'=>'Winterhard','en'=>'Winter hardy','fr'=>'Rustique','de'=>'Winterhart','sv'=>'Vinterhärdig','nb'=>'Vinterherdig','da'=>'Vinterhårdfør','es'=>'Resistente al frío'),
            'zeer winterhard'=>array('nl'=>'Zeer winterhard','en'=>'Very winter hardy','fr'=>'Très rustique','de'=>'Sehr winterhart','sv'=>'Mycket vinterhärdig','nb'=>'Svært vinterherdig','da'=>'Meget vinterhårdfør','es'=>'Muy resistente al frío'),
        ),
        'available_seasons' => array(
            'winter'=>array('nl'=>'Winter (december - februari)','en'=>'Winter (December - February)','fr'=>'Hiver (décembre - février)','de'=>'Winter (Dezember - Februar)','sv'=>'Vinter (december–februari)','nb'=>'Vinter (desember–februar)','da'=>'Vinter (december–februar)','es'=>'Invierno (diciembre–febrero)'),
            'spring'=>array('nl'=>'Voorjaar (maart - mei)','en'=>'Spring (March - May)','fr'=>'Printemps (mars - mai)','de'=>'Frühling (März - Mai)','sv'=>'Vår (mars–maj)','nb'=>'Vår (mars–mai)','da'=>'Forår (marts–maj)','es'=>'Primavera (marzo–mayo)'),
            'summer'=>array('nl'=>'Zomer (juni - augustus)','en'=>'Summer (June - August)','fr'=>'Été (juin - août)','de'=>'Sommer (Juni - August)','sv'=>'Sommar (juni–augusti)','nb'=>'Sommer (juni–august)','da'=>'Sommer (juni–august)','es'=>'Verano (junio–agosto)'),
            'autumn'=>array('nl'=>'Najaar (september - november)','en'=>'Autumn (September - November)','fr'=>'Automne (septembre - novembre)','de'=>'Herbst (September - November)','sv'=>'Höst (september–november)','nb'=>'Høst (september–november)','da'=>'Efterår (september–november)','es'=>'Otoño (septiembre–noviembre)'),
            'multiple'=>array('nl'=>'Meerdere seizoenen','en'=>'Multiple seasons','fr'=>'Plusieurs saisons','de'=>'Mehrere Jahreszeiten','sv'=>'Flera årstider','nb'=>'Flere årstider','da'=>'Flere årstider','es'=>'Varias estaciones'),
        ),
    );
    return $labels[$field][$value][$lang] ?? ucfirst((string) $value);
}

function tbpa_admin_translate_output($html) {
    return tbpa_translate_display_html($html, tbpa_display_phrase_map(tbpa_admin_lang()));
}

add_action('admin_menu', function() {
    // Menu labels are generated in the current WordPress backend language.
    global $submenu;
    $parent = 'tbpa-selector';
    if (isset($submenu[$parent])) {
        foreach ($submenu[$parent] as &$item) {
            if (isset($item[0])) $item[0] = tbpa_admin_translate_text($item[0]);
        }
        unset($item);
    }
}, 999);

add_action('admin_init', function() {
    if (!is_admin() || !current_user_can('manage_options')) return;
    $page = sanitize_key((string) filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW));
    if (strpos($page, 'tbpa-') !== 0 && $page !== 'tbpa-selector') return;
    ob_start('tbpa_admin_translate_output');
});

function tbpa_backup_page() {
    if (!current_user_can('manage_options')) return;
    $msg = sanitize_key((string) filter_input(INPUT_GET, 'tbpa_backup_msg', FILTER_UNSAFE_RAW));
    $detail = sanitize_text_field((string) filter_input(INPUT_GET, 'detail', FILTER_UNSAFE_RAW));
    ?>
    <div class="wrap">
      <h1>FloraSelector – Backup & Restore</h1>
      <?php if($msg==='created'): ?><div class="notice notice-success"><p>Backup is aangemaakt.</p></div><?php endif; ?>
      <?php if($msg==='restored'): ?><div class="notice notice-success"><p>Backup is hersteld.</p></div><?php endif; ?>
      <?php if($msg==='error'): ?><div class="notice notice-error"><p><?php echo esc_html($detail !== '' ? $detail : 'Er is een fout opgetreden.'); ?></p></div><?php endif; ?>

      <h2>Backup maken</h2>
      <p>Maak een volledige FloraSelector-backup van de plugininstellingen, plantdata, eigen planten, afbeeldingen, klimaatdata en FloraSelector-bestanden.</p>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('tbpa_create_backup'); ?>
        <input type="hidden" name="action" value="tbpa_create_backup">
        <button class="button button-primary button-large">Volledige backup maken</button>
      </form>

      <hr>
      <h2>Backup herstellen</h2>
      <p>Upload hier een eerder door FloraSelector gemaakte backup. De huidige FloraSelector-gegevens worden eerst vervangen door de gegevens uit de backup.</p>
      <div class="notice notice-warning inline"><p><strong>Maak eerst een backup van de huidige versie voordat je een restore uitvoert.</strong></p></div>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
        <?php wp_nonce_field('tbpa_restore_backup'); ?>
        <input type="hidden" name="action" value="tbpa_restore_backup">
        <input type="file" name="tbpa_backup_file" accept=".zip" required>
        <button class="button button-primary">Backup herstellen</button>
      </form>
    </div>
    <?php
}

function tbpa_backup_db_options() {
    $prefixes=array('tbpa_');
    $all=array();
    global $wpdb;
    $like=$wpdb->esc_like($prefixes[0]).'%';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
    $rows=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",$like));
    foreach($rows as $name){
        $name=(string)$name;
        if(strpos($name,'tbpa_')!==0) continue;
        // get_option() returns the already-decoded WordPress value. Backups therefore
        // contain JSON-native data instead of PHP-serialized database strings.
        $all[$name]=get_option($name);
    }
    return $all;
}

function tbpa_backup_create_zip() {
    if(!class_exists('ZipArchive')) {
        throw new Exception('PHP ZipArchive is niet beschikbaar op deze server.');
    }

    $upload=wp_upload_dir();
    if(!empty($upload['error'])) {
        throw new Exception(esc_html('WordPress uploadmap is niet beschikbaar: ' . sanitize_text_field((string) $upload['error'])));
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    global $wp_filesystem;
    WP_Filesystem();
    $temp_base = trailingslashit(get_temp_dir());
    if(!is_dir($temp_base) || !$wp_filesystem || !$wp_filesystem->is_writable($temp_base)) {
        $temp_base = trailingslashit($upload['basedir']);
    }
    if(!is_dir($temp_base) || !$wp_filesystem || !$wp_filesystem->is_writable($temp_base)) {
        throw new Exception('Geen schrijfbare tijdelijke map beschikbaar.');
    }

    $tmp = $temp_base . 'FloraSelector-Backup-' . gmdate('Ymd-His') . '-' . wp_generate_password(6,false,false) . '.zip';

    $zip=new ZipArchive();
    $opened=$zip->open($tmp,ZipArchive::CREATE|ZipArchive::OVERWRITE);
    if($opened!==true) {
        throw new Exception('Backupbestand kon niet worden aangemaakt. Controleer of de server tijdelijke bestanden mag schrijven (ZipArchive foutcode '.(int)$opened.').');
    }

    $manifest=array(
        'product'=>'FloraSelector',
        'version'=>defined('TBPA_VERSION')?TBPA_VERSION:'',
        'created'=>current_time('mysql'),
        'wordpress_version'=>get_bloginfo('version'),
        'site_url'=>home_url('/'),
        'backup_format'=>3
    );
    if(!$zip->addFromString('manifest.json',wp_json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES))) {
        $zip->close(); wp_delete_file($tmp);
        throw new Exception('Manifest kon niet aan de backup worden toegevoegd.');
    }

    $options=tbpa_backup_db_options();
    if(!$zip->addFromString('database/options.json',wp_json_encode($options,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES))) {
        $zip->close(); wp_delete_file($tmp);
        throw new Exception('FloraSelector databasegegevens konden niet aan de backup worden toegevoegd.');
    }

    // Plugin files only; use the real plugin directory and skip symlink/path errors.
    $plugin_dir=realpath(dirname(__FILE__));
    if(!$plugin_dir || !is_dir($plugin_dir)) {
        $zip->close(); wp_delete_file($tmp);
        throw new Exception('FloraSelector pluginmap kon niet worden gevonden.');
    }
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin_dir,FilesystemIterator::SKIP_DOTS));
    foreach($it as $file){
        if(!$file->isFile()) continue;
        $path=$file->getPathname();
        $rel=ltrim(str_replace('\\','/',substr($path,strlen($plugin_dir))),'/');
        if($rel!=='') $zip->addFile($path,'plugin/'.$rel);
    }

    // Persistent FloraSelector images.
    $imgdir=tbpa_custom_image_dir();
    if(is_dir($imgdir)){
        $real_img=realpath($imgdir);
        if($real_img){
            $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($real_img,FilesystemIterator::SKIP_DOTS));
            foreach($it as $file){
                if(!$file->isFile()) continue;
                $path=$file->getPathname();
                $rel=ltrim(str_replace('\\','/',substr($path,strlen($real_img))),'/');
                if($rel!=='') $zip->addFile($path,'images/'.$rel);
            }
        }
    }

    if(!$zip->close()) {
        wp_delete_file($tmp);
        throw new Exception('De backup kon niet correct worden afgesloten.');
    }
    if(!file_exists($tmp) || filesize($tmp)<100) {
        wp_delete_file($tmp);
        throw new Exception('Het backupbestand is leeg of kon niet worden opgeslagen.');
    }

    return array($tmp,$manifest);
}

add_action('admin_post_tbpa_create_backup',function(){
    if(!current_user_can('manage_options')) wp_die('Geen toegang.');
    check_admin_referer('tbpa_create_backup');
    try{
        list($path,$manifest)=tbpa_backup_create_zip();
        while(ob_get_level()) { @ob_end_clean(); }
        nocache_headers();
        $download_name = sanitize_file_name(basename($path));
        if (strtolower(pathinfo($download_name, PATHINFO_EXTENSION)) !== 'zip') {
            $download_name .= '.zip';
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $download_name . '"; filename*=UTF-8\'\'' . rawurlencode($download_name));
        header('Content-Length: '.filesize($path));
        header('X-Content-Type-Options: nosniff');
        require_once ABSPATH . 'wp-admin/includes/file.php';
        global $wp_filesystem;
        WP_Filesystem();
        $zip_data = $wp_filesystem ? $wp_filesystem->get_contents($path) : false;
        if($zip_data===false) throw new Exception('Het gemaakte backupbestand kan niet worden gelezen.');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary ZIP download data.
        echo $zip_data;
        wp_delete_file($path);
        exit;
    }catch(Exception $e){
        wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=error&detail='.rawurlencode($e->getMessage())));exit;
    }
});

add_action('admin_post_tbpa_restore_backup',function(){
    if(!current_user_can('manage_options')) wp_die('Geen toegang.');
    check_admin_referer('tbpa_restore_backup');
    if ( ! isset($_FILES['tbpa_backup_file']['tmp_name'], $_FILES['tbpa_backup_file']['error']) ) {
        wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=error&detail=Geen geldig backupbestand geselecteerd.')); exit;
    }
    $tbpa_backup_tmp = sanitize_text_field(wp_unslash($_FILES['tbpa_backup_file']['tmp_name']));
    $tbpa_backup_error = absint(wp_unslash($_FILES['tbpa_backup_file']['error']));
    if(empty($tbpa_backup_tmp) || $tbpa_backup_error!==UPLOAD_ERR_OK){
        wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=error&detail=Geen geldig backupbestand geselecteerd.'));exit;
    }
    if(!class_exists('ZipArchive')){
        wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=error&detail=PHP ZipArchive is niet beschikbaar.'));exit;
    }

    $zip=new ZipArchive();
    if($zip->open($tbpa_backup_tmp)!==true){
        wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=error&detail=Backupbestand kan niet worden geopend.'));exit;
    }
    $manifest=json_decode($zip->getFromName('manifest.json'),true);
    if(empty($manifest['product']) || $manifest['product']!=='FloraSelector'){
        $zip->close();
        wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=error&detail=Dit is geen geldige FloraSelector-backup.'));exit;
    }

    $options=json_decode($zip->getFromName('database/options.json'),true);
    if(!is_array($options)){
        $zip->close();
        wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=error&detail=De backup bevat geen geldige databasegegevens.'));exit;
    }

    // Restore options from JSON-native values only. Never deserialize data supplied
    // by an uploaded backup: PHP object deserialization is intentionally prohibited.
    $backup_format=isset($manifest['backup_format']) ? absint($manifest['backup_format']) : 0;
    foreach($options as $name=>$value){
        $name=(string)$name;
        if(strpos($name,'tbpa_')!==0) continue;

        // Format 2 stored raw wp_options strings. Plain strings are safe to restore,
        // but serialized legacy values are rejected rather than deserialized.
        if($backup_format<3 && is_string($value) && is_serialized($value)){
            $zip->close();
            wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=error&detail='.rawurlencode('Deze oudere backup bevat PHP-geserialiseerde instellingen en kan om veiligheidsredenen niet automatisch worden hersteld. Maak met de huidige FloraSelector-versie een nieuwe backup.')));
            exit;
        }

        // JSON can only produce scalar/null/array values. Reject anything else
        // defensively before it reaches the WordPress options API.
        if(!(is_null($value)||is_scalar($value)||is_array($value))) continue;
        update_option($name,$value,false);
    }

    // Restore persistent FloraSelector images. Only known image formats are accepted.
    $imgdir=tbpa_custom_image_dir();
    if(!wp_mkdir_p($imgdir)){
        $zip->close();
        wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=error&detail=Afbeeldingsmap kan niet worden aangemaakt.'));exit;
    }
    $allowed_ext = array('jpg','jpeg','png','webp');
    $allowed_mime = array('image/jpeg','image/png','image/webp');
    require_once ABSPATH . 'wp-admin/includes/file.php';
    global $wp_filesystem; WP_Filesystem();
    for($i=0;$i<$zip->numFiles;$i++){
        $stat=$zip->statIndex($i);
        $name=(string)($stat['name'] ?? '');
        if(strpos($name,'images/')!==0 || substr($name,-1)==='/') continue;
        $rel=ltrim(substr($name,7),'/');
        if($rel==='' || strpos($rel,'..')!==false || preg_match('#[\/]#', $rel)) continue;
        $base=sanitize_file_name(basename($rel));
        $ext=strtolower(pathinfo($base,PATHINFO_EXTENSION));
        if(!$base || !in_array($ext,$allowed_ext,true)) continue;
        $data=$zip->getFromIndex($i);
        if($data===false || strlen($data)>10*1024*1024) continue;
        $tmp=wp_tempnam($base);
        if(!$tmp) continue;
        if($wp_filesystem) $wp_filesystem->put_contents($tmp,$data,FS_CHMOD_FILE);
        $check=wp_check_filetype_and_ext($tmp,$base);
        $mime=(string)($check['type'] ?? '');
        if(!in_array($mime,$allowed_mime,true)){ wp_delete_file($tmp); continue; }
        $target=trailingslashit($imgdir).$base;
        if($wp_filesystem) $wp_filesystem->move($tmp,$target,true); else wp_delete_file($tmp);
    }
    $zip->close();


    wp_safe_redirect(admin_url('admin.php?page=tbpa-backup&tbpa_backup_msg=restored'));exit;
});

function tbpa_premium_info_page(){
    if(!current_user_can('manage_options')) return;
    $lang=tbpa_current_language('admin');
    $txt=tbpa_translation_data('free-info-i18n');
    $t=$txt[$lang]??$txt['en'];
    ?>
    <div class="wrap">
      <h1><?php echo esc_html($t['title']); ?></h1>
      <p><strong><?php echo esc_html($t['intro']); ?></strong></p>
      <div style="max-width:1100px;display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px;margin:22px 0;">
        <div class="card" style="max-width:none"><h2>FloraSelector <?php echo esc_html($t['free']); ?></h2><ul style="list-style:disc;padding-left:20px"><li><?php echo esc_html($t['core']); ?></li><li><?php echo esc_html($t['countries']); ?></li><li><?php echo esc_html($t['custom']); ?></li><li><?php echo esc_html($t['addons']); ?></li><li><?php echo esc_html($t['languages']); ?></li><li><?php echo esc_html($t['csv_no']); ?></li><li><?php echo esc_html($t['shops_no']); ?></li><li><?php echo esc_html($t['projects_no']); ?></li><li><?php echo esc_html($t['pdf_no']); ?></li></ul></div>
        <div class="card" style="max-width:none"><h2>FloraSelector <?php echo esc_html($t['affiliate']); ?></h2><ul style="list-style:disc;padding-left:20px"><li><?php echo esc_html($t['core']); ?></li><li><?php echo esc_html($t['countries']); ?></li><li><?php echo esc_html($t['custom']); ?></li><li><?php echo esc_html($t['addons']); ?></li><li><?php echo esc_html($t['languages']); ?></li><li><?php echo esc_html($t['csv_yes']); ?></li><li><?php echo esc_html($t['shops2']); ?></li><li><?php echo esc_html($t['pdf_no']); ?></li><li><?php echo esc_html($t['license']); ?></li></ul></div>
        <div class="card" style="max-width:none"><h2>FloraSelector <?php echo esc_html($t['pro']); ?></h2><ul style="list-style:disc;padding-left:20px"><li><?php echo esc_html($t['core']); ?></li><li><?php echo esc_html($t['countries']); ?></li><li><?php echo esc_html($t['custom']); ?></li><li><?php echo esc_html($t['addons']); ?></li><li><?php echo esc_html($t['languages']); ?></li><li><?php echo esc_html($t['csv_yes']); ?></li><li><?php echo esc_html($t['shops5']); ?></li><li><?php echo esc_html($t['projects10']); ?></li><li><?php echo esc_html($t['pdf_yes']); ?></li><li><?php echo esc_html($t['pdf_logo']); ?></li><li><?php echo esc_html($t['license']); ?></li></ul></div>
      </div>
      <p><?php echo esc_html($t['note']); ?></p>
      <p><a class="button button-primary" href="https://floraselector.com/" target="_blank" rel="noopener noreferrer"><?php echo esc_html($t['more']); ?></a></p>
    </div>
    <?php
}

function tbpa_admin_menu() {
    add_menu_page(
        'Tuin & Balkon Plantenadviseur',
        'FloraSelector',
        'manage_options',
        'tbpa-selector',
        'tbpa_selector_page',
        'dashicons-palmtree',
        65
    );
    add_submenu_page('tbpa-selector','Afbeeldingen Repository','1. Afbeeldingen importeren','manage_options','tbpa-image-repository','tbpa_floraselector_integrated_repository_page');
    add_submenu_page('tbpa-selector',"Pagina's maken","2. Pagina's maken",'manage_options','tbpa-pages','tbpa_pages_page');
    add_submenu_page('tbpa-selector','Planten database','Planten','manage_options','tbpa-plants','tbpa_plants_page');
    add_submenu_page('tbpa-selector','Affiliate & Pro','Affiliate & Pro','manage_options','tbpa-premium-info','tbpa_premium_info_page');
    add_submenu_page('tbpa-selector',tbpa_t('language_settings','admin'),tbpa_t('language_settings','admin'),'manage_options','tbpa-language','tbpa_language_settings_page');
add_submenu_page('tbpa-selector','Klimaat / postcodes','Klimaat / postcodes','manage_options','tbpa-climate-import','tbpa_climate_import_page');
    add_submenu_page('tbpa-selector','Klimaatdata planten','Klimaatdata planten','manage_options','tbpa-climate-manager','tbpa_climate_manager_page');
    add_submenu_page('tbpa-selector','Klimaat technische controle','Technische controle','manage_options','tbpa-climate-diagnostics','tbpa_climate_diagnostics_page');
}

add_action('admin_post_tbpa_save_custom_plant', function() {
    if (!current_user_can('manage_options')) wp_die('Geen toegang.');
    check_admin_referer('tbpa_save_custom_plant');

    $name=sanitize_text_field(wp_unslash($_POST['name']??''));
    if ($name==='') wp_die('Plantnaam is verplicht.');

    $custom=tbpa_get_custom_plants();
    $id=sanitize_key($_POST['plant_id']??'');
    if ($id==='') $id='custom_'.wp_generate_uuid4();

    $existing=array();
    foreach($custom as $old) {
        if (($old['id']??'')===$id) { $existing=$old; break; }
    }

    $plant=array(
        'id'=>$id,
        'name'=>$name,
        'latin_name'=>sanitize_text_field(wp_unslash($_POST['latin_name']??'')),
        'type'=>sanitize_text_field(wp_unslash($_POST['type']??'')),
        'description'=>sanitize_textarea_field(wp_unslash($_POST['description']??'')),
        'sun'=>sanitize_text_field(wp_unslash($_POST['sun']??'')),
        'water'=>sanitize_text_field(wp_unslash($_POST['water']??'')),
        'height'=>sanitize_text_field(wp_unslash($_POST['height']??'')),
        'width'=>sanitize_text_field(wp_unslash($_POST['width']??'')),
        'plant_distance'=>sanitize_text_field(wp_unslash($_POST['plant_distance']??'')),
        'maintenance'=>sanitize_text_field(wp_unslash($_POST['maintenance']??'')),
        'flowering'=>sanitize_text_field(wp_unslash($_POST['flowering']??'')),
        'available_seasons'=>sanitize_text_field(wp_unslash($_POST['available_seasons']??'')),
        'winter_hardy'=>sanitize_text_field(wp_unslash($_POST['winter_hardy']??'')),
        'balcony'=>!empty($_POST['balcony']) ? 1 : 0,
        'pot'=>!empty($_POST['pot']) ? 1 : 0,
        'full_ground'=>!empty($_POST['full_ground']) ? 1 : 0,
        'bee_friendly'=>!empty($_POST['bee_friendly']) ? 1 : 0,
        'butterfly_friendly'=>!empty($_POST['butterfly_friendly']) ? 1 : 0,
        'evergreen'=>!empty($_POST['evergreen']) ? 1 : 0,
        'pet_safe'=>!empty($_POST['pet_safe']) ? 1 : 0,
        'image_file'=>$existing['image_file']??'',
        'source'=>'custom'
    );

    // Optional image from Media Library or local upload.
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $media_id=absint($_POST['media_attachment_id']??0);
    $source_path=''; $source_name=''; $source_type='';

    if($media_id){
        $had_custom_image=!empty($existing['image_attachment_id']) || !empty($existing['image_file']) || !empty($existing['image_url']) || !empty($existing['image']);
        // Store the selected Media Library attachment as the source instead of
        // copying it into the FloraSelector folder. This makes replacing an
        // image deterministic and avoids stale duplicate files.
        $source_path=get_attached_file($media_id);
        $source_type=get_post_mime_type($media_id);
        if(!$source_path || !file_exists($source_path) || !wp_attachment_is_image($media_id) || !in_array($source_type,array('image/jpeg','image/png','image/webp'),true)){
            wp_safe_redirect(admin_url('admin.php?page=tbpa-custom-plants&tbpa_msg=image_error')); exit;
        }

        if(!empty($existing['image_file'])){
            $old=trailingslashit(tbpa_custom_image_dir()).sanitize_file_name($existing['image_file']);
            if(file_exists($old)) wp_delete_file($old);
        }
        $plant['image_attachment_id']=$media_id;
        $plant['image_file']='';
        $plant['image']=wp_get_attachment_image_url($media_id,'full') ?: '';
        $plant['image_url']=$plant['image'];
        $plant['image_source']='custom';
        $plant['image_credit']=sanitize_text_field(wp_unslash($_POST['image_credit']??''));
    } elseif ( isset($_FILES['plant_image']['tmp_name'], $_FILES['plant_image']['error']) && ! empty($_FILES['plant_image']['tmp_name']) && absint(wp_unslash($_FILES['plant_image']['error'])) === UPLOAD_ERR_OK ) {
        $had_custom_image=!empty($existing['image_attachment_id']) || !empty($existing['image_file']) || !empty($existing['image_url']) || !empty($existing['image']);
        $source_path = sanitize_text_field(wp_unslash($_FILES['plant_image']['tmp_name']));
        $source_name = isset($_FILES['plant_image']['name']) ? sanitize_file_name(wp_unslash($_FILES['plant_image']['name'])) : '';
        $check=wp_check_filetype_and_ext($source_path,$source_name);
        $source_type=$check['type']??'';
        if(!in_array($source_type,array('image/jpeg','image/png','image/webp'),true)){
            wp_safe_redirect(admin_url('admin.php?page=tbpa-custom-plants&tbpa_msg=image_error')); exit;
        }

        $dir=tbpa_custom_image_dir();
        if(!wp_mkdir_p($dir)){
            wp_safe_redirect(admin_url('admin.php?page=tbpa-custom-plants&tbpa_msg=image_error')); exit;
        }
        $ext=strtolower(pathinfo($source_name,PATHINFO_EXTENSION));
        if($ext==='jpeg') $ext='jpg';
        $safe=sanitize_file_name($name).'-'.wp_generate_password(8,false,false).'.'.$ext;
        $target=trailingslashit($dir).$safe;
        if(!@copy($source_path,$target)){
            $data=@file_get_contents($source_path);
            if($data===false || tbpa_safe_put_contents($target,$data)===false){
                wp_safe_redirect(admin_url('admin.php?page=tbpa-custom-plants&tbpa_msg=image_error')); exit;
            }
        }
        if(!empty($existing['image_file'])){
            $old=trailingslashit($dir).sanitize_file_name($existing['image_file']);
            if($old!==$target && file_exists($old)) wp_delete_file($old);
        }
        $plant['image_attachment_id']=0;
        $plant['image_file']=$safe;
        $plant['image']=tbpa_custom_image_url().rawurlencode($safe);
        $plant['image_url']=$plant['image'];
        $plant['image_source']='custom';
        $plant['image_credit']=sanitize_text_field(wp_unslash($_POST['image_credit']??''));
    } else {
        $plant['image_attachment_id']=absint($existing['image_attachment_id']??0);
        $plant['image_file']=$existing['image_file']??'';
        $plant['image']=$existing['image']??'';
        $plant['image_url']=$existing['image_url']??$plant['image'];
        $plant['image_source']=$existing['image_source']??'';
        $plant['image_credit']=$existing['image_credit']??'';
    }

    $found=false;
    foreach($custom as $k=>$old) {
        if (($old['id']??'')===$id) { $custom[$k]=$plant; $found=true; break; }
    }
    if(!$found) $custom[]=$plant;
    tbpa_save_custom_plants($custom);
    wp_safe_redirect(admin_url('admin.php?page=tbpa-custom-plants&tbpa_msg=saved')); exit;
});

add_action('admin_post_tbpa_delete_custom_plant', function() {
    if (!current_user_can('manage_options')) wp_die('Geen toegang.');
    check_admin_referer('tbpa_delete_custom_plant');
    $id=sanitize_text_field(wp_unslash($_GET['id']??''));
    $custom=array_values(array_filter(tbpa_get_custom_plants(),function($p)use($id){return ($p['id']??'')!==$id;}));
    tbpa_save_custom_plants($custom);
    wp_safe_redirect(admin_url('admin.php?page=tbpa-custom-plants&tbpa_msg=deleted')); exit;
});
add_action('admin_menu', function() {
    add_submenu_page('tbpa-selector','Eigen planten','Eigen planten','manage_options','tbpa-custom-plants','tbpa_custom_plants_page');
}, 98);
function tbpa_custom_plants_page() {
    if (!current_user_can('manage_options')) return;
    $custom=tbpa_get_custom_plants();
    $msg = sanitize_text_field((string) filter_input(INPUT_GET, 'tbpa_msg', FILTER_UNSAFE_RAW));
    $edit_id = sanitize_text_field((string) filter_input(INPUT_GET, 'edit', FILTER_UNSAFE_RAW));
    $edit=array();
    foreach($custom as $p){ if(($p['id']??'')===$edit_id){$edit=$p;break;} }

    $types=array('vaste plant','groente','kruid','struik','boom','bol/gewas','eenjarige','fruit','klimplant','gras','varens','sierplant');
    $sun=array('volle zon','halfschaduw','schaduw','zon/halfschaduw');
    $water=array('laag','gemiddeld','hoog');
    $maintenance=array('laag','gemiddeld','hoog');
    $winter=array('niet winterhard','matig winterhard','winterhard','zeer winterhard');
    $available_seasons=array(
        'winter'=>'Winter (december - februari)',
        'spring'=>'Voorjaar (maart - mei)',
        'summer'=>'Zomer (juni - augustus)',
        'autumn'=>'Najaar (september - november)',
        'multiple'=>'Meerdere seizoenen'
    );
    ?>
    <div class="wrap">
      <h1>FloraSelector – Eigen planten</h1>
      <?php if($msg==='saved'): ?><div class="notice notice-success"><p>Plant opgeslagen.</p></div><?php endif; ?>
      <?php if($msg==='deleted'): ?><div class="notice notice-success"><p>Plant verwijderd.</p></div><?php endif; ?>
      <?php if($msg==='image_error'): ?><div class="notice notice-error"><p>De afbeelding kon niet worden opgeslagen. Gebruik JPG, PNG of WebP.</p></div><?php endif; ?>
      <p>Eigen planten worden afzonderlijk opgeslagen en blijven behouden bij plugin-updates.</p>

      <h2><?php echo $edit ? 'Plant bewerken' : 'Plant toevoegen'; ?></h2>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" style="max-width:1000px">
        <?php wp_nonce_field('tbpa_save_custom_plant'); ?>
        <input type="hidden" name="action" value="tbpa_save_custom_plant">
        <input type="hidden" name="plant_id" value="<?php echo esc_attr($edit['id']??''); ?>">
        <table class="form-table">
          <tr><th>Plantnaam *</th><td><input class="regular-text" name="name" required value="<?php echo esc_attr($edit['name']??''); ?>"></td></tr>
          <tr><th>Latijnse naam</th><td><input class="regular-text" name="latin_name" value="<?php echo esc_attr($edit['latin_name']??''); ?>"></td></tr>
          <tr><th>Type</th><td><select class="regular-text" name="type"><option value="">— Kies —</option><?php foreach($types as $v): ?><option value="<?php echo esc_attr($v); ?>" <?php selected('type',$v); ?>><?php echo esc_html(tbpa_admin_custom_option_label('type',$v)); ?></option><?php endforeach; ?></select></td></tr>
          <tr><th>Omschrijving</th><td><textarea class="large-text" rows="4" name="description"><?php echo esc_textarea($edit['description']??''); ?></textarea></td></tr>
          <tr><th>Zon / licht</th><td><select class="regular-text" name="sun"><option value="">— Kies —</option><?php foreach($sun as $v): ?><option value="<?php echo esc_attr($v); ?>" <?php selected('sun',$v); ?>><?php echo esc_html(tbpa_admin_custom_option_label('sun',$v)); ?></option><?php endforeach; ?></select></td></tr>
          <tr><th>Waterbehoefte</th><td><select class="regular-text" name="water"><option value="">— Kies —</option><?php foreach($water as $v): ?><option value="<?php echo esc_attr($v); ?>" <?php selected('water',$v); ?>><?php echo esc_html(tbpa_admin_custom_option_label('water',$v)); ?></option><?php endforeach; ?></select></td></tr>
          <tr><th>Hoogte</th><td><input class="regular-text" name="height" value="<?php echo esc_attr($edit['height']??''); ?>" placeholder="bijv. 80 cm"></td></tr>
          <tr><th>Breedte</th><td><input class="regular-text" name="width" value="<?php echo esc_attr($edit['width']??''); ?>" placeholder="bijv. 50 cm"></td></tr>
          <tr><th>Plantafstand</th><td><input class="regular-text" name="plant_distance" value="<?php echo esc_attr($edit['plant_distance']??''); ?>" placeholder="bijv. 30 cm"></td></tr>
          <tr><th>Onderhoud</th><td><select class="regular-text" name="maintenance"><option value="">— Kies —</option><?php foreach($maintenance as $v): ?><option value="<?php echo esc_attr($v); ?>" <?php selected('maintenance',$v); ?>><?php echo esc_html(tbpa_admin_custom_option_label('maintenance',$v)); ?></option><?php endforeach; ?></select></td></tr>
          <tr><th>Bloeitijd / oogsttijd</th><td><input class="regular-text" name="flowering" value="<?php echo esc_attr($edit['flowering']??''); ?>"></td></tr>
          <tr><th>Beschikbare seizoenen</th><td><select class="regular-text" name="available_seasons"><option value="">— Kies —</option><?php foreach($available_seasons as $v=>$label): ?><option value="<?php echo esc_attr($v); ?>" <?php selected('available_seasons',$v); ?>><?php echo esc_html(tbpa_admin_custom_option_label('available_seasons',$v)); ?></option><?php endforeach; ?></select></td></tr>
          <tr><th>Winterhardheid</th><td><select class="regular-text" name="winter_hardy"><option value="">— Kies —</option><?php foreach($winter as $v): ?><option value="<?php echo esc_attr($v); ?>" <?php selected('winter_hardy',$v); ?>><?php echo esc_html(tbpa_admin_custom_option_label('winter_hardy',$v)); ?></option><?php endforeach; ?></select></td></tr>
          <tr><th>Geschikt voor</th><td>
            <label><input type="checkbox" name="balcony" <?php checked(!empty($edit['balcony']),true); ?>> Balkon</label>&nbsp;
            <label><input type="checkbox" name="pot" <?php checked(!empty($edit['pot']),true); ?>> Pot</label>&nbsp;
            <label><input type="checkbox" name="full_ground" <?php checked(!empty($edit['full_ground']),true); ?>> Volle grond</label>&nbsp;
            <label><input type="checkbox" name="bee_friendly" <?php checked(!empty($edit['bee_friendly']),true); ?>> Bijvriendelijk</label>&nbsp;
            <label><input type="checkbox" name="butterfly_friendly" <?php checked(!empty($edit['butterfly_friendly']),true); ?>> Vlindervriendelijk</label>&nbsp;
            <label><input type="checkbox" name="evergreen" <?php checked(!empty($edit['evergreen']),true); ?>> Wintergroen</label>&nbsp;
            <label><input type="checkbox" name="pet_safe" <?php checked(!empty($edit['pet_safe']),true); ?>> Huisdiervriendelijk</label>
          </td></tr>
          <tr><th>Afbeelding</th><td>
            <?php $edit_image_url = !empty($edit['image_attachment_id']) ? wp_get_attachment_image_url(absint($edit['image_attachment_id']), 'medium') : ''; if(!$edit_image_url && !empty($edit['image_file'])) $edit_image_url = tbpa_custom_image_url().rawurlencode($edit['image_file']); if($edit_image_url): ?><img src="<?php echo esc_url($edit_image_url); ?>" style="max-width:180px;max-height:130px;display:block;margin-bottom:8px"><?php endif; ?>
            <input type="file" name="plant_image" accept=".jpg,.jpeg,.png,.webp">
            <button type="button" class="button tbpa-custom-plant-media">Kies uit mediabibliotheek</button>
            <input type="hidden" name="media_attachment_id" class="tbpa-custom-media-id" value="">
            <div class="tbpa-custom-media-preview" style="margin-top:8px"></div>
            <input class="regular-text" name="image_credit" placeholder="Optionele fotocredit" value="<?php echo esc_attr($edit['image_credit']??''); ?>">
          </td></tr>
        </table>
        <p><button class="button button-primary"><?php echo $edit ? 'Wijzigingen opslaan' : 'Plant opslaan'; ?></button>
        <?php if($edit): ?><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=tbpa-custom-plants')); ?>">Annuleren</a><?php endif; ?></p>
      </form>

      <hr><h2>Eigen planten</h2>
      <?php if(empty($custom)): ?><p>Nog geen eigen planten toegevoegd.</p><?php else: ?>
      <table class="widefat striped"><thead><tr><th>Afbeelding</th><th>Plant</th><th>Latijnse naam</th><th>Type</th><th>Actie</th></tr></thead><tbody>
      <?php foreach($custom as $p): ?>
        <tr>
          <td><?php $custom_preview_url = !empty($p['image_attachment_id']) ? wp_get_attachment_image_url(absint($p['image_attachment_id']), 'thumbnail') : ''; if(!$custom_preview_url && !empty($p['image_file'])) $custom_preview_url = tbpa_custom_image_url().rawurlencode($p['image_file']); if($custom_preview_url): ?><img src="<?php echo esc_url($custom_preview_url); ?>" style="width:55px;height:55px;object-fit:cover"><?php endif; ?></td>
          <td><strong><?php echo tbpa_admin_plant_name($p); ?></strong></td>
          <td><?php echo esc_html($p['latin_name']??''); ?></td>
          <td><?php echo esc_html($p['type']??''); ?></td>
          <td>
            <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=tbpa-custom-plants&edit='.rawurlencode($p['id']??''))); ?>">Bewerken</a>
            <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=tbpa_delete_custom_plant&id='.rawurlencode($p['id']??'')),'tbpa_delete_custom_plant')); ?>" onclick="<?php echo esc_attr('return confirm(' . wp_json_encode(tbpa_admin_translate_text('Deze eigen plant verwijderen?')) . ');'); ?>">Verwijderen</a>
          </td>
        </tr>
      <?php endforeach; ?></tbody></table>
      <?php endif; ?>
    </div>
    <?php
}

add_action('admin_menu', function () {
    // Plant import remains available for manual use, but is intentionally hidden
    // from the FloraSelector navigation. Keep legacy import URLs functional.
}, 998);

add_action('admin_menu', 'tbpa_admin_menu');
add_action('admin_menu', function () {
    remove_submenu_page('tbpa-selector', 'tbpa-selector');
    // Never show the optional plant importer in the main navigation.
    foreach (array('tbpa-import','tbpa-import-plants','tbpa-plants-import') as $legacy_slug) {
        remove_submenu_page('tbpa-selector', $legacy_slug);
    }
}, 9999);



add_action('admin_post_tbpa_custom_image_upload', function() {
    if (!current_user_can('manage_options')) {
        wp_die('Je hebt geen rechten om afbeeldingen te beheren.');
    }
    check_admin_referer('tbpa_custom_image_upload');

    $name = isset($_POST['plant_name']) ? sanitize_text_field(wp_unslash($_POST['plant_name'])) : '';
    $back = admin_url('admin.php?page=tbpa-images');

    // A custom plant has its own image record. Image Manager must update the
    // same custom-plant record instead of creating a separate generic image
    // entry keyed only by name. This keeps "Eigen planten" and
    // "Afbeeldingen beheren" in sync.
    $custom_plants = tbpa_get_custom_plants();
    $custom_key = strtolower(trim($name));
    $custom_index = -1;
    foreach ($custom_plants as $idx => $cp) {
        if (is_array($cp) && strtolower(trim((string)($cp['name'] ?? ''))) === $custom_key) {
            $custom_index = $idx;
            break;
        }
    }
    $is_custom_plant = ($custom_index >= 0);

    $had_custom_image=tbpa_plant_has_custom_image($name);

    if ($name === '') {
        wp_safe_redirect(add_query_arg('tbpa_msg','missing_name',$back)); exit;
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';

    $media_id = absint($_POST['media_attachment_id'] ?? 0);
    $file = null;
    $source_media = false;

    if ($media_id) {
        $media_path = get_attached_file($media_id);
        $media_type = get_post_mime_type($media_id);
        $allowed_media = array('image/jpeg','image/png','image/webp');
        if (!$media_path || !file_exists($media_path) || !in_array($media_type,$allowed_media,true)) {
            wp_safe_redirect(add_query_arg(array('tbpa_msg'=>'type_error','tbpa_detail'=>'De gekozen mediabibliotheekafbeelding is ongeldig. Gebruik JPG, PNG of WebP.'),$back)); exit;
        }
        $file = array(
            'name'=>basename($media_path),
            'tmp_name'=>$media_path,
            'error'=>UPLOAD_ERR_OK,
            'size'=>filesize($media_path),
            'type'=>$media_type
        );
        $source_media = true;
    } elseif (!empty($_FILES['plant_image']) && isset($_FILES['plant_image']['error'])) {
        $file = array(
            'name'     => isset($_FILES['plant_image']['name']) ? sanitize_file_name(wp_unslash($_FILES['plant_image']['name'])) : '',
            'type'     => isset($_FILES['plant_image']['type']) ? sanitize_mime_type(wp_unslash($_FILES['plant_image']['type'])) : '',
            'tmp_name' => isset($_FILES['plant_image']['tmp_name']) ? sanitize_text_field(wp_unslash($_FILES['plant_image']['tmp_name'])) : '',
            'error'    => isset($_FILES['plant_image']['error']) ? absint(wp_unslash($_FILES['plant_image']['error'])) : UPLOAD_ERR_NO_FILE,
            'size'     => isset($_FILES['plant_image']['size']) ? absint(wp_unslash($_FILES['plant_image']['size'])) : 0,
        );
    } else {
        wp_safe_redirect(add_query_arg('tbpa_msg','no_file',$back)); exit;
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        $codes = array(
            UPLOAD_ERR_INI_SIZE=>'De afbeelding is te groot voor de serverinstellingen.',
            UPLOAD_ERR_FORM_SIZE=>'De afbeelding is te groot.',
            UPLOAD_ERR_PARTIAL=>'De upload is niet volledig uitgevoerd.',
            UPLOAD_ERR_NO_FILE=>'Geen afbeelding geselecteerd.',
            UPLOAD_ERR_NO_TMP_DIR=>'De tijdelijke uploadmap ontbreekt.',
            UPLOAD_ERR_CANT_WRITE=>'De server kon de afbeelding niet opslaan.',
            UPLOAD_ERR_EXTENSION=>'De upload werd door een serverextensie geblokkeerd.'
        );
        $msg = $codes[(int)$file['error']] ?? 'De afbeelding kon niet worden geüpload.';
        wp_safe_redirect(add_query_arg(array('tbpa_msg'=>'upload_error','tbpa_detail'=>$msg),$back)); exit;
    }

    $ext = strtolower(pathinfo(sanitize_file_name($file['name']), PATHINFO_EXTENSION));
    $allowed = array('jpg','jpeg','png','webp');
    if (!in_array($ext,$allowed,true)) {
        wp_safe_redirect(add_query_arg(array('tbpa_msg'=>'type_error','tbpa_detail'=>'Alleen JPG, JPEG, PNG en WebP zijn toegestaan.'),$back)); exit;
    }

    $dir = tbpa_custom_image_dir();
    if (!wp_mkdir_p($dir)) {
        wp_safe_redirect(add_query_arg(array('tbpa_msg'=>'save_error','tbpa_detail'=>'De map wp-content/uploads/floraselector is niet schrijfbaar.'),$back)); exit;
    }

    $safe = sanitize_file_name($name) . '-' . wp_generate_password(8,false,false) . '.' . $ext;
    $target = trailingslashit($dir) . $safe;

    $check = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
    if (empty($check['ext']) || empty($check['type'])) {
        wp_safe_redirect(add_query_arg(array('tbpa_msg'=>'type_error','tbpa_detail'=>'WordPress kon het bestandstype niet valideren.'),$back)); exit;
    }

    if ($source_media) {
        // A Media Library selection is already a managed WordPress attachment.
        // Keep the attachment ID on the plant instead of copying the file.
    } else {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        global $wp_filesystem;
        WP_Filesystem();
        if (!$wp_filesystem || !$wp_filesystem->move($file['tmp_name'], $target, true)) {
            wp_safe_redirect(add_query_arg(array('tbpa_msg'=>'save_error','tbpa_detail'=>'De server kon de afbeelding niet opslaan.'),$back)); exit;
        }
    }

    if (!$source_media && (!file_exists($target) || filesize($target) < 100)) {
        wp_delete_file($target);
        wp_safe_redirect(add_query_arg(array('tbpa_msg'=>'save_error','tbpa_detail'=>'Het opgeslagen afbeeldingsbestand kon niet worden gecontroleerd.'),$back)); exit;
    }

    $credit = isset($_POST['credit']) ? sanitize_text_field(wp_unslash($_POST['credit'])) : '';

    if ($is_custom_plant) {
        // Keep the image directly on the custom plant. A Media Library
        // selection remains an attachment; a direct upload is stored in the
        // FloraSelector custom-image directory. Never delete a Media Library
        // attachment when replacing it.
        $cp = $custom_plants[$custom_index];
        if (!empty($cp['image_file'])) {
            $old = trailingslashit($dir) . sanitize_file_name($cp['image_file']);
            if ($old !== $target && file_exists($old)) wp_delete_file($old);
        }
        $cp['image_attachment_id'] = $source_media ? $media_id : 0;
        $cp['image_file'] = $source_media ? '' : $safe;
        $cp['image'] = $source_media ? (wp_get_attachment_image_url($media_id, 'full') ?: '') : tbpa_custom_image_url().rawurlencode($safe);
        $cp['image_url'] = $cp['image'];
        $cp['image_source'] = 'custom';
        $cp['image_credit'] = $credit;
        $custom_plants[$custom_index] = $cp;
        tbpa_save_custom_plants($custom_plants);

        // Remove a stale generic image-manager record for this custom plant.
        $generic = tbpa_get_custom_images();
        $gkey = strtolower(trim($name));
        if (!empty($generic[$gkey]['file'])) {
            $old = trailingslashit($dir) . sanitize_file_name($generic[$gkey]['file']);
            if (file_exists($old) && $old !== $target) wp_delete_file($old);
        }
        unset($generic[$gkey]);
        update_option('tbpa_custom_images', $generic, false);
    } else {
        // Built-in plants keep the existing generic custom-image store.
        $custom = tbpa_get_custom_images();
        $key = strtolower(trim($name));
        if (!empty($custom[$key]['file'])) {
            $old = trailingslashit($dir) . sanitize_file_name($custom[$key]['file']);
            if ($old !== $target && file_exists($old)) wp_delete_file($old);
        }
        $custom[$key] = array(
            'file'=>$safe,
            'url'=>tbpa_custom_image_url().rawurlencode($safe),
            'source'=>$source_media ? 'media_library' : 'custom',
            'media_id'=>$source_media ? $media_id : 0,
            'credit'=>$credit,
            'updated'=>current_time('mysql')
        );
        update_option('tbpa_custom_images',$custom,false);
    }
    wp_safe_redirect(add_query_arg('tbpa_msg','saved',$back)); exit;
});

add_action('admin_post_tbpa_custom_image_delete', function() {
    if (!current_user_can('manage_options')) wp_die('Geen toegang.');
    check_admin_referer('tbpa_custom_image_delete');
    $name = isset($_GET['plant_name']) ? sanitize_text_field(wp_unslash($_GET['plant_name'])) : '';
    $key = strtolower(trim($name));

    // Delete the image from the actual custom plant record when this is an
    // Eigen plant. Do not delete a Media Library attachment owned by WP.
    $custom_plants = tbpa_get_custom_plants();
    $found_custom = false;
    foreach ($custom_plants as $idx => $cp) {
        if (!is_array($cp) || strtolower(trim((string)($cp['name'] ?? ''))) !== $key) continue;
        if (!empty($cp['image_file'])) {
            $file = tbpa_custom_image_dir() . sanitize_file_name($cp['image_file']);
            if (file_exists($file)) wp_delete_file($file);
        }
        $custom_plants[$idx]['image_attachment_id'] = 0;
        $custom_plants[$idx]['image_file'] = '';
        $custom_plants[$idx]['image'] = '';
        $custom_plants[$idx]['image_url'] = '';
        $custom_plants[$idx]['image_source'] = '';
        $custom_plants[$idx]['image_credit'] = '';
        $found_custom = true;
        break;
    }
    if ($found_custom) {
        tbpa_save_custom_plants($custom_plants);
    } else {
        $custom = tbpa_get_custom_images();
        if (!empty($custom[$key]['file'])) {
            $file=tbpa_custom_image_dir().sanitize_file_name($custom[$key]['file']);
            if (file_exists($file)) wp_delete_file($file);
        }
        unset($custom[$key]);
        update_option('tbpa_custom_images',$custom,false);
    }
    wp_safe_redirect(admin_url('admin.php?page=tbpa-images&tbpa_msg=deleted')); exit;
});
add_action('admin_menu', function() {
    add_submenu_page('tbpa-selector','Afbeeldingen beheren','Afbeeldingen beheren','manage_options','tbpa-images','tbpa_images_admin_page');
    add_submenu_page('tbpa-selector','Backup & Restore','Backup & Restore','manage_options','tbpa-backup','tbpa_backup_page');
}, 99);
function tbpa_images_admin_page() {
    if (!current_user_can('manage_options')) return;
    $plants=tbpa_get_plants();
    // Include custom plants in the image manager as well. Their images are
    // stored in the FloraSelector uploads directory, not in the bundled map.
    $custom_plants = tbpa_get_custom_plants();
    $existing_names = array();
    foreach ($plants as $ep) {
        if (is_array($ep) && !empty($ep['name'])) {
            $existing_names[strtolower(trim((string)$ep['name']))] = true;
        }
    }
    foreach ($custom_plants as $cp) {
        if (!is_array($cp) || empty($cp['name'])) continue;
        $ckey = strtolower(trim((string)$cp['name']));
        if ($ckey !== '' && !isset($existing_names[$ckey])) {
            $cp['_tbpa_custom'] = true;
            $plants[] = $cp;
            $existing_names[$ckey] = true;
        }
    }
    // Display the image manager alphabetically by plant name.
    usort($plants, function($a, $b) {
        $a_name = remove_accents(wp_strip_all_tags((string)($a['name'] ?? '')));
        $b_name = remove_accents(wp_strip_all_tags((string)($b['name'] ?? '')));
        return strnatcasecmp($a_name, $b_name);
    });
    $custom=tbpa_get_custom_images();
    $msg = sanitize_text_field((string) filter_input(INPUT_GET, 'tbpa_msg', FILTER_UNSAFE_RAW));
    $detail = sanitize_text_field((string) filter_input(INPUT_GET, 'tbpa_detail', FILTER_UNSAFE_RAW));
    ?>
    <div class="wrap">
      <h1>FloraSelector – Afbeeldingen beheren</h1>
      <p>Bekijk de standaardafbeelding en een eventuele eigen afbeelding naast elkaar. Bij een <strong>eigen plant</strong> wordt de afbeelding rechtstreeks aan die eigen plant gekoppeld; wijzigen via deze pagina en via <strong>Eigen planten</strong> blijft daardoor gesynchroniseerd.</p>
      <?php if($msg==='saved'): ?><div class="notice notice-success"><p>Afbeelding opgeslagen.</p></div><?php endif; ?>
      <?php if($msg==='deleted'): ?><div class="notice notice-success"><p>Eigen afbeelding verwijderd. De standaardafbeelding wordt weer gebruikt.</p></div><?php endif; ?>
      <?php if($msg==='missing_name'): ?><div class="notice notice-error"><p>Plantnaam ontbreekt.</p></div><?php endif; ?>
      <?php if($msg==='no_file'): ?><div class="notice notice-error"><p>Geen afbeelding geselecteerd.</p></div><?php endif; ?>
      <?php if($msg==='upload_error'): ?><div class="notice notice-error"><p><?php echo esc_html($detail !== '' ? $detail : 'De upload is mislukt.'); ?></p></div><?php endif; ?>
      <?php $image_limit=tbpa_license_limit('custom_image_limit'); ?>
      <?php if($msg==='type_error'): ?><div class="notice notice-error"><p><?php echo esc_html($detail !== '' ? $detail : 'Ongeldig bestandstype.'); ?></p></div><?php endif; ?>
      <?php if($msg==='save_error'): ?><div class="notice notice-error"><p><?php echo esc_html($detail !== '' ? $detail : 'De afbeelding kon niet worden opgeslagen.'); ?></p></div><?php endif; ?><div class="tbpa-image-search">
        <label for="tbpa-image-search-input">Zoek plant</label>
        <input type="search" id="tbpa-image-search-input" placeholder="Typ een plantnaam..." autocomplete="off" aria-controls="tbpa-image-grid">
        <p class="tbpa-image-search-note">De planten worden alfabetisch weergegeven. Zoeken filtert direct de lijst.</p>
      </div>

      <div class="tbpa-image-grid" id="tbpa-image-grid">
      <?php foreach($plants as $p):
          $name=(string)$p['name']; $key=strtolower(trim($name));
          $is_custom_plant = !empty($p['_tbpa_custom']) || (($p['source'] ?? '') === 'custom');
          $standard_file = $is_custom_plant ? '' : tbpa_master_image_file($p);
          if($standard_file==='') $standard_file = (!$is_custom_plant && !empty($p['image_file'])) ? sanitize_file_name($p['image_file']) : '';
          $standard_url = !$is_custom_plant ? tbpa_master_image_url($p) : '';
          $custom_plant_file = $is_custom_plant && !empty($p['image_file']) ? sanitize_file_name($p['image_file']) : '';
          $custom_plant_attachment = $is_custom_plant ? absint($p['image_attachment_id'] ?? 0) : 0;
          $custom_plant_url = $custom_plant_attachment ? wp_get_attachment_image_url($custom_plant_attachment, 'full') : '';
          if (!$custom_plant_url && $custom_plant_file) $custom_plant_url = tbpa_custom_image_url().rawurlencode($custom_plant_file);
          $custom_record = $custom[$key]??array();
          if ($custom_plant_url) {
              $custom_record = array('file'=>$custom_plant_file, 'url'=>$custom_plant_url, 'credit'=>$p['image_credit']??'');
          }
          $c = $custom_record;
      ?>
        <div class="tbpa-image-card" data-plant-search="<?php echo esc_attr(strtolower(remove_accents(tbpa_localize_plant($p,tbpa_current_language('admin'))['name'] . ' ' . $name . ' ' . ($p['latin_name'] ?? '')))); ?>">
          <h2><?php echo tbpa_admin_plant_name($p); ?></h2>
          <div class="tbpa-image-columns">
            <div class="tbpa-image-box">
              <strong>Standaardafbeelding</strong>
              <?php if($standard_url): ?>
                <img class="tbpa-image-preview" src="<?php echo esc_url($standard_url); ?>" alt="<?php echo esc_attr($name); ?>">
                <div class="tbpa-image-status"><?php echo esc_html($standard_file); ?></div>
              <?php else: ?>
                <div class="tbpa-image-none">Geen standaardafbeelding</div>
              <?php endif; ?>
            </div>
            <div class="tbpa-image-box">
              <strong>Eigen afbeelding</strong>
              <?php if(!empty($c['url'])): ?>
                <img class="tbpa-image-preview" src="<?php echo esc_url($c['url']); ?>" alt="<?php echo esc_attr($name); ?>">
                <div class="tbpa-image-status custom">Eigen afbeelding actief</div>
              <?php else: ?>
                <div class="tbpa-image-none">Standaardafbeelding wordt gebruikt</div>
              <?php endif; ?>
            </div>
          </div>

          <form class="tbpa-image-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
            <?php wp_nonce_field('tbpa_custom_image_upload'); ?>
            <input type="hidden" name="action" value="tbpa_custom_image_upload">
            <input type="hidden" name="plant_name" value="<?php echo esc_attr($name); ?>">
            <label><strong>Nieuwe eigen afbeelding</strong></label>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:6px 0 10px">
              <input type="file" name="plant_image" accept=".jpg,.jpeg,.png,.webp">
              <button type="button" class="button tbpa-media-library-button">Kies uit mediabibliotheek</button>
            </div>
            <input type="hidden" name="media_attachment_id" class="tbpa-media-attachment-id" value="">
            <div class="tbpa-selected-media" style="display:none;margin:8px 0;padding:8px;background:#f6f7f7;border:1px solid #dcdcde"></div>
            <input type="text" name="credit" placeholder="Optionele fotocredit" value="<?php echo esc_attr($c['credit']??''); ?>">
            <button class="button button-primary">Afbeelding opslaan</button>
            <?php if(!empty($c['url'])): ?>
              &nbsp;
              <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=tbpa_custom_image_delete&plant_name='.rawurlencode($name)),'tbpa_custom_image_delete')); ?>">Eigen afbeelding verwijderen</a>
            <?php endif; ?>
          </form>
        </div>
      <?php endforeach; ?>
      </div>
      <p id="tbpa-image-no-results" style="display:none;margin-top:20px;">Geen planten gevonden.</p>
    </div>
    <?php
}



function tbpa_admin_styles($hook) {
    if (strpos($hook, 'tbpa') === false) return;
    wp_enqueue_style('dashicons');
    wp_enqueue_style('floraselector-admin', TBPA_URL . 'assets/admin.css', array(), TBPA_VERSION);
    wp_enqueue_script('floraselector-admin', TBPA_URL . 'assets/admin.js', array('jquery'), TBPA_VERSION, true);
    wp_localize_script('floraselector-admin', 'FSIR_ADMIN', array('ajaxUrl'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('fsir_action'),'i18n'=>tbpa_display_phrase_map(tbpa_admin_lang())));
    ?><?php
}
add_action('admin_enqueue_scripts','tbpa_admin_styles');

function tbpa_admin_enqueue_media($hook) {
    $page = sanitize_key((string) filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW));
    if ($page === 'tbpa-settings' || $page === 'tbpa-images' || $page === 'tbpa-custom-plants') {
        wp_enqueue_script('jquery');
        wp_enqueue_media();
    }
}
add_action('admin_enqueue_scripts','tbpa_admin_enqueue_media');

function tbpa_plant_data_complete($p) {
    $fields=array('mature_height_cm','mature_width_cm','sun_hours','flowering_months');
    foreach($fields as $f) {
        if (empty($p[$f]) && $p[$f] !== 0) return false;
    }
    return true;
}

function tbpa_plants_page() {
    if (!current_user_can('manage_options')) return;
    $plants=tbpa_all_plants_for_admin();
    $selected=(isset($_GET['plant']) ? absint( wp_unslash( $_GET['plant'] ) ) : -1);
    $message='';
    $error='';

    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['tbpa_save_plant'])) {
        check_admin_referer('tbpa_save_plant');
        $idx=isset($_POST['plant_index']) ? absint( wp_unslash( $_POST['plant_index'] ) ) : -1;
        if (!isset($plants[$idx])) {
            $error='De gekozen plant kon niet worden gevonden.';
        } elseif (!empty($plants[$idx]['_tbpa_custom'])) {
            $error='Eigen planten worden beheerd via FloraSelector → Eigen planten.';
        } else {
            $p=$plants[$idx];
            $text_fields=array('name','latin_name','type','sun','water','wind','pot','hardiness','maintenance','pollinators','edible','privacy','color','flowering','height_category','height_range','width_range','data_quality');
            foreach($text_fields as $field) {
                if (isset($_POST[$field])) $p[$field]=sanitize_text_field(wp_unslash($_POST[$field]));
            }
            foreach(array('mature_height_cm','mature_width_cm') as $field) {
                $raw=isset($_POST[$field]) ? sanitize_text_field(wp_unslash($_POST[$field])) : '';
                $p[$field]=($raw===''?null:floatval(str_replace(',','.',$raw)));
            }
            $p['sun_hours']=isset($_POST['sun_hours'])?sanitize_text_field(wp_unslash($_POST['sun_hours'])):'';
            foreach(array('temp_profile','winter_profile','heat_start_profile','heat_tolerance','rain_profile','water_need',
                          'drought_tolerance','waterlogging_tolerance','wind_tolerance','climate_confidence','source_note') as $field){
                if(isset($_POST[$field])) $p[$field]=sanitize_text_field(wp_unslash($_POST[$field]));
            }
            $p['pollinator_value']=isset($_POST['pollinator_value'])?max(0,min(3,absint( wp_unslash( $_POST['pollinator_value'] ) ))):0;
            $p['wind_sensitivity']=isset($_POST['wind_sensitivity'])?max(1,min(3,absint( wp_unslash( $_POST['wind_sensitivity'] ) ))):2;
            $months=array();
            if ( isset( $_POST['flowering_months'] ) && is_array( $_POST['flowering_months'] ) ) {
                $posted_months = array_map( 'absint', wp_unslash( $_POST['flowering_months'] ) );
                foreach ( $posted_months as $m ) { if ( $m >= 1 && $m <= 12 ) $months[] = $m; }
            }
            $p['flowering_months']=array_values(array_unique($months));
            $p['data_quality']='geverifieerd';
            $plants[$idx]=$p;
            tbpa_save_plants($plants);
            $message='De plantgegevens zijn opgeslagen.';
            $selected=$idx;
        }
    }

    if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['tbpa_delete_plant'])) {
        check_admin_referer('tbpa_delete_plant');
        $idx=isset($_POST['plant_index']) ? absint( wp_unslash( $_POST['plant_index'] ) ) : -1;
        if (!isset($plants[$idx])) {
            $error='De gekozen plant kon niet worden gevonden.';
        } elseif (!empty($plants[$idx]['_tbpa_custom'])) {
            $error='Eigen planten worden beheerd via FloraSelector → Eigen planten.';
        } else {
            $deleted_name=$plants[$idx]['name']??'Plant';
            array_splice($plants,$idx,1);
            tbpa_save_plants($plants);
            $message='De plant “'.sanitize_text_field($deleted_name).'” is verwijderd.';
            $selected=-1;
        }
    }

    $filter=isset($_GET['s'])?sanitize_text_field(wp_unslash($_GET['s'])):'';
    $sort=isset($_GET['sort'])?sanitize_key(wp_unslash($_GET['sort'])):'default';
    $filtered=array();
    foreach($plants as $i=>$p){
        $hay=strtolower(($p['name']??'').' '.($p['latin_name']??'').' '.($p['type']??''));
        if($filter==='' || strpos($hay,strtolower($filter))!==false) $filtered[$i]=$p;
    }
    if($sort==='name_asc' || $sort==='name_desc'){
        uasort($filtered,function($a,$b) use ($sort){
            $aa=mb_strtolower(trim((string)($a['name']??'')),'UTF-8');
            $bb=mb_strtolower(trim((string)($b['name']??'')),'UTF-8');
            $cmp=strcmp($aa,$bb);
            return $sort==='name_desc' ? -$cmp : $cmp;
        });
    }
    ?>
    <div class="wrap">
      <h1>🌿 Planten database</h1>
      <p>Beheer hier de botanische gegevens die door <strong>Mijn advies</strong> en de combinatietool worden gebruikt.</p>
      <p>
        
      </p>
      <?php if($message): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html($message); ?></p></div><?php endif; ?>
      <?php if($error): ?><div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div><?php endif; ?>

      <div class="tbpa-admin-grid">
        <div class="tbpa-admin-card">
          <h2>Alle planten (<?php echo count($plants); ?>)</h2>
          <form method="get">
            <input type="hidden" name="page" value="tbpa-plants">
            <p>
              <input type="search" name="s" value="<?php echo esc_attr($filter); ?>" placeholder="Zoek plant..." class="regular-text">
              <select name="sort" aria-label="Sorteer planten">
                <option value="default" <?php selected($sort,'default'); ?>>Huidige volgorde</option>
                <option value="name_asc" <?php selected($sort,'name_asc'); ?>>Naam A → Z</option>
                <option value="name_desc" <?php selected($sort,'name_desc'); ?>>Naam Z → A</option>
              </select>
              <button class="button">Toepassen</button>
              <a class="button" href="<?php echo esc_url(add_query_arg(array('page'=>'tbpa-plants'), admin_url('admin.php'))); ?>">Wis</a>
            </p>
          </form>
          <table class="widefat striped tbpa-admin-table">
            <thead><tr><th>Plant</th><th>Hoogte</th><th>Bloei</th><th>Datastatus</th><th></th></tr></thead>
            <tbody>
            <?php foreach($filtered as $i=>$p):
              $complete=tbpa_plant_data_complete($p);
            ?>
              <tr>
                <td><strong><?php echo tbpa_admin_plant_name($p); ?></strong><br><small><?php echo esc_html($p['latin_name']??''); ?></small></td>
                <td><?php echo esc_html($p['height_range']??'—'); ?></td>
                <td><?php echo esc_html(tbpa_flowering_label($p,'admin')); ?></td>
                <td><span class="tbpa-status <?php echo $complete?'ok':'warn'; ?>"><?php echo $complete?'✓ compleet':'Aanvullen'; ?></span></td>
                <td>
                  <?php if(!empty($p['_tbpa_custom'])): ?><a class="button button-small" href="<?php echo esc_url(admin_url('admin.php?page=tbpa-custom-plants&edit='.rawurlencode($p['id']??''))); ?>">Bewerken</a><?php else: ?><a class="button button-small" href="<?php echo esc_url(admin_url('admin.php?page=tbpa-plants&plant='.$i)); ?>">Bewerken</a>
                  <form method="post" style="display:inline" onsubmit="<?php echo esc_attr('return confirm(' . wp_json_encode(tbpa_admin_translate_text('Weet je zeker dat je deze plant wilt verwijderen? Dit kan niet ongedaan worden gemaakt.')) . ');'); ?>">
                    <?php wp_nonce_field('tbpa_delete_plant'); ?>
                    <input type="hidden" name="plant_index" value="<?php echo esc_attr($i); ?>">
                    <button type="submit" class="button button-small" name="tbpa_delete_plant" value="1">Verwijderen</button>
                  </form><?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="tbpa-admin-card">
          <?php
          if($selected>=0 && isset($plants[$selected]) && empty($plants[$selected]['_tbpa_custom'])) {
              $p=$plants[$selected];
          ?>
          <h2><?php echo tbpa_admin_plant_name($p); ?></h2>
          <form method="post" class="tbpa-admin-form">
            <?php wp_nonce_field('tbpa_save_plant'); ?>
            <input type="hidden" name="plant_index" value="<?php echo esc_attr($selected); ?>">
            <p><label><strong>Naam</strong><br><input class="widefat" name="name" value="<?php echo esc_attr($p['name']??''); ?>"></label></p>
            <p><label>Latijnse naam<br><input class="widefat" name="latin_name" value="<?php echo esc_attr($p['latin_name']??''); ?>"></label></p>
            <p><label>Planttype<br><input class="widefat" name="type" value="<?php echo esc_attr($p['type']??''); ?>"></label></p>
            <hr>
            <h3>Standplaats</h3>
            <p><label>Zonklasse (1–3)<br><input type="number" min="1" max="3" name="sun" value="<?php echo esc_attr($p['sun']??2); ?>"></label></p>
            <p><label>Indicatie directe zon<br><input class="widefat" name="sun_hours" value="<?php echo esc_attr($p['sun_hours']??''); ?>" placeholder="bijv. 6-8"></label></p>
            <p><label>Waterklasse (1–3)<br><input type="number" min="1" max="3" name="water" value="<?php echo esc_attr($p['water']??2); ?>"></label></p>
            <p><label>Windklasse (1–3)<br><input type="number" min="1" max="3" name="wind" value="<?php echo esc_attr($p['wind']??2); ?>"></label></p>
            <p><label>Windgevoeligheid (1 = laag, 3 = hoog)<br><input type="number" min="1" max="3" name="wind_sensitivity" value="<?php echo esc_attr($p['wind_sensitivity']??2); ?>"></label></p>
            <p><label>Pot geschikt<br><select class="widefat" name="pot"><option value="Ja" <?php selected($p['pot']??'','Ja'); ?>>Ja</option><option value="Nee" <?php selected($p['pot']??'','Nee'); ?>>Nee</option></select></label></p>
            <p><label>Winterhardheid<br><input class="widefat" name="hardiness" value="<?php echo esc_attr($p['hardiness']??''); ?>"></label></p>
            <hr>
            <h3>Afmetingen</h3>
            <p><label>Volwassen hoogte (cm)<br><input type="number" min="0" step="1" name="mature_height_cm" value="<?php echo esc_attr($p['mature_height_cm']??''); ?>"></label></p>
            <p><label>Volwassen breedte (cm)<br><input type="number" min="0" step="1" name="mature_width_cm" value="<?php echo esc_attr($p['mature_width_cm']??''); ?>"></label></p>
            <p><label>Hoogteklasse<br><select class="widefat" name="height_category"><?php foreach(array('laag','midden','hoog') as $v): ?><option value="<?php echo esc_attr($v); ?>" <?php selected($p['height_category']??'',$v); ?>><?php echo esc_html(ucfirst($v)); ?></option><?php endforeach; ?></select></label></p>
            <hr>
            <h3>Seizoen</h3>
            <p><label>Bloeiperiode (tekst)<br><input class="widefat" name="flowering" value="<?php echo esc_attr($p['flowering']??''); ?>" placeholder="bijv. juni - augustus"></label></p>
            <p><strong>Bloeimaanden</strong></p>
            <div class="tbpa-months">
            <?php $monthnames=array_combine(range(1,12),tbpa_month_labels('admin')); $fm=array_map('intval',$p['flowering_months']??array()); foreach($monthnames as $m=>$mn): ?>
              <label><input type="checkbox" name="flowering_months[]" value="<?php echo esc_attr($m); ?>" <?php checked(in_array($m,$fm,true)); ?>> <?php echo esc_html($mn); ?></label>
            <?php endforeach; ?>
            </div>
            <hr>
            <h3>🌦 Klimaatprofiel</h3>
            <p class="description">Botanische klimaatvoorkeuren voor de testfase. Deze velden veranderen de bestaande eindscore nog niet.</p>
            <p><label>Temperatuurprofiel<br><input class="widefat" name="temp_profile" value="<?php echo esc_attr($p['temp_profile']??''); ?>" placeholder="bijv. gematigd/warm"></label></p>
            <p><label>Winterprofiel<br><input class="widefat" name="winter_profile" value="<?php echo esc_attr($p['winter_profile']??''); ?>" placeholder="bijv. gematigd"></label></p>
            <p><label>Hitte startprofiel<br><input class="widefat" name="heat_start_profile" value="<?php echo esc_attr($p['heat_start_profile']??''); ?>" placeholder="laag / middel / hoog"></label></p>
            <p><label>Hittetolerantie<br><input class="widefat" name="heat_tolerance" value="<?php echo esc_attr($p['heat_tolerance']??''); ?>" placeholder="bijv. hoog"></label></p>
            <p><label>Neerslagprofiel<br><input class="widefat" name="rain_profile" value="<?php echo esc_attr($p['rain_profile']??''); ?>" placeholder="bijv. laag/middel"></label></p>
            <p><label>Waterbehoefte<br><input class="widefat" name="water_need" value="<?php echo esc_attr($p['water_need']??''); ?>" placeholder="laag / gemiddeld / hoog"></label></p>
            <p><label>Droogtetolerantie<br><input class="widefat" name="drought_tolerance" value="<?php echo esc_attr($p['drought_tolerance']??''); ?>" placeholder="bijv. zeer hoog"></label></p>
            <p><label>Tolerantie wateroverlast<br><input class="widefat" name="waterlogging_tolerance" value="<?php echo esc_attr($p['waterlogging_tolerance']??''); ?>" placeholder="bijv. laag"></label></p>
            <p><label>Windtolerantie<br><input class="widefat" name="wind_tolerance" value="<?php echo esc_attr($p['wind_tolerance']??''); ?>" placeholder="laag / middel / hoog"></label></p>
            <p><label>Betrouwbaarheid klimaatprofiel<br><select class="widefat" name="climate_confidence">
              <option value="" <?php selected($p['climate_confidence']??'',''); ?>>Nog niet beoordeeld</option>
              <option value="laag" <?php selected($p['climate_confidence']??'','laag'); ?>>Laag</option>
              <option value="middel" <?php selected($p['climate_confidence']??'','middel'); ?>>Middel</option>
              <option value="hoog" <?php selected($p['climate_confidence']??'','hoog'); ?>>Hoog</option>
            </select></label></p>
            <p><label>Bron / notitie<br><textarea class="widefat" name="source_note" rows="3"><?php echo esc_textarea($p['source_note']??''); ?></textarea></label></p>
            <hr>
            <h3>Gebruik & voorkeuren</h3>
            <p><label>Onderhoud (1–3)<br><input type="number" min="1" max="3" name="maintenance" value="<?php echo esc_attr($p['maintenance']??2); ?>"></label></p>
            <p><label>Bestuivers<br><select class="widefat" name="pollinators"><option value="" <?php selected($p['pollinators']??'',''); ?>>Geen</option><option value="Ja" <?php selected($p['pollinators']??'','Ja'); ?>>Ja</option></select></label></p>
            <p><label>Bestuiverswaarde (0–3)<br><input type="number" min="0" max="3" name="pollinator_value" value="<?php echo esc_attr($p['pollinator_value']??0); ?>"></label></p>
            <p><label>Eetbaar<br><select class="widefat" name="edible"><option value="" <?php selected($p['edible']??'',''); ?>>Geen</option><option value="Ja" <?php selected($p['edible']??'','Ja'); ?>>Ja</option></select></label></p>
            <p><label>Privacy<br><select class="widefat" name="privacy"><option value="" <?php selected($p['privacy']??'',''); ?>>Geen</option><option value="Hoog" <?php selected($p['privacy']??'','Hoog'); ?>>Hoog</option><option value="Laag" <?php selected($p['privacy']??'','Laag'); ?>>Laag</option></select></label></p>
            <p><label>Kleur<br><input class="widefat" name="color" value="<?php echo esc_attr($p['color']??''); ?>"></label></p>
            <p><label>Breedteklasse<br><input class="widefat" name="width_range" value="<?php echo esc_attr($p['width_range']??''); ?>"></label></p>
            <p><label>Datakwaliteit<br><select class="widefat" name="data_quality"><option value="geverifieerd">Geverifieerd</option><option value="basis/afgeleid">Basis/afgeleid</option></select></label></p>
            <p><button class="button button-primary" name="tbpa_save_plant" value="1">💾 Plantgegevens opslaan</button></p>
          </form>
          <form method="post" onsubmit="<?php echo esc_attr('return confirm(' . wp_json_encode(tbpa_admin_translate_text('Weet je zeker dat je deze plant wilt verwijderen?')) . ');'); ?>">
            <?php wp_nonce_field('tbpa_delete_plant'); ?>
            <input type="hidden" name="plant_index" value="<?php echo esc_attr($selected); ?>">
            <button class="button" name="tbpa_delete_plant" value="1">🗑 Plant verwijderen</button>
          </form>
          </form>
          <?php } else { ?>
            <h2>Plant bewerken</h2>
            <p>Selecteer links een plant om de botanische gegevens te bekijken en aan te vullen.</p>
            <p>Begin bij de planten met de status <span class="tbpa-status warn">Aanvullen</span>.</p>
          <?php } ?>
        </div>
      </div>
    </div>
    <?php
}

add_shortcode('tuin_plantenadviseur', 'tbpa_shortcode');

add_action('wp_ajax_tbpa_click', 'tbpa_click');
add_action('wp_ajax_nopriv_tbpa_click', 'tbpa_click');
function tbpa_click() {
    check_ajax_referer('tbpa_click', 'nonce');
    $shop = sanitize_key($_POST['shop'] ?? '');
    if (!in_array($shop, array('nl','be'), true)) wp_send_json_error();
    wp_send_json_success();
}


/* ==========================================================================
 * Integrated FloraSelector Image Repository
 * Former standalone Image Repository functionality, now part of FloraSelector.
 * ========================================================================== */
final class FloraSelector_Integrated_Image_Repository {
    const VERSION = '1.1.0';
    const OPTION = 'fsir_settings';
    const TABLE_SUFFIX = 'floraselector_repo_images';
    const NONCE = 'fsir_action';
    const DEFAULT_ASSET_BASE = 'https://assets.floraselector.com/core/images/';

    public function __construct() {
        register_activation_hook(__FILE__, [$this, 'activate']);
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_init', [$this, 'ensure_schema']);
        add_action('admin_post_fsir_save_settings', [$this, 'save_settings']);
        add_action('admin_post_fsir_sync', [$this, 'sync_repository']);
        add_action('admin_post_fsir_verify', [$this, 'verify_links']);
        add_action('admin_post_fsir_reset', [$this, 'reset_repository']);
        add_action('admin_post_fsir_import', [$this, 'import_image']);
        add_action('admin_post_fsir_import_all', [$this, 'import_all']);
        add_action('admin_post_fsir_import_next', [$this, 'import_next']);
        add_action('admin_post_fsir_import_missing', [$this, 'import_missing']);
        add_action('wp_ajax_fsir_import_missing_one', [$this, 'ajax_import_missing_one']);
        add_action('wp_ajax_fsir_import_next_one', [$this, 'ajax_import_next_one']);
    }

    public function activate() {
        global $wpdb;

        $table = $wpdb->prefix . self::TABLE_SUFFIX;
        $charset = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            plant_id varchar(32) NOT NULL,
            plant_name varchar(255) NOT NULL DEFAULT '',
            piwigo_image_id bigint(20) unsigned NOT NULL,
            file_name varchar(255) NOT NULL DEFAULT '',
            image_url text NULL,
            piwigo_updated_at datetime NULL,
            local_attachment_id bigint(20) unsigned NULL,
            local_status varchar(20) NOT NULL DEFAULT 'not_imported',
            imported_at datetime NULL,
            last_error text NULL,
            last_seen_at datetime NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY plant_id (plant_id),
            KEY piwigo_image_id (piwigo_image_id),
            KEY local_status (local_status)
        ) {$charset};";

        dbDelta($sql);

        if (!get_option(self::OPTION)) {
            update_option(self::OPTION, [
                'asset_base_url' => self::DEFAULT_ASSET_BASE,
            ]);
        }
    }

    public function ensure_schema() {
        global $wpdb;
        $table = $this->table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $column = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND COLUMN_NAME = 'last_seen_at'",
            $table
        ));
        if (!$column) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange -- One-time migration of an internally generated plugin table name.
            $wpdb->query("ALTER TABLE {$table} ADD COLUMN last_seen_at datetime NULL");
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange -- One-time migration of an internally generated plugin table name.
            $wpdb->query("ALTER TABLE {$table} ADD KEY last_seen_at (last_seen_at)");
        }
    }

    private function settings() {
        $settings = get_option(self::OPTION, []);
        if (empty($settings['asset_base_url'])) {
            $settings['asset_base_url'] = self::DEFAULT_ASSET_BASE;
        }
        return wp_parse_args($settings, [
            'asset_base_url' => self::DEFAULT_ASSET_BASE,
        ]);
    }

    private function table() {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_SUFFIX;
    }

    public function admin_menu() {
        // The repository is now integrated into the FloraSelector admin menu.
        // The main plugin registers the submenu; keep this hook intentionally empty
        // so the repository is not shown as a second standalone plugin/tool.
    }

    public function render_integrated_page() {
        $this->render_page();
    }

    public function render_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $settings = $this->settings();
        $tab = sanitize_key((string) filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW));
        if ($tab === '') $tab = 'repository';

        echo '<div class="wrap">';
        echo '<h1>FloraSelector Image Repository</h1>';
        echo '<div class="notice notice-info inline"><p><strong>External service:</strong> Standard Core images are downloaded directly from <code>https://assets.floraselector.com/</code> (Cloudflare R2) only after an administrator starts an image import or link check. No visitor profile, plant-advisor answers, postal code or license information is sent.</p></div>';
        echo '<nav class="nav-tab-wrapper">';
        echo '<a class="nav-tab ' . ($tab === 'repository' ? 'nav-tab-active' : '') . '" href="' . esc_url(admin_url('admin.php?page=tbpa-image-repository&tab=repository')) . '">Repository</a>';
        echo '<a class="nav-tab ' . ($tab === 'settings' ? 'nav-tab-active' : '') . '" href="' . esc_url(admin_url('admin.php?page=tbpa-image-repository&tab=settings')) . '">Instellingen</a>';
        echo '</nav>';

        if ($tab === 'settings') {
            $this->render_settings($settings);
        } else {
            $this->render_repository($settings);
        }

        echo '</div>';
    }

    private function render_settings($settings) {
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:900px;margin-top:20px;">
            <input type="hidden" name="action" value="fsir_save_settings">
            <?php wp_nonce_field(self::NONCE); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="fsir_asset_base_url">Core image base URL</label></th>
                    <td>
                        <input type="url" class="regular-text" id="fsir_asset_base_url" name="asset_base_url" value="<?php echo esc_attr($settings['asset_base_url']); ?>">
                        <p class="description">Publieke basis-URL voor de 73 FloraSelector Core-afbeeldingen. Standaard via Cloudflare R2.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button('Instellingen opslaan'); ?>
        </form>
        <?php
    }

    private function render_repository($settings) {
        global $wpdb;

        $table = $this->table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin repository screen requires current rows from FloraSelector's internally named table.
        $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY CAST(plant_id AS UNSIGNED), plant_id", ARRAY_A);

        $count = count($rows);
        $imported = 0;
        $available = 0;
        $missing = 0;
        $protected = 0;

        foreach ($rows as $row) {
            if (!empty($row['local_attachment_id'])) {
                $imported++;
            }
            if ($row['local_status'] === 'not_imported') {
                $available++;
            }
            if ($this->is_missing_attachment($row)) {
                $missing++;
            }
            if (in_array($row['local_status'], ['custom', 'legacy'], true)) {
                $protected++;
            }
        }

        $fsir_message = sanitize_key((string) filter_input(INPUT_GET, 'fsir_message', FILTER_UNSAFE_RAW));
        if ($fsir_message !== '') $this->notice($fsir_message);

        if (strpos($fsir_message, 'reset_done_') === 0) {
            $parts = explode('_', $fsir_message);
            $rows_deleted = isset($parts[2]) ? (int)$parts[2] : 0;
            $attachments_deleted = isset($parts[3]) ? (int)$parts[3] : 0;
            $files_deleted = isset($parts[4]) ? (int)$parts[4] : 0;
            echo '<div class="notice notice-success is-dismissible"><p><strong>Repository volledig gereset.</strong> Database-records verwijderd: ' . esc_html($rows_deleted) . ' &middot; Media Library attachments verwijderd: ' . esc_html($attachments_deleted) . ' &middot; lokale bestanden verwijderd: ' . esc_html($files_deleted) . '.</p></div>';
        }

        ?>
        <p style="margin-top:20px;">
            <strong>Assetbron:</strong> <code><?php echo esc_html($settings['asset_base_url']); ?></code>
            &nbsp; <strong>Versie:</strong> <?php echo esc_html(self::VERSION); ?>
        </p>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin:20px 0;">
            <div class="card" style="padding:12px 18px;"><strong><?php echo esc_html($count); ?></strong><br>Repository afbeeldingen</div>
            <div class="card" style="padding:12px 18px;"><strong><?php echo esc_html($imported); ?></strong><br>Lokaal geïmporteerd</div>
            <div class="card" style="padding:12px 18px;"><strong><?php echo esc_html($available); ?></strong><br>Nog te importeren</div>
            <div class="card" style="padding:12px 18px;"><strong><?php echo esc_html($missing); ?></strong><br>Missende afbeeldingen</div>
            <div class="card" style="padding:12px 18px;"><strong><?php echo esc_html($protected); ?></strong><br>Beschermd</div>
        </div>

        <div style="display:flex;gap:10px;margin-bottom:20px;">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="fsir_sync">
                <?php wp_nonce_field(self::NONCE); ?>
                <?php submit_button('Ververs Core-catalogus', 'primary', 'submit', false); ?>
            </form>

            <button type="button" class="button button-secondary" id="fsir-import-all-safe">Importeer alle nieuwe</button>
            <span id="fsir-import-all-safe-status" style="margin-left:8px;"></span>
<button type="button" class="button button-secondary" id="fsir-import-missing">Importeer missende afbeeldingen</button>
            <span id="fsir-import-missing-status" style="margin-left:8px;"></span>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="fsir_verify">
                <?php wp_nonce_field(self::NONCE); ?>
                <?php submit_button('Controleer koppelingen', 'secondary', 'submit', false); ?>
            </form>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="<?php echo esc_attr('return confirm(' . wp_json_encode(tbpa_admin_translate_text('LET OP: hiermee worden alle door FloraSelector Image Repository beheerde standaardafbeeldingen, hun Media Library attachments, lokale bestanden en alle repositorydatabase-records verwijderd. Custom en legacy afbeeldingen worden niet verwijderd. Doorgaan?')) . ');'); ?>">
                <input type="hidden" name="action" value="fsir_reset">
                <?php wp_nonce_field(self::NONCE); ?>
                <?php submit_button('RESET Repository volledig', 'delete', 'submit', false); ?>
            </form>
        </div>

        <table class="widefat striped">
            <thead>
                <tr>
                    <th>Plant ID</th>
                    <th>Naam</th>
                    <th>Bron</th>
                    <th>Lokale bestandsnaam</th>
                    <th>Status</th>
                    <th>Attachment</th>
                    <th>Actie</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7">Core-catalogus nog niet geladen.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><?php echo esc_html($row['plant_id']); ?></strong></td>
                        <td><?php echo esc_html($row['plant_name']); ?></td>
                        <td>R2</td>
                        <td><?php echo esc_html($row['file_name']); ?></td>
                        <td><?php echo esc_html($row['local_status']); ?></td>
                        <td>
                            <?php if (!empty($row['local_attachment_id'])): ?>
                                <a href="<?php echo esc_url(get_edit_post_link((int)$row['local_attachment_id'])); ?>">
                                    #<?php echo esc_html($row['local_attachment_id']); ?>
                                </a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!in_array($row['local_status'], ['custom', 'legacy'], true)): ?>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                    <input type="hidden" name="action" value="fsir_import">
                                    <input type="hidden" name="repo_id" value="<?php echo esc_attr($row['id']); ?>">
                                    <?php wp_nonce_field(self::NONCE); ?>
                                    <?php submit_button('Importeer', 'secondary small', 'submit', false); ?>
                                </form>
                            <?php else: ?>
                                <span>Beschermd</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
        <?php
    }

    public function save_settings() {
        $this->check_admin();
        check_admin_referer(self::NONCE);
        $asset_base_url = isset($_POST['asset_base_url']) ? esc_url_raw(wp_unslash($_POST['asset_base_url'])) : self::DEFAULT_ASSET_BASE;
        if (!$asset_base_url || strpos($asset_base_url, 'https://') !== 0) {
            $this->redirect('settings_error');
        }
        update_option(self::OPTION, ['asset_base_url' => trailingslashit($asset_base_url)]);
        $this->redirect('settings_saved');
    }

    public function sync_repository() {
        $this->check_admin();
        check_admin_referer(self::NONCE);
        $settings = $this->settings();
        $base_url = trailingslashit($settings['asset_base_url']);
        global $wpdb;
        $table = $this->table();
        $scan_time = current_time('mysql');
        $mapped = 0;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Administrator-triggered refresh of FloraSelector's internally named table.
        $wpdb->query("UPDATE {$table} SET last_seen_at = NULL WHERE local_status = 'not_imported' AND last_seen_at IS NOT NULL");
        foreach ($this->plant_name_map() as $plant) {
            $plant_id = (string) $plant['plant_id'];
            $plant_name = (string) $plant['plant_name'];
            $file_name = $this->build_local_filename($plant_id, $plant_name, 'image.webp');
            $image_url = $base_url . rawurlencode($file_name);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- The table identifier is generated internally; the value uses a prepared placeholder.
            $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE plant_id = %s", $plant_id), ARRAY_A);
            $status = $existing['local_status'] ?? 'not_imported';
            $attachment_id = !empty($existing['local_attachment_id']) ? (int) $existing['local_attachment_id'] : null;
            if (!$attachment_id) {
                $found_attachment = $this->find_existing_attachment($plant_id);
                if ($found_attachment) {
                    $attachment_id = $found_attachment;
                    $status = get_post_meta($found_attachment, '_floraselector_image_status', true) ?: 'standard';
                    if ($status !== 'custom' && $status !== 'legacy') $status = 'standard';
                }
            }
            $data_row = [
                'plant_id' => $plant_id,
                'plant_name' => $plant_name,
                'piwigo_image_id' => (int) $plant_id,
                'file_name' => $file_name,
                'image_url' => esc_url_raw($image_url),
                'piwigo_updated_at' => null,
                'local_attachment_id' => $attachment_id,
                'local_status' => $status,
                'imported_at' => $existing['imported_at'] ?? null,
                'last_error' => null,
                'last_seen_at' => $scan_time,
            ];
            if (($status === 'custom' || $status === 'legacy') && $existing) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
                $wpdb->update($table, $data_row, ['plant_id' => $plant_id]);
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
                $wpdb->replace($table, $data_row);
            }
            $mapped++;
        }
        $this->redirect($mapped ? 'sync_success_' . $mapped : 'sync_empty');
    }

    public function reset_repository() {
        $this->check_admin();

        global $wpdb;
        $table = $this->table();

        // Alleen attachments die deze plugin zelf als standard heeft gemarkeerd.
        // Custom en legacy worden bewust volledig ontzien.
        $attachment_ids = get_posts([
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => [
                [
                    'key'   => '_floraselector_image_status',
                    'value' => 'standard',
                ],
            ],
            'no_found_rows'  => true,
        ]);

        $deleted_attachments = 0;
        foreach ($attachment_ids as $attachment_id) {
            $attachment_id = (int) $attachment_id;
            if ($attachment_id && get_post_type($attachment_id) === 'attachment') {
                // wp_delete_attachment(..., true) verwijdert ook het fysieke
                // attachmentbestand en de gegenereerde thumbnails.
                if (wp_delete_attachment($attachment_id, true)) {
                    $deleted_attachments++;
                }
            }
        }

        // Ruim uitsluitend de door de repository beheerde standaardmap op.
        $uploads = wp_upload_dir();
        $standard_dir = trailingslashit($uploads['basedir']) . 'floraselector/core/';
        $deleted_files = 0;
        $deleted_dirs = 0;
        $this->remove_directory_contents($standard_dir, $deleted_files, $deleted_dirs);

        // Verwijder alle oude repositoryrecords. De volgende scan bouwt een
        // volledig nieuwe snapshot op basis van uitsluitend Piwigo Album 1.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Administrator-confirmed reset of FloraSelector's internally named table.
        $deleted_rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Administrator-confirmed reset of FloraSelector's internally named table.
        $wpdb->query("DELETE FROM {$table}");

        // Reset eventuele tijdelijke importstatussen/options die deze plugin
        // zelf gebruikt. Instellingen (API URL/album) blijven behouden.
        $message = 'reset_done_' . $deleted_rows . '_' . $deleted_attachments . '_' . $deleted_files;
        $this->redirect($message);
    }

    private function remove_directory_contents($dir, &$deleted_files, &$deleted_dirs) {
        $dir = trailingslashit($dir);
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . $item;
            if (is_dir($path) && !is_link($path)) {
                $this->remove_directory_contents($path, $deleted_files, $deleted_dirs);
                require_once ABSPATH . 'wp-admin/includes/file.php';
                global $wp_filesystem;
                WP_Filesystem();
                if ($wp_filesystem && $wp_filesystem->rmdir($path)) {
                    $deleted_dirs++;
                }
            } elseif (is_file($path) || is_link($path)) {
                wp_delete_file($path);
                if (!file_exists($path)) {
                    $deleted_files++;
                }
            }
        }
    }

    public function verify_links() {
        $this->check_admin();

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $rows = $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
            "SELECT * FROM {$this->table()} ORDER BY CAST(plant_id AS UNSIGNED), plant_id",
            ARRAY_A
        );

        $results = [];
        $ok = 0;
        $errors = 0;

        foreach ($rows as $row) {
            $attachment_id = !empty($row['local_attachment_id']) ? (int)$row['local_attachment_id'] : 0;
            $checks = [
                'attachment' => false,
                'plant_meta' => false,
                'status_meta' => false,
                'file' => false,
                'filename' => false,
            ];
            $details = [];

            if ($attachment_id && get_post_type($attachment_id) === 'attachment') {
                $checks['attachment'] = true;
                $meta_plant_id = (string)get_post_meta($attachment_id, '_floraselector_plant_id', true);
                $checks['plant_meta'] = ($meta_plant_id === (string)$row['plant_id']);
                $meta_status = (string)get_post_meta($attachment_id, '_floraselector_image_status', true);
                $checks['status_meta'] = ($meta_status === 'standard');
                $file = get_attached_file($attachment_id);
                $checks['file'] = ($file && file_exists($file));
                if ($file) {
                    $actual = wp_basename($file);
                    $expected = (string)$row['file_name'];

                    // WordPress may add -1, -2, ... when the canonical filename
                    // already exists in uploads. That is a valid Media Library
                    // filename and must not be reported as a broken repository
                    // link. Compare the canonical filename after removing only
                    // WordPress' numeric uniqueness suffix.
                    $actual_stem = strtolower(pathinfo($actual, PATHINFO_FILENAME));
                    $expected_stem = strtolower(pathinfo($expected, PATHINFO_FILENAME));
                    $actual_stem = preg_replace('/-\d+$/', '', $actual_stem);
                    $expected_stem = preg_replace('/-\d+$/', '', $expected_stem);
                    $actual_ext = strtolower(pathinfo($actual, PATHINFO_EXTENSION));
                    $expected_ext = strtolower(pathinfo($expected, PATHINFO_EXTENSION));
                    $checks['filename'] = ($actual_stem === $expected_stem && $actual_ext === $expected_ext);
                    $details[] = 'bestand: ' . $actual;
                    $details[] = 'verwacht: ' . $expected;
                    $details[] = 'meta Plant ID: ' . ($meta_plant_id ?: 'leeg');
                } else {
                    $details[] = 'bestand: ontbreekt';
                }
                if (!$checks['plant_meta']) {
                    $details[] = 'verwacht Plant ID ' . $row['plant_id'];
                }
            } else {
                $details[] = 'attachment ontbreekt';
            }

            $row_ok = !in_array(false, $checks, true);
            if ($row_ok) $ok++; else $errors++;
            $results[] = [
                'plant_id' => $row['plant_id'],
                'plant_name' => $row['plant_name'],
                'attachment_id' => $attachment_id,
                'expected' => $row['file_name'],
                'checks' => $checks,
                'details' => implode(' | ', $details),
                'ok' => $row_ok,
            ];
        }

        echo '<div class="wrap">';
        echo '<h1>FloraSelector – Controle koppelingen</h1>';
        echo '<p>Deze controle gebruikt alleen de Repository-plugin, WordPress Media Library en de repositorydatabase. De FloraSelector-hoofdplugin is hiervoor niet nodig.</p>';
        echo '<div style="display:flex;gap:12px;flex-wrap:wrap;margin:20px 0;">';
        echo '<div class="card" style="padding:12px 18px;"><strong>' . esc_html(count($results)) . '</strong><br>Gecontroleerd</div>';
        echo '<div class="card" style="padding:12px 18px;"><strong>' . esc_html($ok) . '</strong><br>Alles OK</div>';
        echo '<div class="card" style="padding:12px 18px;"><strong>' . esc_html($errors) . '</strong><br>Fouten</div>';
        echo '</div>';
        echo '<table class="widefat striped"><thead><tr><th>Plant ID</th><th>Naam</th><th>Attachment</th><th>Bestand</th><th>Plant ID meta</th><th>Status meta</th><th>Bestand aanwezig</th><th>Bestandsnaam</th><th>Resultaat</th></tr></thead><tbody>';
        foreach ($results as $r) {
            echo '<tr>';
            echo '<td><strong>' . esc_html($r['plant_id']) . '</strong></td>';
            echo '<td>' . esc_html($r['plant_name']) . '</td>';
            echo '<td>' . ($r['attachment_id'] ? '#' . esc_html($r['attachment_id']) : '—') . '</td>';
            echo '<td>' . ($r['checks']['attachment'] ? 'OK' : 'FOUT') . '</td>';
            echo '<td>' . ($r['checks']['plant_meta'] ? 'OK' : 'FOUT') . '</td>';
            echo '<td>' . ($r['checks']['status_meta'] ? 'OK' : 'FOUT') . '</td>';
            echo '<td>' . ($r['checks']['file'] ? 'OK' : 'FOUT') . '</td>';
            echo '<td>' . ($r['checks']['filename'] ? 'OK' : 'FOUT') . '</td>';
            echo '<td><strong>' . ($r['ok'] ? 'OK' : 'FOUT') . '</strong><br><small>' . esc_html($r['details']) . '</small></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        echo '<p style="margin-top:20px;"><a class="button" href="' . esc_url(admin_url('admin.php?page=tbpa-image-repository')) . '">Terug naar repository</a></p>';
        echo '</div>';
        exit;
    }

    private function get_image_info($image_id, $api_url) {
        $url = add_query_arg([
            'format' => 'json',
            'method' => 'pwg.images.getInfo',
            'image_id' => (int)$image_id,
        ], $api_url);

        $response = wp_safe_remote_get($url, [
            'timeout' => 30,
            'redirection' => 3,
            'headers' => ['Accept' => 'application/json'],
        ]);

        if (is_wp_error($response)) {
            return null;
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($data) || ($data['stat'] ?? '') !== 'ok' || empty($data['result'])) {
            return null;
        }

        return $data['result'];
    }

    private function build_local_filename($plant_id, $plant_name, $source_file) {
        $source_file = sanitize_file_name((string) $source_file);
        $extension = strtolower(pathinfo($source_file, PATHINFO_EXTENSION));

        if (!in_array($extension, ['webp', 'jpg', 'jpeg', 'png', 'gif'], true)) {
            $extension = 'webp';
        }

        $clean_name = preg_replace('/[\x{2010}-\x{2015}]/u', '-', (string) $plant_name);
        $clean_name = preg_replace('/[^\p{L}\p{N}\-_]+/u', '-', $clean_name);
        $clean_name = trim($clean_name, '-_ ');
        $clean_name = sanitize_title($clean_name);

        if (!$clean_name) {
            $clean_name = 'plant-' . $plant_id;
        }

        return $plant_id . '-' . $clean_name . '.' . $extension;
    }

    private function resolve_plant_mapping($source_file, $display_name = '') {
        // Backward compatibility: numeric repository filenames still work.
        $parsed = $this->parse_plant_id($source_file);
        if (!$parsed) {
            $parsed = $this->parse_plant_id($display_name);
        }
        if ($parsed) {
            return $parsed;
        }

        $mapping = $this->plant_name_map();
        $candidates = [$source_file, $display_name];

        foreach ($candidates as $candidate) {
            $key = $this->repository_name_key($candidate);
            if ($key !== '' && isset($mapping[$key])) {
                return $mapping[$key];
            }
        }

        return null;
    }

    private function repository_name_key($value) {
        $value = wp_strip_all_tags((string) $value);
        $value = strtolower(trim($value));
        if ($value === '') return '';

        $value = preg_replace('/\.(?:webp|jpg|jpeg|png|gif)$/i', '', $value);
        $value = preg_replace('/^fs[-_ ]/i', '', $value);
        $value = preg_replace('/^\d{3}[-_ ]+/', '', $value);
        $value = sanitize_title($value);
        $value = trim($value, '-_');

        // Repository corrections/working suffixes do not change the plant.
        foreach (['-original', '-correct', '-corrected', '-terracotta'] as $suffix) {
            if (substr($value, -strlen($suffix)) === $suffix) {
                $value = substr($value, 0, -strlen($suffix));
                break;
            }
        }

        return trim($value, '-_');
    }

    private function plant_name_map() {
        static $map = null;
        if ($map !== null) return $map;

        // Stable FloraSelector Plant IDs 001-073. These IDs are the catalogue
        // IDs, not Piwigo image IDs. The map is based on the reviewed
        // FloraSelector image manifest used by the current 73-plant catalogue.
        $map = [
            'lavendel'=>['plant_id'=>'001','plant_name'=>'Lavendel'],
            'salvia-nemorosa'=>['plant_id'=>'002','plant_name'=>'Salvia nemorosa'],
            'sierui-allium'=>['plant_id'=>'003','plant_name'=>'Sierui (Allium)'],
            'sedum'=>['plant_id'=>'004','plant_name'=>'Sedum'],
            'tijm'=>['plant_id'=>'005','plant_name'=>'Tijm'],
            'rozemarijn'=>['plant_id'=>'006','plant_name'=>'Rozemarijn'],
            'oregano'=>['plant_id'=>'007','plant_name'=>'Oregano'],
            'aardbei'=>['plant_id'=>'008','plant_name'=>'Aardbei'],
            'tomaat'=>['plant_id'=>'009','plant_name'=>'Tomaat'],
            'paprika'=>['plant_id'=>'010','plant_name'=>'Paprika'],
            'courgette'=>['plant_id'=>'011','plant_name'=>'Courgette'],
            'bieslook'=>['plant_id'=>'012','plant_name'=>'Bieslook'],
            'munt'=>['plant_id'=>'013','plant_name'=>'Munt'],
            'peterselie'=>['plant_id'=>'014','plant_name'=>'Peterselie'],
            'hosta'=>['plant_id'=>'015','plant_name'=>'Hosta'],
            'varens'=>['plant_id'=>'016','plant_name'=>'Varens'],
            'astilbe'=>['plant_id'=>'017','plant_name'=>'Astilbe'],
            'heuchera'=>['plant_id'=>'018','plant_name'=>'Heuchera'],
            'hortensia'=>['plant_id'=>'019','plant_name'=>'Hortensia'],
            'buxus'=>['plant_id'=>'020','plant_name'=>'Buxus'],
            'taxus'=>['plant_id'=>'021','plant_name'=>'Taxus'],
            'klimop'=>['plant_id'=>'022','plant_name'=>'Klimop'],
            'kamperfoelie'=>['plant_id'=>'023','plant_name'=>'Kamperfoelie'],
            'jasmijn'=>['plant_id'=>'024','plant_name'=>'Jasmijn'],
            'vlinderstruik'=>['plant_id'=>'025','plant_name'=>'Vlinderstruik'],
            'roos'=>['plant_id'=>'026','plant_name'=>'Roos'],
            'vrouwenmantel'=>['plant_id'=>'027','plant_name'=>'Vrouwenmantel'],
            'kattenkruid'=>['plant_id'=>'028','plant_name'=>'Kattenkruid'],
            'zonnehoed-echinacea'=>['plant_id'=>'029','plant_name'=>'Zonnehoed (Echinacea)'],
            'ijzerhard-verbena-bonariensis'=>['plant_id'=>'030','plant_name'=>'IJzerhard (Verbena bonariensis)'],
            'dropplant-agastache'=>['plant_id'=>'031','plant_name'=>'Dropplant (Agastache)'],
            'akelei'=>['plant_id'=>'032','plant_name'=>'Akelei'],
            'longkruid'=>['plant_id'=>'033','plant_name'=>'Longkruid'],
            'kruipend-zenegroen'=>['plant_id'=>'034','plant_name'=>'Kruipend zenegroen'],
            'sneeuwklokje'=>['plant_id'=>'035','plant_name'=>'Sneeuwklokje'],
            'narcis'=>['plant_id'=>'036','plant_name'=>'Narcis'],
            'krokus'=>['plant_id'=>'037','plant_name'=>'Krokus'],
            'siergras-pennisetum'=>['plant_id'=>'038','plant_name'=>'Siergras (Pennisetum)'],
            'scharlei'=>['plant_id'=>'039','plant_name'=>'Scharlei'],
            'duizendblad'=>['plant_id'=>'040','plant_name'=>'Duizendblad'],
            'kogeldistel'=>['plant_id'=>'041','plant_name'=>'Kogeldistel'],
            'pimpernel'=>['plant_id'=>'042','plant_name'=>'Pimpernel'],
            'vingerhoedskruid'=>['plant_id'=>'043','plant_name'=>'Vingerhoedskruid'],
            'helleborus'=>['plant_id'=>'044','plant_name'=>'Helleborus'],
            'bergamotplant'=>['plant_id'=>'045','plant_name'=>'Bergamotplant'],
            'ooievaarsbek'=>['plant_id'=>'046','plant_name'=>'Ooievaarsbek'],
            'phlox'=>['plant_id'=>'047','plant_name'=>'Phlox'],
            'basilicum'=>['plant_id'=>'048','plant_name'=>'Basilicum'],
            'salie'=>['plant_id'=>'049','plant_name'=>'Salie'],
            'citroenmelisse'=>['plant_id'=>'050','plant_name'=>'Citroenmelisse'],
            'dille'=>['plant_id'=>'051','plant_name'=>'Dille'],
            'radijs'=>['plant_id'=>'052','plant_name'=>'Radijs'],
            'sla'=>['plant_id'=>'053','plant_name'=>'Sla'],
            'boerenkool'=>['plant_id'=>'054','plant_name'=>'Boerenkool'],
            'bosbes'=>['plant_id'=>'055','plant_name'=>'Bosbes'],
            'framboos'=>['plant_id'=>'056','plant_name'=>'Framboos'],
            'druif'=>['plant_id'=>'057','plant_name'=>'Druif'],
            'passiebloem'=>['plant_id'=>'058','plant_name'=>'Passiebloem'],
            'klimroos'=>['plant_id'=>'059','plant_name'=>'Klimroos'],
            'laurier'=>['plant_id'=>'060','plant_name'=>'Laurier'],
            'olijfwilg'=>['plant_id'=>'061','plant_name'=>'Olijfwilg'],
            'japanse-esdoorn'=>['plant_id'=>'062','plant_name'=>'Japanse esdoorn'],
            'kornoelje'=>['plant_id'=>'063','plant_name'=>'Kornoelje'],
            'sierappel'=>['plant_id'=>'064','plant_name'=>'Sierappel'],
            'vijg'=>['plant_id'=>'065','plant_name'=>'Vijg'],
            'kweepeer'=>['plant_id'=>'066','plant_name'=>'Kweepeer'],
            'sierkwee'=>['plant_id'=>'067','plant_name'=>'Sierkwee'],
            'campanula'=>['plant_id'=>'068','plant_name'=>'Campanula'],
            'erigeron'=>['plant_id'=>'069','plant_name'=>'Erigeron'],
            'duifkruid'=>['plant_id'=>'070','plant_name'=>'Duifkruid'],
            'afrikaantje'=>['plant_id'=>'071','plant_name'=>'Afrikaantje'],
            'cosmea'=>['plant_id'=>'072','plant_name'=>'Cosmea'],
            'oost-indische-kers'=>['plant_id'=>'073','plant_name'=>'Oost-Indische kers'],
        ];

        return $map;
    }

    private function parse_plant_id($value) {
        $value = wp_strip_all_tags((string) $value);
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        // Ondersteun de nieuwe repository-bestandsnamen fs-XXX-naam.webp
        // naast de oudere XXX-naam.webp conventie.
        $patterns = [
            '/^\s*fs[-_ ](\d{3})(?:[-_ ]+(.*?))?(?:\.(?:webp|jpg|jpeg|png|gif))?\s*$/iu',
            '/^\s*(\d{3})\s*[-_ \x{2010}-\x{2015}]+\s*(.*?)(?:\.(?:webp|jpg|jpeg|png|gif))?\s*$/iu',
        ];

        $m = null;
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value, $match)) {
                $m = $match;
                break;
            }
        }

        if (!$m) {
            return null;
        }

        $plant_id = $m[1];
        $name = isset($m[2]) ? trim($m[2]) : '';
        $name = preg_replace('/^[\p{Z}\p{Pd}\p{Pc}\p{Pi}\p{Pf}\p{Po}]+/u', '', $name);
        $name = preg_replace('/\s+/u', ' ', $name);
        $name = trim($name, " \t\r\n-_–—");

        return [
            'plant_id' => $plant_id,
            'plant_name' => $name,
        ];
    }

    private function find_existing_attachment($plant_id) {
        $query = new WP_Query([
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [
                [
                    'key'   => '_floraselector_plant_id',
                    'value' => $plant_id,
                ],
            ],
            'no_found_rows'  => true,
        ]);

        if (!empty($query->posts[0])) {
            return (int) $query->posts[0];
        }

        return 0;
    }

    public function import_image() {
        $this->check_admin();
        check_admin_referer(self::NONCE);

        $repo_id = isset($_POST['repo_id']) ? absint( wp_unslash( $_POST['repo_id'] ) ) : 0;

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $row = $wpdb->get_row(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
            $wpdb->prepare("SELECT * FROM {$this->table()} WHERE id = %d", $repo_id),
            ARRAY_A
        );

        if (!$row) {
            $this->redirect('import_error');
        }

        if (in_array($row['local_status'], ['custom', 'legacy'], true)) {
            $this->redirect('protected');
        }

        $result = $this->perform_import($row);

        $this->redirect($result ? 'import_success' : 'import_error');
    }

    public function import_all() {
        $this->check_admin();

        // Do not import all images in one PHP request. WordPress image processing
        // can be memory/time intensive and causes a critical error on larger batches.
        // Start a chained one-image-per-request import instead.
        $this->import_next_request();
    }

    public function import_next() {
        $this->check_admin();
        $this->import_next_request();
    }

    public function import_missing() {
        $this->check_admin();
        $this->import_missing_request();
    }

    public function ajax_import_next_one() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => tbpa_admin_translate_text('Onvoldoende rechten.')], 403);
        }
        check_ajax_referer(self::NONCE, 'nonce');

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $row = $wpdb->get_row(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
            "SELECT * FROM {$this->table()} WHERE local_status = 'not_imported' AND last_seen_at IS NOT NULL ORDER BY CAST(plant_id AS UNSIGNED), plant_id LIMIT 1",
            ARRAY_A
        );
        if (!$row) {
            wp_send_json_success(['done' => true, 'remaining' => 0]);
        }

        $result = $this->perform_import($row);
        if (!$result) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
            $fresh_error = $wpdb->get_var($wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
                "SELECT last_error FROM {$this->table()} WHERE id = %d", (int)$row['id']
            ));
            wp_send_json_error(['message' => tbpa_translate_display_piece('Import van Plant ID ' . $row['plant_id'] . ' mislukt: ' . ($fresh_error ?: 'Onbekende importfout.'),tbpa_display_phrase_map(tbpa_admin_lang()))], 500);
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $remaining = (int)$wpdb->get_var(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
            "SELECT COUNT(*) FROM {$this->table()} WHERE local_status = 'not_imported' AND last_seen_at IS NOT NULL"
        );
        wp_send_json_success([
            'done' => false,
            'plant_id' => $row['plant_id'],
            'plant_name' => $row['plant_name'],
            'remaining' => $remaining,
        ]);
    }

    public function ajax_import_missing_one() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => tbpa_admin_translate_text('Onvoldoende rechten.')], 403);
        }

        check_ajax_referer(self::NONCE, 'nonce');

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $rows = $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
            "SELECT * FROM {$this->table()} WHERE local_status = 'standard' AND last_seen_at IS NOT NULL ORDER BY CAST(plant_id AS UNSIGNED), plant_id",
            ARRAY_A
        );

        $row = null;
        foreach ($rows as $candidate) {
            if ($this->is_missing_attachment($candidate)) {
                $row = $candidate;
                break;
            }
        }

        if (!$row) {
            wp_send_json_success(['done' => true, 'remaining' => 0]);
        }

        // Clear the stale attachment reference before downloading the replacement.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $wpdb->update(
            $this->table(),
            ['local_attachment_id' => null, 'last_error' => null],
            ['id' => (int)$row['id']],
            ['%d','%s'],
            ['%d']
        );
        $row['local_attachment_id'] = null;

        $result = $this->perform_import($row);
        if (!$result) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
            $error = !empty($row['last_error']) ? $row['last_error'] : $wpdb->get_var($wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
                "SELECT last_error FROM {$this->table()} WHERE id = %d", (int)$row['id']
            ));
            wp_send_json_error([
                'message' => tbpa_translate_display_piece('Import van Plant ID ' . $row['plant_id'] . ' mislukt: ' . ($error ?: 'Onbekende importfout.'),tbpa_display_phrase_map(tbpa_admin_lang()))
            ], 500);
        }

        $remaining = 0;
        foreach ($rows as $candidate) {
            if ((int)$candidate['id'] === (int)$row['id']) {
                continue;
            }
            if ($this->is_missing_attachment($candidate)) {
                $remaining++;
            }
        }

        wp_send_json_success([
            'done' => false,
            'plant_id' => $row['plant_id'],
            'plant_name' => $row['plant_name'],
            'remaining' => $remaining,
        ]);
    }

    private function import_missing_request() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $rows = $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
            "SELECT * FROM {$this->table()} WHERE local_status = 'standard' AND last_seen_at IS NOT NULL ORDER BY CAST(plant_id AS UNSIGNED), plant_id",
            ARRAY_A
        );

        $row = null;
        foreach ($rows as $candidate) {
            if ($this->is_missing_attachment($candidate)) {
                $row = $candidate;
                break;
            }
        }

        if (!$row) {
            $this->redirect('missing_done');
        }

        // Force a fresh download when the stored attachment is missing or its file is gone.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $wpdb->update(
            $this->table(),
            ['local_attachment_id' => null, 'last_error' => null],
            ['id' => (int)$row['id']],
            ['%d','%s'],
            ['%d']
        );
        $row['local_attachment_id'] = null;

        $result = $this->perform_import($row);

        if (!$result) {
            $error = !empty($row['last_error']) ? $row['last_error'] : 'Onbekende importfout.';
            $this->redirect('missing_error_' . (int)$row['id']);
        }

        $url = add_query_arg([
            'action' => 'fsir_import_missing',
            '_wpnonce' => wp_create_nonce(self::NONCE),
        ], admin_url('admin-post.php'));
        wp_safe_redirect($url);
        exit;
    }

    private function import_next_request() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $row = $wpdb->get_row(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
            "SELECT * FROM {$this->table()} WHERE local_status = 'not_imported' AND last_seen_at IS NOT NULL ORDER BY CAST(plant_id AS UNSIGNED), plant_id LIMIT 1",
            ARRAY_A
        );

        if (!$row) {
            $this->redirect('bulk_done');
        }

        $result = $this->perform_import($row);

        if (!$result) {
            $error = !empty($row['last_error']) ? $row['last_error'] : 'Onbekende importfout.';
            $this->redirect('bulk_error_' . (int)$row['id']);
        }

        // Continue with exactly one image in the next HTTP request. This keeps
        // memory usage and execution time bounded even for the full repository.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $remaining = (int)$wpdb->get_var(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
            "SELECT COUNT(*) FROM {$this->table()} WHERE local_status = 'not_imported' AND last_seen_at IS NOT NULL"
        );

        if ($remaining > 0) {
            $url = add_query_arg([
                'action' => 'fsir_import_next',
                '_wpnonce' => wp_create_nonce(self::NONCE),
            ], admin_url('admin-post.php'));
            wp_safe_redirect($url);
            exit;
        }

        $this->redirect('bulk_done');
    }

    private function is_missing_attachment($row) {
        if ($row['local_status'] !== 'standard') {
            return false;
        }

        $attachment_id = !empty($row['local_attachment_id']) ? (int)$row['local_attachment_id'] : 0;
        if (!$attachment_id || get_post_type($attachment_id) !== 'attachment') {
            return true;
        }

        $file = get_attached_file($attachment_id);
        return !$file || !file_exists($file);
    }

    private function perform_import($row) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $url = esc_url_raw($row['image_url']);

        if (!$url) {
            $this->set_error($row['id'], 'Geen geldige FloraSelector asset-URL.');
            return false;
        }

        $tmp = download_url($url, 60);

        if (is_wp_error($tmp)) {
            $this->set_error($row['id'], $tmp->get_error_message());
            return false;
        }

        $file_name = sanitize_file_name($row['file_name']);
        if (!$file_name) {
            $file_name = sanitize_title($row['plant_id'] . '-' . $row['plant_name']) . '.webp';
        }

        $file_type = wp_check_filetype($file_name);
        $mime = $file_type['type'] ?: 'image/webp';

        $file = [
            'name' => $file_name,
            'type' => $mime,
            'tmp_name' => $tmp,
            'error' => 0,
            'size' => filesize($tmp),
        ];

        $title = $row['plant_id'] . ' - ' . $row['plant_name'];

        // Gebruik een bestaand FloraSelector attachment wanneer dit eerder is geïmporteerd.
        if (!empty($row['local_attachment_id'])) {
            wp_delete_file($tmp);
            return $this->link_existing_attachment($row, (int)$row['local_attachment_id']);
        }

        $existing_attachment = $this->find_existing_attachment($row['plant_id']);
        if ($existing_attachment) {
            wp_delete_file($tmp);
            return $this->link_existing_attachment($row, $existing_attachment);
        }

        add_filter('upload_dir', [$this, 'filter_core_upload_dir']);
        $attachment_id = media_handle_sideload($file, 0, $title);
        remove_filter('upload_dir', [$this, 'filter_core_upload_dir']);


        if (is_wp_error($attachment_id)) {
            wp_delete_file($tmp);
            $this->set_error($row['id'], $attachment_id->get_error_message());
            return false;
        }

        update_post_meta($attachment_id, '_floraselector_plant_id', $row['plant_id']);
        update_post_meta($attachment_id, '_floraselector_image_status', 'standard');
        update_post_meta($attachment_id, '_floraselector_asset_source', 'cloudflare-r2');
        update_post_meta($attachment_id, '_floraselector_asset_url', $row['image_url']);
        update_post_meta($attachment_id, '_floraselector_repository_version', self::VERSION);

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $wpdb->update(
            $this->table(),
            [
                'local_attachment_id' => $attachment_id,
                'local_status' => 'standard',
                'imported_at' => current_time('mysql'),
                'last_error' => null,
            ],
            ['id' => (int)$row['id']],
            ['%d','%s','%s','%s'],
            ['%d']
        );

        return true;
    }

    public function filter_core_upload_dir($dirs) {
        $dirs['subdir'] = '/floraselector/core';
        $dirs['path'] = trailingslashit($dirs['basedir']) . 'floraselector/core';
        $dirs['url'] = trailingslashit($dirs['baseurl']) . 'floraselector/core';
        return $dirs;
    }

    private function link_existing_attachment($row, $attachment_id) {
        global $wpdb;

        update_post_meta($attachment_id, '_floraselector_plant_id', $row['plant_id']);
        update_post_meta($attachment_id, '_floraselector_image_status', 'standard');
        update_post_meta($attachment_id, '_floraselector_asset_source', 'cloudflare-r2');
        update_post_meta($attachment_id, '_floraselector_asset_url', $row['image_url']);
        update_post_meta($attachment_id, '_floraselector_repository_version', self::VERSION);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $wpdb->update(
            $this->table(),
            [
                'local_attachment_id' => $attachment_id,
                'local_status' => 'standard',
                'imported_at' => current_time('mysql'),
                'last_error' => null,
            ],
            ['id' => (int)$row['id']],
            ['%d','%s','%s','%s'],
            ['%d']
        );

        return true;
    }

    private function set_error($id, $message) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
        $wpdb->update(
            $this->table(),
            ['last_error' => sanitize_textarea_field($message)],
            ['id' => (int)$id],
            ['%s'],
            ['%d']
        );
    }

    private function piwigo_datetime($value) {
        if (!$value) {
            return null;
        }

        $ts = strtotime($value);
        return $ts ? gmdate('Y-m-d H:i:s', $ts) : null;
    }

    private function check_admin() {
        if (!current_user_can('manage_options')) {
            wp_die('Onvoldoende rechten.');
        }

        check_admin_referer(self::NONCE);
    }

    private function redirect($message) {
        // Repository is an integrated FloraSelector admin page, not a Tools page.
        // Redirecting through tools.php causes WordPress to reject the page on
        // a clean installation with "Je hebt geen toestemming...".
        wp_safe_redirect(add_query_arg([
            'page' => 'tbpa-image-repository',
            'fsir_message' => $message,
        ], admin_url('admin.php')));
        exit;
    }

    private function notice($message) {
        if (strpos($message, 'sync_success_') === 0) {
            $count = (int) substr($message, strlen('sync_success_'));
            echo '<div class="notice notice-success is-dismissible"><p>Piwigo-scan afgerond: ' . esc_html($count) . ' afbeeldingen aan een Plant ID gekoppeld.</p></div>';
            return;
        }

        if ($message === 'bulk_done') {
            echo '<div class="notice notice-success is-dismissible"><p>Bulk-import afgerond. Alle beschikbare afbeeldingen zijn verwerkt.</p></div>';
            return;
        }

        if (strpos($message, 'bulk_error_') === 0) {
            $repo_id = (int)substr($message, strlen('bulk_error_'));
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional access to FloraSelector's own custom repository table; live admin state should not be cached.
            $error = $wpdb->get_var($wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Identifier is an internally generated FloraSelector table name, not user input.
                "SELECT last_error FROM {$this->table()} WHERE id = %d", $repo_id
            ));
            echo '<div class="notice notice-error is-dismissible"><p>Bulk-import is gestopt bij repository-item ' .
                esc_html($repo_id) . '. Fout: ' . esc_html($error ?: 'Onbekende importfout.') . '</p></div>';
            return;
        }

        $messages = [
            'settings_saved' => ['success', 'Instellingen opgeslagen.'],
            'settings_error' => ['error', 'Ongeldige instellingen.'],
            'sync_success' => ['success', 'Core-catalogus vernieuwd en R2-koppelingen bijgewerkt.'],
            'sync_empty' => ['warning', 'Piwigo gaf afbeeldingen terug, maar geen enkele kon aan een Plant ID worden gekoppeld. Controleer de bestandsnamen.'],
            'sync_error' => ['error', 'Core-catalogus kon niet worden vernieuwd.'],
            'import_success' => ['success', 'Afbeelding succesvol geïmporteerd.'],
            'import_error' => ['error', 'Afbeelding kon niet worden geïmporteerd. Bekijk de repository-status voor de fout.'],
            'protected' => ['warning', 'Deze afbeelding is beschermd en is niet overschreven.'],
        ];

        if (isset($messages[$message])) {
            echo '<div class="notice notice-' . esc_attr($messages[$message][0]) . ' is-dismissible"><p>' .
                esc_html($messages[$message][1]) . '</p></div>';
        }
    }
}

$GLOBALS['tbpa_floraselector_integrated_repository'] = new FloraSelector_Integrated_Image_Repository();

function tbpa_floraselector_integrated_repository_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Je hebt geen toestemming om de FloraSelector Image Repository te beheren.', 'floraselector'));
    }
    $repo = $GLOBALS['tbpa_floraselector_integrated_repository'] ?? null;
    if ($repo instanceof FloraSelector_Integrated_Image_Repository) {
        $repo->render_integrated_page();
    }
}



