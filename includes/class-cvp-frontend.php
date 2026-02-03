<?php
if ( ! defined( 'WPINC' ) ) die;

class CVP_Frontend {

    private $options;

    public function __construct( $options ) {
        $this->options = $options;
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_head', [ $this, 'inject_pixel_base_code' ] );
        add_action( 'wp_head', [ $this, 'track_view_events' ] );
        add_action( 'wp_footer', [ $this, 'render_popup_html' ] );
        add_action( 'wp_footer', [ $this, 'render_sticky_button' ] );
        if ( ($this->options['enable_shortcode'] ?? 'no') === 'yes' ) {
            add_shortcode( 'buy_now_button', [ $this, 'shortcode_handler' ] );
        }
        $this->init_placement_hooks();
    }

    private function init_placement_hooks() {
        // Shop Page Hooks
        if ( ($this->options['enable_shop_page'] ?? 'no') === 'yes' ) {
            $pos_shop = $this->options['button_position_shop'] ?? 'after';
            add_action( 'woocommerce_after_shop_loop_item', [ $this, 'render_button_callback' ], 'before' === $pos_shop ? 9 : 15 );
        }

        // Single Product Page Hooks - Use high priority to stay inside the form
        if ( ($this->options['enable_single_page'] ?? 'no') === 'yes' ) {
            $pos_single = $this->options['button_position_single'] ?? 'before';
            if ( 'before' === $pos_single ) {
                add_action( 'woocommerce_after_add_to_cart_quantity', [ $this, 'render_button_callback' ], 10 );
            } else {
                add_action( 'woocommerce_after_add_to_cart_button', [ $this, 'render_button_callback' ], 10 );
            }
        }
    }

    public function enqueue_assets() {
        wp_enqueue_style( 'cvp-styles', CVP_PLUGIN_URL . 'assets/css/cvp-styles.css', [], CVP_VERSION );
        wp_enqueue_script( 'cvp-scripts', CVP_PLUGIN_URL . 'assets/js/cvp-scripts.js', ['jquery'], CVP_VERSION, true );
        
        $tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
        $offset_minutes = (int) ( ( new DateTime( 'now', $tz ) )->getOffset() / 60 );
        $user_role = class_exists( 'CVP_Tracking' ) ? CVP_Tracking::get_user_role() : 'guest';
        $viewcontent_data = [];
        if ( is_product() && class_exists( 'CVP_Tracking' ) ) {
            $product = wc_get_product( get_the_ID() );
            if ( is_a( $product, 'WC_Product' ) ) {
                $viewcontent_data = CVP_Tracking::build_product_custom_data( $product, 1 );
            }
        }

        wp_localize_script( 'cvp-scripts', 'cvp_obj', [
            'ajax_url'     => admin_url( 'admin-ajax.php' ),
            'nonce'        => wp_create_nonce( 'cvp_nonce' ),
            'pixel_id'     => $this->options['pixel_id'] ?? '',
            'enable_popup' => $this->options['enable_popup_checkout'] ?? 'no',
            'shipping'     => array_values($this->options['static_shipping_methods'] ?? []),
            'currency'     => get_woocommerce_currency(),
            'checkout_url' => wc_get_checkout_url(),
            'site_tz_offset' => $offset_minutes,
            'user_role'   => $user_role,
            'is_product'  => is_product() ? 'yes' : 'no',
            'viewcontent_data' => $viewcontent_data,
            'pageview_data' => class_exists( 'CVP_Tracking' ) ? CVP_Tracking::build_common_custom_data() : [],
            'pixel_events' => [
                'pageview'         => $this->options['pixel_event_pageview'] ?? 'yes',
                'initiate_checkout' => $this->options['pixel_event_initiate_checkout'] ?? 'yes',
                'purchase'          => $this->options['pixel_event_purchase'] ?? 'yes',
                'viewcontent'       => $this->options['pixel_event_viewcontent'] ?? 'yes'
            ],
            'strings'      => [
                'checkout' => __('Checkout', 'conversion-pro'),
                'name'     => $this->options['checkout_label_name'] ?? __('Full Name', 'conversion-pro'),
                'phone'    => $this->options['checkout_label_phone'] ?? __('Phone Number', 'conversion-pro'),
                'addr'     => $this->options['checkout_label_address'] ?? __('Address', 'conversion-pro'),
                'place'    => $this->options['checkout_place_order_text'] ?? __('Place Order', 'conversion-pro'),
                'ph_name'  => $this->options['checkout_placeholder_name'] ?? __('Enter your full name', 'conversion-pro'),
                'ph_phone' => $this->options['checkout_placeholder_phone'] ?? __('Enter your phone number', 'conversion-pro'),
                'ph_addr'  => $this->options['checkout_placeholder_address'] ?? __('Enter your full address', 'conversion-pro'),
                'total'    => __('Total:', 'conversion-pro')
            ]
        ]);
    }

    public function get_button_text( $product ) {
        if ( ! is_a( $product, 'WC_Product' ) ) return $this->options['button_text_global'] ?? 'Buy Now';
        $pid = $product->get_id(); $cids = $product->get_category_ids();
        if ( ! empty( $this->options['button_text_rules'] ) ) {
            foreach ( $this->options['button_text_rules'] as $rule ) {
                if ( 'product' === $rule['type'] && in_array( $pid, $rule['values'], true ) ) return $rule['text'];
                if ( 'category' === $rule['type'] && ! empty( array_intersect( $cids, $rule['values'] ) ) ) return $rule['text'];
            }
        }
        return $this->options['button_text_global'] ?? 'Buy Now';
    }

    public function get_popup_info_text( $product ) {
        if ( ! is_a( $product, 'WC_Product' ) ) return $this->options['popup_info_text_global'] ?? 'Select your options';
        $pid = $product->get_id(); $cids = $product->get_category_ids();
        if ( ! empty( $this->options['popup_text_rules'] ) ) {
            foreach ( $this->options['popup_text_rules'] as $rule ) {
                if ( 'product' === $rule['type'] && in_array( $pid, $rule['values'], true ) ) return $rule['text'];
                if ( 'category' === $rule['type'] && ! empty( array_intersect( $cids, $rule['values'] ) ) ) return $rule['text'];
            }
        }
        return $this->options['popup_info_text_global'] ?? 'Select your options';
    }

    public function get_button_html( $product ) {
        if ( ! is_a( $product, 'WC_Product' ) || ! $product->is_in_stock() || '' === $product->get_price() ) return '';

        $text  = $this->get_button_text( $product );
        $class = esc_attr( $this->options['button_style'] ?? 'dbn-btn-filled' );
        $cats = $product->get_category_ids();
        $cat_name = !empty($cats) ? get_term($cats[0], 'product_cat')->name : 'Product';
        
        return sprintf(
            '<button type="button" class="button cvp-buy-now %s" data-id="%s" data-type="%s" data-price="%s" data-name="%s" data-category="%s">%s</button>',
            $class, esc_attr($product->get_id()), esc_attr($product->get_type()), 
            esc_attr($product->get_price()), esc_attr($product->get_name()), esc_attr($cat_name), esc_html($text)
        );
    }

    public function render_button_callback() { 
        global $product; 
        if ( ! is_a( $product, 'WC_Product' ) ) $product = wc_get_product( get_the_ID() );
        echo $this->get_button_html( $product ); 
    }

    public function shortcode_handler( $atts ) { 
        $atts = shortcode_atts(['product_id'=>null], $atts, 'buy_now_button'); 
        $product = $atts['product_id'] ? wc_get_product($atts['product_id']) : $GLOBALS['product']; 
        return $this->get_button_html($product); 
    }

    public function render_sticky_button() { 
        if ( ($this->options['enable_sticky_mobile'] ?? 'no') !== 'yes' || ! is_product() ) return; 
        global $product; 
        if ( ! is_a($product, 'WC_Product') ) $product = wc_get_product( get_the_ID() );
        echo '<div class="cvp-sticky-footer">' . $this->get_button_html( $product ) . '</div>'; 
    }

    public function render_popup_html() { 
        echo '<div id="cvp-popup" class="cvp-overlay"><div class="cvp-content"><span class="cvp-close">&times;</span><div id="cvp-body"></div></div></div>'; 
    }

    private function is_pixel_event_enabled( $key ) {
        return ( $this->options[ $key ] ?? 'yes' ) === 'yes';
    }

    private function is_any_pixel_event_enabled() {
        return $this->is_pixel_event_enabled( 'pixel_event_pageview' )
            || $this->is_pixel_event_enabled( 'pixel_event_viewcontent' )
            || $this->is_pixel_event_enabled( 'pixel_event_initiate_checkout' )
            || $this->is_pixel_event_enabled( 'pixel_event_purchase' );
    }

    private function is_local_request() {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ( function_exists( 'wp_get_environment_type' ) && wp_get_environment_type() === 'local' ) return true;
        if ( in_array( $host, [ 'localhost', '127.0.0.1', '::1' ], true ) ) return true;
        if ( preg_match( '/\.local$|\.test$|\.dev$/i', $host ) ) return true;
        return false;
    }

    public function inject_pixel_base_code() {
        $pixel_id = $this->options['pixel_id'] ?? '';
        if ( empty( $pixel_id ) || ! $this->is_any_pixel_event_enabled() ) return;
        $event_id = 'pv_' . time();
        $page_data = [];
        if ( class_exists( 'CVP_Tracking' ) ) {
            $page_data = CVP_Tracking::build_common_custom_data();
        }
        ?>
        <script>
        (function(){
            if (window._cvpPixelInitialized || window.fbq) return;
            window._cvpPixelInitialized = true;
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
            n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
            document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('set', 'autoConfig', false, '<?php echo esc_js($pixel_id); ?>');
            fbq('init', '<?php echo esc_js($pixel_id); ?>', {}, { autoConfig: false });
        })();
        </script>
        <?php
        if ( $this->is_pixel_event_enabled( 'pixel_event_pageview' ) && class_exists( 'CVP_Tracking' ) ) {
            CVP_Tracking::send_capi_event('PageView', $page_data, $event_id);
        }
    }

    public function track_view_events() {
        $pixel_id = $this->options['pixel_id'] ?? '';
        if ( empty( $pixel_id ) || ! $this->is_pixel_event_enabled( 'pixel_event_viewcontent' ) ) return;
        if ( wp_script_is( 'cvp-scripts', 'enqueued' ) ) return;
        if ( is_product() ) {
            $product = wc_get_product( get_the_ID() );
            if ( ! is_a( $product, 'WC_Product' ) ) return;
            $event_id = 'vc_' . $product->get_id() . '_' . time();
            $data = class_exists( 'CVP_Tracking' )
                ? CVP_Tracking::build_product_custom_data( $product, 1 )
                : [
                    'content_ids'  => [(string)$product->get_id()],
                    'content_name' => $product->get_name(),
                    'content_type' => 'product',
                    'value'        => (float)$product->get_price(),
                    'currency'     => get_woocommerce_currency()
                ];
            echo "<script>fbq('track', 'ViewContent', " . json_encode($data) . ", {eventID: '{$event_id}'});</script>";
            if ( class_exists( 'CVP_Tracking' ) ) CVP_Tracking::send_capi_event('ViewContent', $data, $event_id);
        }
    }
}
