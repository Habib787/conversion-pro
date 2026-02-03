jQuery(function($) {
    'use strict';

    const cvp = {
        pid: 0, vid: 0,
        currentPrice: 0, currentName: '', currentCategory: '',
        qty: 1,
        variationsData: [],
        lastProductData: {},
        poSelections: {},
        poSelectionCache: {},
        poExtraCache: 0,
        poData: [],

        init: function() {
            $(document).on('click', '.cvp-buy-now', cvp.handleTriggerClick);
            $(document).on('change', '.cvp-vars-form input[type=radio]', cvp.handleVariationChange);
            $(document).on('click', '#cvp-vars-confirm', cvp.proceedToCheckout);
            $(document).on('click', '#cvp-place-btn', cvp.placeOrder);
            $(document).on('change', 'input[name="cvp_ship"]', cvp.updateTotal);
            $(document).on('click', '.cvp-qty-btn', cvp.adjustQty);
            $(document).on('input', '.cvp-qty-input', cvp.handleQtyInput);
            $(document).on('input', '.cvp-autoresize', cvp.autoResizeTextarea);
            $(document).on('change', '#cvp-po-options-container input, #cvp-po-options-container textarea', cvp.handlePoChange);
            $(document).on('change', '#cvp-po-options-container input[type="radio"]', cvp.enforceSingleSelection);
            $(document).on('click', '#cvp-po-options-container label', cvp.handlePopupLabelClick);
            $(document).on('change', '#po-options-container input, #po-options-container textarea', cvp.capturePoSelections);
            $(document).on('click', '#po-options-container label', cvp.capturePoSelectionsFromLabel);
            $(document).on('click', '.cvp-close', cvp.closePopup);

            const poEl = document.getElementById('po-options-container');
            if (poEl && window.MutationObserver) {
                const obs = new MutationObserver(() => cvp.capturePoSelections());
                obs.observe(poEl, { attributes: true, childList: true, subtree: true });
            }

            cvp.initPixelQueue();
            cvp.ensurePixelBase();
            cvp.startFbqPatchWatcher();
            cvp.firePageViewOnce();
            cvp.fireViewContentOnce();
        },

        ensurePixelBase: function() {
            const pid = (cvp_obj && cvp_obj.pixel_id) ? String(cvp_obj.pixel_id) : '';
            if (!pid) return;
            if (window._cvpPixelInitialized || typeof fbq !== 'undefined') return;
            window._cvpPixelInitialized = true;
            window.fbq = function() {
                window.fbq.callMethod ? window.fbq.callMethod.apply(window.fbq, arguments) : window.fbq.queue.push(arguments);
            };
            window.fbq.queue = [];
            window.fbq.loaded = true;
            window.fbq.version = '2.0';
            const s = document.createElement('script');
            s.async = true;
            s.src = 'https://connect.facebook.net/en_US/fbevents.js';
            const x = document.getElementsByTagName('script')[0];
            if (x && x.parentNode) x.parentNode.insertBefore(s, x);
            try {
                window.fbq('set', 'autoConfig', false, pid);
                window.fbq('init', pid, {}, { autoConfig: false });
            } catch (e) {}
        },

        startFbqPatchWatcher: function() {
            if (window._cvpFbqPatchTimer) return;
            window._cvpFbqPatchTimer = setInterval(() => {
                cvp.patchFbq();
                if (window._cvpFbqPatched) {
                    clearInterval(window._cvpFbqPatchTimer);
                    window._cvpFbqPatchTimer = null;
                }
            }, 500);
        },

        patchFbq: function() {
            if (window._cvpFbqPatched || typeof fbq === 'undefined') return;
            const original = fbq;
            const wrapped = function() {
                try {
                    const args = Array.prototype.slice.call(arguments);
                    if (args[0] === 'track' && args[1] === 'InitiateCheckout') {
                        const data = args[2] || {};
                        const keys = Object.keys(data || {});
                        const minimal = (keys.length <= 2) || (!data.content_ids && !data.content_name);
                        if (minimal && data.cvp_marker !== 'cvp') {
                            const enriched = cvp.buildProductEventData();
                            enriched.currency = cvp_obj.currency || enriched.currency || 'BDT';
                            enriched.value = typeof enriched.value === 'number' ? enriched.value : (cvp.currentPrice * (cvp.qty || 1));
                            enriched.cvp_marker = 'cvp';
                            args[2] = enriched;
                        }
                    }
                    return original.apply(this, args);
                } catch (e) {
                    return original.apply(this, arguments);
                }
            };
            for (const k in original) wrapped[k] = original[k];
            window.fbq = wrapped;
            window._cvpFbqPatched = true;
        },

        firePageViewOnce: function() {
            const pixelEvents = cvp_obj.pixel_events || {};
            if (pixelEvents.pageview !== 'yes') return;
            if (window._cvpPageViewFired) return;
            const data = cvp_obj.pageview_data || {};
            window._cvpPageViewFired = true;
            const eventID = 'pv_' + Date.now();
            cvp.firePixelEvent('PageView', data, eventID);
        },

        fireViewContentOnce: function() {
            if (cvp_obj.is_product !== 'yes') return;
            const pixelEvents = cvp_obj.pixel_events || {};
            if (pixelEvents.viewcontent !== 'yes') return;
            if (window._cvpViewContentFired) return;
            const data = cvp_obj.viewcontent_data || {};
            if (!data || !Object.keys(data).length) return;
            window._cvpViewContentFired = true;
            const eventID = 'vc_' + Date.now();
            cvp.firePixelEvent('ViewContent', data, eventID);
            $.post(cvp_obj.ajax_url, { action: 'cvp_track_viewcontent', nonce: cvp_obj.nonce, event_id: eventID, custom_data: data });
        },

        initPixelQueue: function() {
            if (!window._cvpPixelQueue) window._cvpPixelQueue = [];
            const flush = function() {
                if (typeof fbq === 'undefined' || !window._cvpPixelQueue.length) return;
                const queue = window._cvpPixelQueue.slice();
                window._cvpPixelQueue = [];
                queue.forEach(item => {
                    try { fbq('track', item.event, item.data, { eventID: item.eventID }); } catch (e) {}
                });
            };
            setInterval(flush, 500);
        },

        firePixelEvent: function(eventName, data, eventID) {
            cvp.ensurePixelBase();
            if (typeof fbq !== 'undefined') {
                try { fbq('track', eventName, data, { eventID: eventID }); } catch (e) {}
                return;
            }
            if (!window._cvpPixelQueue) window._cvpPixelQueue = [];
            window._cvpPixelQueue.push({ event: eventName, data: data, eventID: eventID });
        },

        getSiteTimeParts: function() {
            const offset = parseInt(cvp_obj.site_tz_offset, 10) || 0;
            const now = new Date();
            const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
            const site = new Date(utc + (offset * 60000));
            const days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
            const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
            const hour = site.getHours();
            const hourEnd = (hour + 1) % 24;
            return {
                event_day: days[site.getDay()],
                event_hour: hour + '-' + hourEnd,
                event_month: months[site.getMonth()],
                event_year: site.getFullYear()
            };
        },

        buildCommonEventData: function() {
            const timeParts = cvp.getSiteTimeParts();
            return Object.assign({}, timeParts, {
                event_url: window.location.href,
                landing_page: window.location.href,
                page_title: document.title || '',
                plugin: 'ConversionPro',
                traffic_source: document.referrer || '',
                user_role: cvp_obj.user_role || 'guest',
                currency: cvp_obj.currency || 'BDT'
            });
        },

        buildProductEventData: function() {
            const qty = cvp.qty || 1;
            const price = cvp.currentPrice || cvp.lastProductData.price || 0;
            const pid = cvp.pid || cvp.lastProductData.id || 0;
            const base = cvp.buildCommonEventData();
            if (!pid) return base;
            return Object.assign(base, {
                category_name: cvp.currentCategory || cvp.lastProductData.category || '',
                content_ids: [String(pid)],
                content_name: cvp.currentName || cvp.lastProductData.name || '',
                content_type: 'product',
                post_id: pid,
                post_type: 'product',
                product_price: price,
                value: price * qty,
                contents: [{ id: String(pid), quantity: qty, item_price: price }]
            });
        },

        handleTriggerClick: function(e) {
            e.preventDefault();
            const btn = $(this);
            cvp.pid = parseInt(btn.data('id')) || 0;
            cvp.currentPrice = parseFloat(btn.data('price')) || 0;
            cvp.currentName = btn.data('name') || 'Product';
            cvp.currentCategory = btn.data('category') || 'General';
            cvp.lastProductData = {
                id: cvp.pid,
                name: cvp.currentName,
                category: cvp.currentCategory,
                price: cvp.currentPrice
            };
            cvp.vid = 0; 
            cvp.qty = 1;
            cvp.poSelections = cvp.getPoSelectionsFrom($('#po-options-container'));
            if (!Object.keys(cvp.poSelections).length) {
                cvp.poSelections = cvp.getPoSelectionsFromLabelText($('#po-options-container'));
            }
            cvp.poSelectionCache = cvp.poSelections;
            cvp.poExtraCache = cvp.getPoOptionsExtraFrom($('#po-options-container'));
            cvp.poData = cvp.collectPoData($('#po-options-container'));
            setTimeout(() => { 
                cvp.poSelections = cvp.getPoSelectionsFrom($('#po-options-container'));
                if (!Object.keys(cvp.poSelections).length) {
                    cvp.poSelections = cvp.getPoSelectionsFromLabelText($('#po-options-container'));
                }
                cvp.poSelectionCache = cvp.poSelections;
                cvp.poExtraCache = cvp.getPoOptionsExtraFrom($('#po-options-container'));
                cvp.poData = cvp.collectPoData($('#po-options-container'));
            }, 0);

            const isVariable = btn.data('type') === 'variable';
            const $cartForm = btn.closest('form.cart');

            if (isVariable) {
                const selectedVid = $cartForm.find('input[name="variation_id"]').val();
                if (selectedVid && parseInt(selectedVid) > 0) {
                    cvp.vid = parseInt(selectedVid);
                } else {
                    cvp.openVariationPopup(cvp.pid);
                    return;
                }
            }

            cvp.fireInitiateCheckout();
            if (cvp_obj.enable_popup === 'yes') {
                cvp.renderCheckout();
            } else {
                let url = cvp_obj.checkout_url + (cvp_obj.checkout_url.includes('?') ? '&' : '?') + 'add-to-cart=' + cvp.pid;
                if(cvp.vid > 0) url += '&variation_id=' + cvp.vid;
                window.location.href = url;
            }
        },

        openVariationPopup: function(id) {
            $('#cvp-popup').addClass('cvp-show');
            $('#cvp-body').html('<div style="text-align:center; padding:40px;"><div class="cvp-loader"></div></div>');

            $.post(cvp_obj.ajax_url, { action: 'cvp_load_vars', nonce: cvp_obj.nonce, product_id: id }, function(res) {
                if (res.success) { 
                    $('#cvp-body').html(res.data.html); 
                    cvp.variationsData = res.data.variations; 
                    cvp.currentName = res.data.name;
                    cvp.currentCategory = res.data.category;
                    cvp.pid = parseInt(res.data.product_id);
                }
            });
        },

        handleVariationChange: function() {
            const $form = $('.cvp-vars-form'); 
            const $btn = $('#cvp-vars-confirm'); 
            const $priceDiv = $('.cvp-variation-price');
            let allSelected = true; 
            const selections = {};

            // Loop through each attribute group (Size, Color, etc.)
            $form.find('.cvp-attribute-fieldset').each(function() {
                const $checked = $(this).find('input:checked');
                const val = $checked.val(); 
                if(!val) {
                    allSelected = false;
                    $(this).addClass('cvp-missing-selection'); // Visual cue
                } else {
                    $(this).removeClass('cvp-missing-selection');
                }
                // Key should be attribute_pa_color, attribute_size, etc.
                selections[$(this).find('input').first().attr('name')] = val;
            });

            if(allSelected) {
                // Find the one variation that matches ALL selected attributes
                const match = cvp.variationsData.find(v => {
                    return Object.keys(v.attributes).every(k => {
                        return selections[k] === v.attributes[k] || v.attributes[k] === "";
                    });
                });

                if(match && match.is_purchasable) {
                    cvp.vid = parseInt(match.variation_id); 
                    cvp.currentPrice = parseFloat(match.display_price); 
                    $priceDiv.html(match.price_html); 
                    $btn.prop('disabled', false).removeClass('cvp-btn-disabled');
                } else {
                    cvp.vid = 0;
                    $btn.prop('disabled', true).addClass('cvp-btn-disabled');
                }
            } else {
                cvp.vid = 0;
                $btn.prop('disabled', true).addClass('cvp-btn-disabled');
            }
        },

        fireInitiateCheckout: function() {
            const eventID = 'ic_' + Date.now();
            const trackData = cvp.buildProductEventData();
            if (!trackData.content_ids || !trackData.content_ids.length) {
                const vc = cvp_obj.viewcontent_data || {};
                if (vc.content_ids) trackData.content_ids = vc.content_ids;
                if (vc.content_name) trackData.content_name = vc.content_name;
                if (vc.category_name) trackData.category_name = vc.category_name;
                if (vc.post_id) trackData.post_id = vc.post_id;
                if (vc.product_price && !trackData.product_price) trackData.product_price = vc.product_price;
                if (vc.value && !trackData.value) trackData.value = vc.value;
                if (vc.contents && !trackData.contents) trackData.contents = vc.contents;
                if (vc.currency) trackData.currency = vc.currency;
            }
            if (!trackData.content_ids || !trackData.content_ids.length) {
                if (cvp.pid) trackData.content_ids = [String(cvp.pid)];
                else if (cvp.lastProductData.id) trackData.content_ids = [String(cvp.lastProductData.id)];
            }
            trackData.content_type = trackData.content_type || 'product';
            trackData.content_name = trackData.content_name || cvp.currentName || cvp.lastProductData.name || '';
            trackData.content_ids = trackData.content_ids || (cvp.pid ? [String(cvp.pid)] : []);
            trackData.currency = cvp_obj.currency || trackData.currency || 'BDT';
            trackData.value = typeof trackData.value === 'number' ? trackData.value : (cvp.currentPrice * (cvp.qty || 1));
            trackData.product_price = trackData.product_price || cvp.currentPrice || cvp.lastProductData.price || 0;
            trackData.category_name = trackData.category_name || cvp.currentCategory || cvp.lastProductData.category || '';
            if (!trackData.contents || !trackData.contents.length) {
                const pid = (trackData.content_ids && trackData.content_ids[0]) ? trackData.content_ids[0] : '';
                trackData.contents = pid ? [{ id: String(pid), quantity: (cvp.qty || 1), item_price: (trackData.product_price || 0) }] : [];
            }

            const pixelEvents = cvp_obj.pixel_events || {};
            if (pixelEvents.initiate_checkout === 'yes') {
                cvp.firePixelEvent('InitiateCheckout', trackData, eventID);
                $.post(cvp_obj.ajax_url, { action: 'cvp_track_initiate_checkout', nonce: cvp_obj.nonce, product_id: cvp.pid, qty: (cvp.qty || 1), event_id: eventID, custom_data: trackData });
            }
        },

        proceedToCheckout: function(e) {
            e.preventDefault();
            if (!cvp.vid || cvp.vid === 0) {
                // Shake effect to show the user what's missing
                $('.cvp-attribute-fieldset').each(function() {
                    if(!$(this).find('input:checked').val()) {
                        $(this).css('border', '1px solid red').fadeOut(100).fadeIn(100);
                    }
                });
                return;
            }
            cvp.fireInitiateCheckout();
            if (cvp_obj.enable_popup === 'yes') cvp.renderCheckout();
            else window.location.href = cvp_obj.checkout_url + '?add-to-cart=' + cvp.pid + '&variation_id=' + cvp.vid;
        },

        renderCheckout: function() {
            $('#cvp-popup').addClass('cvp-show');
            cvp.poSelections = cvp.getPoSelectionsFrom($('#po-options-container'));
            if (!Object.keys(cvp.poSelections).length) {
                cvp.poSelections = cvp.getPoSelectionsFromLabelText($('#po-options-container'));
            }
            cvp.poExtraCache = cvp.getPoOptionsExtraFrom($('#po-options-container'));
            cvp.poData = cvp.collectPoData($('#po-options-container'));
            const s = cvp_obj.strings; 
            const shipping = cvp_obj.shipping || [];
            let shipHtml = '';
            shipping.forEach((m, i) => { 
                shipHtml += `<div class="cvp-ship-row"><input type="radio" name="cvp_ship" value="${m.id}" data-cost="${m.cost}" id="s${i}" ${i === 0 ? 'checked' : ''}> <label for="s${i}">${m.label}: ${m.formatted}</label></div>`; 
            });

            $('#cvp-body').html(`
                <div class="cvp-checkout-step">
                    <h3>${s.checkout}</h3>
                    <div class="cvp-body">
                        ${cvp.renderPoOptions()}
                        <label class="cvp-field-label" for="cvp-name">${s.name}</label>
                        <input type="text" id="cvp-name" placeholder="${s.ph_name || s.name}" required>
                        <label class="cvp-field-label" for="cvp-phone">${s.phone}</label>
                        <input type="tel" id="cvp-phone" placeholder="${s.ph_phone || s.phone}" required>
                        <label class="cvp-field-label" for="cvp-addr">${s.addr}</label>
                        <textarea id="cvp-addr" class="cvp-autoresize" placeholder="${s.ph_addr || s.addr}" rows="2" required></textarea>
                        <div class="cvp-ship-box"><strong>Shipping</strong><div class="cvp-ship-grid">${shipHtml || 'Delivery'}</div></div>
                        <div class="cvp-order-summary cvp-order-summary--bottom">
                            <div class="cvp-order-title">Order Summary</div>
                            <div class="cvp-order-row">
                                <div class="cvp-order-info">
                                    <div class="cvp-order-name">${cvp.currentName}</div>
                                    <div class="cvp-order-price">${cvp_obj.currency} ${cvp.currentPrice.toFixed(2)}</div>
                                </div>
                                <div class="cvp-qty-controls">
                                    <button type="button" class="cvp-qty-btn" data-dir="-1">-</button>
                                    <input type="number" min="1" step="1" value="${cvp.qty}" class="cvp-qty-input">
                                    <button type="button" class="cvp-qty-btn" data-dir="1">+</button>
                                </div>
                            </div>
                            ${cvp.renderPoSummary()}
                        </div>
                        <div class="cvp-sticky-footer-bar">
                            <div class="cvp-summary-row">
                                <span>Subtotal</span>
                                <strong id="cvp-subtotal-val">${cvp_obj.currency} ${(cvp.currentPrice * cvp.qty).toFixed(2)}</strong>
                            </div>
                            <div class="cvp-summary-row">
                                <span>Delivery Charge</span>
                                <strong id="cvp-delivery-val">${cvp_obj.currency} 0.00</strong>
                            </div>
                            <div class="cvp-total"><span>${s.total}</span><span id="cvp-t-val"></span></div>
                            <button type="button" id="cvp-place-btn">${s.place}</button>
                            <div class="cvp-loader" id="cvp-order-loader" style="display:none;"></div>
                        </div>
                    </div>
                </div>
            `); 
            cvp.updateTotal();
            cvp.handlePoChange();
        },

        updateTotal: function() {
            const shipCost = parseFloat($('input[name="cvp_ship"]:checked').data('cost') || 0);
            const qty = cvp.qty || 1;
            const hasPopupOptions = $('#cvp-po-options-container').length > 0;
            let extra = hasPopupOptions ? cvp.getPoOptionsExtra() : (cvp.poExtraCache || 0);
            if (hasPopupOptions && extra === 0 && cvp.poExtraCache) {
                const anyChecked = $('#cvp-po-options-container input[type="radio"]:checked, #cvp-po-options-container input[type="checkbox"]:checked').length > 0;
                if (!anyChecked) extra = cvp.poExtraCache;
            }
            const subtotal = (cvp.currentPrice + extra) * qty;
            $('#cvp-subtotal-val').text(cvp_obj.currency + ' ' + subtotal.toFixed(2));
            $('#cvp-delivery-val').text(cvp_obj.currency + ' ' + shipCost.toFixed(2));
            $('#cvp-t-val').text(cvp_obj.currency + ' ' + (subtotal + shipCost).toFixed(2));
        },

        autoResizeTextarea: function() {
            this.style.height = 'auto';
            this.style.height = Math.max(this.scrollHeight, 44) + 'px';
        },

        adjustQty: function() {
            const dir = parseInt($(this).data('dir')) || 0;
            cvp.qty = Math.max(1, (cvp.qty || 1) + dir);
            $('.cvp-qty-input').val(cvp.qty);
            cvp.updateTotal();
        },

        handleQtyInput: function() {
            const val = parseInt($(this).val(), 10);
            cvp.qty = isNaN(val) || val < 1 ? 1 : val;
            $(this).val(cvp.qty);
            cvp.updateTotal();
        },

        handlePoChange: function() {
            cvp.updateTotal();
            $('.cvp-order-options').replaceWith(cvp.renderPoSummary() || '');
            $('#cvp-po-options-container .po-options-list--radio li').removeClass('po-selected');
            $('#cvp-po-options-container .po-options-list--radio input[type="radio"]:checked').each(function() {
                $(this).closest('li').addClass('po-selected');
            });
        },

        handlePopupLabelClick: function() {
            const $label = $(this);
            const forId = $label.attr('for');
            if (!forId) return;
            const input = document.getElementById(forId);
            if (!input) return;
            const $input = $(input);
            if ($input.attr('type') === 'radio') {
                $input.prop('checked', true).trigger('change');
                $label.closest('.po-field-wrapper').attr('data-cvp-selected', $input.val());
            }
        },

        enforceSingleSelection: function() {
            const $input = $(this);
            const $wrapper = $input.closest('.po-field-wrapper');
            if (!$wrapper.length || !$input.is(':checked')) return;
            $wrapper.find('input[type="radio"]').not($input).prop('checked', false);
            $wrapper.find('li').removeClass('po-selected');
            $input.closest('li').addClass('po-selected');
        },

        capturePoSelections: function() {
            cvp.poSelections = cvp.getPoSelectionsFrom($('#po-options-container'));
            cvp.poSelectionCache = cvp.poSelections;
        },

        capturePoSelectionsFromLabel: function() {
            const $label = $(this);
            const forId = $label.attr('for');
            if (forId) {
                const input = document.getElementById(forId);
                if (input) {
                    const $input = $(input);
                    const key = $label.closest('.po-field-wrapper').data('field-name') || $input.attr('name');
                    const type = ($input.attr('type') || '').toLowerCase();
                    if (key && (type === 'radio' || type === 'checkbox')) {
                        cvp.poSelectionCache[key] = { type: 'choice', values: [$input.val()] };
                    }
                }
            }
            setTimeout(() => { cvp.capturePoSelections(); }, 0);
        },

        getPoSelectionsFrom: function($container) {
            const selections = {};
            if (!$container || !$container.length) return selections;

            $container.find('.po-field-wrapper').each(function() {
                const $wrapper = $(this);
                const key = $wrapper.data('field-name');
                if (!key) return;
                let values = [];
                let textValue = '';
                let foundChecked = false;

                $wrapper.find('input, textarea').each(function() {
                    const $el = $(this);
                    const type = ($el.attr('type') || '').toLowerCase();
                    if (type === 'radio' || type === 'checkbox') {
                        if ($el.is(':checked')) { values.push($el.val()); foundChecked = true; }
                    } else if ($el.is('textarea') || type === 'text' || type === 'number') {
                        const val = $el.val();
                        if (val) textValue = val;
                    }
                });

                if (!foundChecked) {
                    const $active = $wrapper.find('li.po-selected label, label.active, label.selected, label.is-selected, li.active label, li.selected label, li.is-selected label').first();
                    if ($active.length) {
                        const forId = $active.attr('for');
                        if (forId) {
                            const input = document.getElementById(forId);
                            if (input) values = [$(input).val()];
                        }
                    }
                }

                if (!values.length) {
                    const stored = $wrapper.attr('data-cvp-selected');
                    if (stored) values = [stored];
                }

                if (!values.length && cvp.poSelectionCache[key] && cvp.poSelectionCache[key].type === 'choice') {
                    values = cvp.poSelectionCache[key].values || [];
                }
                if (!textValue && cvp.poSelectionCache[key] && cvp.poSelectionCache[key].type === 'text') {
                    textValue = cvp.poSelectionCache[key].value || '';
                }

                if (values.length) selections[key] = { type: 'choice', values: values };
                else if (textValue) selections[key] = { type: 'text', value: textValue };
            });

            return selections;
        },

        renderPoOptions: function() {
            if (cvp.poData && cvp.poData.length) {
                const selections = Object.keys(cvp.poSelections || {}).length ? cvp.poSelections : (cvp.poSelectionCache || {});
                return cvp.buildPoOptionsHtml(cvp.poData, selections);
            }

            const $src = $('#po-options-container').first();
            if (!$src.length) return '';
            cvp.poSelections = cvp.getPoSelectionsFrom($src);
            if (!Object.keys(cvp.poSelections).length) {
                cvp.poSelections = cvp.getPoSelectionsFromLabelText($src);
            }
            if (!Object.keys(cvp.poSelections).length) {
                const pid = $src.data('product-id');
                if (pid) {
                    try {
                        const raw = localStorage.getItem('cvp_po_sel_' + pid);
                        if (raw) cvp.poSelections = JSON.parse(raw) || {};
                    } catch (e) {}
                }
            }
            cvp.poSelectionCache = cvp.poSelections;
            const $clone = $src.clone();
            const idSuffix = Date.now();

            $clone.attr('id', 'cvp-po-options-container').addClass('cvp-po-options');
            $clone.find('[id]').each(function() {
                const $el = $(this);
                const oldId = $el.attr('id');
                const newId = 'cvp_' + oldId + '_' + idSuffix;
                $el.attr('id', newId);
                $clone.find('label[for="' + oldId + '"]').attr('for', newId);
            });
            $clone.find('input[type="radio"]').each(function() {
                const $el = $(this);
                const name = $el.attr('name');
                if (name) $el.attr('name', 'cvp_' + name + '_' + idSuffix);
            });
            $clone.find('input[type="checkbox"]').each(function() {
                const $el = $(this);
                const name = $el.attr('name');
                if (name) $el.attr('name', 'cvp_' + name + '_' + idSuffix);
            });

            let selections = cvp.poSelections || {};
            if (!Object.keys(selections).length && cvp.poSelectionCache) selections = cvp.poSelectionCache;
            $clone.find('.po-field-wrapper').each(function() {
                const $wrapper = $(this);
                const key = $wrapper.data('field-name');
                const sel = selections[key];
                if (!sel) return;
                $wrapper.find('input, textarea').each(function() {
                    const $el = $(this);
                    const type = ($el.attr('type') || '').toLowerCase();
                    if (sel.type === 'choice' && (type === 'radio' || type === 'checkbox')) {
                        const val = $el.val();
                        const matchByVal = sel.values.includes(val);
                        let matchByLabel = false;
                        const $lbl = $wrapper.find('label[for="' + $el.attr('id') + '"]');
                        if ($lbl.length) {
                            const lblText = cvp.normalizeOptionText($lbl.find('.po-option-label').text() || $lbl.text());
                            matchByLabel = sel.values.some(v => cvp.normalizeOptionText(v) === lblText);
                        }
                        if (matchByVal || matchByLabel) $el.prop('checked', true);
                    } else if (sel.type === 'text' && ($el.is('textarea') || type === 'text' || type === 'number')) {
                        $el.val(sel.value);
                    }
                });
                $wrapper.attr('data-cvp-selected', (sel.values && sel.values[0]) ? sel.values[0] : '');
                $wrapper.find('input[type="radio"]:checked').each(function() {
                    $(this).closest('li').addClass('po-selected');
                });
            });

            return $('<div>').append($clone).html();
        },
        
        collectPoData: function($container) {
            const data = [];
            if (!$container || !$container.length) return data;
            $container.find('.po-field-wrapper').each(function() {
                const $wrapper = $(this);
                const key = $wrapper.data('field-name');
                const label = $wrapper.find('.po-field-title').first().text().replace('*', '').trim();
                if (!key) return;
                const type = $wrapper.hasClass('po-field-checkbox') ? 'checkbox' :
                    ($wrapper.hasClass('po-field-radio') ? 'radio' :
                    ($wrapper.find('textarea').length ? 'textarea' : 'text'));
                const field = { key, label, type, options: [] };
                if (type === 'radio' || type === 'checkbox') {
                    $wrapper.find('input[type="' + type + '"]').each(function() {
                        const $el = $(this);
                        const id = $el.attr('id');
                        const $lbl = $wrapper.find('label[for="' + id + '"]');
                        const text = $lbl.find('.po-option-label').text() || $lbl.text();
                        field.options.push({
                            value: $el.val(),
                            label: cvp.normalizeOptionText(text.trim()),
                            price: parseFloat($el.data('price')) || 0
                        });
                    });
                }
                data.push(field);
            });
            return data;
        },

        buildPoOptionsHtml: function(data, selections) {
            const idSuffix = Date.now();
            let html = '<div id="cvp-po-options-container" class="po-options-container cvp-po-options">';
            data.forEach((field, idx) => {
                html += `<div class="po-field-wrapper po-field-${field.type}" data-field-name="${field.key}">`;
                html += `<label class="po-field-title">${field.label}</label>`;
                if (field.type === 'text') {
                    html += `<input type="text" name="${field.key}">`;
                } else if (field.type === 'textarea') {
                    html += `<textarea name="${field.key}"></textarea>`;
                } else {
                    html += `<ul class="po-options-list po-options-list--${field.type}">`;
                    field.options.forEach((opt, oi) => {
                        const inputId = `cvp_${field.key}_${oi}_${idSuffix}`;
                        const priceHtml = opt.price ? ` <span class="po-option-price">(${opt.price > 0 ? '+' : ''}${opt.price.toFixed ? opt.price.toFixed(2) : opt.price})</span>` : '';
                        const isSelected = selections[field.key] && selections[field.key].type === 'choice' && selections[field.key].values.includes(opt.value);
                        html += `<li class="${isSelected ? 'po-selected' : ''}">`;
                        html += `<input type="${field.type}" id="${inputId}" name="cvp_${field.key}_${idSuffix}" value="${opt.value}" data-price="${opt.price}" ${isSelected ? 'checked' : ''}>`;
                        html += `<label for="${inputId}"><span class="po-option-label">${opt.label}</span>${priceHtml}</label>`;
                        html += `</li>`;
                    });
                    html += `</ul>`;
                }
                html += `</div>`;
            });
            html += `</div>`;
            return html;
        },

        normalizeOptionText: function(text) {
            if (!text) return '';
            let t = text.replace(/\(\s*[+-]?\s*[\d,]+(?:\.\d+)?\s*[^)]*\)/g, '').trim();
            if (t.indexOf('(') !== -1 && t.indexOf(')') !== -1) {
                t = t.replace(/\(.*?\)/g, '').trim();
            }
            return t.toLowerCase();
        },

        getPoSelectionsFromLabelText: function($container) {
            const selections = {};
            if (!$container || !$container.length) return selections;
            $container.find('.po-field-wrapper').each(function() {
                const $wrapper = $(this);
                const key = $wrapper.data('field-name');
                if (!key) return;
                const $active = $wrapper.find('li.po-selected label').first();
                if (!$active.length) return;
                const text = $active.find('.po-option-label').text() || $active.text();
                if (text) selections[key] = { type: 'choice', values: [text.trim()] };
            });
            return selections;
        },

        getPoOptionsExtra: function() {
            let extra = 0;
            const $container = $('#cvp-po-options-container');
            if (!$container.length) return extra;
            $container.find('input[type="radio"]:checked, input[type="checkbox"]:checked').each(function() {
                extra += parseFloat($(this).data('price')) || 0;
            });
            return extra;
        },

        getPoOptionsExtraFrom: function($container) {
            let extra = 0;
            if (!$container || !$container.length) return extra;
            $container.find('input[type="radio"]:checked, input[type="checkbox"]:checked').each(function() {
                extra += parseFloat($(this).data('price')) || 0;
            });
            return extra;
        },

        renderPoSummary: function() {
            const opts = cvp.collectPoOptions();
            if (!opts.length) return '';
            const rows = opts.map(o => `<div class="cvp-order-opt"><span>${o.label}</span><strong>${o.value}</strong></div>`).join('');
            return `<div class="cvp-order-options"><div class="cvp-order-opt-title">Selected Options</div>${rows}</div>`;
        },

        collectPoOptions: function() {
            const options = [];
            const $container = $('#cvp-po-options-container');
            if (!$container.length) return options;

            $container.find('.po-field-wrapper').each(function() {
                const $wrapper = $(this);
                const label = $wrapper.find('.po-field-title').first().text().replace('*', '').trim();
                let values = [];
                const $inputs = $wrapper.find('input[type="radio"], input[type="checkbox"], input[type="text"], input[type="number"], textarea');

                $inputs.each(function() {
                    const $el = $(this);
                    const type = ($el.attr('type') || '').toLowerCase();
                    if (type === 'radio' || type === 'checkbox') {
                        if ($el.is(':checked')) values.push($el.val());
                    } else {
                        const val = $el.val();
                        if (val) values.push(val);
                    }
                });

                if (values.length) {
                    options.push({ label: label, value: values.join(', ') });
                }
            });

            return options;
        },

        validatePoRequired: function() {
            const $container = $('#cvp-po-options-container');
            if (!$container.length) return true;

            let ok = true;
            $container.find('.po-field-wrapper').each(function() {
                const $wrapper = $(this);
                const $req = $wrapper.find('[required]');
                if (!$req.length) return;

                const $inputs = $wrapper.find('input[type="radio"], input[type="checkbox"], input[type="text"], input[type="number"], textarea');
                let hasValue = false;
                $inputs.each(function() {
                    const $el = $(this);
                    const type = ($el.attr('type') || '').toLowerCase();
                    if (type === 'radio' || type === 'checkbox') {
                        if ($el.is(':checked')) hasValue = true;
                    } else if ($el.val()) {
                        hasValue = true;
                    }
                });
                if (!hasValue) ok = false;
            });

            if (!ok) alert('Please select required product options.');
            return ok;
        },

        placeOrder: function() {
            const n = $('#cvp-name').val(); 
            const p = $('#cvp-phone').val(); 
            const a = $('#cvp-addr').val();
            if (!cvp.validatePoRequired()) return;
            if (!n || !p || !a) { alert("Please fill all fields."); return; }
            $('#cvp-place-btn').hide(); 
            $('#cvp-order-loader').show();
            const poOptions = cvp.collectPoOptions();
            const poOptionsPrice = cvp.getPoOptionsExtra();
            $.post(cvp_obj.ajax_url, { action: 'cvp_place_order', nonce: cvp_obj.nonce, product_id: cvp.pid, variation_id: cvp.vid, qty: cvp.qty, name: n, phone: p, address: a, shipping_id: $('input[name="cvp_ship"]:checked').val(), shipping_cost: parseFloat($('input[name="cvp_ship"]:checked').data('cost') || 0), po_options: JSON.stringify(poOptions), po_options_price: poOptionsPrice, event_url: window.location.href, landing_page: window.location.href, page_title: document.title || '', traffic_source: document.referrer || '' }, function(res) {
                if (res.success) cvp.renderSuccess(res.data);
                else { alert(res.data.message || "Order failed."); $('#cvp-place-btn').show(); $('#cvp-order-loader').hide(); }
            });
        },

        renderSuccess: function(data) {
            const pixelEvents = cvp_obj.pixel_events || {};
            if (pixelEvents.purchase === 'yes') {
                const eventID = 'pur_' + data.order_id;
                const trackProductId = cvp.pid || data.product_id;
                const trackData = cvp.buildProductEventData();
                trackData.content_ids = [String(trackProductId)];
                trackData.content_name = data.product_name || cvp.currentName;
                trackData.post_id = trackProductId;
                trackData.product_price = cvp.currentPrice || 0;
                trackData.value = (cvp.currentPrice || 0) * (cvp.qty || 1);
                trackData.contents = [{ id: String(trackProductId), quantity: (cvp.qty || 1), item_price: (cvp.currentPrice || 0) }];
                trackData.currency = data.currency || cvp_obj.currency || 'BDT';
                cvp.firePixelEvent('Purchase', trackData, eventID);
            }

            cvp.launchConfetti();

            const money = (v) => (cvp_obj.currency || '') + ' ' + (Number(v || 0).toFixed(2));
            const optionsHtml = (data.po_options || []).map(o => `<div class="cvp-success-opt"><span>${o.label}</span><strong>${o.value}</strong></div>`).join('');
            const optionsInline = (data.po_options || []).map(o => `${o.label}: ${o.value}`).join(' | ');
            const itemsHtml = (data.items || []).map(i => `
                <div class="cvp-success-item">
                    <div class="cvp-success-item-name">${i.name}</div>
                    <div class="cvp-success-item-meta">Qty: ${i.qty}</div>
                    ${optionsInline ? `<div class="cvp-success-item-meta">${optionsInline}</div>` : ''}
                    <div class="cvp-success-item-total">${money(i.total)}</div>
                </div>
            `).join('');

            $('#cvp-body').html(`
                <div class="cvp-success-screen">
                    <div class="cvp-success-header">
                        <div class="cvp-success-icon">&#10003;</div>
                        <div>
                            <h3>Order Placed</h3>
                            <p>Thank you, ${data.name}. Your order is Confirmed.</p>
                        </div>
                    </div>

                    <div class="cvp-success-grid">
                        <div class="cvp-success-card">
                            <h4>Order Summary</h4>
                            <div class="cvp-success-row"><span>Order ID</span><strong>#${data.order_id}</strong></div>
                            <div class="cvp-success-row"><span>Payment</span><strong>${data.payment_method}</strong></div>
                            <div class="cvp-success-row"><span>Shipping</span><strong>${data.shipping_label || 'Shipping'}</strong></div>
                            <div class="cvp-success-row"><span>Shipping Cost</span><strong>${money(data.shipping_total)}</strong></div>
                            <div class="cvp-success-row cvp-success-total"><span>Total</span><strong>${data.total_formatted}</strong></div>
                        </div>
                        <div class="cvp-success-card">
                            <h4>Customer Details</h4>
                            <div class="cvp-success-row"><span>Name</span><strong>${data.name}</strong></div>
                            <div class="cvp-success-row"><span>Phone</span><strong>${data.phone}</strong></div>
                            <div class="cvp-success-row"><span>Address</span><strong>${data.address}</strong></div>
                        </div>
                    </div>

                    <div class="cvp-success-items">
                        <h4>Items</h4>
                        ${itemsHtml || '<div class="cvp-success-empty">No items found.</div>'}
                    </div>
                    ${optionsHtml ? `<div class="cvp-success-items"><h4>Selected Options</h4>${optionsHtml}</div>` : ''}

                    <div class="cvp-success-actions">
                        <button class="cvp-close-success">Close</button>
                    </div>
                </div>
            `);
            $('.cvp-close-success').on('click', cvp.closePopup);
        },

        launchConfetti: function() {
            const $existing = $('.cvp-confetti-overlay');
            if ($existing.length) $existing.remove();
            const $overlay = $('<div class="cvp-confetti-overlay" aria-hidden="true"></div>');
            const count = 180;
            for (let i = 0; i < count; i++) {
                const $piece = $('<span></span>');
                const dir = i % 2 === 0 ? 1 : -1;
                const drift = (Math.random() * 35 + 10) * dir;
                const rot = Math.floor(Math.random() * 420) - 210;
                const delay = Math.floor(Math.random() * 200);
                const dur = Math.floor(Math.random() * 700) + 1600;
                const size = Math.floor(Math.random() * 6) + 6;
                $piece.css({
                    '--x': drift + 'vw',
                    '--rot': rot + 'deg',
                    '--delay': delay + 'ms',
                    '--dur': dur + 'ms',
                    width: size + 'px',
                    height: (size + 6) + 'px'
                });
                $overlay.append($piece);
            }
            $('body').append($overlay);
            setTimeout(() => { $overlay.remove(); }, 3200);
        },

        closePopup: function() { 
            $('#cvp-popup').removeClass('cvp-show'); 
            cvp.vid = 0; 
            setTimeout(() => $('#cvp-body').empty(), 300); 
        }
    };

    cvp.init();
});
