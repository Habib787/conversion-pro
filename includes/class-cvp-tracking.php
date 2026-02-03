<?php
if ( ! defined( 'WPINC' ) ) die;

class CVP_Tracking {

    public static function get_site_time_parts() {
        $tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
        $now = new DateTimeImmutable( 'now', $tz );
        $hour = (int) $now->format( 'G' );
        $hour_end = ( $hour + 1 ) % 24;

        return [
            'event_day'   => $now->format( 'l' ),
            'event_hour'  => $hour . '-' . $hour_end,
            'event_month' => $now->format( 'F' ),
            'event_year'  => $now->format( 'Y' ),
        ];
    }

    public static function get_user_role() {
        if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() ) {
            $user = wp_get_current_user();
            if ( ! empty( $user->roles ) ) return $user->roles[0];
            return 'customer';
        }
        return 'guest';
    }

    public static function build_common_custom_data( $args = [] ) {
        $data = self::get_site_time_parts();
        $event_url = $args['event_url'] ?? home_url( $_SERVER['REQUEST_URI'] ?? '/' );
        $data['event_url'] = $event_url;
        $data['landing_page'] = $args['landing_page'] ?? $event_url;
        $data['page_title'] = $args['page_title'] ?? ( function_exists( 'wp_get_document_title' ) ? wp_get_document_title() : '' );
        $data['plugin'] = 'ConversionPro';
        $data['traffic_source'] = $args['traffic_source'] ?? ( function_exists( 'wp_get_referer' ) ? ( wp_get_referer() ?: '' ) : '' );
        $data['user_role'] = $args['user_role'] ?? self::get_user_role();
        $data['currency'] = $args['currency'] ?? ( function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '' );

        return $data;
    }

    public static function build_product_custom_data( $product, $qty = 1, $args = [] ) {
        $data = self::build_common_custom_data( $args );
        if ( is_numeric( $product ) ) $product = wc_get_product( $product );
        if ( ! is_a( $product, 'WC_Product' ) ) return $data;

        $product_id = $product->get_id();
        $track_id = $product_id;
        $cat_product = $product;
        if ( $product->is_type( 'variation' ) && $product->get_parent_id() ) {
            $track_id = $product->get_parent_id();
            $cat_product = wc_get_product( $track_id );
        }
        $price = (float) $product->get_price();
        $qty = max( 1, (int) $qty );

        $cats = is_a( $cat_product, 'WC_Product' ) ? $cat_product->get_category_ids() : [];
        $cat_name = '';
        if ( ! empty( $cats ) ) {
            $term = get_term( $cats[0], 'product_cat' );
            if ( $term && ! is_wp_error( $term ) ) $cat_name = $term->name;
        }

        $data['category_name'] = $cat_name;
        $data['content_ids'] = [ (string) $track_id ];
        $data['content_name'] = $product->get_name();
        $data['content_type'] = 'product';
        $data['post_id'] = $track_id;
        $data['post_type'] = 'product';
        $data['product_price'] = $price;
        $data['value'] = $price * $qty;
        $data['contents'] = [
            [
                'id' => (string) $track_id,
                'quantity' => $qty,
                'item_price' => $price,
            ],
        ];

        return $data;
    }

    public static function send_capi_event($event_name, $custom_data, $event_id, $user_data = []) {
        $options = get_option('dbn_settings');
        $pixel_id = $options['pixel_id'] ?? '';
        $token = $options['capi_token'] ?? '';
        
        if (empty($pixel_id) || empty($token)) return;

        $fbc = $_COOKIE['_fbc'] ?? null;
        $fbp = $_COOKIE['_fbp'] ?? null;

        $raw_user_data = array_merge([
            'client_ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'fbp' => $fbp,
            'fbc' => $fbc
        ], $user_data);

        $fields_to_hash = ['em', 'ph', 'fn', 'ln', 'ct', 'st', 'zp', 'country', 'external_id'];
        $final_user_data = [];

        foreach ($raw_user_data as $key => $value) {
            if (empty($value)) continue;
            if (in_array($key, $fields_to_hash)) {
                $normalized = trim(strtolower($value));
                if ($key === 'ph') {
                    $normalized = preg_replace('/\D+/', '', $normalized);
                    if (strlen($normalized) === 11 && strpos($normalized, '01') === 0) {
                        $normalized = '88' . $normalized; 
                    }
                }
                $final_user_data[$key] = hash('sha256', $normalized);
            } else {
                $final_user_data[$key] = $value;
            }
        }

        $event_source_url = is_array( $custom_data ) && ! empty( $custom_data['event_url'] ) ? $custom_data['event_url'] : home_url( $_SERVER['REQUEST_URI'] );
        $event_object = [
            'event_name' => $event_name,
            'event_time' => time(),
            'event_id' => $event_id,
            'event_source_url' => $event_source_url,
            'action_source' => 'website',
            'user_data' => $final_user_data,
            'custom_data' => $custom_data
        ];

        $payload = ['data' => [$event_object]];
        if (!empty($options['test_event_code'])) $payload['test_event_code'] = $options['test_event_code'];

        wp_remote_post("https://graph.facebook.com/v17.0/{$pixel_id}/events?access_token={$token}", [
            'headers' => ['Content-Type' => 'application/json'],
            'body'    => json_encode($payload),
            'timeout' => 10,
            'blocking' => false
        ]);
    }
}
