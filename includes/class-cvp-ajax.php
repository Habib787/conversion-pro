<?php
if ( ! defined( 'WPINC' ) ) die;

class CVP_AJAX {
    private $options;

    public function __construct( $options ) {
        $this->options = $options;
        add_action( 'wp_ajax_cvp_save_settings_ajax', [ $this, 'save_settings_ajax_handler' ] );
        add_action( 'wp_ajax_cvp_search_items', [ $this, 'search_items_callback' ] );
        add_action( 'wp_ajax_cvp_sync_shipping', [ $this, 'sync_shipping_callback' ] );
        add_action( 'wp_ajax_cvp_clear_shipping', [ $this, 'clear_shipping_callback' ] );
        add_action( 'wp_ajax_cvp_load_vars', [ $this, 'load_vars_callback' ] );
        add_action( 'wp_ajax_nopriv_cvp_load_vars', [ $this, 'load_vars_callback' ] );
        add_action( 'wp_ajax_cvp_place_order', [ $this, 'place_order_callback' ] );
        add_action( 'wp_ajax_nopriv_cvp_place_order', [ $this, 'place_order_callback' ] );
        add_action( 'wp_ajax_cvp_track_initiate_checkout', [ $this, 'track_initiate_checkout' ] );
        add_action( 'wp_ajax_nopriv_cvp_track_initiate_checkout', [ $this, 'track_initiate_checkout' ] );
        add_action( 'wp_ajax_cvp_track_viewcontent', [ $this, 'track_viewcontent' ] );
        add_action( 'wp_ajax_nopriv_cvp_track_viewcontent', [ $this, 'track_viewcontent' ] );
    }

    public function load_vars_callback() {
        check_ajax_referer( 'cvp_nonce', 'nonce' );
        $product_id = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;
        $product    = wc_get_product( $product_id );
        
        if ( ! $product || ! $product->is_type('variable') ) wp_send_json_error();

        // Get Tracking Meta Data
        $categories = $product->get_category_ids();
        $cat_name = !empty($categories) ? get_term($categories[0], 'product_cat')->name : 'General';

        ob_start(); ?>
        <div class="cvp-variation-selector">
            <h3><?php echo esc_html( $product->get_name() ); ?></h3>
            <p style="text-align:center; color:#666; margin-bottom:15px;"><?php echo esc_html( CVP()->frontend->get_popup_info_text($product) ); ?></p>
            <form class="cvp-vars-form">
                <?php foreach ( $product->get_variation_attributes() as $name => $options ) : ?>
                    <fieldset class="cvp-attribute-fieldset">
                        <legend class="cvp-attribute-legend"><?php echo wc_attribute_label( $name ); ?></legend>
                        <div class="cvp-radio-group">
                            <?php foreach ( $options as $option ) : $rid = esc_attr(uniqid('r')); ?>
                                <input type="radio" id="<?php echo $rid; ?>" name="attribute_<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $option ); ?>">
                                <label for="<?php echo $rid; ?>"><?php echo esc_html( $option ); ?></label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
                <div class="cvp-variation-price"></div>
                <button type="button" id="cvp-vars-confirm" class="button cvp-buy-now dbn-btn-filled" disabled><?php echo esc_html( CVP()->frontend->get_button_text($product) ); ?></button>
            </form>
        </div>
        <?php 
        $html = ob_get_clean();

        wp_send_json_success([ 
            'html'       => $html, 
            'variations' => $product->get_available_variations(),
            'name'       => $product->get_name(),
            'category'   => $cat_name,
            'price'      => (float)$product->get_price(), // Parent price as fallback
            'product_id' => $product->get_id()
        ]);
    }

    public function sync_shipping_callback() {
        check_ajax_referer( 'cvp_save_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die();

        if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
            wp_send_json_error( [ 'message' => 'WooCommerce shipping not available.' ] );
        }

        $methods = [];
        $zones = WC_Shipping_Zones::get_zones();
        $zones[] = [ 'zone_id' => 0 ];

        foreach ( $zones as $zone_data ) {
            $zone = WC_Shipping_Zones::get_zone( $zone_data['zone_id'] );
            if ( ! $zone ) continue;
            $zone_methods = $zone->get_shipping_methods( true );

            foreach ( $zone_methods as $method ) {
                if ( empty( $method->enabled ) || 'yes' !== $method->enabled ) continue;
                $cost = 0;
                if ( method_exists( $method, 'get_option' ) ) {
                    $raw_cost = $method->get_option( 'cost', '' );
                    if ( is_string( $raw_cost ) && $raw_cost !== '' ) $cost = (float) $raw_cost;
                }
                if ( 'free_shipping' === $method->id ) $cost = 0;
                $methods[] = [
                    'id'        => (string) $method->instance_id,
                    'label'     => $method->get_title(),
                    'cost'      => (float) $cost,
                    'formatted' => wc_price( (float) $cost ),
                ];
            }
        }

        $opt = get_option( 'dbn_settings', [] );
        $opt['static_shipping_methods'] = $methods;
        update_option( 'dbn_settings', $opt );

        wp_send_json_success([
            'html' => CVP()->admin->get_shipping_table_html( $methods )
        ]);
    }

    // Keep other methods (place_order_callback, sync_shipping, etc.) as they were...
    public function place_order_callback() { check_ajax_referer('cvp_nonce','nonce'); wp_send_json_success(CVP_Checkout::create_order($_POST)); }
    public function track_initiate_checkout() {
        check_ajax_referer('cvp_nonce','nonce');
        $options = get_option('dbn_settings', []);
        $enabled = ($options['pixel_event_initiate_checkout'] ?? 'yes') === 'yes';
        if ( $enabled && class_exists('CVP_Tracking') ) {
            $custom = $_POST['custom_data'] ?? [];
            if ( is_string( $custom ) ) {
                $decoded = json_decode( wp_unslash( $custom ), true );
                if ( is_array( $decoded ) ) $custom = $decoded;
            }
            if ( ! is_array( $custom ) ) $custom = [];

            $pid = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;
            $qty = isset( $_POST['qty'] ) ? intval( $_POST['qty'] ) : 1;
            $server_data = $pid ? CVP_Tracking::build_product_custom_data( $pid, $qty ) : CVP_Tracking::build_common_custom_data();
            $custom = array_merge( $server_data, $custom );

            CVP_Tracking::send_capi_event('InitiateCheckout', $custom, $_POST['event_id']);
        }
        wp_send_json_success();
    }

    public function track_viewcontent() {
        check_ajax_referer('cvp_nonce','nonce');
        $options = get_option('dbn_settings', []);
        $enabled = ($options['pixel_event_viewcontent'] ?? 'yes') === 'yes';
        if ( $enabled && class_exists('CVP_Tracking') ) {
            $custom = $_POST['custom_data'] ?? [];
            if ( is_string( $custom ) ) {
                $decoded = json_decode( wp_unslash( $custom ), true );
                if ( is_array( $decoded ) ) $custom = $decoded;
            }
            if ( ! is_array( $custom ) ) $custom = [];
            CVP_Tracking::send_capi_event('ViewContent', $custom, $_POST['event_id']);
        }
        wp_send_json_success();
    }
    public function save_settings_ajax_handler() {
        check_ajax_referer('cvp_save_nonce','nonce');
        if(!current_user_can('manage_options')) wp_die();
        parse_str($_POST['form_data'],$f);
        if (isset($f['dbn_settings'])) update_option('dbn_settings', CVP()->admin->sanitize($f['dbn_settings']));
        if (isset($f['po_settings']) && CVP()->po_admin) {
            update_option('po_settings', CVP()->po_admin->sanitize_settings($f['po_settings']));
        }
        wp_send_json_success(['message'=>'Saved!']);
    }
    public function search_items_callback() { check_ajax_referer('cvp_search_nonce','nonce'); if(!current_user_can('manage_options')) wp_die(); $t=$_GET['term']??''; $type=$_GET['search_type']??'product'; $res=[]; if($type==='product'){$ps=wc_get_products(['limit'=>20,'s'=>$t,'return'=>'objects']);foreach($ps as $p)$res[]=['id'=>$p->get_id(),'text'=>$p->get_name()." (ID: {$p->get_id()})"];}else{$ts=get_terms(['taxonomy'=>'product_cat','hide_empty'=>false,'name__like'=>$t,'number'=>20]);foreach($ts as $cat)$res[]=['id'=>$cat->term_id,'text'=>$cat->name];} wp_send_json_success(['results'=>$res]); }
    public function clear_shipping_callback() { check_ajax_referer('cvp_save_nonce','nonce'); if(!current_user_can('manage_options')) wp_die(); $opt=get_option('dbn_settings'); $opt['static_shipping_methods']=[]; update_option('dbn_settings',$opt); wp_send_json_success(['html'=>CVP()->admin->get_shipping_table_html([])]); }
}
