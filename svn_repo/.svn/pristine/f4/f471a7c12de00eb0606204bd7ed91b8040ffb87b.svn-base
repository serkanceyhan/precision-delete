jQuery(document).ready(function ($) {

    $('#btn-match').click(function () {
        const inputVal = $('#fsdm-input').val().trim();
        if (inputVal.length < 3) {
            alert(fsdm_vars.strings.min_length || 'Please enter at least 3 characters.');
            return;
        }

        $('.fsdm-loader').addClass('is-active');
        $.post(fsdm_vars.ajaxurl, {
            action: 'fsdm_match_items',
            list: inputVal,
            mode: $('input[name="fsdm_mode"]:checked').val(),
            match_type: $('input[name="fsdm_match_type"]:checked').val(),
            lang: $('#fsdm-lang').length ? $('#fsdm-lang').val() : '',
            media: $('#fsdm-media').is(':checked'),
            security: fsdm_vars.nonce
        }, function (res) {
            $('.fsdm-loader').removeClass('is-active');
            if (res.success) {
                $('#res-wrap').show();
                $('#match-results').empty();

                $('#check-all').prop('checked', true); // Default all checked

                res.data.forEach(item => {
                    let trHtml = '';
                    if (item.translations.length > 0) {
                        trHtml = `<div class="tr-box" style="margin-top:5px; padding:5px; background:#f9f9f9; border-left:3px solid #ccc; font-size:12px;"><strong>${fsdm_vars.strings.translations || 'Translations'}:</strong><br>`;
                        item.translations.forEach(tr => {
                            let trEditInput = `<input type="url" class="fsdm-tr-url" data-id="${tr.id}" value="${tr.target_url}" style="width:100%; font-size:11px; margin-top:3px;" placeholder="Redirect URL">`;
                            trHtml += `<div style="margin-bottom:8px;">
                                <label style="display:inline-block;"><input type="checkbox" class="fsdm-tr-check" data-id="${tr.id}" data-title="${tr.title}" checked> <span class="input-badge" style="background:#0073aa;color:#fff;padding:2px 4px;border-radius:3px;">${tr.lang}</span> ${tr.title}</label>
                                ${trEditInput}
                            </div>`;
                        });
                        trHtml += `</div>`;
                    }

                    $('#match-results').append(`
                        <tr data-id="${item.id}" data-title="${item.title}" class="fsdm-item-row">
                            <td><input type="checkbox" class="fsdm-main-check" checked data-id="${item.id}" data-title="${item.title}"></td>
                            <td>
                                <div style="display:flex; align-items:center;">
                                    <span class="input-badge" style="background:#eee;padding:2px 4px;border-radius:3px;font-family:monospace;">${item.input}</span> 
                                    &nbsp; <a href="${item.permalink}" target="_blank"><strong>${item.title}</strong></a>
                                </div>
                                ${trHtml}
                            </td>
                            <td>
                                <input type="url" class="fsdm-main-url fsdm-url-input" value="${item.target_url}" style="width:100%; border-color:#2271b1;" placeholder="https://..." />
                                <div style="font-size:10px; color:#666; margin-top:2px;">Currently: <a href="${item.target_url}" target="_blank">${item.target_name}</a></div>
                            </td>
                            <td><input type="checkbox" class="fsdm-redir-check" checked title="Apply Redirect?"></td>
                            <td>
                                <button class="button sdm-action-btn" data-action="trash" style="margin-bottom:4px; width:100%;">${fsdm_vars.strings.trash || 'Trash'}</button>
                                <button class="button sdm-action-btn" data-action="delete" style="color:#b32d2e; border-color:#b32d2e; width:100%;">${fsdm_vars.strings.delete_perm || 'Force Delete'}</button>
                            </td>
                        </tr>`);
                });
            }
        });
    });

    // Handle "Check All" toggle
    $('#check-all').on('change', function () {
        const isChecked = $(this).prop('checked');
        $('.fsdm-main-check, .fsdm-tr-check').prop('checked', isChecked);
    });

    // Helper: Collect data from a single row
    const collectRowData = (row) => {
        let itemsToProcess = [];
        const mainCheck = row.find('.fsdm-main-check');
        const applyRedirect = row.find('.fsdm-redir-check').is(':checked');

        if (mainCheck.is(':checked')) {
            itemsToProcess.push({
                id: mainCheck.data('id'),
                title: mainCheck.data('title'),
                redirect: applyRedirect.toString(),
                target_url: row.find('.fsdm-main-url').val()
            });
        }

        row.find('.fsdm-tr-check:checked').each(function () {
            const trId = $(this).data('id');
            const trTitle = $(this).data('title');
            const trUrl = $(this).closest('div').find('.fsdm-tr-url').val();
            itemsToProcess.push({
                id: trId,
                title: trTitle,
                redirect: applyRedirect.toString(),
                target_url: trUrl
            });
        });

        return itemsToProcess;
    };

    // Execute AJAX Delete Request
    const executeAction = (items, forceDelete, callback) => {
        if (!items.length) {
            alert('No items selected.');
            return;
        }

        let confirmMsg = forceDelete ?
            (fsdm_vars.strings.confirm_force || 'Are you sure you want to PERMANENTLY delete these items? They cannot be restored.') :
            (fsdm_vars.strings.confirm_trash || 'Move selected items to trash?');

        if (!confirm(confirmMsg)) return;

        $('.fsdm-loader').addClass('is-active');
        $.post(fsdm_vars.ajaxurl, {
            action: 'fsdm_process_delete',
            items: items,
            force_delete: forceDelete,
            security: fsdm_vars.nonce
        }, function (res) {
            $('.fsdm-loader').removeClass('is-active');
            if (res.success) {
                if (callback) callback(res.data);
            } else {
                alert(res.data || 'Action failed.');
            }
        });
    };

    // Single Row Actions
    $(document).on('click', '.sdm-action-btn', function (e) {
        e.preventDefault();
        const btn = $(this);
        const row = btn.closest('tr');
        const isForce = btn.data('action') === 'delete';

        const items = collectRowData(row);
        executeAction(items, isForce, function (data) {
            // We are in the admin dashboard, do not follow redirect_to
            row.css('opacity', '0.5');
            row.find('button').prop('disabled', true);
            row.find('.fsdm-main-check, .fsdm-tr-check').prop('checked', false);
            location.reload();
        });
    });

    // Bulk Actions
    $('#btn-trash-bulk, #btn-del-bulk').click(function (e) {
        e.preventDefault();
        const isForce = $(this).attr('id') === 'btn-del-bulk';
        let allItems = [];

        $('.fsdm-item-row').each(function () {
            allItems = allItems.concat(collectRowData($(this)));
        });

        executeAction(allItems, isForce, function (data) {
            // We are in the admin dashboard, do not follow redirect_to
            location.reload();
        });
    });

    // ==========================================
    // Floating Cart Logic
    // ==========================================
    if ($('#fsdm-cart-widget').length) {

        const updateBadge = () => {
            let cart = JSON.parse(localStorage.getItem('fsdm_cart') || '[]');
            $('#fsdm-cart-badge').text(cart.length);
            if (cart.length > 0) {
                $('#fsdm-cart-widget').show();
            } else {
                $('#fsdm-cart-widget').hide();
                $('#fsdm-cart-items-container').empty();
            }
        };

        const renderCart = () => {
            let cart = JSON.parse(localStorage.getItem('fsdm_cart') || '[]');
            if (cart.length === 0) return;

            $('#fsdm-cart-items-container').html('<div style="padding:15px; text-align:center; color:#666;">Loading items...</div>');

            $.post(fsdm_vars.ajaxurl, {
                action: 'fsdm_get_items_by_id',
                ids: cart,
                security: fsdm_vars.nonce
            }, function (res) {
                if (res.success) {
                    $('#fsdm-cart-items-container').empty();

                    // Filter out IDs that might no longer exist or are already trashed
                    let validIds = res.data.map(item => item.id);
                    localStorage.setItem('fsdm_cart', JSON.stringify(validIds));
                    updateBadge();

                    if (validIds.length === 0) return;

                    res.data.forEach(item => {
                        let rowHtml = `
                            <div class="fsdm-cart-item" data-id="${item.id}" data-title="${item.title}">
                                <div class="fsdm-cart-item-title">${item.title}</div>
                                <span class="fsdm-cart-item-remove" data-id="${item.id}">&times;</span>
                                <div style="font-size:11px; font-weight:bold; color:#555; margin-bottom:4px; margin-top:5px;">${fsdm_vars.strings.redirect_target || 'Redirect Target URL:'}</div>
                                <input type="url" class="fsdm-cart-url" value="${item.target_url}" placeholder="https://..." title="${fsdm_vars.strings.redirect_target || 'Redirect Target URL:'} ${item.target_name}">
                            </div>
                        `;
                        $('#fsdm-cart-items-container').append(rowHtml);
                    });
                }
            });
        };

        // Initialize
        $('#fsdm-cart-widget').addClass('minimized');
        updateBadge();

        // Toggle Minimize/Maximize
        $('#fsdm-cart-header').on('click', function () {
            let widget = $('#fsdm-cart-widget');
            widget.toggleClass('minimized');
            $('#fsdm-cart-toggle').text(widget.hasClass('minimized') ? '▲' : '▼');

            if (!widget.hasClass('minimized')) {
                renderCart();
            }
        });

        // Add to Cart via Row Action
        $(document).on('click', '.fsdm-add-to-cart-row', function (e) {
            e.preventDefault();
            let id = parseInt($(this).data('id'), 10);
            let cart = JSON.parse(localStorage.getItem('fsdm_cart') || '[]');
            if (!cart.includes(id)) {
                cart.push(id);
                localStorage.setItem('fsdm_cart', JSON.stringify(cart));
            }
            updateBadge();
            if (!$('#fsdm-cart-widget').hasClass('minimized')) {
                renderCart();
            }
        });

        // Remove single item from cart
        $(document).on('click', '.fsdm-cart-item-remove', function (e) {
            let id = parseInt($(this).data('id'), 10);
            let cart = JSON.parse(localStorage.getItem('fsdm_cart') || '[]');
            cart = cart.filter(cid => cid !== id);
            localStorage.setItem('fsdm_cart', JSON.stringify(cart));
            updateBadge();
            $(this).closest('.fsdm-cart-item').fadeOut(200, function () { $(this).remove(); renderCart(); });
        });

        // Clear Cart
        $('#fsdm-cart-clear').on('click', function () {
            localStorage.setItem('fsdm_cart', '[]');
            updateBadge();
            $('#fsdm-cart-widget').addClass('minimized');
        });

        // Collect Cart Data for Processing
        const collectCartData = () => {
            let itemsToProcess = [];
            $('.fsdm-cart-item').each(function () {
                itemsToProcess.push({
                    id: $(this).data('id'),
                    title: $(this).data('title'),
                    redirect: 'true',
                    target_url: $(this).find('.fsdm-cart-url').val()
                });
            });
            return itemsToProcess;
        };

        // Process Cart (Trash or Force)
        $('#fsdm-cart-trash, #fsdm-cart-force').on('click', function () {
            let isForce = $(this).attr('id') === 'fsdm-cart-force';
            let items = collectCartData();

            if (items.length === 0) return;

            executeAction(items, isForce, function (data) {
                // Success: clear cart and reload without redirecting away from dashboard
                localStorage.setItem('fsdm_cart', '[]');
                location.reload();
            });
        });

        // Listen to storage events to update badge if multiple tabs are open
        $(window).on('storage', function (e) {
            if (e.originalEvent.key === 'fsdm_cart') {
                updateBadge();
            }
        });
    }

});
