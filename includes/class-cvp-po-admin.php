<?php
if ( ! defined( 'WPINC' ) ) die;

class CVP_PO_Admin {
    private $plugin_name;
    private $version;

    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;

        add_action( 'init', [ $this, 'register_cpt' ] );
        add_action( 'add_meta_boxes', [ $this, 'add_meta_boxes' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_styles' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
        add_action( 'save_post', [ $this, 'save_group_meta' ] );
        add_action( 'save_post_product', [ $this, 'save_product_options_meta' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );

        add_action( 'wp_ajax_po_load_group_fields', [ $this, 'load_group_fields_ajax' ] );
        add_action( 'wp_ajax_po_save_rule', [ $this, 'ajax_save_rule' ] );
        add_action( 'wp_ajax_po_delete_rule', [ $this, 'ajax_delete_rule' ] );
        add_action( 'wp_ajax_cvp_po_list_groups', [ $this, 'ajax_list_groups' ] );
        add_action( 'wp_ajax_cvp_po_get_group', [ $this, 'ajax_get_group' ] );
        add_action( 'wp_ajax_cvp_po_save_group', [ $this, 'ajax_save_group' ] );
        add_action( 'wp_ajax_cvp_po_delete_group', [ $this, 'ajax_delete_group' ] );
    }

    public function enqueue_styles( $hook ) {
        $screen = get_current_screen();
        if ( strpos( $screen->id, 'po_group' ) !== false || $screen->id === 'product' || $screen->id === 'toplevel_page_conversion-pro-settings' ) {
            wp_enqueue_style( 'cvp-po-admin', CVP_PLUGIN_URL . 'assets/css/cvp-po-admin.css', [], $this->version );
        }
    }

    public function enqueue_scripts( $hook ) {
        $screen = get_current_screen();
        if ( strpos( $screen->id, 'po_group' ) !== false || $screen->id === 'product' || $screen->id === 'toplevel_page_conversion-pro-settings' ) {
            wp_enqueue_media();
            wp_enqueue_script( 'cvp-po-admin', CVP_PLUGIN_URL . 'assets/js/cvp-po-admin.js', [ 'jquery', 'jquery-ui-sortable' ], $this->version, true );
            wp_localize_script( 'cvp-po-admin', 'po_admin_ajax', [
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'po-admin-nonce' )
            ] );
        }
    }

    public function register_cpt() {
        $labels = [
            'name'          => 'Groups',
            'singular_name' => 'Group',
            'menu_name'     => 'Product Options',
            'add_new'       => 'Add New',
            'add_new_item'  => 'Add New Group',
            'edit_item'     => 'Edit Group',
            'all_items'     => 'Groups',
        ];
        $args = [
            'labels'          => $labels,
            'public'          => false,
            'show_ui'         => false,
            'show_in_menu'    => false,
            'menu_icon'       => 'dashicons-forms',
            'supports'        => [ 'title' ],
            'capability_type' => 'page',
            'menu_position'   => 58,
        ];
        register_post_type( 'po_group', $args );
    }

    public function add_meta_boxes() {
        add_meta_box( 'po_group_metabox', 'Group Template Builder', [ $this, 'render_group_metabox' ], 'po_group', 'normal', 'high' );
        add_meta_box( 'po_product_options_metabox', 'Product Options', [ $this, 'render_product_options_metabox' ], 'product', 'normal', 'high' );
    }

    public function render_group_metabox( $post ) {
        wp_nonce_field( 'po_save_group', 'po_group_nonce' );
        require CVP_PLUGIN_DIR . 'includes/po/partials/global-meta-box-display.php';
    }

    public function render_product_options_metabox( $post ) {
        wp_nonce_field( 'po_save_product_options', 'po_product_options_nonce' );
        require CVP_PLUGIN_DIR . 'includes/po/partials/product-meta-box-display.php';
    }

    public function save_group_meta( $post_id ) {
        if ( ! isset( $_POST['po_group_nonce'] ) || ! wp_verify_nonce( $_POST['po_group_nonce'], 'po_save_group' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        $this->save_fields_to_meta( $post_id, '_po_fields' );
    }

    public function save_product_options_meta( $post_id ) {
        if ( ! isset( $_POST['po_product_options_nonce'] ) || ! wp_verify_nonce( $_POST['po_product_options_nonce'], 'po_save_product_options' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;

        $this->save_fields_to_meta( $post_id, '_po_product_fields' );

        if ( isset( $_POST['po_overridden_groups'] ) ) {
            $list = explode( ',', sanitize_text_field( $_POST['po_overridden_groups'] ) );
            $clean_list = array_filter( array_unique( array_map( 'intval', $list ) ) );
            update_post_meta( $post_id, '_po_overridden_groups', $clean_list );
        }
    }

    private function save_fields_to_meta( $post_id, $meta_key ) {
        $fields = [];
        if ( isset( $_POST['po_field'] ) && is_array( $_POST['po_field'] ) ) {
            foreach ( $_POST['po_field'] as $f_data ) {
                $field = [
                    'label'    => sanitize_text_field( $f_data['label'] ),
                    'type'     => sanitize_text_field( $f_data['type'] ),
                    'required' => isset( $f_data['required'] ) ? 1 : 0,
                    'options'  => []
                ];
                if ( isset( $f_data['options'] ) && is_array( $f_data['options'] ) ) {
                    foreach ( $f_data['options'] as $o_data ) {
                        $field['options'][] = [
                            'label' => sanitize_text_field( $o_data['label'] ),
                            'price' => isset( $o_data['price'] ) ? wc_format_decimal( $o_data['price'] ) : 0,
                            'image' => isset( $o_data['image'] ) ? intval( $o_data['image'] ) : ''
                        ];
                    }
                }
                $fields[] = $field;
            }
        }
        update_post_meta( $post_id, $meta_key, $fields );
    }

    public function load_group_fields_ajax() {
        check_ajax_referer( 'po-admin-nonce', 'nonce' );
        $group_id = isset( $_POST['group_id'] ) ? intval( $_POST['group_id'] ) : 0;
        $fields = get_post_meta( $group_id, '_po_fields', true );
        if ( empty( $fields ) ) wp_send_json_error( 'No fields found in this group.' );
        wp_send_json_success( $fields );
    }

    // Product Options settings UI is embedded in Conversion Pro admin.

    public function ajax_save_rule() {
        check_ajax_referer( 'po-admin-nonce', 'nonce' );
        $rules = get_option( 'po_global_rules', [] );
        $rid = isset( $_POST['rule_id'] ) ? sanitize_text_field( $_POST['rule_id'] ) : '';

        $data = [
            'group_id' => intval( $_POST['group_id'] ),
            'cat_id'   => intval( $_POST['cat_id'] ),
        ];

        if ( $rid !== '' ) {
            $rules[$rid] = $data;
            $msg = 'Rule updated successfully!';
        } else {
            $rules[] = $data;
            $rid = array_key_last( $rules );
            $msg = 'Rule created successfully!';
        }

        update_option( 'po_global_rules', $rules );

        $g_title = get_the_title( $data['group_id'] );
        $c_name = ( $data['cat_id'] == 0 ) ? 'All Products' : get_term( $data['cat_id'] )->name;

        wp_send_json_success( [
            'id'       => $rid,
            'group'    => $g_title,
            'cat'      => $c_name,
            'group_id' => $data['group_id'],
            'cat_id'   => $data['cat_id'],
            'msg'      => $msg
        ] );
    }

    public function ajax_delete_rule() {
        check_ajax_referer( 'po-admin-nonce', 'nonce' );
        $rules = get_option( 'po_global_rules', [] );
        $id = intval( $_POST['rule_id'] );
        if ( isset( $rules[$id] ) ) {
            unset( $rules[$id] );
            update_option( 'po_global_rules', $rules );
            wp_send_json_success();
        }
        wp_send_json_error();
    }

    public function register_settings() {
        register_setting( 'po_settings_group', 'po_settings' );
        add_settings_section( 'po_display_section', 'Display Settings', null, 'po_settings' );
        add_settings_field( 'po_show_swatch_images', 'Swatch Thumbnails', [ $this, 'render_swatch_field' ], 'po_settings', 'po_display_section' );

        add_settings_section( 'po_method_section', 'Frontend Methods & Documentation', null, 'po_settings' );
        add_settings_field( 'po_display_method', 'Display Method', [ $this, 'render_method_field' ], 'po_settings', 'po_method_section' );
        add_settings_field( 'po_display_hook', 'WooCommerce Hook', [ $this, 'render_hook_field' ], 'po_settings', 'po_method_section' );
        add_settings_field( 'po_shortcodes', 'Available Shortcodes', [ $this, 'render_shortcode_info' ], 'po_settings', 'po_method_section' );
    }

    public function sanitize_settings( $input ) {
        $output = [];
        $output['show_swatch_images'] = isset( $input['show_swatch_images'] ) ? '1' : '0';
        $output['display_method'] = ( isset( $input['display_method'] ) && $input['display_method'] === 'shortcode' ) ? 'shortcode' : 'hook';
        $allowed_hooks = [
            'woocommerce_before_add_to_cart_button',
            'woocommerce_after_add_to_cart_button',
            'woocommerce_before_add_to_cart_form',
            'woocommerce_after_add_to_cart_form',
            'woocommerce_single_product_summary'
        ];
        $hook = sanitize_text_field( $input['display_hook'] ?? 'woocommerce_before_add_to_cart_button' );
        $output['display_hook'] = in_array( $hook, $allowed_hooks, true ) ? $hook : 'woocommerce_before_add_to_cart_button';
        return $output;
    }

    public function ajax_list_groups() {
        check_ajax_referer( 'po-admin-nonce', 'nonce' );
        $groups = get_posts( [ 'post_type' => 'po_group', 'numberposts' => -1, 'post_status' => 'publish' ] );
        $data = [];
        foreach ( $groups as $g ) $data[] = [ 'id' => $g->ID, 'title' => $g->post_title ];
        wp_send_json_success( [ 'groups' => $data ] );
    }

    public function ajax_get_group() {
        check_ajax_referer( 'po-admin-nonce', 'nonce' );
        $group_id = isset( $_POST['group_id'] ) ? intval( $_POST['group_id'] ) : 0;
        $post = get_post( $group_id );
        if ( ! $post || $post->post_type !== 'po_group' ) wp_send_json_error( 'Invalid group.' );
        $fields = get_post_meta( $group_id, '_po_fields', true );
        if ( ! is_array( $fields ) ) $fields = [];
        wp_send_json_success( [
            'id'     => $group_id,
            'title'  => $post->post_title,
            'fields' => $fields
        ] );
    }

    public function ajax_save_group() {
        check_ajax_referer( 'po-admin-nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorized' );

        $group_id = isset( $_POST['group_id'] ) ? intval( $_POST['group_id'] ) : 0;
        $title = sanitize_text_field( $_POST['title'] ?? 'Untitled Group' );
        $fields_raw = [];
        if ( ! empty( $_POST['fields'] ) ) {
            $decoded = json_decode( wp_unslash( $_POST['fields'] ), true );
            if ( is_array( $decoded ) ) $fields_raw = $decoded;
        }
        $fields = $this->sanitize_fields_array( $fields_raw );

        if ( $group_id > 0 ) {
            wp_update_post( [ 'ID' => $group_id, 'post_title' => $title ] );
        } else {
            $group_id = wp_insert_post( [
                'post_title'  => $title,
                'post_status' => 'publish',
                'post_type'   => 'po_group'
            ] );
        }

        if ( $group_id && ! is_wp_error( $group_id ) ) {
            update_post_meta( $group_id, '_po_fields', $fields );
            wp_send_json_success( [ 'id' => $group_id, 'title' => $title ] );
        }
        wp_send_json_error( 'Failed to save group.' );
    }

    public function ajax_delete_group() {
        check_ajax_referer( 'po-admin-nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorized' );
        $group_id = isset( $_POST['group_id'] ) ? intval( $_POST['group_id'] ) : 0;
        if ( $group_id ) {
            wp_delete_post( $group_id, true );
            wp_send_json_success();
        }
        wp_send_json_error( 'Invalid group.' );
    }

    private function sanitize_fields_array( $fields_raw ) {
        $fields = [];
        if ( ! is_array( $fields_raw ) ) return $fields;
        foreach ( $fields_raw as $f_data ) {
            $field = [
                'label'    => sanitize_text_field( $f_data['label'] ?? '' ),
                'type'     => sanitize_text_field( $f_data['type'] ?? 'text' ),
                'required' => ! empty( $f_data['required'] ) ? 1 : 0,
                'options'  => []
            ];
            if ( isset( $f_data['options'] ) && is_array( $f_data['options'] ) ) {
                foreach ( $f_data['options'] as $o_data ) {
                    $field['options'][] = [
                        'label' => sanitize_text_field( $o_data['label'] ?? '' ),
                        'price' => isset( $o_data['price'] ) ? wc_format_decimal( $o_data['price'] ) : 0,
                        'image' => isset( $o_data['image'] ) ? intval( $o_data['image'] ) : ''
                    ];
                }
            }
            $fields[] = $field;
        }
        return $fields;
    }

    public function render_swatch_field() {
        $o = get_option( 'po_settings' );
        $c = isset( $o['show_swatch_images'] ) ? $o['show_swatch_images'] : '1';
        ?>
        <label>
            <input type="checkbox" name="po_settings[show_swatch_images]" value="1" <?php checked( $c, '1' ); ?>>
            Show thumbnail images inside radio button options (Swatches).
        </label>
        <p class="description">If enabled, radio buttons with assigned images will display as clickable image tiles.</p>
        <?php
    }

    public function render_method_field() {
        $o = get_option( 'po_settings' );
        $m = isset( $o['display_method'] ) ? $o['display_method'] : 'hook';
        ?>
        <label><input type="radio" name="po_settings[display_method]" value="hook" <?php checked( $m, 'hook' ); ?>> <strong>Hook (Automatic)</strong></label>
        <p class="description" style="margin-bottom: 10px;">Automatically inject fields into the product page using a standard WooCommerce action.</p>

        <label><input type="radio" name="po_settings[display_method]" value="shortcode" <?php checked( $m, 'shortcode' ); ?>> <strong>Shortcode (Manual)</strong></label>
        <p class="description">Disable automatic injection and place fields manually using shortcodes in your page builder or theme files.</p>
        <?php
    }

    public function render_hook_field() {
        $o = get_option( 'po_settings' );
        $s = isset( $o['display_hook'] ) ? $o['display_hook'] : 'woocommerce_before_add_to_cart_button';
        $hooks = [
            'woocommerce_before_add_to_cart_button' => 'Before Add to Cart Button (Recommended)',
            'woocommerce_after_add_to_cart_button'  => 'After Add to Cart Button',
            'woocommerce_before_add_to_cart_form'   => 'Before Add to Cart Form',
            'woocommerce_after_add_to_cart_form'    => 'After Add to Cart Form',
            'woocommerce_single_product_summary'    => 'Inside Product Summary'
        ];
        ?>
        <select name="po_settings[display_hook]" id="po_display_hook_select">
            <?php foreach ( $hooks as $k => $v ) echo "<option value='$k' " . selected( $s, $k, false ) . ">$v</option>"; ?>
        </select>
        <p class="description">Select where the options should appear when using the <strong>Hook</strong> method.</p>
        <?php
    }

    public function render_shortcode_info() {
        ?>
        <div class="po-shortcode-docs" style="background: #f0f0f1; padding: 15px; border-left: 4px solid #2271b1; border-radius: 4px;">
            <p style="margin-top:0;"><strong>Use these shortcodes to place elements anywhere on the product page:</strong></p>

            <div style="margin-bottom: 12px;">
                <code>[product_options_fields]</code>
                <span class="description">Displays all custom input fields (Text, Radio, etc.).</span>
            </div>

            <div style="margin-bottom: 12px;">
                <code>[product_options_gallery]</code>
                <span class="description">Displays the dynamic, slidable product image gallery.</span>
            </div>

            <div>
                <code>[product_options_price]</code>
                <span class="description">Displays the <strong>Real-Time Dynamic Price</strong>. Highly recommended for WoodMart or custom layouts.</span>
            </div>
        </div>
        <?php
    }
}
