<?php
if ( ! defined( 'WPINC' ) ) die;

class CVP_Admin {
    private $options;

    public function __construct( $options ) { 
        $this->options = $options; 
        add_action( 'admin_menu', [ $this, 'add_menu' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
    }

    public function add_menu() {
        add_menu_page( 'Conversion Pro', 'Conversion Pro', 'manage_options', 'conversion-pro-settings', [ $this, 'render_page' ], 'dashicons-cart', 58 );
    }

    public function register_settings() { 
        register_setting( 'cvp_options_group', 'dbn_settings', [ $this, 'sanitize' ] ); 
    }

    public function enqueue_admin_assets( $hook ) {
        if ( 'toplevel_page_conversion-pro-settings' !== $hook ) return;

        wp_enqueue_style( 'cvp-admin-styles', CVP_PLUGIN_URL . 'assets/css/cvp-admin-styles.css', [], CVP_VERSION );
        wp_enqueue_script( 'cvp-admin-scripts', CVP_PLUGIN_URL . 'assets/js/cvp-admin-scripts.js', ['jquery'], CVP_VERSION, true );
        
        // Load Select2 for Rules
        wp_enqueue_style( 'select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css' );
        wp_enqueue_script( 'select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', ['jquery'] );

        wp_localize_script( 'cvp-admin-scripts', 'cvp_admin_data', [
            'ajax_url'     => admin_url( 'admin-ajax.php' ),
            'save_nonce'   => wp_create_nonce( 'cvp_save_nonce' ),
            'search_nonce' => wp_create_nonce( 'cvp_search_nonce' ),
            'button_text_rules' => $this->options['button_text_rules'] ?? [],
            'popup_text_rules'  => $this->options['popup_text_rules'] ?? []
        ]);
    }

    public function render_toggle($key, $label) {
        $val = $this->options[$key] ?? 'no';
        ?>
        <div class="cvp-setting-col">
            <div class="cvp-toggle-wrapper">
                <label class="cvp-toggle-switch">
                    <input type="checkbox" name="dbn_settings[<?php echo $key; ?>]" value="yes" <?php checked($val, 'yes'); ?>>
                    <span class="cvp-toggle-slider"></span>
                </label>
                <div class="cvp-toggle-label">
                    <strong><?php echo esc_html($label); ?></strong>
                </div>
            </div>
        </div>
        <?php
    }

    public function sanitize( $input ) {
        $output = [];
        $defaults = CVP_Loader::instance()->get_defaults();
        $toggles = [
            'enable_single_page','enable_shop_page','enable_popup_checkout','enable_sticky_mobile','enable_elementor','enable_shortcode','enable_product_options',
            'pixel_event_pageview','pixel_event_viewcontent','pixel_event_initiate_checkout','pixel_event_purchase'
        ];
        foreach($toggles as $k) $output[$k] = (isset($input[$k]) && $input[$k]==='yes') ? 'yes' : 'no';
        
        $output['pixel_id'] = sanitize_text_field($input['pixel_id']??'');
        $output['capi_token'] = sanitize_text_field($input['capi_token']??'');
        $output['test_event_code'] = sanitize_text_field($input['test_event_code']??'');
        $output['button_text_global'] = sanitize_text_field($input['button_text_global']??$defaults['button_text_global']);
        $output['popup_info_text_global'] = sanitize_text_field($input['popup_info_text_global']??$defaults['popup_info_text_global']);
        $output['button_style'] = sanitize_key($input['button_style']??'dbn-btn-filled');
        $output['button_position_single'] = sanitize_key($input['button_position_single']??'before');
        $output['button_position_shop'] = sanitize_key($input['button_position_shop']??'after');
        $output['checkout_label_name'] = sanitize_text_field($input['checkout_label_name'] ?? $defaults['checkout_label_name']);
        $output['checkout_label_phone'] = sanitize_text_field($input['checkout_label_phone'] ?? $defaults['checkout_label_phone']);
        $output['checkout_label_address'] = sanitize_text_field($input['checkout_label_address'] ?? $defaults['checkout_label_address']);
        $output['checkout_placeholder_name'] = sanitize_text_field($input['checkout_placeholder_name'] ?? $defaults['checkout_placeholder_name']);
        $output['checkout_placeholder_phone'] = sanitize_text_field($input['checkout_placeholder_phone'] ?? $defaults['checkout_placeholder_phone']);
        $output['checkout_placeholder_address'] = sanitize_text_field($input['checkout_placeholder_address'] ?? $defaults['checkout_placeholder_address']);
        $output['checkout_place_order_text'] = sanitize_text_field($input['checkout_place_order_text'] ?? $defaults['checkout_place_order_text']);

        $existing = get_option('dbn_settings');
        $output['static_shipping_methods'] = isset($input['static_shipping_methods']) ? $input['static_shipping_methods'] : ($existing['static_shipping_methods'] ?? []);

        foreach(['button_text_rules','popup_text_rules'] as $rk) {
            $output[$rk]=[]; 
            if(isset($input[$rk])) {
                foreach($input[$rk] as $r) {
                    if(!empty($r['values'])) {
                        $output[$rk][]=[
                            'type'=>sanitize_key($r['type']),
                            'values'=>array_map('absint',(array)$r['values']),
                            'text'=>sanitize_text_field($r['text'])
                        ];
                    }
                }
            }
        }
        return $output;
    }

    public function get_shipping_table_html($methods) {
        if(empty($methods)) return '<p style="color:#777; font-style:italic; padding:10px;">No shipping methods synced.</p>';
        $html = '<table class="cvp-material-table"><thead><tr><th>Method</th><th>Cost</th></tr></thead><tbody>';
        foreach($methods as $m) $html .= "<tr><td><strong>".esc_html($m['label'])."</strong></td><td>".wp_kses_post($m['formatted'])."</td></tr>";
        return $html.'</tbody></table>';
    }

    public function render_page() {
        include CVP_PLUGIN_DIR . 'includes/class-cvp-admin-view.php';
    }
}
