<?php
if ( ! defined( 'WPINC' ) ) die;

class CVP_PO_Public {
    private $plugin_name;
    private $version;

    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;

        $opts = get_option( 'dbn_settings', [] );
        if ( ( $opts['enable_product_options'] ?? 'yes' ) !== 'yes' ) return;

        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_styles' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );

        $settings = get_option( 'po_settings' );
        $display_method = isset( $settings['display_method'] ) ? $settings['display_method'] : 'hook';

        if ( $display_method === 'hook' ) {
            $hook_name = isset( $settings['display_hook'] ) && ! empty( $settings['display_hook'] ) ? $settings['display_hook'] : 'woocommerce_before_add_to_cart_button';
            add_action( $hook_name, [ $this, 'output_product_options' ], 30 );
        }

        add_shortcode( 'product_options_fields', [ $this, 'render_fields_shortcode' ] );
        add_shortcode( 'product_options_gallery', [ $this, 'render_gallery_shortcode' ] );
        add_shortcode( 'product_options_price', [ $this, 'render_price_shortcode' ] );

        add_filter( 'woocommerce_add_cart_item_data', [ $this, 'add_options_to_cart_item' ], 10, 2 );
        add_filter( 'woocommerce_get_item_data', [ $this, 'display_options_in_cart' ], 10, 2 );
        add_action( 'woocommerce_checkout_create_order_line_item', [ $this, 'save_options_to_order_item' ], 10, 4 );
        add_filter( 'woocommerce_add_to_cart_validation', [ $this, 'validate_required_fields' ], 10, 3 );
        add_action( 'woocommerce_before_calculate_totals', [ $this, 'adjust_cart_item_price' ], 20, 1 );
    }

    public function enqueue_styles() {
        wp_enqueue_style( 'cvp-po-public', CVP_PLUGIN_URL . 'assets/css/cvp-po-public.css', [], $this->version );
    }

    public function enqueue_scripts() {
        wp_enqueue_script( 'cvp-po-public', CVP_PLUGIN_URL . 'assets/js/cvp-po-public.js', [ 'jquery' ], $this->version, true );
    }

    private function get_merged_fields( $product_id ) {
        $fields = [];
        $rules = get_option( 'po_global_rules', [] );
        $product_cats = wp_get_post_terms( $product_id, 'product_cat', [ 'fields' => 'ids' ] );

        $overridden = get_post_meta( $product_id, '_po_overridden_groups', true );
        if ( ! is_array( $overridden ) ) $overridden = [];

        if ( is_array( $rules ) ) {
            foreach ( $rules as $rule ) {
                $group_id = intval( $rule['group_id'] );
                if ( in_array( $group_id, $overridden, true ) ) continue;

                if ( $rule['cat_id'] == 0 || ( ! empty( $product_cats ) && in_array( $rule['cat_id'], $product_cats, true ) ) ) {
                    $g_fields = get_post_meta( $group_id, '_po_fields', true );
                    if ( is_array( $g_fields ) ) $fields = array_merge( $fields, $g_fields );
                }
            }
        }

        $local = get_post_meta( $product_id, '_po_product_fields', true );
        if ( is_array( $local ) ) $fields = array_merge( $fields, $local );

        return $fields;
    }

    public function output_product_options() {
        echo $this->display_product_options();
    }

    public function render_fields_shortcode( $atts ) {
        return $this->display_product_options();
    }

    public function display_product_options() {
        global $product;
        if ( ! is_a( $product, 'WC_Product' ) ) return '';

        $fields = $this->get_merged_fields( $product->get_id() );
        if ( empty( $fields ) ) return '';

        $settings = get_option( 'po_settings' );
        $show_swatches = ! isset( $settings['show_swatch_images'] ) || $settings['show_swatch_images'] === '1';

        ob_start();
        echo '<div id="po-options-container" class="po-options-container" data-product-id="' . esc_attr( $product->get_id() ) . '">';
        foreach ( $fields as $key => $field ) {
            $field_name = 'po_field_' . $key;
            $label = esc_html( $field['label'] );
            $required_mark = ! empty( $field['required'] ) ? ' <span class="required">*</span>' : '';
            $required_attr = ! empty( $field['required'] ) ? 'required' : '';

            echo '<div class="po-field-wrapper po-field-' . esc_attr( $field['type'] ) . '" data-field-name="' . esc_attr( $field_name ) . '">';
            echo '<label class="po-field-title">' . $label . $required_mark . '</label>';

            switch ( $field['type'] ) {
                case 'text':
                    echo '<input type="text" id="' . esc_attr( $field_name ) . '" name="' . esc_attr( $field_name ) . '" ' . $required_attr . '>';
                    break;

                case 'textarea':
                    echo '<textarea id="' . esc_attr( $field_name ) . '" name="' . esc_attr( $field_name ) . '" ' . $required_attr . '></textarea>';
                    break;

                case 'radio':
                case 'checkbox':
                    if ( ! empty( $field['options'] ) ) {
                        $has_img = false;
                        foreach ( $field['options'] as $o ) { if ( ! empty( $o['image'] ) ) { $has_img = true; break; } }

                        $list_class = 'po-options-list po-options-list--' . $field['type'] . ( $has_img && $show_swatches ? ' has-images' : '' );
                        echo '<ul class="' . $list_class . '">';

                        foreach ( $field['options'] as $o_key => $option ) {
                            $price = isset( $option['price'] ) ? floatval( $option['price'] ) : 0;
                            $price_html = ( $price != 0 ) ? ' <span class="po-option-price">(' . ( $price > 0 ? '+' : '' ) . wc_price( $price ) . ')</span>' : '';
                            $oid = esc_attr( $field_name . '_' . $o_key );
                            $img_html = '';

                            if ( $has_img && $show_swatches ) {
                                $src = ! empty( $option['image'] ) ? wp_get_attachment_thumb_url( $option['image'] ) : wc_placeholder_img_src();
                                $img_html = '<img src="' . esc_url( $src ) . '" class="po-option-image" alt="' . esc_attr( $option['label'] ) . '">';
                            }

                            $iname = ( $field['type'] === 'checkbox' ) ? $field_name . '[' . $o_key . ']' : $field_name;

                            echo '<li>';
                            echo '<input type="' . $field['type'] . '" id="' . $oid . '" name="' . esc_attr( $iname ) . '" value="' . esc_attr( $option['label'] ) . '" data-price="' . esc_attr( $price ) . '" ' . $required_attr . '>';
                            echo '<label for="' . $oid . '">' . $img_html . '<span class="po-option-label">' . esc_html( $option['label'] ) . $price_html . '</span></label>';
                            echo '</li>';
                        }
                        echo '</ul>';
                    }
                    break;
            }
            echo '</div>';
        }
        echo '</div>';
        return ob_get_clean();
    }

    public function add_options_to_cart_item( $cart_item_data, $product_id ) {
        $fields = $this->get_merged_fields( $product_id );
        if ( empty( $fields ) ) return $cart_item_data;

        $options = [];
        $total_extra_price = 0;

        foreach ( $fields as $key => $field ) {
            $field_name = 'po_field_' . $key;

            if ( $field['type'] === 'checkbox' ) {
                if ( ! empty( $_POST[ $field_name ] ) && is_array( $_POST[ $field_name ] ) ) {
                    $values = [];
                    foreach ( $_POST[ $field_name ] as $opt_key => $val ) {
                        $values[] = sanitize_text_field( $val );
                        if ( isset( $field['options'][ $opt_key ]['price'] ) ) {
                            $total_extra_price += floatval( $field['options'][ $opt_key ]['price'] );
                        }
                    }
                    $options[] = [ 'label' => $field['label'], 'value' => implode( ', ', $values ) ];
                }
            } else {
                if ( ! empty( $_POST[ $field_name ] ) ) {
                    $val = sanitize_textarea_field( $_POST[ $field_name ] );
                    $options[] = [ 'label' => $field['label'], 'value' => $val ];

                    if ( $field['type'] === 'radio' && ! empty( $field['options'] ) ) {
                        foreach ( $field['options'] as $option ) {
                            if ( $option['label'] === $val ) {
                                $total_extra_price += floatval( $option['price'] );
                                break;
                            }
                        }
                    }
                }
            }
        }

        if ( ! empty( $options ) ) {
            $cart_item_data['po_options'] = $options;
            $cart_item_data['po_options_price'] = $total_extra_price;
        }

        return $cart_item_data;
    }

    public function display_options_in_cart( $item_data, $cart_item ) {
        if ( isset( $cart_item['po_options'] ) ) {
            foreach ( $cart_item['po_options'] as $option ) {
                $item_data[] = [
                    'key'   => $option['label'],
                    'value' => $option['value'],
                ];
            }
        }
        return $item_data;
    }

    public function adjust_cart_item_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        foreach ( $cart->get_cart() as $cart_item ) {
            if ( isset( $cart_item['po_options_price'] ) && $cart_item['po_options_price'] > 0 ) {
                $price = $cart_item['data']->get_price();
                $cart_item['data']->set_price( $price + floatval( $cart_item['po_options_price'] ) );
            }
        }
    }

    public function save_options_to_order_item( $item, $cart_item_key, $values, $order ) {
        if ( isset( $values['po_options'] ) ) {
            foreach ( $values['po_options'] as $option ) {
                $item->add_meta_data( $option['label'], $option['value'], true );
            }
        }
    }

    public function validate_required_fields( $passed, $product_id, $quantity ) {
        $fields = $this->get_merged_fields( $product_id );
        foreach ( $fields as $key => $field ) {
            if ( ! empty( $field['required'] ) ) {
                $field_name = 'po_field_' . $key;
                if ( empty( $_POST[ $field_name ] ) ) {
                    wc_add_notice( sprintf( __( '"%s" is a required field.', 'product-options' ), $field['label'] ), 'error' );
                    $passed = false;
                }
            }
        }
        return $passed;
    }

    public function render_price_shortcode( $atts ) {
        global $product;
        if ( ! is_a( $product, 'WC_Product' ) ) return '';
        ob_start();
        echo '<div class="po-dynamic-price-shortcode">';
        echo $product->get_price_html();
        echo '</div>';
        return ob_get_clean();
    }

    public function render_gallery_shortcode( $atts ) {
        global $product;
        if ( ! is_a( $product, 'WC_Product' ) ) return '';
        $master_list = [];
        if ( $product->get_image_id() ) $master_list[] = $product->get_image_id();
        $master_list = array_merge( $master_list, $product->get_gallery_image_ids() );
        if ( $product->is_type( 'variable' ) ) {
            foreach ( $product->get_available_variations() as $var ) {
                if ( ! empty( $var['image_id'] ) ) $master_list[] = $var['image_id'];
            }
        }
        $fields = $this->get_merged_fields( $product->get_id() );
        $opt_to_img = [];
        $img_to_grp = [];
        foreach ( $fields as $key => $field ) {
            if ( $field['type'] === 'radio' && ! empty( $field['options'] ) ) {
                $field_name = 'po_field_' . $key;
                foreach ( $field['options'] as $o_key => $option ) {
                    if ( ! empty( $option['image'] ) ) {
                        $img_id = absint( $option['image'] );
                        $master_list[] = $img_id;
                        $opt_to_img[ $field_name . '_' . $o_key ] = $img_id;
                        $img_to_grp[ $img_id ] = $field_name;
                    }
                }
            }
        }
        $master_list = array_values( array_unique( $master_list ) );
        $main_html = '';
        $thumb_html = '';
        foreach ( $master_list as $id ) {
            $grp = isset( $img_to_grp[ $id ] ) ? $img_to_grp[ $id ] : 'default';
            $main_html .= '<div class="po-gallery-main-slide" data-image-id="' . $id . '">' . wp_get_attachment_image( $id, 'woocommerce_single' ) . '</div>';
            $thumb_html .= '<div class="po-gallery-thumb-slide" data-image-id="' . $id . '" data-group="' . esc_attr( $grp ) . '">' . wp_get_attachment_image( $id, 'woocommerce_gallery_thumbnail' ) . '</div>';
        }
        ob_start();
        ?>
        <div id="po-gallery-container">
            <div id="po-gallery-main"><div id="po-gallery-main-inner"><?php echo $main_html; ?></div></div>
            <div id="po-gallery-thumbs"><div id="po-gallery-thumbs-inner"><?php echo $thumb_html; ?></div></div>
        </div>
        <script type="text/javascript">
            var poOptionImageMap = <?php echo json_encode( $opt_to_img ); ?>;
        </script>
        <?php
        return ob_get_clean();
    }
}
