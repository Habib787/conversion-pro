<div class="po-product-toolbar">
    <label for="po-group-selector">Load a group template:</label>
    <select id="po-group-selector" style="min-width: 200px;">
        <option value="">Select a group...</option>
        <?php
        $groups = get_posts([ 'post_type' => 'po_group', 'numberposts' => -1, 'post_status' => 'publish' ]);
        if ( $groups ) { foreach ( $groups as $group ) { echo '<option value="' . esc_attr( $group->ID ) . '">' . esc_html( $group->post_title ) . '</option>'; } }
        ?>
    </select>
    <button type="button" class="button" id="po-load-group-btn">Load</button>
    <span class="spinner"></span>
    <?php $overridden = get_post_meta( $post->ID, '_po_overridden_groups', true ); ?>
    <input type="hidden" name="po_overridden_groups" id="po_overridden_groups" value="<?php echo esc_attr( is_array( $overridden ) ? implode( ',', $overridden ) : '' ); ?>">
</div>
<hr>
<div id="po-product-builder" class="po-field-builder">
    <div class="po-fields-container">
        <?php
        $fields = get_post_meta( $post->ID, '_po_product_fields', true );
        if ( ! empty( $fields ) && is_array( $fields ) ) {
            foreach ( $fields as $i => $field ) { ?>
                <div class="po-field-group closed">
                    <h3 class="po-field-handle">
                        <span class="po-field-label-preview"><?php echo esc_html( $field['label'] ); ?></span>
                        <span class="po-field-type-preview"><?php echo esc_html( $field['type'] ); ?></span>
                        <a href="#" class="po-remove-field">Remove</a>
                    </h3>
                    <div class="po-field-settings">
                        <p class="po-field-setting"><label>Field Label</label><input type="text" name="po_field[<?php echo $i; ?>][label]" value="<?php echo esc_attr( $field['label'] ); ?>" class="widefat po-field-label-input"></p>
                        <p class="po-field-setting"><label>Field Type</label>
                            <select name="po_field[<?php echo $i; ?>][type]" class="po-field-type-select">
                                <option value="text" <?php selected( $field['type'], 'text' ); ?>>Text</option>
                                <option value="number" <?php selected( $field['type'], 'number' ); ?>>Number</option>
                                <option value="textarea" <?php selected( $field['type'], 'textarea' ); ?>>Textarea</option>
                                <option value="radio" <?php selected( $field['type'], 'radio' ); ?>>Radio Button</option>
                                <option value="checkbox" <?php selected( $field['type'], 'checkbox' ); ?>>Checkbox</option>
                            </select>
                        </p>
                        <p class="po-field-setting"><label><input type="checkbox" name="po_field[<?php echo $i; ?>][required]" value="1" <?php checked( ! empty( $field['required'] ), 1 ); ?>> Required Field</label></p>
                        <div class="po-options-container" style="<?php echo in_array( $field['type'], ['radio', 'checkbox'], true ) ? 'display: block;' : 'display:none;'; ?>">
                            <div class="po-options-list">
                                <?php if ( ! empty( $field['options'] ) ) : foreach ( $field['options'] as $o_i => $option ) : ?>
                                <div class="po-option po-option--product">
                                    <span class="po-option-handle"></span>
                                    <div class="po-image-uploader" style="<?php echo ( $field['type'] === 'radio' ) ? 'display: flex;' : 'display: none;'; ?>">
                                        <?php $img_id = isset( $option['image'] ) ? $option['image'] : ''; $src = $img_id ? wp_get_attachment_thumb_url( $img_id ) : ''; ?>
                                        <div class="po-image-preview-wrapper">
                                            <div class="po-image-preview" style="<?php echo $src ? 'background-image:url(' . $src . ');' : ''; ?>"></div>
                                            <a href="#" class="po-remove-image-button" style="<?php echo $img_id ? '' : 'display:none;'; ?>"></a>
                                        </div>
                                        <input type="hidden" name="po_field[<?php echo $i; ?>][options][<?php echo $o_i; ?>][image]" value="<?php echo esc_attr( $img_id ); ?>" class="po-image-id">
                                        <button type="button" class="button po-upload-image-button">Upload</button>
                                    </div>
                                    <input type="text" name="po_field[<?php echo $i; ?>][options][<?php echo $o_i; ?>][label]" placeholder="Option Label" value="<?php echo esc_attr( $option['label'] ); ?>">
                                    <input type="text" name="po_field[<?php echo $i; ?>][options][<?php echo $o_i; ?>][price]" placeholder="Price (+/-)" value="<?php echo esc_attr( isset( $option['price'] ) ? $option['price'] : '' ); ?>">
                                    <a href="#" class="po-remove-option"></a>
                                </div>
                                <?php endforeach; endif; ?>
                            </div>
                            <button type="button" class="button po-add-option">Add Option</button>
                        </div>
                    </div>
                </div>
            <?php }
        } ?>
    </div>
    <button type="button" class="button button-primary po-add-field">Add New Field</button>
</div>

<script type="text/template" id="po-field-template">
    <div class="po-field-group open">
        <h3 class="po-field-handle"><span class="po-field-label-preview">New Field</span><span class="po-field-type-preview">text</span><a href="#" class="po-remove-field">Remove</a></h3>
        <div class="po-field-settings">
            <p class="po-field-setting"><label>Field Label</label><input type="text" name="po_field[{field_index}][label]" value="New Field" class="widefat po-field-label-input"></p>
            <p class="po-field-setting"><label>Field Type</label><select name="po_field[{field_index}][type]" class="po-field-type-select"><option value="text">Text</option><option value="number">Number</option><option value="textarea">Textarea</option><option value="radio">Radio Button</option><option value="checkbox">Checkbox</option></select></p>
            <p class="po-field-setting"><label><input type="checkbox" name="po_field[{field_index}][required]" value="1"> Required Field</label></p>
            <div class="po-options-container" style="display:none;">
                <h4>Options <span class="po-image-toggle" style="display: none;">(Images available for Radio Buttons)</span></h4>
                <div class="po-options-list"></div>
                <button type="button" class="button po-add-option">Add Option</button>
            </div>
        </div>
    </div>
</script>

<script type="text/template" id="po-product-option-template">
    <div class="po-option po-option--product">
        <span class="po-option-handle"></span>
        <div class="po-image-uploader" style="display: none;">
            <div class="po-image-preview-wrapper"><div class="po-image-preview"></div><a href="#" class="po-remove-image-button" style="display:none;"></a></div>
            <input type="hidden" name="po_field[{field_index}][options][{option_index}][image]" value="" class="po-image-id">
            <button type="button" class="button po-upload-image-button">Upload</button>
        </div>
        <input type="text" name="po_field[{field_index}][options][{option_index}][label]" placeholder="Option Label">
        <input type="text" name="po_field[{field_index}][options][{option_index}][price]" placeholder="Price (+/-)">
        <a href="#" class="po-remove-option"></a>
    </div>
</script>
