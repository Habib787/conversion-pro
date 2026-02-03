<?php
if ( ! defined( 'WPINC' ) ) die;

final class CVP_Loader {
    private static $_instance = null;
    public $options;
    public $frontend;
    public $admin;
    public $po_public;
    public $po_admin;

    public static function instance() {
        if ( is_null( self::$_instance ) ) self::$_instance = new self();
        return self::$_instance;
    }

    private function __construct() {
        $this->options = wp_parse_args( 
            get_option( 'dbn_settings', [] ), 
            $this->get_defaults() 
        );
        $this->load_dependencies();
        $this->init_classes();
    }

    private function load_dependencies() {
        require_once CVP_PLUGIN_DIR . 'includes/class-cvp-admin.php';
        require_once CVP_PLUGIN_DIR . 'includes/class-cvp-frontend.php';
        require_once CVP_PLUGIN_DIR . 'includes/class-cvp-ajax.php';
        require_once CVP_PLUGIN_DIR . 'includes/class-cvp-checkout.php';
        require_once CVP_PLUGIN_DIR . 'includes/class-cvp-tracking.php';
        require_once CVP_PLUGIN_DIR . 'includes/class-cvp-po-admin.php';
        require_once CVP_PLUGIN_DIR . 'includes/class-cvp-po-public.php';
    }

    private function init_classes() {
        $this->admin    = new CVP_Admin( $this->options );
        $this->frontend = new CVP_Frontend( $this->options );
        new CVP_AJAX( $this->options );
        $this->po_admin = new CVP_PO_Admin( 'conversion-pro', CVP_VERSION );
        $this->po_public = new CVP_PO_Public( 'conversion-pro', CVP_VERSION );

        if ( did_action( 'elementor/loaded' ) && $this->options['enable_elementor'] === 'yes' ) {
            add_action( 'elementor/widgets/register', [ $this, 'register_elementor_widget' ] );
        }
    }

    public function register_elementor_widget( $widgets_manager ) {
        require_once CVP_PLUGIN_DIR . 'includes/class-elementor-widget.php';
        $widgets_manager->register( new \CVP_Elementor_Widget() );
    }

    public function get_defaults() {
        return [
            'button_text_global'       => 'Buy Now',
            'popup_info_text_global'   => 'Select your options',
            'shop_page_redirect'       => 'checkout',
            'button_position_shop'     => 'after',
            'button_position_single'   => 'before',
            'button_style'             => 'dbn-btn-filled',
            'button_text_rules'        => [],
            'popup_text_rules'         => [],
            'enable_single_page'       => 'yes',
            'enable_shop_page'         => 'yes',
            'enable_shortcode'         => 'yes',
            'enable_product_options'   => 'yes',
            'enable_elementor'         => 'yes',
            'enable_popup_checkout'    => 'no',
            'enable_sticky_mobile'     => 'no',
            'static_shipping_methods'  => [],
            'pixel_id'                 => '',
            'capi_token'               => '',
            'test_event_code'          => '',
            'pixel_event_pageview'     => 'yes',
            'pixel_event_viewcontent'  => 'yes',
            'pixel_event_initiate_checkout' => 'yes',
            'pixel_event_purchase'     => 'yes',
            'checkout_label_name'      => 'Full Name',
            'checkout_label_phone'     => 'Phone Number',
            'checkout_label_address'   => 'Address',
            'checkout_placeholder_name'    => 'Enter your full name',
            'checkout_placeholder_phone'   => 'Enter your phone number',
            'checkout_placeholder_address' => 'Enter your full address',
            'checkout_place_order_text'    => 'Place Order'
        ];
    }
}
