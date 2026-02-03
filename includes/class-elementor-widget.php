<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class CVP_Elementor_Widget extends \Elementor\Widget_Base {

    public function get_name() { return 'cvp-buy-now-button'; }
    public function get_title() { return __( 'Buy Now Button (Conversion Pro)', 'conversion-pro' ); }
    public function get_icon() { return 'eicon-product-add-to-cart'; }
    public function get_categories() { return [ 'woocommerce-elements' ]; }
    
    protected function register_controls() {
        $this->start_controls_section( 'content_section', [ 'label' => __( 'Content', 'conversion-pro' ) ] );
        $this->add_control( 'button_text_source', [
                'label'   => __( 'Button Text', 'conversion-pro' ),
                'type'    => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'default' => [ 'title' => 'Logic', 'icon' => 'eicon-settings' ],
                    'custom'  => [ 'title' => 'Custom', 'icon' => 'eicon-edit' ],
                ],
                'default' => 'default',
        ]);
        $this->add_control( 'button_text_custom', [
                'label'     => __( 'Custom Text', 'conversion-pro' ),
                'type'      => \Elementor\Controls_Manager::TEXT,
                'default'   => __( 'Buy Now', 'conversion-pro' ),
                'condition' => [ 'button_text_source' => 'custom' ],
        ]);
        $this->add_control( 'product_id', [ 
                'label' => __( 'Custom Product ID (Optional)', 'conversion-pro' ), 
                'type' => \Elementor\Controls_Manager::TEXT, 
        ]);
        $this->end_controls_section();

        $this->start_controls_section( 'style_section', [ 'label' => 'Style', 'tab' => \Elementor\Controls_Manager::TAB_STYLE ] );
        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [ 'name' => 'btn_typo', 'selector' => '{{WRAPPER}} .cvp-buy-now' ] );
        $this->add_control( 'btn_color', [ 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .cvp-buy-now' => 'color: {{VALUE}} !important;' ] ] );
        $this->add_group_control( \Elementor\Group_Control_Background::get_type(), [ 'name' => 'btn_bg', 'selector' => '{{WRAPPER}} .cvp-buy-now' ] );
        $this->end_controls_section();
    }
    
    protected function render() {
        $settings = $this->get_settings_for_display();
        $product = ! empty( $settings['product_id'] ) ? wc_get_product( $settings['product_id'] ) : $GLOBALS['product'];

        if ( ! is_a($product, 'WC_Product') || ! $product->is_in_stock() ) return;
        
        $frontend = CVP()->frontend;
        $btn_text = ('custom' === $settings['button_text_source']) ? $settings['button_text_custom'] : $frontend->get_button_text($product);

        $cat_name = 'Product';
        $cats = $product->get_category_ids(); if(!empty($cats)) $cat_name = get_term($cats[0], 'product_cat')->name;

        printf(
            '<button type="button" class="button cvp-buy-now" data-id="%s" data-type="%s" data-price="%s" data-name="%s" data-category="%s">%s</button>',
            $product->get_id(), $product->get_type(), $product->get_price(), 
            esc_attr($product->get_name()), esc_attr($cat_name), esc_html($btn_text)
        );
    }
}