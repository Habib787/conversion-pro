<?php
/**
 * Admin View Template for Conversion Pro
 * This file is included within CVP_Admin::render_page()
 */

if ( ! defined( 'WPINC' ) ) die;

$saved_methods = $this->options['static_shipping_methods'] ?? [];
?>

<div class="cvp-admin-wrapper">
    <!-- Sidebar Navigation -->
    <div class="cvp-sidebar">
        <div class="cvp-sidebar-header">
            <h2>Conversion Pro</h2>
            <span class="cvp-version">v<?php echo CVP_VERSION; ?></span>
        </div>
        
        <ul class="cvp-sidebar-nav">
            <li class="cvp-nav-item active" data-tab="cvp-tab-display">
                <span class="dashicons dashicons-desktop"></span> Display Settings
            </li>
            <li class="cvp-nav-item" data-tab="cvp-tab-general">
                <span class="dashicons dashicons-text"></span> General & Text
            </li>
            <li class="cvp-nav-item" data-tab="cvp-tab-pixel">
                <span class="dashicons dashicons-facebook"></span> Pixel Setup
            </li>
            <li class="cvp-nav-item" data-tab="cvp-tab-style">
                <span class="dashicons dashicons-art"></span> Button & Position
            </li>
            <li class="cvp-nav-item" data-tab="cvp-tab-btn_rules">
                <span class="dashicons dashicons-filter"></span> Button Text Rules
            </li>
            <li class="cvp-nav-item" data-tab="cvp-tab-popup_rules">
                <span class="dashicons dashicons-info-outline"></span> Popup Text Rules
            </li>
            <li class="cvp-nav-item" data-tab="cvp-tab-checkout">
                <span class="dashicons dashicons-clipboard"></span> Checkout Customization
            </li>
            <li class="cvp-nav-item" data-tab="cvp-tab-product-options">
                <span class="dashicons dashicons-feedback"></span> Product Options
            </li>
            <li class="cvp-nav-item" data-tab="cvp-tab-po-groups">
                <span class="dashicons dashicons-feedback"></span> PO Groups
            </li>
            <li class="cvp-nav-item" data-tab="cvp-tab-po-rules">
                <span class="dashicons dashicons-filter"></span> PO Global Rules
            </li>
        </ul>

        <div class="cvp-sidebar-footer">
            <button type="button" id="cvp-save-ajax-button" class="button button-primary cvp-material-btn">
                <span class="dashicons dashicons-saved"></span> Save Changes
            </button>
            <p class="cvp-credits">Made with <span class="dashicons dashicons-heart"></span> by StorElevate</p>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="cvp-content-area">
        <form action="options.php" method="post" id="cvp-settings-form">
            <?php settings_fields( 'cvp_options_group' ); ?>

            <!-- Tab: Display Settings -->
            <div id="cvp-tab-display" class="cvp-tab-pane active">
                <div class="cvp-pane-header">
                    <h3>Display Settings</h3>
                    <p>Control where the Buy Now functionality appears on your site.</p>
                </div>
                <div class="cvp-card-inner">
                    <div class="cvp-settings-row">
                        <?php $this->render_toggle('enable_single_page', 'Enable on Single Product'); ?>
                        <?php $this->render_toggle('enable_shop_page', 'Enable on Shop Pages'); ?>
                        <?php $this->render_toggle('enable_popup_checkout', 'Enable Popup Checkout'); ?>
                        <?php $this->render_toggle('enable_sticky_mobile', 'Mobile Sticky Button'); ?>
                        <?php $this->render_toggle('enable_elementor', 'Enable Elementor Widget'); ?>
                        
                        <div class="cvp-setting-col">
                            <div class="cvp-toggle-wrapper">
                                <label class="cvp-toggle-switch">
                                    <input type="checkbox" name="dbn_settings[enable_shortcode]" value="yes" <?php checked(($this->options['enable_shortcode'] ?? 'no'), 'yes'); ?>>
                                    <span class="cvp-toggle-slider"></span>
                                </label>
                                <div class="cvp-toggle-label">
                                    <strong>Enable Shortcode</strong>
                                    <p class="description">Use [buy_now_button] anywhere.</p>
                                </div>
                                <button type="button" class="cvp-info-btn" data-modal-target="#cvp-shortcode-modal">i</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: General & Text -->
            <div id="cvp-tab-general" class="cvp-tab-pane">
                <div class="cvp-pane-header">
                    <h3>General & Global Text</h3>
                    <p>Set default labels and manage instant shipping data.</p>
                </div>
                <div class="cvp-card-inner">
                    <div class="cvp-settings-row">
                        <div class="cvp-setting-col">
                            <div class="cvp-input-group">
                                <label>Global Button Text</label>
                                <input type="text" name="dbn_settings[button_text_global]" value="<?php echo esc_attr($this->options['button_text_global']); ?>" class="cvp-material-input">
                            </div>
                        </div>
                        <div class="cvp-setting-col">
                            <div class="cvp-input-group">
                                <label>Global Popup Info Text</label>
                                <input type="text" name="dbn_settings[popup_info_text_global]" value="<?php echo esc_attr($this->options['popup_info_text_global']); ?>" class="cvp-material-input">
                            </div>
                        </div>
                    </div>

                    <div class="cvp-settings-row" style="margin-top:20px; border-top:1px solid #eee; padding-top:20px;">
                        <div class="cvp-setting-col" style="flex:100%;">
                            <label style="font-size:16px;">Instant Shipping Data (Cached)</label>
                            <p class="description">Sync methods from WooCommerce zones to enable instant popup loading.</p>
                            <div style="display:flex; align-items:center; gap:10px; margin:15px 0;">
                                <button type="button" id="cvp-sync-shipping-btn" class="button button-secondary">
                                    <span class="dashicons dashicons-update"></span> Fetch Shipping Methods
                                </button>
                                <button type="button" id="cvp-clear-shipping-btn" class="button" style="color:#d32f2f; border-color:#d32f2f;">
                                    Clear Data
                                </button>
                                <span id="cvp-sync-status"></span>
                            </div>
                            <div id="cvp-shipping-list-container">
                                <?php echo $this->get_shipping_table_html($saved_methods); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Pixel Setup -->
            <div id="cvp-tab-pixel" class="cvp-tab-pane">
                <div class="cvp-pane-header">
                    <h3>Meta Pixel & CAPI Setup</h3>
                    <p>Configure Facebook tracking for Browser and Server-side (CAPI).</p>
                </div>
                <div class="cvp-card-inner">
                    <div class="cvp-settings-row">
                        <div class="cvp-setting-col">
                            <div class="cvp-input-group">
                                <label>Facebook Pixel ID</label>
                                <input type="text" name="dbn_settings[pixel_id]" value="<?php echo esc_attr($this->options['pixel_id'] ?? ''); ?>" class="cvp-material-input" placeholder="e.g. 123456789">
                            </div>
                        </div>
                        <div class="cvp-setting-col">
                            <div class="cvp-input-group">
                                <label>CAPI Access Token</label>
                                <input type="password" name="dbn_settings[capi_token]" value="<?php echo esc_attr($this->options['capi_token'] ?? ''); ?>" class="cvp-material-input">
                            </div>
                        </div>
                        <div class="cvp-setting-col">
                            <div class="cvp-input-group">
                                <label>Test Event Code (Optional)</label>
                                <input type="text" name="dbn_settings[test_event_code]" value="<?php echo esc_attr($this->options['test_event_code'] ?? ''); ?>" class="cvp-material-input" placeholder="TEST12345">
                            </div>
                        </div>
                    </div>

                    <div class="cvp-settings-row" style="margin-top:15px;">
                        <?php $this->render_toggle('pixel_event_pageview', 'Enable PageView'); ?>
                        <?php $this->render_toggle('pixel_event_viewcontent', 'Enable ViewContent'); ?>
                        <?php $this->render_toggle('pixel_event_initiate_checkout', 'Enable InitiateCheckout'); ?>
                        <?php $this->render_toggle('pixel_event_purchase', 'Enable Purchase'); ?>
                    </div>
                </div>
            </div>

            <!-- Tab: Style -->
            <div id="cvp-tab-style" class="cvp-tab-pane">
                <div class="cvp-pane-header">
                    <h3>Button Style & Position</h3>
                </div>
                <div class="cvp-card-inner">
                    <div class="cvp-settings-row">
                        <div class="cvp-setting-col">
                            <div class="cvp-input-group">
                                <label>Button Style</label>
                                <select name="dbn_settings[button_style]" class="cvp-material-select">
                                    <option value="dbn-btn-filled" <?php selected($this->options['button_style'], 'dbn-btn-filled');?>>Filled (Standard)</option>
                                    <option value="dbn-btn-outline" <?php selected($this->options['button_style'], 'dbn-btn-outline');?>>Outline</option>
                                </select>
                            </div>
                        </div>
                        <div class="cvp-setting-col">
                            <div class="cvp-input-group">
                                <label>Position (Single Product)</label>
                                <select name="dbn_settings[button_position_single]" class="cvp-material-select">
                                    <option value="before" <?php selected($this->options['button_position_single'], 'before');?>>Before Add to Cart</option>
                                    <option value="after" <?php selected($this->options['button_position_single'], 'after');?>>After Add to Cart</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Button Text Rules -->
            <div id="cvp-tab-btn_rules" class="cvp-tab-pane">
                <div class="cvp-pane-header" style="display:flex; justify-content:space-between; align-items:center;">
                    <h3>Button Text Rules</h3>
                    <button type="button" class="cvp-add-rule-btn cvp-material-btn-small" data-rule-type="button_text">
                        <span class="dashicons dashicons-plus"></span> Add Rule
                    </button>
                </div>
                <table class="cvp-material-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Target Items</th>
                            <th>Custom Text</th>
                            <th style="width:50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="cvp-button-text-rules-container">
                        <!-- Populated by JS -->
                    </tbody>
                </table>
            </div>

            <!-- Tab: Popup Info Rules -->
            <div id="cvp-tab-popup_rules" class="cvp-tab-pane">
                <div class="cvp-pane-header" style="display:flex; justify-content:space-between; align-items:center;">
                    <h3>Popup Info Text Rules</h3>
                    <button type="button" class="cvp-add-rule-btn cvp-material-btn-small" data-rule-type="popup_text">
                        <span class="dashicons dashicons-plus"></span> Add Rule
                    </button>
                </div>
                <table class="cvp-material-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Target Items</th>
                            <th>Custom Text</th>
                            <th style="width:50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="cvp-popup-text-rules-container">
                        <!-- Populated by JS -->
                    </tbody>
                </table>
            </div>

            <!-- Tab: Checkout Customization -->
            <div id="cvp-tab-checkout" class="cvp-tab-pane">
                <div class="cvp-pane-header">
                    <h3>Checkout Customization</h3>
                    <p>Customize labels and placeholders for the popup checkout fields.</p>
                </div>
                <div class="cvp-card-inner">
                    <div class="cvp-checkout-card">
                        <div class="cvp-checkout-card-header">
                            <h4>Field Labels</h4>
                            <p>Control what customers see above each field.</p>
                        </div>
                        <div class="cvp-settings-row">
                            <div class="cvp-setting-col">
                                <div class="cvp-input-group">
                                    <label>Full Name Label</label>
                                    <input type="text" name="dbn_settings[checkout_label_name]" value="<?php echo esc_attr($this->options['checkout_label_name']); ?>" class="cvp-material-input" placeholder="Full Name">
                                </div>
                            </div>
                            <div class="cvp-setting-col">
                                <div class="cvp-input-group">
                                    <label>Phone Label</label>
                                    <input type="text" name="dbn_settings[checkout_label_phone]" value="<?php echo esc_attr($this->options['checkout_label_phone']); ?>" class="cvp-material-input" placeholder="Phone Number">
                                </div>
                            </div>
                        </div>
                        <div class="cvp-settings-row">
                            <div class="cvp-setting-col">
                                <div class="cvp-input-group">
                                    <label>Address Label</label>
                                    <input type="text" name="dbn_settings[checkout_label_address]" value="<?php echo esc_attr($this->options['checkout_label_address']); ?>" class="cvp-material-input" placeholder="Address">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="cvp-checkout-card">
                        <div class="cvp-checkout-card-header">
                            <h4>Field Placeholders</h4>
                            <p>Help customers with friendly input hints.</p>
                        </div>
                        <div class="cvp-settings-row">
                            <div class="cvp-setting-col">
                                <div class="cvp-input-group">
                                    <label>Full Name Placeholder</label>
                                    <input type="text" name="dbn_settings[checkout_placeholder_name]" value="<?php echo esc_attr($this->options['checkout_placeholder_name']); ?>" class="cvp-material-input" placeholder="Enter your full name">
                                </div>
                            </div>
                            <div class="cvp-setting-col">
                                <div class="cvp-input-group">
                                    <label>Phone Placeholder</label>
                                    <input type="text" name="dbn_settings[checkout_placeholder_phone]" value="<?php echo esc_attr($this->options['checkout_placeholder_phone']); ?>" class="cvp-material-input" placeholder="Enter your phone number">
                                </div>
                            </div>
                        </div>
                        <div class="cvp-settings-row">
                            <div class="cvp-setting-col">
                                <div class="cvp-input-group">
                                    <label>Address Placeholder</label>
                                    <input type="text" name="dbn_settings[checkout_placeholder_address]" value="<?php echo esc_attr($this->options['checkout_placeholder_address']); ?>" class="cvp-material-input" placeholder="Enter your full address">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="cvp-checkout-card">
                        <div class="cvp-checkout-card-header">
                            <h4>CTA Text</h4>
                            <p>Customize the final call-to-action.</p>
                        </div>
                        <div class="cvp-settings-row">
                            <div class="cvp-setting-col">
                                <div class="cvp-input-group">
                                    <label>Place Order Button Text</label>
                                    <input type="text" name="dbn_settings[checkout_place_order_text]" value="<?php echo esc_attr($this->options['checkout_place_order_text']); ?>" class="cvp-material-input" placeholder="Place Order">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Product Options -->
            <div id="cvp-tab-product-options" class="cvp-tab-pane">
                <div class="cvp-pane-header">
                    <h3>Product Options</h3>
                    <p>Configure custom fields, hooks, and shortcodes for product options.</p>
                </div>
                <div class="cvp-card-inner">
                    <div class="cvp-settings-row">
                        <?php $this->render_toggle('enable_product_options', 'Enable Product Options'); ?>
                    </div>
                    <?php
                    $po = get_option('po_settings', []);
                    $po_show = isset($po['show_swatch_images']) ? $po['show_swatch_images'] : '1';
                    $po_method = isset($po['display_method']) ? $po['display_method'] : 'hook';
                    $po_hook = isset($po['display_hook']) ? $po['display_hook'] : 'woocommerce_before_add_to_cart_button';
                    $po_hooks = [
                        'woocommerce_before_add_to_cart_button' => 'Before Add to Cart Button (Recommended)',
                        'woocommerce_after_add_to_cart_button'  => 'After Add to Cart Button',
                        'woocommerce_before_add_to_cart_form'   => 'Before Add to Cart Form',
                        'woocommerce_after_add_to_cart_form'    => 'After Add to Cart Form',
                        'woocommerce_single_product_summary'    => 'Inside Product Summary'
                    ];
                    ?>
                    <div class="cvp-settings-row">
                        <div class="cvp-setting-col">
                            <div class="cvp-input-group">
                                <label>Display Method</label>
                                <label style="display:block; margin-bottom:6px;">
                                    <input type="radio" name="po_settings[display_method]" value="hook" <?php checked($po_method, 'hook'); ?>>
                                    <strong>Hook (Automatic)</strong>
                                </label>
                                <label style="display:block;">
                                    <input type="radio" name="po_settings[display_method]" value="shortcode" <?php checked($po_method, 'shortcode'); ?>>
                                    <strong>Shortcode (Manual)</strong>
                                </label>
                                <p class="description">Automatic injection via hook or manual shortcodes.</p>
                            </div>
                        </div>
                        <div class="cvp-setting-col">
                            <div class="cvp-input-group">
                                <label>WooCommerce Hook</label>
                                <select name="po_settings[display_hook]" class="cvp-material-select">
                                    <?php foreach($po_hooks as $k => $v) echo "<option value='{$k}' ".selected($po_hook, $k, false).">$v</option>"; ?>
                                </select>
                                <p class="description">Used when Display Method is set to Hook.</p>
                            </div>
                        </div>
                    </div>
                    <div class="cvp-settings-row" style="margin-top:10px;">
                        <div class="cvp-setting-col">
                            <label>
                                <input type="checkbox" name="po_settings[show_swatch_images]" value="1" <?php checked($po_show, '1'); ?>>
                                Show swatch thumbnails for radio options
                            </label>
                        </div>
                    </div>
                    <div style="margin-top:20px;">
                        <div class="cvp-card-inner" style="padding:0;">
                            <div style="background:#f6f7f7; padding:12px 15px; border-radius:6px;">
                                <strong>Shortcodes</strong>
                                <div style="margin-top:8px;"><code>[product_options_fields]</code> – Fields</div>
                                <div style="margin-top:6px;"><code>[product_options_gallery]</code> – Gallery Slider</div>
                                <div style="margin-top:6px;"><code>[product_options_price]</code> – Dynamic Price</div>
                            </div>
                        </div>
                        <p class="description" style="margin-top:10px;">Manage Groups and Global Rules under the Product Options menu in the admin sidebar.</p>
                    </div>
                </div>
            </div>

            <!-- Tab: Product Options Groups -->
            <div id="cvp-tab-po-groups" class="cvp-tab-pane">
                <div class="cvp-pane-header">
                    <h3>Product Options Groups</h3>
                    <p>Create and manage reusable option groups. All actions are saved via AJAX.</p>
                </div>
                <div class="cvp-card-inner">
                    <div class="cvp-po-groups-layout">
                        <div class="cvp-po-card cvp-po-card--list">
                            <div class="cvp-po-card-header">
                                <h4>Groups</h4>
                                <button type="button" class="button" id="cvp-po-group-new">New Group</button>
                            </div>
                            <div id="cvp-po-group-list" class="cvp-po-group-list"></div>
                        </div>

                        <div class="cvp-po-card cvp-po-card--editor">
                            <div class="po-product-toolbar">
                                <label for="cvp-po-group-selector">Selected Group</label>
                                <select id="cvp-po-group-selector" style="min-width: 220px;">
                                    <option value="">Create New...</option>
                                </select>
                                <button type="button" class="button button-primary" id="cvp-po-group-save">Save Group</button>
                                <button type="button" class="button" id="cvp-po-group-delete" style="color:#d63638;">Delete</button>
                                <span class="spinner" id="cvp-po-group-spinner"></span>
                            </div>

                            <div style="margin-top:12px;">
                                <label style="font-weight:600;">Group Title</label>
                                <input type="text" id="cvp-po-group-title" class="cvp-material-input" placeholder="Group title">
                            </div>

                            <div id="cvp-po-group-builder" class="po-field-builder" style="margin-top:15px;">
                                <div class="po-fields-container"></div>
                                <button type="button" class="button button-primary po-add-field">Add Field</button>
                            </div>
                        </div>
                    </div>

                    <script type="text/template" id="po-field-template">
                        <div class="po-field-group open">
                            <h3 class="po-field-handle">
                                <span class="po-field-label-preview">New Field</span>
                                <span class="po-field-type-preview">text</span>
                                <a href="#" class="po-remove-field">Remove</a>
                            </h3>
                            <div class="po-field-settings">
                                <p class="po-field-setting"><label>Field Label</label><input type="text" name="po_field[{field_index}][label]" value="New Field" class="widefat po-field-label-input"></p>
                                <p class="po-field-setting"><label>Field Type</label>
                                    <select name="po_field[{field_index}][type]" class="po-field-type-select">
                                        <option value="text">Text</option><option value="number">Number</option><option value="textarea">Textarea</option><option value="radio">Radio Button</option><option value="checkbox">Checkbox</option>
                                    </select>
                                </p>
                                <p class="po-field-setting"><label><input type="checkbox" name="po_field[{field_index}][required]" value="1"> Required Field</label></p>
                                <div class="po-options-container" style="display:none;">
                                    <h4>Options (Prices are set per-product)</h4>
                                    <div class="po-options-list"></div>
                                    <button type="button" class="button po-add-option">Add Option</button>
                                </div>
                            </div>
                        </div>
                    </script>

                    <script type="text/template" id="po-global-option-template">
                        <div class="po-option">
                            <span class="po-option-handle"></span>
                            <input type="text" name="po_field[{field_index}][options][{option_index}][label]" placeholder="Option Label">
                            <a href="#" class="po-remove-option"></a>
                        </div>
                    </script>
                </div>
            </div>

            <!-- Tab: Product Options Global Rules -->
            <div id="cvp-tab-po-rules" class="cvp-tab-pane">
                <div class="cvp-pane-header">
                    <h3>Product Options Global Rules</h3>
                    <p>Assign option groups to categories using AJAX without page reloads.</p>
                </div>
                <div class="cvp-card-inner">
                    <?php
                    $po_groups = get_posts( [ 'post_type' => 'po_group', 'numberposts' => -1, 'post_status' => 'publish' ] );
                    $po_cats = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false ] );
                    $po_rules = get_option( 'po_global_rules', [] );
                    ?>
                    <div class="po-rules-container">
                        <div class="po-rules-form-card">
                            <div class="po-card">
                                <h2 id="po-rule-form-title">Create New Rule</h2>
                                <input type="hidden" id="rule_id" value="">
                                <div class="po-form-group">
                                    <label>Option Group</label>
                                    <select id="rule_group_id" class="widefat">
                                        <?php foreach($po_groups as $g) echo "<option value='{$g->ID}'>".esc_html($g->post_title)."</option>"; ?>
                                    </select>
                                </div>
                                <div class="po-form-group">
                                    <label>Assigned To</label>
                                    <select id="rule_cat_id" class="widefat">
                                        <option value="0">All Products (Global)</option>
                                        <?php foreach($po_cats as $c) echo "<option value='{$c->term_id}'>".esc_html($c->name)."</option>"; ?>
                                    </select>
                                </div>
                                <div class="po-form-actions">
                                    <button type="button" class="button button-primary" id="po-save-rule-btn">Create Rule</button>
                                    <button type="button" class="button button-link po-cancel-edit" style="display:none;">Cancel</button>
                                </div>
                            </div>
                        </div>
                        <div class="po-rules-list">
                            <table class="wp-list-table widefat fixed striped">
                                <thead>
                                    <tr>
                                        <th>Group</th>
                                        <th>Visibility Scope</th>
                                        <th style="width: 110px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="po-rules-table-body">
                                    <?php if ( empty($po_rules) ): ?>
                                        <tr class="no-items"><td colspan="3" style="text-align:center;">No rules found.</td></tr>
                                    <?php else: ?>
                                        <?php foreach($po_rules as $id => $rule):
                                            $g_post = get_post($rule['group_id']);
                                            $term = get_term($rule['cat_id'], 'product_cat');
                                            $scope = ($rule['cat_id'] == 0) ? '<span class="po-badge po-badge-global">All Products</span>' : '<span class="po-badge po-badge-cat">'.esc_html($term->name).'</span>';
                                        ?>
                                        <tr data-id="<?php echo $id; ?>" data-group-id="<?php echo $rule['group_id']; ?>" data-cat-id="<?php echo $rule['cat_id']; ?>">
                                            <td><strong><?php echo $g_post ? esc_html($g_post->post_title) : 'Deleted Group'; ?></strong></td>
                                            <td><?php echo $scope; ?></td>
                                            <td class="po-table-actions">
                                                <button class="button po-edit-rule" title="Edit"><span class="dashicons dashicons-edit"></span></button>
                                                <button class="button po-delete-rule" style="color:#d63638;" title="Delete"><span class="dashicons dashicons-trash"></span></button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div id="po-toast" class="po-toast"></div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Shortcode Guide -->
<div id="cvp-shortcode-modal" class="cvp-modal-overlay">
    <div class="cvp-modal-content">
        <button type="button" class="cvp-modal-close">&times;</button>
        <h2>Shortcode Guide: [buy_now_button]</h2>
        <p>Use this shortcode to place the "Buy Now" button anywhere on your site. The button will use the styles defined in settings and respect all toggles.</p>
        
        <div class="cvp-shortcode-display">
            <code class="cvp-code-text">[buy_now_button]</code>
            <button type="button" class="cvp-copy-btn" data-copy-target=".cvp-code-text">Copy</button>
        </div>
        
        <p style="margin-top:15px; font-size:12px; color:#666;">
            <strong>Note:</strong> On single product pages, it automatically detects the product ID. Elsewhere, use <code>[buy_now_button product_id="123"]</code>.
        </p>
        <ul style="margin-top:10px; font-size:12px; color:#666;">
            <li>Works with Simple and Variable products.</li>
            <li>Respects Popup Checkout and Tracking settings.</li>
            <li>Can be used in Elementor, Gutenberg, or any page builder.</li>
        </ul>
    </div>
</div>
