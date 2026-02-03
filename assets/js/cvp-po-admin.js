jQuery(document).ready(function($) {
    'use strict';

    function showPoToast(msg) {
        const $t = $('#po-toast');
        if (!$t.length) return;
        $t.text(msg).addClass('show');
        setTimeout(() => $t.removeClass('show'), 3000);
    }

    function initializeBuilder(selector) {
        const $builder = $(selector);
        if (!$builder.length) return;
        const isProd = selector === '#po-product-builder';
        const isGroupEditor = selector === '#cvp-po-group-builder';

        function updateIndices() {
            $builder.find('.po-fields-container > .po-field-group').each(function(fIdx) {
                $(this).find('[name^="po_field"]').each(function() {
                    this.name = this.name.replace(/\[\d+\]/, '[' + fIdx + ']');
                });
                $(this).find('.po-option').each(function(oIdx) {
                    $(this).find('[name*="[options]"]').each(function() {
                        this.name = this.name.replace(/\[options\]\[\d+\]/, '[options][' + oIdx + ']');
                    });
                });
            });
        }

        $builder.on('click', '.po-field-handle', function(e) {
            if ($(e.target).is('a') || $(e.target).hasClass('po-remove-field')) return;
            $(this).parent('.po-field-group').toggleClass('open closed');
        });

        $builder.find('.po-fields-container').sortable({ handle: '.po-field-handle', stop: updateIndices });

        $builder.on('change', '.po-field-type-select', function() {
            const type = $(this).val();
            const $group = $(this).closest('.po-field-group');
            $group.find('.po-field-type-preview').text(type);
            const $optContainer = $group.find('.po-options-container');
            if (['radio', 'checkbox'].includes(type)) {
                $optContainer.slideDown();
                $group.find('.po-image-toggle').toggle(type === 'radio');
                $group.find('.po-image-uploader').toggle(type === 'radio');
            } else { $optContainer.slideUp(); }
        });

        $builder.on('click', '.po-add-field', function() {
            const idx = $builder.find('.po-field-group').length;
            const $new = $($('#po-field-template').html().replace(/{field_index}/g, idx));
            $builder.find('.po-fields-container').append($new);
            updateIndices();
        });

        $builder.on('click', '.po-add-option', function() {
            const $grp = $(this).closest('.po-field-group');
            const fIdx = $grp.index();
            const oIdx = $grp.find('.po-option').length;
            const tpl = isProd ? '#po-product-option-template' : '#po-global-option-template';
            const $opt = $($(tpl).html().replace(/{field_index}/g, fIdx).replace(/{option_index}/g, oIdx));
            if (isProd && $grp.find('.po-field-type-select').val() === 'radio') $opt.find('.po-image-uploader').css('display', 'flex');
            $grp.find('.po-options-list').append($opt);
        });

        $builder.on('click', '.po-remove-field', function(e) { e.preventDefault(); $(this).closest('.po-field-group').remove(); updateIndices(); });
        $builder.on('click', '.po-remove-option', function(e) { e.preventDefault(); $(this).closest('.po-option').remove(); });
        $builder.on('keyup', '.po-field-label-input', function() { $(this).closest('.po-field-group').find('.po-field-label-preview').text($(this).val()); });

        $builder.on('click', '.po-upload-image-button', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const frame = wp.media({ title: 'Select Image', button: { text: 'Use image' }, multiple: false });
            frame.on('select', () => {
                const attachment = frame.state().get('selection').first().toJSON();
                $btn.siblings('.po-image-id').val(attachment.id);
                $btn.siblings('.po-image-preview-wrapper').find('.po-image-preview').css('background-image', `url(${attachment.sizes.thumbnail.url})`);
                $btn.siblings('.po-image-preview-wrapper').find('.po-remove-image-button').show();
            });
            frame.open();
        });
    }

    initializeBuilder('#po-global-builder');
    initializeBuilder('#po-product-builder');
    initializeBuilder('#cvp-po-group-builder');

    function collectFields($builder) {
        const fields = [];
        $builder.find('.po-field-group').each(function() {
            const $group = $(this);
            const label = $group.find('input[name*="[label]"]').first().val() || '';
            const type = $group.find('.po-field-type-select').val() || 'text';
            const required = $group.find('input[type="checkbox"][name*="[required]"]').is(':checked') ? 1 : 0;
            const field = { label: label, type: type, required: required, options: [] };

            if (['radio', 'checkbox'].includes(type)) {
                $group.find('.po-options-list .po-option').each(function() {
                    const $opt = $(this);
                    const optLabel = $opt.find('input[name*="[label]"]').val() || '';
                    const optPriceInput = $opt.find('input[name*="[price]"]');
                    const optPrice = optPriceInput.length ? optPriceInput.val() : '';
                    const optImageInput = $opt.find('input[name*="[image]"]');
                    const optImage = optImageInput.length ? optImageInput.val() : '';
                    if (optLabel !== '') {
                        field.options.push({ label: optLabel, price: optPrice, image: optImage });
                    }
                });
            }
            fields.push(field);
        });
        return fields;
    }

    function hydrateGroupBuilder(fields) {
        const $builder = $('#cvp-po-group-builder');
        const $cont = $builder.find('.po-fields-container');
        const fTpl = $('#po-field-template').html();
        const oTpl = $('#po-global-option-template').html();
        $cont.empty();

        (fields || []).forEach((field, idx) => {
            const $f = $(fTpl.replace(/{field_index}/g, idx));
            $f.find('.po-field-label-input').val(field.label || '');
            $f.find('.po-field-label-preview').text(field.label || 'Field');
            $f.find('.po-field-type-select').val(field.type || 'text');
            $f.find('.po-field-type-preview').text(field.type || 'text');
            if (field.required) $f.find('input[type="checkbox"][name*="[required]"]').prop('checked', true);

            if (['radio', 'checkbox'].includes(field.type)) {
                $f.find('.po-options-container').show();
                const $l = $f.find('.po-options-list');
                (field.options || []).forEach((opt, oi) => {
                    const $o = $(oTpl.replace(/{field_index}/g, idx).replace(/{option_index}/g, oi));
                    $o.find('input[name*="[label]"]').val(opt.label || '');
                    $l.append($o);
                });
            }
            $cont.append($f);
        });
    }

    function renderGroupList(groups, selectedId = '') {
        const $list = $('#cvp-po-group-list');
        $list.empty();
        if (!groups.length) {
            $list.append('<div class="cvp-po-empty">No groups yet. Create your first group.</div>');
            return;
        }
        groups.forEach(g => {
            const active = selectedId && String(selectedId) === String(g.id) ? 'active' : '';
            $list.append(`<button type="button" class="cvp-po-group-item ${active}" data-id="${g.id}"><span>${g.title}</span></button>`);
        });
    }

    function loadGroupList(selectedId = '') {
        $.post(po_admin_ajax.ajax_url, { action: 'cvp_po_list_groups', nonce: po_admin_ajax.nonce }, (res) => {
            if (!res.success) return;
            const $sel = $('#cvp-po-group-selector');
            const $ruleSel = $('#rule_group_id');
            $sel.empty().append('<option value="">Create New...</option>');
            $ruleSel.empty();
            res.data.groups.forEach(g => {
                $sel.append(`<option value="${g.id}">${g.title}</option>`);
                $ruleSel.append(`<option value="${g.id}">${g.title}</option>`);
            });
            renderGroupList(res.data.groups, selectedId);
            if (selectedId) $sel.val(String(selectedId));
        });
    }

    loadGroupList();

    $('#cvp-po-group-selector').on('change', function() {
        const gid = $(this).val();
        if (!gid) {
            $('#cvp-po-group-title').val('');
            hydrateGroupBuilder([]);
            renderGroupList([], '');
            return;
        }
        $.post(po_admin_ajax.ajax_url, { action: 'cvp_po_get_group', nonce: po_admin_ajax.nonce, group_id: gid }, (res) => {
            if (res.success) {
                $('#cvp-po-group-title').val(res.data.title || '');
                hydrateGroupBuilder(res.data.fields || []);
                loadGroupList(res.data.id);
            }
        });
    });

    $('#cvp-po-group-new').on('click', function() {
        $('#cvp-po-group-selector').val('');
        $('#cvp-po-group-title').val('');
        hydrateGroupBuilder([]);
        loadGroupList('');
    });

    $('#cvp-po-group-save').on('click', function() {
        const $btn = $(this);
        const $spinner = $('#cvp-po-group-spinner');
        $btn.prop('disabled', true).text('Saving...');
        $spinner.addClass('is-active');
        const gid = $('#cvp-po-group-selector').val();
        const title = $('#cvp-po-group-title').val() || 'Untitled Group';
        const fields = collectFields($('#cvp-po-group-builder'));
        $.post(po_admin_ajax.ajax_url, {
            action: 'cvp_po_save_group',
            nonce: po_admin_ajax.nonce,
            group_id: gid,
            title: title,
            fields: JSON.stringify(fields)
        }, (res) => {
            if (res.success) {
                loadGroupList(res.data.id);
                $('#cvp-po-group-selector').val(res.data.id);
                showPoToast('Group saved.');
            }
        }).always(() => {
            $btn.prop('disabled', false).text('Save Group');
            $spinner.removeClass('is-active');
        });
    });

    $('#cvp-po-group-delete').on('click', function() {
        const gid = $('#cvp-po-group-selector').val();
        if (!gid) return;
        if (!confirm('Delete this group?')) return;
        const $btn = $(this);
        $btn.prop('disabled', true).text('Deleting...');
        $.post(po_admin_ajax.ajax_url, { action: 'cvp_po_delete_group', nonce: po_admin_ajax.nonce, group_id: gid }, (res) => {
            if (res.success) {
                $('#cvp-po-group-selector').val('');
                $('#cvp-po-group-title').val('');
                hydrateGroupBuilder([]);
                loadGroupList();
                showPoToast('Group deleted.');
            }
        }).always(() => {
            $btn.prop('disabled', false).text('Delete');
        });
    });

    $(document).on('click', '.cvp-po-group-item', function() {
        const gid = $(this).data('id');
        $('#cvp-po-group-selector').val(String(gid)).trigger('change');
    });

    $('#po-load-group-btn').on('click', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const $spinner = $('.po-product-toolbar .spinner');
        const gid = $('#po-group-selector').val();
        const $cont = $('#po-product-builder .po-fields-container');
        if (!gid) return;

        $btn.prop('disabled', true);
        $spinner.addClass('is-active');

        $.ajax({
            url: po_admin_ajax.ajax_url, type: 'POST',
            data: { action: 'po_load_group_fields', group_id: gid, nonce: po_admin_ajax.nonce },
            success: (res) => {
                if (res.success) {
                    let currentOverridden = $('#po_overridden_groups').val();
                    let list = currentOverridden ? currentOverridden.split(',') : [];
                    if (!list.includes(gid)) list.push(gid);
                    $('#po_overridden_groups').val(list.join(','));

                    const fTpl = $('#po-field-template').html();
                    const oTpl = $('#po-product-option-template').html();
                    let fCount = $cont.children('.po-field-group').length;

                    $.each(res.data, (i, field) => {
                        const $f = $(fTpl.replace(/{field_index}/g, fCount));
                        $f.find('.po-field-label-input').val(field.label);
                        $f.find('.po-field-label-preview').text(field.label);
                        $f.find('.po-field-type-select').val(field.type);
                        $f.find('.po-field-type-preview').text(field.type);
                        $f.addClass('closed');

                        if (['radio', 'checkbox'].includes(field.type)) {
                            $f.find('.po-options-container').show();
                            const $l = $f.find('.po-options-list');
                            $.each(field.options, (oi, opt) => {
                                const $o = $(oTpl.replace(/{field_index}/g, fCount).replace(/{option_index}/g, oi));
                                $o.find('input[name*="[label]"]').val(opt.label);
                                if (field.type === 'radio') $o.find('.po-image-uploader').css('display', 'flex');
                                $l.append($o);
                            });
                        }
                        $cont.append($f);
                        fCount++;
                    });
                    showPoToast('Template fields loaded into product.');
                }
            },
            complete: () => { $btn.prop('disabled', false); $spinner.removeClass('is-active'); }
        });
    });

    $(document).on('click', '.po-edit-rule', function(e) {
        e.preventDefault();
        const $row = $(this).closest('tr');
        $('#rule_id').val($row.data('id'));
        $('#rule_group_id').val($row.data('group-id'));
        $('#rule_cat_id').val($row.data('cat-id'));
        $('#po-rule-form-title').text('Edit Rule');
        $('#po-save-rule-btn').text('Update Rule');
        $('.po-cancel-edit').show();
        $('.po-rules-list tr').removeClass('po-editing-row');
        $row.addClass('po-editing-row');
    });

    $('.po-cancel-edit').on('click', function() {
        $('#rule_id').val('');
        $('#po-rule-form-title').text('Create New Rule');
        $('#po-save-rule-btn').text('Create Rule');
        $(this).hide();
        $('.po-rules-list tr').removeClass('po-editing-row');
    });

    $('#po-save-rule-btn').on('click', function() {
        const ruleId = $('#rule_id').val();
        const data = { action: 'po_save_rule', rule_id: ruleId, group_id: $('#rule_group_id').val(), cat_id: $('#rule_cat_id').val(), nonce: po_admin_ajax.nonce };
        $.post(po_admin_ajax.ajax_url, data, (res) => {
            if (res.success) {
                const row = `
                    <tr data-id="${res.data.id}" data-group-id="${res.data.group_id}" data-cat-id="${res.data.cat_id}">
                        <td><strong>${res.data.group || 'Group'}</strong></td>
                        <td>${res.data.cat_id == 0 ? '<span class="po-badge po-badge-global">All Products</span>' : '<span class="po-badge po-badge-cat">' + res.data.cat + '</span>'}</td>
                        <td class="po-table-actions">
                            <button class="button po-edit-rule" title="Edit"><span class="dashicons dashicons-edit"></span></button>
                            <button class="button po-delete-rule" style="color:#d63638;" title="Delete"><span class="dashicons dashicons-trash"></span></button>
                        </td>
                    </tr>`;
                const $tbody = $('#po-rules-table-body');
                const $existing = $tbody.find(`tr[data-id="${res.data.id}"]`);
                if ($existing.length) $existing.replaceWith(row);
                else {
                    $tbody.find('.no-items').remove();
                    $tbody.append(row);
                }
                $('#rule_id').val('');
                $('#po-rule-form-title').text('Create New Rule');
                $('#po-save-rule-btn').text('Create Rule');
                $('.po-cancel-edit').hide();
                showPoToast(res.data.msg || 'Saved.');
            }
        });
    });

    $(document).on('click', '.po-delete-rule', function(e) {
        e.preventDefault();
        const $row = $(this).closest('tr');
        $.post(po_admin_ajax.ajax_url, { action: 'po_delete_rule', rule_id: $row.data('id'), nonce: po_admin_ajax.nonce }, (res) => {
            if(res.success) {
                $row.fadeOut(() => $row.remove());
                showPoToast('Rule deleted.');
            }
        });
    });
});
