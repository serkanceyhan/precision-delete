jQuery(document).ready(function ($) {
    const CHUNK_SIZE = 20;

    const escapeHtml = (value) => {
        if (value === null || value === undefined) {
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    const getCartFromStorage = () => {
        try {
            const parsed = JSON.parse(localStorage.getItem('fsdm_cart') || '[]');
            return Array.isArray(parsed) ? parsed.map(id => parseInt(id, 10)).filter(id => Number.isInteger(id) && id > 0) : [];
        } catch (e) {
            return [];
        }
    };

    const setActionButtonsDisabled = (disabled) => {
        $('#btn-match, #btn-trash-bulk, #btn-del-bulk, .sdm-action-btn').prop('disabled', disabled);
    };

    const updateProgress = (wrapSelector, fillSelector, textSelector, current, total, label) => {
        const wrap = $(wrapSelector);
        if (!wrap.length) return;
        wrap.show();
        const pct = total > 0 ? Math.min(100, Math.round((current / total) * 100)) : 0;
        $(fillSelector).css('width', pct + '%');
        $(textSelector).text(`${label} (${current}/${total})`);
    };

    let activeSearchParams = null;

    const toggleStockFilterVisibility = () => {
        const stockSection = $('#fsdm-stock-section');
        if (!stockSection.length) return;
        const hasProduct = $('.fsdm-post-type[value="product"]').is(':checked');
        stockSection.toggleClass('is-hidden', !hasProduct);
    };

    toggleStockFilterVisibility();
    $(document).on('change', '.fsdm-post-type', toggleStockFilterVisibility);

    const buildBadgeHtml = (item) => {
        const badges = [];
        if (item.input) {
            badges.push(`<span class="input-badge">${escapeHtml(item.input)}</span>`);
        }
        badges.push(`<span class="type-badge">${escapeHtml(item.type)}</span>`);
        if (item.status && item.status !== 'publish') {
            badges.push(`<span class="status-badge">${escapeHtml(item.status_label || item.status)}</span>`);
        }
        if (item.stock_status) {
            const stockClass = ['instock', 'outofstock', 'onbackorder'].includes(item.stock_status)
                ? `is-${item.stock_status}`
                : 'is-onbackorder';
            badges.push(`<span class="stock-badge ${stockClass}">${escapeHtml(item.stock_label || item.stock_status)}</span>`);
        }
        if (item.sku && item.sku !== '-') {
            badges.push(`<span class="sku-badge">SKU: ${escapeHtml(item.sku)}</span>`);
        }
        return badges.join(' ');
    };

    const renderSearchPagination = (meta) => {
        const wrap = $('#fsdm-search-pagination');
        if (!wrap.length) return;

        if (!meta || meta.total_pages <= 1) {
            wrap.hide().empty();
            return;
        }

        const pageLabel = escapeHtml(fsdm_vars.strings.page || 'Page');
        const ofLabel = escapeHtml(fsdm_vars.strings.of || 'of');
        const prevLabel = escapeHtml(fsdm_vars.strings.prev || 'Previous');
        const nextLabel = escapeHtml(fsdm_vars.strings.next || 'Next');
        const prevDisabled = meta.page <= 1 ? 'disabled' : '';
        const nextDisabled = meta.page >= meta.total_pages ? 'disabled' : '';

        wrap.html(`
            <span class="fsdm-pagination-info">${pageLabel} ${meta.page} ${ofLabel} ${meta.total_pages}</span>
            <div class="fsdm-pagination-buttons">
                <button type="button" class="button fsdm-page-btn" data-page="${meta.page - 1}" ${prevDisabled}>&laquo; ${prevLabel}</button>
                <button type="button" class="button fsdm-page-btn" data-page="${meta.page + 1}" ${nextDisabled}>${nextLabel} &raquo;</button>
            </div>
        `).show();
    };

    const renderSearchResults = (data) => {
        const payload = Array.isArray(data)
            ? { mode: 'term', items: data, total: data.length, page: 1, per_page: Math.max(1, data.length), total_pages: 1, truncated: false, cap: 500 }
            : (data || { mode: 'term', items: [], total: 0, page: 1, per_page: 50, total_pages: 1, truncated: false, cap: 500 });

        const rows = Array.isArray(payload.items) ? payload.items : [];
        const total = Number(payload.total) || rows.length;
        const page = Number(payload.page) || 1;
        const perPage = Number(payload.per_page) || 50;
        const totalPages = Number(payload.total_pages) || 1;

        $('#res-wrap').show();
        $('#match-results').empty();

        const previewNotice = $('#fsdm-preview-notice');
        if (previewNotice.length) {
            if (payload.truncated) {
                const tpl = fsdm_vars.strings.preview_cap_notice || 'Preview is limited to the first %d matching items.';
                previewNotice.text(tpl.replace('%d', String(payload.cap || 500))).show();
            } else {
                previewNotice.hide().empty();
            }
        }

        if (payload.mode === 'filter' && rows.length > 0) {
            const start = ((page - 1) * perPage) + 1;
            const end = start + rows.length - 1;
            const totalSuffix = payload.truncated ? '+' : '';
            const showingStr = fsdm_vars.strings.showing_range || 'Showing';
            const ofStr = fsdm_vars.strings.of || 'of';
            const foundStr = fsdm_vars.strings.found_items || 'item(s) matched.';
            $('#fsdm-result-summary').text(`${showingStr} ${start}–${end} ${ofStr} ${total}${totalSuffix} (${foundStr})`);
        } else {
            $('#fsdm-result-summary').text(`${rows.length} ${fsdm_vars.strings.found_items || 'item(s) matched.'}`);
        }

        if (rows.length === 0) {
            $('#check-all').prop('checked', false);
            $('#match-results').append(`<tr><td colspan="5">${escapeHtml(fsdm_vars.strings.no_results || 'No results found.')}</td></tr>`);
            renderSearchPagination(null);
            return;
        }

        $('#check-all').prop('checked', true);

        rows.forEach(item => {
            let trHtml = '';
            if (Array.isArray(item.translations) && item.translations.length > 0) {
                trHtml = `<div class="tr-box"><strong>${escapeHtml(fsdm_vars.strings.translations || 'Translations')}:</strong>`;
                item.translations.forEach(tr => {
                    const safeTrId = escapeHtml(tr.id);
                    const safeTrTitle = escapeHtml(tr.title);
                    const safeTrLang = escapeHtml(tr.lang);
                    const safeTrUrl = escapeHtml(tr.target_url);
                    const trEditInput = `<input type="url" class="fsdm-tr-url" data-id="${safeTrId}" value="${safeTrUrl}" placeholder="https://...">`;
                    trHtml += `<div class="fsdm-tr-item">
                        <label><input type="checkbox" class="fsdm-tr-check" data-id="${safeTrId}" data-title="${safeTrTitle}" checked> <span class="input-badge is-lang">${safeTrLang}</span> ${safeTrTitle}</label>
                        ${trEditInput}
                    </div>`;
                });
                trHtml += `</div>`;
            }

            const safeId = escapeHtml(item.id);
            const safeTitle = escapeHtml(item.title);
            const safeThumb = escapeHtml(item.thumb);
            const safePermalink = escapeHtml(item.permalink);
            const safeTargetUrl = escapeHtml(item.target_url);
            const safeTargetName = escapeHtml(item.target_name);

            const thumbHtml = item.thumb
                ? `<img src="${safeThumb}" alt="" class="fsdm-row-thumb" />`
                : `<span class="fsdm-row-thumb fsdm-row-thumb-empty dashicons dashicons-admin-page" aria-hidden="true"></span>`;

            $('#match-results').append(`
                <tr data-id="${safeId}" data-title="${safeTitle}" class="fsdm-item-row">
                    <td><input type="checkbox" class="fsdm-main-check" checked data-id="${safeId}" data-title="${safeTitle}"></td>
                    <td>
                        <div class="fsdm-item-cell">
                            ${thumbHtml}
                            <div>
                                <div class="fsdm-item-meta">
                                    ${buildBadgeHtml(item)}
                                    <a href="${safePermalink}" target="_blank" rel="noopener noreferrer"><strong>${safeTitle}</strong></a>
                                </div>
                                ${trHtml}
                            </div>
                        </div>
                    </td>
                    <td>
                        <input type="url" class="fsdm-main-url fsdm-url-input" value="${safeTargetUrl}" placeholder="https://..." />
                        <div class="fsdm-target-hint">${escapeHtml(fsdm_vars.strings.currently || 'Currently:')} <a href="${safeTargetUrl}" target="_blank" rel="noopener noreferrer">${safeTargetName}</a></div>
                    </td>
                    <td><input type="checkbox" class="fsdm-redir-check" checked title="${escapeHtml(fsdm_vars.strings.apply_redirect || 'Apply Redirect?')}"></td>
                    <td>
                        <div class="fsdm-row-actions">
                            <button type="button" class="button sdm-action-btn" data-action="trash">${escapeHtml(fsdm_vars.strings.trash || 'Trash')}</button>
                            <button type="button" class="button sdm-action-btn fsdm-btn-danger-outline" data-action="delete">${escapeHtml(fsdm_vars.strings.delete_perm || 'Force Delete')}</button>
                        </div>
                    </td>
                </tr>`);
        });

        renderSearchPagination({ page, total_pages: totalPages });
    };

    let csvRedirectOverrides = {};

    const uploadCsvFile = (ajaxAction, fileInputSelector, extraFields, onSuccess, onError, onAlways) => {
        const fileEl = $(fileInputSelector)[0];
        const file = fileEl && fileEl.files && fileEl.files[0];
        if (!file) {
            alert(fsdm_vars.strings.select_csv_file || 'Please choose a .csv file first.');
            return;
        }

        const ext = (file.name.split('.').pop() || '').toLowerCase();
        if (ext !== 'csv' && ext !== 'txt') {
            alert(fsdm_vars.strings.invalid_csv_ext || 'Invalid file type. Please choose a .csv file.');
            return;
        }

        const formData = new FormData();
        formData.append('action', ajaxAction);
        formData.append('security', fsdm_vars.nonce);
        formData.append('csv_file', file);
        if (extraFields && typeof extraFields === 'object') {
            Object.keys(extraFields).forEach(k => formData.append(k, extraFields[k]));
        }

        $.ajax({
            url: fsdm_vars.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        }).done(function (res) {
            if (res && res.success) {
                if (onSuccess) onSuccess(res.data || {});
            } else {
                const msg = (res && typeof res.data === 'string') ? res.data : (fsdm_vars.strings.action_failed || 'Action failed.');
                if (onError) onError(msg);
                else alert(msg);
            }
        }).fail(function () {
            const msg = fsdm_vars.strings.request_failed || 'Request failed. Please check your connection and try again.';
            if (onError) onError(msg);
            else alert(msg);
        }).always(function () {
            if (onAlways) onAlways();
        });
    };

    const executeSearch = (params, page = 1) => {
        if (!params) return;

        $('#btn-match, .fsdm-page-btn').prop('disabled', true);
        $('.fsdm-loader').addClass('is-active');

        const overridesJson = (params.redirect_overrides && Object.keys(params.redirect_overrides).length > 0)
            ? JSON.stringify(params.redirect_overrides)
            : '';

        $.post(fsdm_vars.ajaxurl, {
            action: 'fsdm_match_items',
            list: params.list,
            mode: params.mode,
            match_type: params.match_type,
            lang: params.lang,
            post_types: params.post_types,
            media: params.media,
            status: params.status,
            date_from: params.date_from,
            date_to: params.date_to,
            stock_status: params.stock_status,
            redirect_overrides: overridesJson,
            page: page,
            per_page: params.per_page,
            security: fsdm_vars.nonce
        }, function (res) {
            $('.fsdm-loader').removeClass('is-active');
            $('#btn-match').prop('disabled', false);

            if (res && res.success) {
                renderSearchResults(res.data);
            } else {
                $('.fsdm-page-btn').prop('disabled', false);
                const msg = (res && typeof res.data === 'string') ? res.data : (fsdm_vars.strings.action_failed || 'Action failed.');
                alert(msg);
            }
        }).fail(function () {
            $('.fsdm-loader').removeClass('is-active');
            $('#btn-match, .fsdm-page-btn').prop('disabled', false);
            alert(fsdm_vars.strings.request_failed || 'Request failed. Please check your connection and try again.');
        });
    };

    $('#btn-match').on('click', function () {
        const inputVal = $('#fsdm-input').val().trim();
        if (inputVal.length > 0 && inputVal.length < 3) {
            alert(fsdm_vars.strings.min_length || 'Please enter at least 3 characters per line, or leave empty to search using filters.');
            return;
        }

        const selectedPostTypes = $('.fsdm-post-type:checked').map(function () {
            return $(this).val();
        }).get();
        const includeMedia = $('#fsdm-media').is(':checked');

        if ($('.fsdm-post-type').length && selectedPostTypes.length === 0 && !includeMedia) {
            alert(fsdm_vars.strings.select_post_type || 'Please select at least one content type.');
            return;
        }

        const hasProduct = selectedPostTypes.includes('product');
        activeSearchParams = {
            list: inputVal,
            mode: $('input[name="fsdm_mode"]:checked').val(),
            match_type: $('input[name="fsdm_match_type"]:checked').val(),
            lang: $('#fsdm-lang').length ? $('#fsdm-lang').val() : '',
            post_types: selectedPostTypes,
            media: includeMedia,
            status: $('#fsdm-status').length ? $('#fsdm-status').val() : 'any',
            date_from: $('#fsdm-date-from').length ? $('#fsdm-date-from').val() : '',
            date_to: $('#fsdm-date-to').length ? $('#fsdm-date-to').val() : '',
            stock_status: (hasProduct && $('#fsdm-stock-status').length) ? ($('#fsdm-stock-status').val() || '') : '',
            redirect_overrides: Object.assign({}, csvRedirectOverrides),
            per_page: 50
        };

        executeSearch(activeSearchParams, 1);
    });

    $('#fsdm-import-search-csv-btn').on('click', function () {
        const btn = $(this);
        const statusBox = $('#fsdm-search-csv-status');

        btn.prop('disabled', true);
        $('.fsdm-loader').addClass('is-active');

        uploadCsvFile(
            'fsdm_parse_search_csv',
            '#fsdm-search-csv-file',
            {},
            function (data) {
                const identifiers = Array.isArray(data.identifiers) ? data.identifiers : [];
                csvRedirectOverrides = (data.redirect_overrides && typeof data.redirect_overrides === 'object') ? data.redirect_overrides : {};
                $('#fsdm-input').val(identifiers.join('\n'));
                $('#fsdm-clear-search-csv-btn').removeClass('is-hidden');

                const stats = data.stats || {};
                const tpl = fsdm_vars.strings.csv_loaded_summary || 'CSV loaded: %1$d identifier(s), %2$d custom 301 target(s).';
                let msg = tpl.replace('%1$d', String(stats.total || identifiers.length)).replace('%2$d', String(stats.with_redirect || 0));
                if (stats.truncated) {
                    msg += ' ' + (fsdm_vars.strings.csv_truncated || 'Row limit (2,000) reached; only the first 2,000 rows were loaded.');
                }

                statusBox.removeClass('is-error is-hidden').addClass('is-success').text(msg);
                $('#btn-match').trigger('click');
            },
            function (errMsg) {
                statusBox.removeClass('is-success is-hidden').addClass('is-error').text(errMsg);
            },
            function () {
                btn.prop('disabled', false);
                $('.fsdm-loader').removeClass('is-active');
            }
        );
    });

    $('#fsdm-clear-search-csv-btn').on('click', function () {
        csvRedirectOverrides = {};
        $('#fsdm-search-csv-file').val('');
        $('#fsdm-input').val('');
        $('#fsdm-search-csv-status').addClass('is-hidden').removeClass('is-error is-success').empty();
        $(this).addClass('is-hidden');
    });

    $(document).on('click', '.fsdm-page-btn', function () {
        const targetPage = parseInt($(this).data('page'), 10);
        if (!targetPage || targetPage < 1 || !activeSearchParams) return;
        executeSearch(activeSearchParams, targetPage);
    });

    // Handle "Check All" toggle
    $('#check-all').on('change', function () {
        const isChecked = $(this).prop('checked');
        $('.fsdm-main-check, .fsdm-tr-check').prop('checked', isChecked);
    });

    // Helper: Collect data from a single row
    const collectRowData = (row) => {
        const itemsToProcess = [];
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

    // Execute AJAX Delete Request in sequential batches (prevents max_input_vars & timeouts)
    const executeAction = (items, forceDelete, callback) => {
        if (!items.length) {
            alert(fsdm_vars.strings.no_items_selected || 'No items selected.');
            return;
        }

        const confirmMsg = forceDelete ?
            (fsdm_vars.strings.confirm_force || 'Are you sure you want to PERMANENTLY delete these items? They cannot be restored.') :
            (fsdm_vars.strings.confirm_trash || 'Move selected items to trash?');

        if (!confirm(confirmMsg)) return;

        const total = items.length;
        let processedTotal = 0;
        let allErrors = [];
        let lastRedirectTo = '';

        const chunks = [];
        for (let i = 0; i < total; i += CHUNK_SIZE) {
            chunks.push(items.slice(i, i + CHUNK_SIZE));
        }

        setActionButtonsDisabled(true);
        $('.fsdm-loader').addClass('is-active');
        updateProgress('#fsdm-progress-wrap', '#fsdm-progress-fill', '#fsdm-progress-text', 0, total, fsdm_vars.strings.processing_batch || 'Processing batch');

        const runChunk = (index) => {
            if (index >= chunks.length) {
                $('.fsdm-loader').removeClass('is-active');
                setActionButtonsDisabled(false);
                updateProgress('#fsdm-progress-wrap', '#fsdm-progress-fill', '#fsdm-progress-text', total, total, fsdm_vars.strings.completed || 'Completed.');

                if (allErrors.length > 0) {
                    alert(allErrors.join('\n'));
                }
                if (callback) {
                    callback({ redirect_to: lastRedirectTo, processed: processedTotal, errors: allErrors });
                }
                return;
            }

            const chunk = chunks[index];
            const deleteAttachedMedia = forceDelete && $('#fsdm-delete-attached-media').is(':checked');
            $.post(fsdm_vars.ajaxurl, {
                action: 'fsdm_process_delete',
                items: chunk,
                force_delete: forceDelete,
                delete_attached_media: deleteAttachedMedia,
                security: fsdm_vars.nonce
            }, function (res) {
                if (res && res.success) {
                    processedTotal += chunk.length;
                    if (res.data && res.data.redirect_to && !lastRedirectTo) {
                        lastRedirectTo = res.data.redirect_to;
                    }
                    if (res.data && Array.isArray(res.data.errors) && res.data.errors.length) {
                        allErrors = allErrors.concat(res.data.errors);
                    }
                    updateProgress('#fsdm-progress-wrap', '#fsdm-progress-fill', '#fsdm-progress-text', Math.min(total, processedTotal), total, fsdm_vars.strings.processing_batch || 'Processing batch');
                    runChunk(index + 1);
                } else {
                    $('.fsdm-loader').removeClass('is-active');
                    setActionButtonsDisabled(false);
                    const msg = (res && typeof res.data === 'string') ? res.data : (fsdm_vars.strings.action_failed || 'Action failed.');
                    alert(msg);
                }
            }).fail(function () {
                $('.fsdm-loader').removeClass('is-active');
                setActionButtonsDisabled(false);
                alert(fsdm_vars.strings.request_failed || 'Request failed. Please check your connection and try again.');
            });
        };

        runChunk(0);
    };

    // Single Row Actions
    $(document).on('click', '.sdm-action-btn', function (e) {
        e.preventDefault();
        const btn = $(this);
        const row = btn.closest('tr');
        const isForce = btn.data('action') === 'delete';

        const items = collectRowData(row);
        executeAction(items, isForce, function () {
            row.css('opacity', '0.5');
            row.find('button').prop('disabled', true);
            row.find('.fsdm-main-check, .fsdm-tr-check').prop('checked', false);
            location.reload();
        });
    });

    // Bulk Actions
    $('#btn-trash-bulk, #btn-del-bulk').on('click', function (e) {
        e.preventDefault();
        const isForce = $(this).attr('id') === 'btn-del-bulk';
        let allItems = [];

        $('.fsdm-item-row').each(function () {
            allItems = allItems.concat(collectRowData($(this)));
        });

        executeAction(allItems, isForce, function () {
            location.reload();
        });
    });

    // ==========================================
    // Trash Manager Logic (Chunked Bulk Actions)
    // ==========================================
    if ($('#fsdm-trash-table').length) {
        $('#fsdm-trash-check-all').on('change', function () {
            $('.fsdm-trash-select:visible').prop('checked', $(this).is(':checked'));
        });

        $('#fsdm-trash-filter').on('input', function () {
            const term = $(this).val().toLowerCase().trim();
            $('.fsdm-trash-row').each(function () {
                const title = String($(this).data('title') || '');
                const type = String($(this).data('type') || '');
                const id = String($(this).data('id') || '');
                const matches = !term || title.indexOf(term) !== -1 || type.indexOf(term) !== -1 || id.indexOf(term) !== -1;
                $(this).toggle(matches);
            });
        });

        const setTrashControlsDisabled = (disabled) => {
            $('#fsdm-restore-bulk, #fsdm-force-bulk, .fsdm-restore-btn, .fsdm-forcedel-btn').prop('disabled', disabled);
        };

        const runTrashActionInChunks = (action, ids, onChunkDone, onAllDone) => {
            if (!ids.length) {
                alert(fsdm_vars.strings.no_items_selected || 'No items selected.');
                return;
            }

            const total = ids.length;
            let doneCount = 0;
            const chunks = [];
            for (let i = 0; i < total; i += CHUNK_SIZE) {
                chunks.push(ids.slice(i, i + CHUNK_SIZE));
            }

            setTrashControlsDisabled(true);
            $('.fsdm-trash-loader').addClass('is-active');
            if (total > 1) {
                updateProgress('#fsdm-trash-progress-wrap', '#fsdm-trash-progress-fill', '#fsdm-trash-progress-text', 0, total, fsdm_vars.strings.processing_batch || 'Processing batch');
            }

            const step = (index) => {
                if (index >= chunks.length) {
                    $('.fsdm-trash-loader').removeClass('is-active');
                    setTrashControlsDisabled(false);
                    if (total > 1) {
                        updateProgress('#fsdm-trash-progress-wrap', '#fsdm-trash-progress-fill', '#fsdm-trash-progress-text', total, total, fsdm_vars.strings.completed || 'Completed.');
                    }
                    if (onAllDone) onAllDone();
                    return;
                }

                const chunk = chunks[index];
                $.post(fsdm_vars.ajaxurl, {
                    action: action,
                    ids: chunk,
                    security: fsdm_vars.nonce
                }, function (res) {
                    if (res && res.success) {
                        doneCount += chunk.length;
                        if (onChunkDone) onChunkDone(chunk);
                        if (total > 1) {
                            updateProgress('#fsdm-trash-progress-wrap', '#fsdm-trash-progress-fill', '#fsdm-trash-progress-text', doneCount, total, fsdm_vars.strings.processing_batch || 'Processing batch');
                        }
                        step(index + 1);
                    } else {
                        $('.fsdm-trash-loader').removeClass('is-active');
                        setTrashControlsDisabled(false);
                        const msg = (res && typeof res.data === 'string') ? res.data : (fsdm_vars.strings.action_failed || 'Action failed.');
                        alert(msg);
                    }
                }).fail(function () {
                    $('.fsdm-trash-loader').removeClass('is-active');
                    setTrashControlsDisabled(false);
                    alert(fsdm_vars.strings.request_failed || 'Request failed. Please check your connection and try again.');
                });
            };

            step(0);
        };

        const removeTrashRows = (ids) => {
            ids.forEach(function (id) {
                const row = $('.fsdm-trash-row[data-id="' + id + '"]');
                row.fadeOut(250, function () {
                    $(this).remove();
                    const remaining = $('.fsdm-trash-row').length;
                    $('#fsdm-trash-count').text(remaining + ' item(s) found in trash.');
                    if (remaining === 0) {
                        location.reload();
                    }
                });
            });
        };

        $(document).on('click', '.fsdm-restore-btn', function () {
            const id = parseInt($(this).data('id'), 10);
            runTrashActionInChunks('fsdm_restore_item', [id], removeTrashRows);
        });

        $(document).on('click', '.fsdm-forcedel-btn', function () {
            if (!confirm(fsdm_vars.strings.confirm_force_single || 'Permanently delete this item? This cannot be undone.')) return;
            const id = parseInt($(this).data('id'), 10);
            runTrashActionInChunks('fsdm_force_delete_item', [id], removeTrashRows);
        });

        $('#fsdm-restore-bulk').on('click', function () {
            const ids = $('.fsdm-trash-select:checked').map(function () { return parseInt($(this).val(), 10); }).get().filter(Boolean);
            runTrashActionInChunks('fsdm_restore_item', ids, removeTrashRows);
        });

        $('#fsdm-force-bulk').on('click', function () {
            const ids = $('.fsdm-trash-select:checked').map(function () { return parseInt($(this).val(), 10); }).get().filter(Boolean);
            if (!ids.length) {
                alert(fsdm_vars.strings.no_items_selected || 'No items selected.');
                return;
            }
            if (!confirm(fsdm_vars.strings.confirm_force_bulk || 'Permanently delete all selected items? This cannot be undone.')) return;
            runTrashActionInChunks('fsdm_force_delete_item', ids, removeTrashRows);
        });
    }

    // ==========================================
    // Floating Cart Logic
    // ==========================================
    if ($('#fsdm-cart-widget').length) {

        const updateBadge = () => {
            const cart = getCartFromStorage();
            $('#fsdm-cart-badge').text(cart.length);
            if (cart.length > 0) {
                $('#fsdm-cart-widget').show();
            } else {
                $('#fsdm-cart-widget').hide();
                $('#fsdm-cart-items-container').empty();
            }
        };

        const renderCart = () => {
            const cart = getCartFromStorage();
            if (cart.length === 0) return;

            $('#fsdm-cart-items-container').html(`<div style="padding:15px; text-align:center; color:#666;">${escapeHtml(fsdm_vars.strings.loading || 'Loading items...')}</div>`);

            $.post(fsdm_vars.ajaxurl, {
                action: 'fsdm_get_items_by_id',
                ids: cart,
                security: fsdm_vars.nonce
            }, function (res) {
                if (res && res.success) {
                    $('#fsdm-cart-items-container').empty();

                    const rows = Array.isArray(res.data) ? res.data : [];
                    const validIds = rows.map(item => parseInt(item.id, 10)).filter(Boolean);
                    localStorage.setItem('fsdm_cart', JSON.stringify(validIds));
                    updateBadge();

                    if (validIds.length === 0) return;

                    rows.forEach(item => {
                        const safeId = escapeHtml(item.id);
                        const safeTitle = escapeHtml(item.title);
                        const safeTargetUrl = escapeHtml(item.target_url);
                        const safeTargetName = escapeHtml(item.target_name);

                        let trInfoHtml = '';
                        if (Array.isArray(item.translations) && item.translations.length > 0) {
                            trInfoHtml = `<div class="fsdm-cart-translations" style="margin-top:6px; padding-top:6px; border-top:1px dashed #e0e0e0; font-size:11px;">`;
                            item.translations.forEach(tr => {
                                const safeTrId = escapeHtml(tr.id);
                                const safeTrTitle = escapeHtml(tr.title);
                                const safeTrLang = escapeHtml(tr.lang);
                                const safeTrUrl = escapeHtml(tr.target_url);
                                trInfoHtml += `
                                    <label style="display:block; margin-bottom:3px; color:#50575e;">
                                        <input type="checkbox" class="fsdm-cart-tr-check" data-id="${safeTrId}" data-title="${safeTrTitle}" data-url="${safeTrUrl}" checked />
                                        <span style="background:#2271b1;color:#fff;padding:1px 4px;border-radius:2px;font-size:10px;">${safeTrLang}</span>
                                        ${safeTrTitle}
                                    </label>`;
                            });
                            trInfoHtml += `</div>`;
                        }

                        const rowHtml = `
                            <div class="fsdm-cart-item" data-id="${safeId}" data-title="${safeTitle}">
                                <div class="fsdm-cart-item-title">${safeTitle}</div>
                                <span class="fsdm-cart-item-remove" data-id="${safeId}">&times;</span>
                                <div style="font-size:11px; font-weight:bold; color:#555; margin-bottom:4px; margin-top:5px;">${escapeHtml(fsdm_vars.strings.redirect_target || 'Redirect Target URL:')}</div>
                                <input type="url" class="fsdm-cart-url" value="${safeTargetUrl}" placeholder="https://..." title="${escapeHtml((fsdm_vars.strings.redirect_target || 'Redirect Target URL:') + ' ' + safeTargetName)}">
                                ${trInfoHtml}
                            </div>
                        `;
                        $('#fsdm-cart-items-container').append(rowHtml);
                    });
                } else {
                    const msg = (res && typeof res.data === 'string') ? res.data : (fsdm_vars.strings.action_failed || 'Action failed.');
                    $('#fsdm-cart-items-container').html(`<div style="padding:12px; color:#b32d2e;">${escapeHtml(msg)}</div>`);
                }
            }).fail(function () {
                $('#fsdm-cart-items-container').html(`<div style="padding:12px; color:#b32d2e;">${escapeHtml(fsdm_vars.strings.request_failed || 'Request failed.')}</div>`);
            });
        };

        // Initialize
        $('#fsdm-cart-widget').addClass('minimized');
        $('#fsdm-cart-toggle').text('▲');
        updateBadge();

        // Toggle Minimize/Maximize
        $('#fsdm-cart-header').on('click', function () {
            const widget = $('#fsdm-cart-widget');
            widget.toggleClass('minimized');
            $('#fsdm-cart-toggle').text(widget.hasClass('minimized') ? '▲' : '▼');

            if (!widget.hasClass('minimized')) {
                renderCart();
            }
        });

        // Add to Cart via Row Action
        $(document).on('click', '.fsdm-add-to-cart-row', function (e) {
            e.preventDefault();
            const id = parseInt($(this).data('id'), 10);
            if (!id) return;
            const cart = getCartFromStorage();
            if (!cart.includes(id)) {
                cart.push(id);
                localStorage.setItem('fsdm_cart', JSON.stringify(cart));
            }
            updateBadge();
            if (!$('#fsdm-cart-widget').hasClass('minimized')) {
                renderCart();
            }
        });

        // Remove single item from cart (without firing unnecessary AJAX)
        $(document).on('click', '.fsdm-cart-item-remove', function () {
            const id = parseInt($(this).data('id'), 10);
            let cart = getCartFromStorage();
            cart = cart.filter(cid => cid !== id);
            localStorage.setItem('fsdm_cart', JSON.stringify(cart));
            $(this).closest('.fsdm-cart-item').fadeOut(200, function () {
                $(this).remove();
                updateBadge();
            });
        });

        // Clear Cart
        $('#fsdm-cart-clear').on('click', function () {
            localStorage.setItem('fsdm_cart', '[]');
            updateBadge();
            $('#fsdm-cart-widget').addClass('minimized');
        });

        // Collect Cart Data for Processing (including checked translations)
        const collectCartData = () => {
            const itemsToProcess = [];
            $('.fsdm-cart-item').each(function () {
                const container = $(this);
                itemsToProcess.push({
                    id: container.data('id'),
                    title: container.data('title'),
                    redirect: 'true',
                    target_url: container.find('.fsdm-cart-url').val()
                });
                container.find('.fsdm-cart-tr-check:checked').each(function () {
                    itemsToProcess.push({
                        id: $(this).data('id'),
                        title: $(this).data('title'),
                        redirect: 'true',
                        target_url: $(this).data('url')
                    });
                });
            });
            return itemsToProcess;
        };

        // Process Cart (Trash or Force)
        $('#fsdm-cart-trash, #fsdm-cart-force').on('click', function () {
            const isForce = $(this).attr('id') === 'fsdm-cart-force';
            const items = collectCartData();

            if (items.length === 0) return;

            executeAction(items, isForce, function () {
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

    // ==========================================
    // 301 Redirect Manager Logic
    // ==========================================
    if ($('#fsdm-new-source').length) {
        const normalizeCompareUrl = (rawUrl) => {
            const val = String(rawUrl || '').trim();
            if (!val) return '';
            const homeHost = String(fsdm_vars.home_host || window.location.hostname || '').toLowerCase();
            try {
                const parsed = new URL(val, window.location.origin);
                let path = decodeURIComponent(parsed.pathname || '/');
                path = '/' + path.replace(/^\/+/, '');
                path = path === '/' ? '/' : path.replace(/\/+$/, '');
                const query = parsed.search || '';
                const host = (parsed.hostname || '').toLowerCase();
                if (!host || (homeHost && host === homeHost)) {
                    return (path + query).toLowerCase();
                }
                return (parsed.protocol + '//' + host + path + query).toLowerCase();
            } catch (e) {
                return val.replace(/\/+$/, '').toLowerCase();
            }
        };

        const validateRedirectClientSide = (sourceUrl, targetUrl, excludeSource) => {
            const normSource = normalizeCompareUrl(sourceUrl);
            const normTarget = normalizeCompareUrl(targetUrl);
            if (!normSource || !normTarget) {
                return null;
            }
            if (normSource === normTarget) {
                return fsdm_vars.strings.self_redirect_error || 'Self-redirect blocked: Source URL and Target URL point to the same location.';
            }

            const edges = {};
            const excludeNorm = excludeSource ? normalizeCompareUrl(excludeSource) : '';
            $('.fsdm-redirect-row').each(function () {
                const rowSrc = String($(this).data('source') || '');
                const rowTgt = String($(this).find('.fsdm-redirect-target-input').val() || '');
                const kSrc = normalizeCompareUrl(rowSrc);
                const kTgt = normalizeCompareUrl(rowTgt);
                if (kSrc && kTgt && kSrc !== excludeNorm) {
                    edges[kSrc] = kTgt;
                }
            });

            const visited = { [normSource]: true };
            let cursor = normTarget;
            let hops = 0;
            while (edges[cursor] && hops < 12) {
                const next = edges[cursor];
                if (next === normSource) {
                    return fsdm_vars.strings.direct_loop_error || 'Redirect loop detected: Target URL already redirects back to Source URL.';
                }
                if (visited[cursor]) break;
                visited[cursor] = true;
                cursor = next;
                hops++;
            }

            return null;
        };

        const showFormNotice = (type, message, includeReload) => {
            const box = $('#fsdm-redirect-form-notice');
            if (!message) {
                box.addClass('is-hidden').removeClass('is-error is-warning is-success').empty();
                return;
            }
            let html = `<div>${escapeHtml(message)}</div>`;
            if (includeReload) {
                html += `<div style="margin-top:8px;"><button type="button" class="button button-small fsdm-reload-redirects-btn">${escapeHtml(fsdm_vars.strings.reload_table || 'Reload Table')}</button></div>`;
            }
            box.removeClass('is-hidden is-error is-warning is-success')
                .addClass(type === 'error' ? 'is-error' : (type === 'warning' ? 'is-warning' : 'is-success'))
                .html(html);
        };

        const showRowNotice = (row, type, message) => {
            const box = row.find('.fsdm-row-notice');
            if (!message) {
                box.addClass('is-hidden').removeClass('is-error is-warning').text('');
                return;
            }
            box.removeClass('is-hidden is-error is-warning')
                .addClass(type === 'error' ? 'is-error' : 'is-warning')
                .text(message);
        };

        $('#fsdm-new-source, #fsdm-new-target').on('input', function () {
            const sourceUrl = $('#fsdm-new-source').val().trim();
            const targetUrl = $('#fsdm-new-target').val().trim();
            if (!sourceUrl || !targetUrl) {
                showFormNotice('', '');
                return;
            }
            const clientErr = validateRedirectClientSide(sourceUrl, targetUrl, '');
            if (clientErr) {
                showFormNotice('error', clientErr, false);
            } else {
                showFormNotice('', '');
            }
        });

        $(document).on('input', '.fsdm-redirect-target-input', function () {
            const row = $(this).closest('.fsdm-redirect-row');
            const sourceUrl = String(row.data('source') || '');
            const targetUrl = $(this).val().trim();
            const clientErr = validateRedirectClientSide(sourceUrl, targetUrl, sourceUrl);
            if (clientErr) {
                showRowNotice(row, 'error', clientErr);
            } else {
                showRowNotice(row, '', '');
            }
        });

        $('#fsdm-redirect-check-all').on('change', function () {
            $('.fsdm-redirect-select:visible').prop('checked', $(this).is(':checked'));
        });

        $('#fsdm-redirect-filter').on('input', function () {
            const term = $(this).val().toLowerCase().trim();
            $('.fsdm-redirect-row').each(function () {
                const source = String($(this).data('source') || '').toLowerCase();
                const target = String($(this).find('.fsdm-redirect-target-input').val() || '').toLowerCase();
                $(this).toggle(source.indexOf(term) !== -1 || target.indexOf(term) !== -1);
            });
        });

        $('#fsdm-add-redirect-btn').on('click', function () {
            const sourceUrl = $('#fsdm-new-source').val().trim();
            const targetUrl = $('#fsdm-new-target').val().trim();
            if (!sourceUrl || !targetUrl) {
                showFormNotice('error', fsdm_vars.strings.enter_urls || 'Please enter both Source URL and Target URL.', false);
                return;
            }

            const clientErr = validateRedirectClientSide(sourceUrl, targetUrl, '');
            if (clientErr) {
                showFormNotice('error', clientErr, false);
                return;
            }

            showFormNotice('', '');
            const btn = $(this);
            btn.prop('disabled', true);
            $('.fsdm-redirect-loader').addClass('is-active');

            $.post(fsdm_vars.ajaxurl, {
                action: 'fsdm_save_redirect',
                source_url: sourceUrl,
                target_url: targetUrl,
                security: fsdm_vars.nonce
            }, function (res) {
                $('.fsdm-redirect-loader').removeClass('is-active');
                btn.prop('disabled', false);
                if (res && res.success) {
                    const warnings = (res.data && Array.isArray(res.data.warnings)) ? res.data.warnings : [];
                    if (warnings.length > 0) {
                        const prefix = fsdm_vars.strings.redirect_saved_warn || '301 Redirect saved with warning:';
                        showFormNotice('warning', prefix + ' ' + warnings.join(' '), true);
                    } else {
                        location.reload();
                    }
                } else {
                    const msg = (res && typeof res.data === 'string') ? res.data : (fsdm_vars.strings.action_failed || 'Action failed.');
                    showFormNotice('error', msg, false);
                }
            }).fail(function () {
                $('.fsdm-redirect-loader').removeClass('is-active');
                btn.prop('disabled', false);
                showFormNotice('error', fsdm_vars.strings.request_failed || 'Request failed. Please check your connection and try again.', false);
            });
        });

        $(document).on('click', '.fsdm-update-redirect-btn', function () {
            const btn = $(this);
            const row = btn.closest('.fsdm-redirect-row');
            const sourceUrl = String(row.data('source') || '');
            const targetUrl = row.find('.fsdm-redirect-target-input').val().trim();

            if (!targetUrl) {
                showRowNotice(row, 'error', fsdm_vars.strings.enter_urls || 'Please enter both Source URL and Target URL.');
                return;
            }

            const clientErr = validateRedirectClientSide(sourceUrl, targetUrl, sourceUrl);
            if (clientErr) {
                showRowNotice(row, 'error', clientErr);
                return;
            }

            showRowNotice(row, '', '');
            btn.prop('disabled', true);
            $.post(fsdm_vars.ajaxurl, {
                action: 'fsdm_save_redirect',
                source_url: sourceUrl,
                target_url: targetUrl,
                original_source: sourceUrl,
                security: fsdm_vars.nonce
            }, function (res) {
                btn.prop('disabled', false);
                if (res && res.success) {
                    const warnings = (res.data && Array.isArray(res.data.warnings)) ? res.data.warnings : [];
                    if (warnings.length > 0) {
                        showRowNotice(row, 'warning', warnings.join(' '));
                    } else {
                        showRowNotice(row, '', '');
                    }
                    const originalText = btn.text();
                    btn.text('✓');
                    setTimeout(function () { btn.text(originalText); }, 1200);
                } else {
                    const msg = (res && typeof res.data === 'string') ? res.data : (fsdm_vars.strings.action_failed || 'Action failed.');
                    showRowNotice(row, 'error', msg);
                }
            }).fail(function () {
                btn.prop('disabled', false);
                showRowNotice(row, 'error', fsdm_vars.strings.request_failed || 'Request failed. Please check your connection and try again.');
            });
        });

        const deleteRedirectSources = (sources) => {
            if (!sources.length) {
                alert(fsdm_vars.strings.no_items_selected || 'No items selected.');
                return;
            }
            if (!confirm(fsdm_vars.strings.confirm_del_redirect || 'Delete selected 301 redirect(s)?')) {
                return;
            }

            $.post(fsdm_vars.ajaxurl, {
                action: 'fsdm_delete_redirects',
                sources: sources,
                security: fsdm_vars.nonce
            }, function (res) {
                if (res && res.success) {
                    sources.forEach(function (src) {
                        $('.fsdm-redirect-row').filter(function () {
                            return $(this).data('source') === src;
                        }).fadeOut(200, function () {
                            $(this).remove();
                            const remaining = $('.fsdm-redirect-row').length;
                            $('#fsdm-redirect-count').text(remaining + ' redirect rule(s) active.');
                            if (remaining === 0) {
                                location.reload();
                            }
                        });
                    });
                } else {
                    const msg = (res && typeof res.data === 'string') ? res.data : (fsdm_vars.strings.action_failed || 'Action failed.');
                    alert(msg);
                }
            }).fail(function () {
                alert(fsdm_vars.strings.request_failed || 'Request failed. Please check your connection and try again.');
            });
        };

        $(document).on('click', '.fsdm-remove-redirect-btn', function () {
            const sourceUrl = $(this).closest('.fsdm-redirect-row').data('source');
            deleteRedirectSources([sourceUrl]);
        });

        $('#fsdm-delete-selected-redirects').on('click', function () {
            const sources = $('.fsdm-redirect-select:checked').map(function () {
                return $(this).val();
            }).get();
            deleteRedirectSources(sources);
        });

        const extractRelativePath = (rawUrl, stripLeadingSlash) => {
            let path = String(rawUrl || '').trim();
            try {
                if (/^https?:\/\//i.test(path)) {
                    const parsed = new URL(path);
                    path = parsed.pathname + (parsed.search || '');
                }
            } catch (e) {
                // Keep raw value if URL parsing fails
            }
            if (stripLeadingSlash) {
                return path.replace(/^\/+|\/+$/g, '');
            }
            return path.startsWith('/') ? path : '/' + path;
        };

        const downloadRedirectCsv = (filename, rows) => {
            if (!rows || rows.length <= 1) {
                alert(fsdm_vars.strings.no_results || 'No results found.');
                return;
            }
            const csv = rows.map(r => r.map(cell => `"${String(cell).replace(/"/g, '""')}"`).join(',')).join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        };

        const collectRedirectRows = () => {
            const list = [];
            $('.fsdm-redirect-row').each(function () {
                list.push({
                    source: String($(this).data('source') || ''),
                    target: String($(this).find('.fsdm-redirect-target-input').val() || ''),
                    hits: String($(this).data('hits') || '0'),
                    last_hit: String($(this).data('last-hit') || '')
                });
            });
            return list;
        };

        $('#fsdm-export-redirects-csv').on('click', function () {
            const trackHits = String($('#fsdm-redirects-table').data('hit-tracking')) === '1';
            const rows = trackHits
                ? [['Source URL', 'Target URL', 'HTTP Status', 'Hits', 'Last Hit']]
                : [['Source URL', 'Target URL', 'HTTP Status']];
            collectRedirectRows().forEach(item => {
                if (trackHits) {
                    rows.push([item.source, item.target, '301', item.hits, item.last_hit]);
                } else {
                    rows.push([item.source, item.target, '301']);
                }
            });
            downloadRedirectCsv('precision-delete-redirects.csv', rows);
        });

        $('#fsdm-export-redirection-csv').on('click', function () {
            const rows = [['source', 'target', 'regex', 'code', 'type', 'match', 'hits', 'title', 'status']];
            collectRedirectRows().forEach(item => {
                rows.push([extractRelativePath(item.source, false), item.target, '0', '301', 'url', 'url', item.hits || '0', 'Precision Delete', 'enabled']);
            });
            downloadRedirectCsv('redirection-import.csv', rows);
        });

        $('#fsdm-export-rankmath-csv').on('click', function () {
            const rows = [['source', 'matching', 'destination', 'type', 'category', 'status']];
            collectRedirectRows().forEach(item => {
                rows.push([extractRelativePath(item.source, true), 'exact', item.target, '301', 'Precision Delete', 'active']);
            });
            downloadRedirectCsv('rank-math-redirections.csv', rows);
        });

        $('#fsdm-import-redirects-btn').on('click', function () {
            const btn = $(this);
            const resultBox = $('#fsdm-redirects-csv-result');
            const conflictMode = $('#fsdm-redirects-csv-mode').val() || 'skip';

            btn.prop('disabled', true);
            $('.fsdm-redirect-csv-loader').addClass('is-active');

            uploadCsvFile(
                'fsdm_import_redirects_csv',
                '#fsdm-redirects-csv-file',
                { conflict_mode: conflictMode },
                function (data) {
                    const imported = Number(data.imported) || 0;
                    const updated = Number(data.updated) || 0;
                    const skipped = Number(data.skipped) || 0;
                    const bad = (Number(data.conflicts) || 0) + (Number(data.invalid) || 0);
                    const errors = Array.isArray(data.errors) ? data.errors : [];

                    if ((imported + updated) > 0 && errors.length === 0) {
                        location.reload();
                        return;
                    }

                    const tpl = fsdm_vars.strings.csv_import_summary || 'Imported: %1$d, Updated: %2$d, Skipped: %3$d, Conflicts/Invalid: %4$d.';
                    const summaryText = tpl
                        .replace('%1$d', String(imported))
                        .replace('%2$d', String(updated))
                        .replace('%3$d', String(skipped))
                        .replace('%4$d', String(bad));

                    let html = `<div><strong>${escapeHtml(summaryText)}</strong></div>`;
                    if (errors.length > 0) {
                        html += '<ul class="fsdm-csv-error-list">' + errors.map(err => `<li>${escapeHtml(err)}</li>`).join('') + '</ul>';
                    }
                    if ((imported + updated) > 0) {
                        html += `<div style="margin-top:8px;"><button type="button" class="button button-small fsdm-reload-redirects-btn">${escapeHtml(fsdm_vars.strings.reload_table || 'Reload Table')}</button></div>`;
                    }

                    resultBox.removeClass('is-error is-hidden').addClass('is-success').html(html);
                },
                function (errMsg) {
                    resultBox.removeClass('is-success is-hidden').addClass('is-error').text(errMsg);
                },
                function () {
                    btn.prop('disabled', false);
                    $('.fsdm-redirect-csv-loader').removeClass('is-active');
                }
            );
        });

        $(document).on('click', '.fsdm-reload-redirects-btn', function () {
            location.reload();
        });
    }

    // ==========================================
    // Review Notice Dismiss / Snooze Handler
    // ==========================================
    $(document).on('click', '.fsdm-review-action', function (e) {
        const btn = $(this);
        const reviewAction = btn.data('review-action');
        if (!reviewAction) return;

        if (!btn.is('a')) {
            e.preventDefault();
        }

        const notice = $('#fsdm-review-notice');
        notice.fadeOut(180, function () {
            $(this).remove();
        });

        $.post(fsdm_vars.ajaxurl, {
            action: 'fsdm_review_action',
            review_action: reviewAction,
            security: fsdm_vars.nonce
        });
    });

});
