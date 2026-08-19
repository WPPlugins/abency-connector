<?php
/**
 * Emmagatzematge de configuració i secrets del pairing (a wp_options).
 *
 * NOTA de seguretat: wp_options no és un magatzem de secrets fort. Per això el
 * plugin_token només autoritza el namespace REST propi del plugin (mínim
 * privilegi) i el token cap a Abency està pinned a la brand.
 *
 * @package Abency\Connector
 */

if (! defined('ABSPATH')) {
    exit;
}

class Abency_Settings {

    const OPT_ABENCY_BASE     = 'abency_connector_base_url';   // https://app.abency.com
    const OPT_PLUGIN_TOKEN    = 'abency_connector_plugin_token'; // Abency → WP (verifiquem entrades)
    const OPT_API_TOKEN       = 'abency_connector_api_token';    // WP → Abency (Bearer als callbacks)
    const OPT_BRAND_ID        = 'abency_connector_brand_id';
    const OPT_ORG_ID          = 'abency_connector_org_id';
    const OPT_CALLBACK_TPL     = 'abency_connector_callback_tpl'; // plantilla amb __ID__
    const OPT_PAIRED_AT       = 'abency_connector_paired_at';
    const OPT_AUTHOR_ID       = 'abency_connector_author_id';   // autor del contingut creat

    public static function get($key, $default = '') {
        return get_option($key, $default);
    }

    public static function set($key, $value) {
        update_option($key, $value, false);
    }

    public static function is_paired() {
        return (bool) self::get(self::OPT_PLUGIN_TOKEN) && (bool) self::get(self::OPT_API_TOKEN);
    }

    /**
     * Desa el resultat d'un pairing correcte.
     *
     * @param array $data Camps retornats per Abency + la base URL usada.
     */
    public static function store_pairing(array $data) {
        self::set(self::OPT_ABENCY_BASE, esc_url_raw($data['abency_base'] ?? ''));
        self::set(self::OPT_PLUGIN_TOKEN, sanitize_text_field($data['plugin_token'] ?? ''));
        self::set(self::OPT_API_TOKEN, sanitize_text_field($data['abency_api_token'] ?? ''));
        self::set(self::OPT_BRAND_ID, (int) ($data['brand_id'] ?? 0));
        self::set(self::OPT_ORG_ID, (int) ($data['organization_id'] ?? 0));
        self::set(self::OPT_CALLBACK_TPL, esc_url_raw($data['abency_callback_url'] ?? ''));
        self::set(self::OPT_PAIRED_AT, gmdate('c'));
    }

    /**
     * Esborra tots els secrets del pairing (desvincular).
     */
    public static function clear_pairing() {
        foreach (array(
            self::OPT_PLUGIN_TOKEN,
            self::OPT_API_TOKEN,
            self::OPT_BRAND_ID,
            self::OPT_ORG_ID,
            self::OPT_CALLBACK_TPL,
            self::OPT_PAIRED_AT,
            self::OPT_AUTHOR_ID,
        ) as $key) {
            delete_option($key);
        }
    }
}
