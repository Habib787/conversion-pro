<div id="po-global-builder" class="po-field-builder">
    <div class="po-fields-container">
        <?php
        $fields = get_post_meta( $post->ID, '_po_fields', true );
        if ( ! empty( $fields ) && is_array( $fields ) ) {
            foreach ( $fields as $i => $field ) { ?>
                <div class="po-field-group closed">
                    <h3 class="po-field-handle">
                        <span class="po-field-label-preview"><?php echo esc_html( $field['label'] ); ?></span>
                        <span class="po-field-type-preview"><?php echo esc_html( $field['type'] ); ?></span>
                        <a href="#" class="po-remove-field">Remove</a>
                    </h3>
                    <div class="po-field-settings">
                        <p class="po-field-setting">
                            <label>Field Label</label>
                            <input type="text" name="po_field[<?php echo $i; ?>][label]" value="<?php echo esc_attr( $field['label'] ); ?>" class="widefat po-field-label-input">
                        </p>
                        <p class="po-field-setting">
                            <label>Field Type</label>
                            <select name="po_field[<?php echo $i; ?>][type]" class="po-field-type-select">
                                <option value="text" <?php selected( $field['type'], 'text' ); ?>>Text</option>
                                <option value="number" <?php selected( $field['type'], 'number' ); ?>>Number</option>
                                <option value="textarea" <?php selected( $field['type'], 'textarea' ); ?>>Textarea</option>
                                <option value="radio" <?php selected( $field['type'], 'radio' ); ?>>Radio Button</option>
                                <option value="checkbox" <?php selected( $field['type'], 'checkbox' ); ?>>Checkbox</option>
                            </select>
                        </p>
                        <p class="po-field-setting">
                            <label><input type="checkbox" name="po_field[<?php echo $i; ?>][required]" value="1" <?php checked( ! empty( $field['required'] ), 1 ); ?>> Required Field</label>
                        </p>
                        <div class="po-options-container" style="<?php echo in_array( $field['type'], ['radio', 'checkbox'], true ) ? 'display: block;' : 'display:none;'; ?>">
                            <h4>Options (Prices are set per-product)</h4>
                            <div class="po-options-list">
                                <?php if ( ! empty( $field['options'] ) ) : foreach ( $field['options'] as $o_i => $option ) : ?>
                                <div class="po-option">
                                    <span class="po-option-handle"></span>
                                    <input type="text" name="po_field[<?php echo $i; ?>][options][<?php echo $o_i; ?>][label]" placeholder="Option Label" value="<?php echo esc_attr( $option['label'] ); ?>">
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
    <button type="button" class="button button-primary po-add-field">Add Field</button>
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
