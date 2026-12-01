<?php
/**
 * Pantalla d'administració: vinculació amb Abency i cua de canvis pendents
 * (revisar → previsualitzar → aprovar / rebutjar).
 *
 * @package Abency\Connector
 */

if (! defined('ABSPATH')) {
    exit;
}

class Abency_Admin {

    const CAP  = 'publish_posts';
    const SLUG = 'abency-connector';

    /** Keep native editors working and admit editors with a CPT-specific publish capability. */
    public static function menu_capability() {
        if (current_user_can(self::CAP)) {
            return self::CAP;
        }
        foreach (get_post_types(array('public' => true, 'show_in_rest' => true), 'objects') as $type) {
            if (current_user_can($type->cap->publish_posts)) {
                return $type->cap->publish_posts;
            }
        }
        return self::CAP;
    }

    public function register() {
        add_action('admin_menu', array($this, 'menu'));
        add_action('admin_post_abency_pair', array($this, 'handle_pair'));
        add_action('admin_post_abency_unpair', array($this, 'handle_unpair'));
        add_action('admin_post_abency_approve', array($this, 'handle_approve'));
        add_action('admin_post_abency_reject', array($this, 'handle_reject'));
    }

    public function menu() {
        add_menu_page(
            'Abency',
            'Abency',
            self::menu_capability(),
            self::SLUG,
            array($this, 'render'),
            self::menu_icon(),
            30
        );
    }

    /**
     * Icona del menú: el mark d'Abency com a data URI SVG (base64). Si no es pot
     * llegir l'asset, torna a un dashicon estàndard.
     */
    private static function menu_icon() {
        $svg = @file_get_contents(ABENCY_CONNECTOR_DIR . 'assets/menu-icon.svg');
        if (! $svg) {
            return 'dashicons-edit';
        }

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public function render() {
        if (! current_user_can(self::menu_capability())) {
            wp_die(esc_html__('You do not have permission to access this page.', 'abency-connector'));
        }

        echo '<div class="wrap"><h1>Abency Connector</h1>';

        if (! empty($_GET['abency_notice'])) {
            echo '<div class="notice notice-info is-dismissible"><p>'
                . esc_html(sanitize_text_field(wp_unslash($_GET['abency_notice'])))
                . '</p></div>';
        }

        if (Abency_Settings::is_paired()) {
            $this->render_pending();
        } else {
            $this->render_pairing_form();
        }

        echo '</div>';
    }

    private function render_pairing_form() {
        $action = admin_url('admin-post.php');
        echo '<p>' . esc_html__('Pair this WordPress site with Abency. Generate a code in Abency (Brand → Integrations → WordPress → Pair plugin) and paste it here.', 'abency-connector') . '</p>';
        echo '<form method="post" action="' . esc_url($action) . '">';
        wp_nonce_field('abency_pair');
        echo '<input type="hidden" name="action" value="abency_pair" />';
        echo '<table class="form-table"><tbody>';
        echo '<tr><th><label for="abency_base">' . esc_html__('Abency URL', 'abency-connector') . '</label></th><td><input name="abency_base" id="abency_base" type="url" class="regular-text" placeholder="https://app.abency.com" required /></td></tr>';
        echo '<tr><th><label for="abency_code">' . esc_html__('Pairing code', 'abency-connector') . '</label></th><td><input name="abency_code" id="abency_code" type="text" class="regular-text" placeholder="XXXX-XXXX-XXXX" required /></td></tr>';
        echo '</tbody></table>';
        submit_button(__('Pair', 'abency-connector'));
        echo '</form>';
    }

    private function render_pending() {
        $brand = (int) Abency_Settings::get(Abency_Settings::OPT_BRAND_ID);

        /* translators: %d: Abency brand identifier. */
        echo '<p>' . esc_html(sprintf(__('Paired with Abency (brand #%d).', 'abency-connector'), $brand)) . ' ';
        $unpair = wp_nonce_url(admin_url('admin-post.php?action=abency_unpair'), 'abency_unpair');
        echo '<a href="' . esc_url($unpair) . '" class="button">' . esc_html__('Unpair', 'abency-connector') . '</a></p>';

        $pending = Abency_Proposals::pending();

        echo '<h2>' . esc_html__('Changes pending approval', 'abency-connector') . '</h2>';

        if (empty($pending)) {
            echo '<p>' . esc_html__('No pending changes.', 'abency-connector') . '</p>';
            return;
        }

        echo '<table class="wp-list-table widefat fixed striped"><thead><tr>'
            . '<th>' . esc_html__('Content', 'abency-connector') . '</th>'
            . '<th>' . esc_html__('Changes', 'abency-connector') . '</th>'
            . '<th>' . esc_html__('Received', 'abency-connector') . '</th>'
            . '<th>' . esc_html__('Actions', 'abency-connector') . '</th>'
            . '</tr></thead><tbody>';

        foreach ($pending as $p) {
            $post_id   = (int) $p['wp_post_id'];
            if (! current_user_can('edit_post', $post_id)) {
                continue;
            }
            $title     = get_the_title($post_id);
            $fields    = is_array($p['fields']) ? array_keys($p['fields']) : array();
            $preview   = add_query_arg(array(
                'abency_preview' => $p['id'],
                '_wpnonce'       => wp_create_nonce('abency_preview_' . $p['id']),
            ), get_permalink($post_id));

            $approve = wp_nonce_url(admin_url('admin-post.php?action=abency_approve&id=' . $p['id']), 'abency_approve_' . $p['id']);
            $reject  = wp_nonce_url(admin_url('admin-post.php?action=abency_reject&id=' . $p['id']), 'abency_reject_' . $p['id']);

            echo '<tr>';
            /* translators: %d: WordPress post ID. */
            echo '<td><strong>' . esc_html($title ?: sprintf(__('(#%d)', 'abency-connector'), $post_id)) . '</strong></td>';
            echo '<td>' . esc_html(implode(', ', $fields)) . '</td>';
            echo '<td>' . esc_html($p['created_at']) . '</td>';
            echo '<td>'
                . '<a class="button" target="_blank" href="' . esc_url($preview) . '">' . esc_html__('Preview', 'abency-connector') . '</a> '
                . '<a class="button button-primary" href="' . esc_url($approve) . '" onclick="return confirm(\'' . esc_js(__('Approve and publish this change?', 'abency-connector')) . '\')">' . esc_html__('Approve', 'abency-connector') . '</a> '
                . '<a class="button" href="' . esc_url($reject) . '" onclick="return confirm(\'' . esc_js(__('Reject this change?', 'abency-connector')) . '\')">' . esc_html__('Reject', 'abency-connector') . '</a>'
                . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    // ── Handlers ────────────────────────────────────────────────────────────

    public function handle_pair() {
        $this->guard('abency_pair');

        $base = isset($_POST['abency_base']) ? esc_url_raw(wp_unslash($_POST['abency_base'])) : '';
        $code = isset($_POST['abency_code']) ? sanitize_text_field(wp_unslash($_POST['abency_code'])) : '';

        $result = Abency_Pairing::pair($base, $code);

        if (! is_wp_error($result)) {
            // Content created by Abency is attributed to whoever pairs the plugin.
            Abency_Settings::set(Abency_Settings::OPT_AUTHOR_ID, get_current_user_id());
        }

        $this->redirect_with_notice(is_wp_error($result) ? $result->get_error_message() : __('Paired successfully.', 'abency-connector'));
    }

    public function handle_unpair() {
        $this->guard('abency_unpair');
        Abency_Settings::clear_pairing();
        $this->redirect_with_notice(__('Unpaired.', 'abency-connector'));
    }

    public function handle_approve() {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $this->guard('abency_approve_' . $id);

        $result = Abency_Proposals::approve($id);
        $this->redirect_with_notice(is_wp_error($result) ? $result->get_error_message() : __('Change approved and published.', 'abency-connector'));
    }

    public function handle_reject() {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $this->guard('abency_reject_' . $id);

        $result = Abency_Proposals::reject($id);
        $this->redirect_with_notice(is_wp_error($result) ? $result->get_error_message() : __('Change rejected.', 'abency-connector'));
    }

    private function guard($nonce_action) {
        if (! current_user_can(self::menu_capability())) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'abency-connector'));
        }

        $nonce = isset($_REQUEST['_wpnonce']) ? sanitize_text_field(wp_unslash($_REQUEST['_wpnonce'])) : '';
        if (! wp_verify_nonce($nonce, $nonce_action)) {
            wp_die(esc_html__('Invalid nonce.', 'abency-connector'));
        }
    }

    private function redirect_with_notice($message) {
        $url = add_query_arg(array(
            'page'          => self::SLUG,
            'abency_notice' => rawurlencode($message),
        ), admin_url('admin.php'));

        wp_safe_redirect($url);
        exit;
    }
}
