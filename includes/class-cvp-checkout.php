<?php
if ( ! defined( 'WPINC' ) ) die;

class CVP_Checkout {

    public static function create_order($data) {
        try {
            $order = wc_create_order();
            $product_id = intval($data['product_id']);
            $variation_id = intval($data['variation_id'] ?? 0);
            $qty = max(1, intval($data['qty'] ?? 1));
            $po_options = [];
            $po_options_price = isset($data['po_options_price']) ? floatval($data['po_options_price']) : 0;
            if ( ! empty( $data['po_options'] ) ) {
                $decoded = json_decode( wp_unslash( $data['po_options'] ), true );
                if ( is_array( $decoded ) ) $po_options = $decoded;
            }
            
            $product = wc_get_product($variation_id ?: $product_id);
            if (!$product) throw new Exception("Product error.");

            $order->add_product($product, $qty);
            $items = $order->get_items();
            $item = ! empty( $items ) ? current( $items ) : null;
            if ( $item && $po_options_price > 0 ) {
                $extra_total = $po_options_price * $qty;
                $item->set_subtotal( $item->get_subtotal() + $extra_total );
                $item->set_total( $item->get_total() + $extra_total );
            }
            if ( $item && ! empty( $po_options ) ) {
                foreach ( $po_options as $opt ) {
                    if ( ! empty( $opt['label'] ) && ! empty( $opt['value'] ) ) {
                        $item->add_meta_data( sanitize_text_field( $opt['label'] ), sanitize_text_field( $opt['value'] ), true );
                    }
                }
            }
            
            $name = sanitize_text_field($data['name']);
            $phone = sanitize_text_field($data['phone']);
            
            $address = [
                'first_name' => $name,
                'address_1'  => sanitize_textarea_field($data['address']),
                'phone'      => $phone,
                'email'      => 'fast-' . preg_replace('/\D/', '', $phone) . '@example.com',
                'country'    => 'BD' 
            ];
            $order->set_address($address, 'billing');
            $order->set_address($address, 'shipping');

            if(!empty($data['shipping_id'])) {
                $options = get_option('dbn_settings');
                $label = 'Delivery';
                foreach (($options['static_shipping_methods'] ?? []) as $m) {
                    if ($m['id'] === $data['shipping_id']) { $label = $m['label']; break; }
                }
                $item = new WC_Order_Item_Shipping();
                $item->set_method_title($label);
                $item->set_method_id($data['shipping_id']);
                $item->set_total(floatval($data['shipping_cost']));
                $order->add_item($item);
            }

            $order->set_payment_method('cod');
            $order->set_payment_method_title('Cash on Delivery');
            $order->calculate_totals();
            $order->update_status('processing');
            
            $order->add_order_note('Order created via Conversion Pro Fast Checkout.');

            // --- Server Side Tracking (CAPI) ---
            $options = get_option('dbn_settings', []);
            if ( class_exists('CVP_Tracking') && (($options['pixel_event_purchase'] ?? 'yes') === 'yes') ) {
                $event_id = 'pur_' . $order->get_id();
                $custom_args = [
                    'event_url' => isset( $data['event_url'] ) ? esc_url_raw( $data['event_url'] ) : null,
                    'landing_page' => isset( $data['landing_page'] ) ? esc_url_raw( $data['landing_page'] ) : null,
                    'page_title' => isset( $data['page_title'] ) ? sanitize_text_field( $data['page_title'] ) : null,
                    'traffic_source' => isset( $data['traffic_source'] ) ? esc_url_raw( $data['traffic_source'] ) : null,
                ];
                $custom_data = CVP_Tracking::build_product_custom_data( $product, $qty, array_filter( $custom_args ) );

                CVP_Tracking::send_capi_event('Purchase', $custom_data, $event_id, [
                    'ph' => $phone, 
                    'fn' => $name,
                    'external_id' => hash('sha256', (string)$order->get_id())
                ]);
            }

            $items = [];
            foreach ( $order->get_items() as $item ) {
                $items[] = [
                    'name'     => $item->get_name(),
                    'qty'      => (int) $item->get_quantity(),
                    'total'    => (float) $item->get_total(),
                    'subtotal' => (float) $item->get_subtotal(),
                ];
            }

            $shipping_label = '';
            foreach ( $order->get_items( 'shipping' ) as $ship_item ) {
                $shipping_label = $ship_item->get_name();
                break;
            }

            return [
                'success'         => true,
                'order_id'        => $order->get_id(),
                'total_numeric'   => (float)$order->get_total(),
                'total_formatted' => $order->get_formatted_order_total(),
                'product_id'      => ($variation_id ?: $product_id),
                'product_name'    => $product->get_name(),
                'currency'        => get_woocommerce_currency(),
                'name'            => $name,
                'phone'           => $phone,
                'address'         => $address['address_1'],
                'shipping_label'  => $shipping_label,
                'shipping_total'  => (float) $order->get_shipping_total(),
                'items'           => $items,
                'payment_method'  => $order->get_payment_method_title(),
                'po_options'      => $po_options
            ];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
