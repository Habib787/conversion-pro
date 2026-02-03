jQuery(function($) {
    'use strict';

    const $optionsContainer = $('#po-options-container');

    const priceSelectors = [
        '.wd-single-price .price ins .woocommerce-Price-amount',
        '.wd-single-price .price > .woocommerce-Price-amount',
        '.summary .price ins .woocommerce-Price-amount',
        '.summary .price > .woocommerce-Price-amount',
        '.po-dynamic-price-shortcode .price ins .woocommerce-Price-amount',
        '.po-dynamic-price-shortcode .price > .woocommerce-Price-amount'
    ].join(', ');

    let $primaryPrice = $(priceSelectors).last();
    if (!$primaryPrice.length) return;

    const initialPriceText = $primaryPrice.text();
    const initialPriceNumber = parseFloat(initialPriceText.replace(/,/g, '').replace(/[^\d.]/g, '')) || 0;
    const currencySymbol = $primaryPrice.find('.woocommerce-Price-currencySymbol').text() || '৳';
    const isSymbolAtEnd = initialPriceText.trim().endsWith(currencySymbol.trim());

    function updateLivePrice() {
        let extraCharge = 0;
        $optionsContainer.find('input:checked').each(function() {
            extraCharge += parseFloat($(this).data('price')) || 0;
        });

        const totalPrice = initialPriceNumber + extraCharge;
        const formattedTotal = totalPrice.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        const symbolHtml = `<span class="woocommerce-Price-currencySymbol">${currencySymbol}</span>`;
        const finalHtml = isSymbolAtEnd ? formattedTotal + symbolHtml : symbolHtml + formattedTotal;

        $(priceSelectors).each(function() { $(this).html(finalHtml); });
    }

    $(document).on('change', '#po-options-container input', updateLivePrice);
    $(document).on('change', '#po-options-container input[type="radio"]', function() {
        const $input = $(this);
        const $wrap = $input.closest('.po-field-wrapper');
        $wrap.find('li').removeClass('po-selected');
        $input.closest('li').addClass('po-selected');
    });
    $(document).on('click', '#po-options-container label', function() {
        const $label = $(this);
        const forId = $label.attr('for');
        if (!forId) return;
        const input = document.getElementById(forId);
        if (!input) return;
        const $input = $(input);
        if ($input.attr('type') === 'radio') {
            $input.prop('checked', true).trigger('change');
            const $wrap = $input.closest('.po-field-wrapper');
            $wrap.attr('data-cvp-selected', $input.val());
        }
    });

    function storeSelections() {
        const $container = $('#po-options-container');
        const pid = $container.data('product-id');
        if (!pid) return;
        const selections = {};
        $container.find('.po-field-wrapper').each(function() {
            const $wrapper = $(this);
            const key = $wrapper.data('field-name');
            if (!key) return;
            let values = [];
            let textValue = '';
            $wrapper.find('input, textarea').each(function() {
                const $el = $(this);
                const type = ($el.attr('type') || '').toLowerCase();
                if (type === 'radio' || type === 'checkbox') {
                    if ($el.is(':checked')) values.push($el.val());
                } else {
                    const val = $el.val();
                    if (val) textValue = val;
                }
            });
            if (!values.length) {
                const stored = $wrapper.attr('data-cvp-selected');
                if (stored) values = [stored];
            }
            if (values.length) selections[key] = { type: 'choice', values: values };
            else if (textValue) selections[key] = { type: 'text', value: textValue };
        });
        try {
            localStorage.setItem('cvp_po_sel_' + pid, JSON.stringify(selections));
        } catch (e) {}
    }

    $(document).on('change input', '#po-options-container input, #po-options-container textarea', storeSelections);

    const $gallery = $('#po-gallery-container');
    if ($gallery.length) {
        const $mainWrapper = $('#po-gallery-main-inner');
        const $mainContainer = $('#po-gallery-main');
        const $allThumbSlides = $('.po-gallery-thumb-slide');
        const $thumbsContainer = $('#po-gallery-thumbs');

        let currentIndex = 0;
        let visibleThumbs = [];

        const updateVisibleThumbs = () => visibleThumbs = $allThumbSlides.filter(':visible');

        const showSlide = (imageId, smooth = true) => {
            const $targetThumb = $allThumbSlides.filter('[data-image-id="' + imageId + '"]');
            if (!$targetThumb.length) return;

            const targetIndex = $allThumbSlides.index($targetThumb);
            $mainWrapper.css({
                'transition': smooth ? 'transform 0.4s ease' : 'none',
                'transform': 'translateX(-' + (targetIndex * 100) + '%)'
            });

            $allThumbSlides.removeClass('active');
            $targetThumb.addClass('active');

            if ($targetThumb.is(':visible')) {
                const scrollLeft = $targetThumb.position().left + $thumbsContainer.scrollLeft() - ($thumbsContainer.width() / 2) + ($targetThumb.outerWidth() / 2);
                $thumbsContainer.stop().animate({ scrollLeft: scrollLeft }, 300);
            }
            updateVisibleThumbs();
            currentIndex = visibleThumbs.index($targetThumb.filter(':visible'));
        };

        const updateThumbnailVisibility = (activeGroupName = '') => {
            $allThumbSlides.each(function() {
                const group = $(this).data('group');
                $(this).toggle(group === 'default' || (activeGroupName && group === activeGroupName));
            });
            updateVisibleThumbs();
        };

        const setDefaultState = (smooth = true) => {
            updateThumbnailVisibility();
            const firstId = $allThumbSlides.filter('[data-group="default"]').first().data('image-id');
            if (firstId) showSlide(firstId, smooth);
        };

        let isDown = false, startX, currentTranslate = 0, dragDistance = 0;
        $mainContainer.on('mousedown touchstart', function(e) {
            isDown = true;
            startX = e.pageX || e.originalEvent.touches[0].pageX;
            $mainWrapper.css('transition', 'none');
            const matrix = $mainWrapper.css('transform').match(/matrix.*\((.+)\)/);
            if (matrix) currentTranslate = parseInt(matrix[1].split(', ')[4]);
        });
        $mainContainer.on('mousemove touchmove', function(e) {
            if (!isDown) return;
            const x = e.pageX || e.originalEvent.touches[0].pageX;
            dragDistance = x - startX;
            $mainWrapper.css('transform', 'translateX(' + (currentTranslate + dragDistance) + 'px)');
        });
        $mainContainer.on('mouseup touchend mouseleave', function() {
            if (!isDown) return;
            isDown = false;
            if (Math.abs(dragDistance) > 50) {
                dragDistance < 0 ? currentIndex++ : currentIndex--;
                if (currentIndex < 0) currentIndex = 0;
                if (currentIndex >= visibleThumbs.length) currentIndex = visibleThumbs.length - 1;
            }
            showSlide(visibleThumbs.eq(currentIndex).data('image-id'));
            dragDistance = 0;
        });

        $thumbsContainer.on('click', '.po-gallery-thumb-slide', function() {
            showSlide($(this).data('image-id'));
        });

        $(document).on('change', '#po-options-container input[type="radio"]', function() {
            const id = $(this).attr('id');
            const group = $(this).closest('.po-field-wrapper').data('field-name');
            if (typeof poOptionImageMap !== 'undefined' && poOptionImageMap.hasOwnProperty(id)) {
                updateThumbnailVisibility(group);
                showSlide(poOptionImageMap[id]);
            } else if ($(this).closest('.po-options-list').hasClass('has-images')) {
                setDefaultState();
            }
        });

        setDefaultState(false);
    }

    updateLivePrice();
});
