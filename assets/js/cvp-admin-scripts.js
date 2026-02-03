jQuery(function($) {
    'use strict';

    const cvpAdmin = {
        init: function() {
            this.renderInitialRules();
            this.bindEvents();
            this.bindTabs();
        },

        bindEvents: function() {
            $(document).on('click', '#cvp-save-ajax-button', this.saveSettings);
            $(document).on('click', '#cvp-sync-shipping-btn', this.syncShipping); 
            $(document).on('click', '#cvp-clear-shipping-btn', this.clearShipping); 

            $(document).on('click', '.cvp-add-rule-btn', function(e) { 
                e.preventDefault(); cvpAdmin.addRule($(this).data('rule-type')); 
            });
            $(document).on('change', '.cvp-rule-type', function() { cvpAdmin.updateValueSelector(this); });
            $(document).on('click', '.cvp-remove-rule-btn', function() { $(this).closest('tr').remove(); });

            $(document).on('click', '.cvp-info-btn', function(e) { e.preventDefault(); $($(this).data('modal-target')).addClass('is-visible'); });
            $(document).on('click', '.cvp-modal-overlay, .cvp-modal-close', function() { $('.cvp-modal-overlay').removeClass('is-visible'); });
            $(document).on('click', '.cvp-copy-btn', this.copyToClipboard);
        },

        bindTabs: function() { 
            $('.cvp-nav-item').on('click', function() { 
                const target = $(this).data('tab');
                $('.cvp-nav-item').removeClass('active'); 
                $(this).addClass('active'); 
                $('.cvp-tab-pane').removeClass('active'); 
                $('#' + target).addClass('active'); 
                $(window).trigger('resize');
            }); 
        },

        /**
         * Copy Text Utility
         */
        copyToClipboard: function(e) { 
            e.preventDefault(); 
            const $btn = $(this); 
            const txt = $btn.closest('.cvp-shortcode-display').find($btn.data('copy-target')).text(); 
            const tmp = $('<textarea>').val(txt).appendTo('body').select(); 
            document.execCommand('copy'); 
            tmp.remove(); 
            const orig = $btn.text(); 
            $btn.text('Copied!'); 
            setTimeout(() => $btn.text(orig), 2000); 
        },

        /**
         * Material Toast Notifications
         */
        showToast: function(msg, type = 'success') { 
            $('.cvp-toast').remove(); 
            const t = $(`<div class="cvp-toast cvp-toast--${type}">${msg}</div>`).appendTo('body'); 
            setTimeout(() => t.addClass('cvp-toast--show'), 50); 
            setTimeout(() => { 
                t.removeClass('cvp-toast--show'); 
                setTimeout(() => t.remove(), 500); 
            }, 3000); 
        },

        saveSettings: function(e) {
            e.preventDefault(); const $btn = $(this); const orig = $btn.html();
            $btn.html('<span class="cvp-spinner-inline"></span> Saving...').prop('disabled', true);
            $.ajax({
                url: cvp_admin_data.ajax_url, type: 'POST',
                data: { action: 'cvp_save_settings_ajax', nonce: cvp_admin_data.save_nonce, form_data: $('#cvp-settings-form').serialize() },
                success: function() { cvpAdmin.showToast('Settings Saved!'); },
                complete: function() { $btn.html(orig).prop('disabled', false); }
            });
        },

        syncShipping: function(e) {
            e.preventDefault(); const $btn = $(this);
            $btn.prop('disabled', true).text('Syncing...');
            $.ajax({
                url: cvp_admin_data.ajax_url, type: 'POST',
                data: { action: 'cvp_sync_shipping', nonce: cvp_admin_data.save_nonce }, 
                success: function(res) {
                    if(res.success) {
                        $('#cvp-shipping-list-container').html(res.data.html);
                        cvpAdmin.showToast('Shipping Synced!');
                    }
                },
                complete: function() { $btn.prop('disabled', false).text('Fetch Shipping Methods'); }
            });
        },

        /**
         * AJAX: Clear Cached Shipping
         */
        clearShipping: function(e) {
            e.preventDefault();
            if(!confirm('Clear all saved shipping data?')) return;

            const $container = $('#cvp-shipping-list-container');
            $.ajax({
                url: cvp_admin_data.ajax_url,
                type: 'POST',
                data: { action: 'cvp_clear_shipping', nonce: cvp_admin_data.save_nonce },
                success: function(res) {
                    if(res.success) {
                        $container.html(res.data.html);
                        $('#cvp-sync-status').text('');
                        cvpAdmin.showToast('Data cleared.');
                    }
                }
            });
        },

        /**
         * Render rules saved in the database on load
         */
        renderInitialRules: function() { 
            if(cvp_admin_data.button_text_rules) {
                cvp_admin_data.button_text_rules.forEach(r => this.addRule('button_text', r)); 
            }
            if(cvp_admin_data.popup_text_rules) {
                cvp_admin_data.popup_text_rules.forEach(r => this.addRule('popup_text', r));
            }
        },

        /**
         * Add a new Rule Row to the table
         */
        addRule: function(key, r = {}) {
            const containerId = '#cvp-' + key.replace('_', '-') + '-rules-container';
            const idx = Date.now() + Math.floor(Math.random()*100);
            const data = r.selected_data ? JSON.stringify(r.selected_data) : '[]';

            const html = `
            <tr class="cvp-rule-row">
                <td>
                    <select name="dbn_settings[${key}_rules][${idx}][type]" class="cvp-rule-type cvp-material-select">
                        <option value="product" ${r.type==='product'?'selected':''}>Product</option>
                        <option value="category" ${r.type==='category'?'selected':''}>Category</option>
                    </select>
                </td>
                <td>
                    <select name="dbn_settings[${key}_rules][${idx}][values][]" class="cvp-rule-value" multiple data-selected='${data}'></select>
                </td>
                <td>
                    <input type="text" name="dbn_settings[${key}_rules][${idx}][text]" value="${r.text||''}" class="cvp-material-input" placeholder="Custom text...">
                </td>
                <td style="text-align:center;">
                    <button type="button" class="cvp-remove-rule-btn"><span class="dashicons dashicons-trash"></span></button>
                </td>
            </tr>`;

            $(containerId).append(html); 
            // Initialize Select2 on the newly added row
            this.updateValueSelector($(containerId).find('tr').last().find('.cvp-rule-type'));
        },

        /**
         * Remove Rule Row
         */
        removeRule: function() { 
            $(this).closest('tr').fadeOut(200, function(){ $(this).remove(); }); 
        },

        /**
         * Initialize/Update Select2 for Product/Category search
         */
        updateValueSelector: function(el) {
            const $typeSelect = $(el);
            const $valueSelect = $typeSelect.closest('tr').find('.cvp-rule-value');
            const preSelectedData = $valueSelect.data('selected');

            if ($valueSelect.hasClass('select2-hidden-accessible')) {
                $valueSelect.select2('destroy');
            }

            $valueSelect.empty();

            // Pre-fill existing data labels
            if(preSelectedData && preSelectedData.length > 0) {
                preSelectedData.forEach(item => {
                    $valueSelect.append(new Option(item.text, item.id, true, true));
                });
            }

            // Init Ajax Select2
            $valueSelect.select2({ 
                width: '100%', 
                placeholder: 'Search...', 
                allowClear: true, 
                ajax: {
                    url: cvp_admin_data.ajax_url, 
                    dataType: 'json', 
                    delay: 250,
                    data: params => ({ 
                        action: 'cvp_search_items', 
                        nonce: cvp_admin_data.search_nonce, 
                        term: params.term, 
                        search_type: $typeSelect.val() 
                    }),
                    processResults: d => ({ 
                        results: d.success ? d.data.results : [] 
                    }), 
                    cache: true
                }
            });

            $valueSelect.removeData('selected');
        }
    };

    cvpAdmin.init();
});