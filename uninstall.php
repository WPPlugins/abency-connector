<?php
/**
 * Neteja en desinstal·lar el plugin: opcions de pairing i taula de propostes.
 *
 * @package Abency\Connector
 */

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$abency_connector_options = array(
    'abency_connector_base_url',
    'abency_connector_plugin_token',
    'abency_connector_api_token',
    'abency_connector_brand_id',
    'abency_connector_org_id',
    'abency_connector_callback_tpl',
    'abency_connector_paired_at',
    'abency_connector_author_id',
    'abency_connector_version',
);

foreach ($abency_connector_options as $abency_connector_option) {
    delete_option($abency_connector_option);
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own custom table on uninstall.
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}abency_proposals");
