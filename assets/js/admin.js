jQuery(document).ready(function ($) {
    const CHUNK_SIZE = 20;
    const SUGGESTION_BATCH_SIZE = 50;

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

    const updateProgress = (wrapSelector, fillSelector, textSelector, current, total, label) => {
        const wrap = $(wrapSelector);
        if (!wrap.length) return;
        wrap.show();
        const pct = total > 0 ? Math.min(100, Math.round((current / total) * 100)) : 0;
        $(fillSelector).css('width', pct + '%');
        $(textSelector).text(`${label} (${current}/${total})`);
    };

    const strings = fsdm_vars.strings;
    const wizardSelection = new Map();
    let activeSearchParams = null;
    let searchPending = false;
    let deletionPending = false;
    let reviewRequest = 0;
    let reviewPending = false;
    let suggestionsFailed = false;
    let suggestions = {};

    const wizardStep = (step) => {
        $('#fsdm-search-step').prop('hidden', step !== 'search');
        $('#res-wrap').prop('hidden', step !== 'select');
        $('#fsdm-review-step').prop('hidden', step !== 'review');
        $('[data-fsdm-step]').removeAttr('aria-current')
            .filter(`[data-fsdm-step="${step}"]`).attr('aria-current', 'step');
        $(`#fsdm-${step}-heading`).trigger('focus');
    };

    const formatCounts = (template, first, second) => template
        .replace('%1$d', first).replace('%2$d', second);

    const selectionCounts = (items) => {
        const translations = items.filter(item => item.isTranslation).length;
        return [items.length - translations, translations];
    };

    const selectionBoxes = '#match-results .fsdm-main-check, #match-results .fsdm-tr-check';

    const syncSelection = () => {
        $(selectionBoxes).each(function () {
            this.checked = wizardSelection.has(Number(this.dataset.id));
        });
        const boxes = $('#match-results .fsdm-main-check');
        const checkedCount = boxes.filter(':checked').length;
        $('#check-all')
            .prop('checked', boxes.length > 0 && checkedCount === boxes.length)
            .prop('indeterminate', checkedCount > 0 && checkedCount < boxes.length)
            .prop('disabled', !boxes.length);

        const counts = selectionCounts(Array.from(wizardSelection.values()));
        const label = formatCounts(strings.wizard_selection_counts, ...counts);
        $('#fsdm-selection-count, #fsdm-review-count').text(label);
        $('#fsdm-open-review').prop('disabled', searchPending || !wizardSelection.size);
        $('#btn-trash-bulk').text(formatCounts(strings.wizard_trash, ...counts));
        $('#btn-del-bulk').text(formatCounts(strings.wizard_delete, ...counts));
        $('#btn-trash-bulk, #btn-del-bulk').prop('disabled', deletionPending || reviewPending || !wizardSelection.size);
    };

    const toggleStockFilterVisibility = () => {
        const stockSection = $('#fsdm-stock-section');
        if (!stockSection.length) return;
        const hasProduct = $('.fsdm-post-type[value="product"]').is(':checked');
        stockSection.toggleClass('is-hidden', !hasProduct);
    };

    toggleStockFilterVisibility();
    $(document).on('change', '.fsdm-post-type', toggleStockFilterVisibility);

    const renderItemIdentity = (item) => {
        const badges = [`<span class="type-badge">#${escapeHtml(item.id)}</span>`];
        if (item.type_label) {
            badges.push(`<span class="type-badge">${escapeHtml(item.type_label)}</span>`);
        }
        if (item.lang) {
            badges.push(`<span class="input-badge is-lang">${escapeHtml(item.lang)}</span>`);
        }
        if (item.status) {
            badges.push(`<span class="status-badge">${escapeHtml(item.status_label || item.status)}</span>`);
        }
        if (item.stock_status) {
            const stockClass = ['instock', 'outofstock', 'onbackorder'].includes(item.stock_status)
                ? `is-${item.stock_status}`
                : 'is-onbackorder';
            badges.push(`<span class="stock-badge ${stockClass}">${escapeHtml(item.stock_label || item.stock_status)}</span>`);
        }
        if (item.sku && item.sku !== '-') {
            badges.push(`<span class="sku-badge">SKU ${escapeHtml(item.sku)}</span>`);
        }
        if (item.duplicate_title) {
            badges.push(`<span class="fsdm-match-warning">${escapeHtml(strings.duplicate_title)}</span>`);
        }
        if (item.translation_status) {
            const status = strings[`translation_${item.translation_status}`];
            badges.push(`<span class="fsdm-match-warning">${escapeHtml(item.translation_lang)} · ${escapeHtml(status)}</span>`);
        }
        const url = item.view_url || item.permalink;
        const link = url ? `<a href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer"
            aria-label="${escapeHtml(`${strings.view_item} · ${item.title} #${item.id}`)}">${escapeHtml(strings.view_item)}</a>` : '';
        return `<div class="fsdm-identity">
            <strong>${escapeHtml(item.title)}</strong>
            <div class="fsdm-item-meta">${badges.join(' ')} ${link}</div>
        </div>`;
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
                <button type="button" class="button fsdm-page-btn" data-page="${meta.page - 1}" data-last-page="${meta.total_pages}" ${prevDisabled}>&laquo; ${prevLabel}</button>
                <button type="button" class="button fsdm-page-btn" data-page="${meta.page + 1}" data-last-page="${meta.total_pages}" ${nextDisabled}>${nextLabel} &raquo;</button>
            </div>
        `).show();
    };

    const renderSearchResults = (payload) => {
        const rows = payload.items;
        const total = payload.total;
        const start = (payload.page - 1) * payload.per_page + 1;
        const range = total
            ? `${strings.showing_range} ${start}–${start + rows.length - 1} ${strings.of} ${total}`
            : `0 ${strings.found_items}`;
        const summary = payload.mode === 'term'
            ? formatCounts(strings.search_term_summary, payload.input_count, payload.unique_total)
            : range;
        $('#fsdm-result-summary').text(payload.mode === 'term' && payload.total_pages > 1 ? `${summary} · ${range}` : summary);
        $('#fsdm-preview-notice').text(payload.truncated ? strings.preview_cap_notice : '').prop('hidden', !payload.truncated);

        const unmatched = payload.unmatched_inputs || [];
        $('#fsdm-unmatched').prop('hidden', !unmatched.length).prop('open', false);
        $('#fsdm-unmatched-summary').text(strings.unmatched_inputs.replace('%d', unmatched.length));
        $('#fsdm-unmatched-inputs').empty().append(unmatched.map(input => $('<li>').text(input)));

        const table = $('#match-results').empty();
        let lastInput = '';
        rows.forEach(item => {
            if (item.input && item.input !== lastInput) {
                table.append(`<tr class="fsdm-match-group"><th colspan="2">
                    <strong>${escapeHtml(item.input)}</strong>
                    <span>${escapeHtml(strings.candidate_count.replace('%d', item.input_count))}</span>
                </th></tr>`);
                lastInput = item.input;
            }

            const id = escapeHtml(item.id);
            const title = escapeHtml(`${item.title} #${item.id}`);
            const thumb = item.thumb
                ? `<img src="${escapeHtml(item.thumb)}" alt="" class="fsdm-row-thumb" />`
                : '<span class="fsdm-row-thumb fsdm-row-thumb-empty dashicons dashicons-admin-page" aria-hidden="true"></span>';
            const row = $(`<tr class="fsdm-item-row">
                <td><input type="checkbox" class="fsdm-main-check" data-id="${id}" aria-label="${title}"></td>
                <td><div class="fsdm-item-cell">${thumb}${renderItemIdentity(item)}</div></td>
            </tr>`);
            row.find('.fsdm-main-check').data('entry', item);

            if (item.translations.length) {
                const translations = $(`<div class="tr-box"><strong>${escapeHtml(strings.translations)}</strong></div>`);
                item.translations.forEach(translation => {
                    const trId = escapeHtml(translation.id);
                    const trTitle = escapeHtml(`${translation.title} #${translation.id} (${translation.lang})`);
                    const tr = $(`<div class="fsdm-tr-item">
                        <input type="checkbox" class="fsdm-tr-check" data-id="${trId}" aria-label="${trTitle}">
                        ${renderItemIdentity(translation)}
                    </div>`);
                    tr.find('input').data('entry', translation);
                    translations.append(tr);
                });
                row.children().last().append(translations);
            }
            table.append(row);
        });

        if (!rows.length) {
            table.append(`<tr><td colspan="2">${escapeHtml(strings.no_results)}</td></tr>`);
        }

        renderSearchPagination(payload);
        syncSelection();
        wizardStep('select');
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

    const executeSearch = (params, page, freshSearch = false) => {
        if (!params || searchPending) return;
        searchPending = true;
        $('#btn-match, #fsdm-import-search-csv-btn, #fsdm-resume-selection, #fsdm-back-to-search, #fsdm-open-review, .fsdm-page-btn').prop('disabled', true);
        $('.fsdm-loader').addClass('is-active');

        const completed = () => {
            searchPending = false;
            $('.fsdm-loader').removeClass('is-active');
            $('#btn-match, #fsdm-import-search-csv-btn, #fsdm-resume-selection, #fsdm-back-to-search').prop('disabled', false);
            $('.fsdm-page-btn').each(function () {
                const number = Number(this.dataset.page);
                this.disabled = number < 1 || number > Number(this.dataset.lastPage);
            });
            syncSelection();
        };

        $.post(fsdm_vars.ajaxurl, {
            ...params,
            redirect_overrides: JSON.stringify(params.redirect_overrides),
            action: 'fsdm_match_items',
            page,
            security: fsdm_vars.nonce
        }, function (res) {
            completed();
            if (res && res.success) {
                if (freshSearch) {
                    wizardSelection.clear();
                    $('#fsdm-delete-attached-media').prop('checked', false);
                    activeSearchParams = params;
                    $('#fsdm-resume-selection').prop('hidden', false);
                }
                renderSearchResults(res.data);
            } else {
                const msg = (res && typeof res.data === 'string') ? res.data : strings.action_failed;
                alert(msg);
            }
        }).fail(function () {
            completed();
            alert(strings.request_failed);
        });
    };

    const updateTranslationFilter = () => {
        $('#fsdm-translation-status').prop('disabled', !$('#fsdm-translation-lang').val());
    };
    $('#fsdm-translation-lang').on('change', updateTranslationFilter);
    updateTranslationFilter();

    $('#btn-match').on('click', function () {
        const list = $('#fsdm-input').val().trim();
        const lines = list.split(/\r?\n/).map(line => line.trim()).filter(Boolean);
        if (lines.some(line => Array.from(line).length < 3)) {
            alert(strings.min_length);
            return;
        }

        const postTypes = $('.fsdm-post-type:checked').map(function () {
            return $(this).val();
        }).get();
        const media = $('#fsdm-media').is(':checked');

        if ($('.fsdm-post-type').length && postTypes.length === 0 && !media) {
            alert(strings.select_post_type);
            return;
        }

        const sourceLanguage = $('#fsdm-lang').val() || '';
        const targetLanguage = $('#fsdm-translation-lang').val() || '';
        if (targetLanguage && targetLanguage === sourceLanguage) {
            alert(strings.same_language_error);
            $('#fsdm-translation-lang').trigger('focus');
            return;
        }

        executeSearch({
            list,
            mode: $('input[name="fsdm_mode"]:checked').val(),
            match_type: $('input[name="fsdm_match_type"]:checked').val(),
            lang: sourceLanguage,
            translation_lang: targetLanguage,
            translation_status: targetLanguage ? $('#fsdm-translation-status').val() : '',
            post_types: postTypes,
            media,
            status: $('#fsdm-status').val() || 'any',
            date_from: $('#fsdm-date-from').val() || '',
            date_to: $('#fsdm-date-to').val() || '',
            stock_status: postTypes.includes('product') ? ($('#fsdm-stock-status').val() || '') : '',
            redirect_overrides: { ...csvRedirectOverrides },
            per_page: 50
        }, 1, true);
    });

    $('#fsdm-back-to-search').on('click', () => wizardStep('search'));
    $('#fsdm-resume-selection').on('click', () => wizardStep('select'));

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

    const setSelected = (box, checked) => {
        const entry = $(box).data('entry');
        const id = Number(entry.id);
        if (!checked) {
            wizardSelection.delete(id);
        } else if (!wizardSelection.has(id)) {
            wizardSelection.set(id, {
                ...entry,
                id,
                isTranslation: box.classList.contains('fsdm-tr-check'),
                redirectEnabled: true,
                editedTarget: null
            });
        }
    };

    $('#check-all').on('change', function () {
        const checked = this.checked;
        $('#match-results .fsdm-main-check').each(function () {
            setSelected(this, checked);
        });
        syncSelection();
    });

    $('#match-results').on('change', '.fsdm-main-check, .fsdm-tr-check', function () {
        setSelected(this, this.checked);
        syncSelection();
    });

    const currentTarget = (entry) => entry.editedTarget ?? suggestions[entry.id]?.url ?? entry.target_url ?? '';

    const renderReview = () => {
        const notice = reviewPending ? strings.suggestion_loading : (suggestionsFailed ? strings.suggestion_failed : '');
        $('#fsdm-suggestion-notice').text(notice).prop('hidden', !notice);

        const table = $('#fsdm-review-items').empty();
        wizardSelection.forEach(entry => {
            const id = escapeHtml(entry.id);
            const target = currentTarget(entry);
            const suggested = suggestions[entry.id];
            const hint = suggested && entry.editedTarget === null
                ? `<a href="${escapeHtml(suggested.url)}" target="_blank" rel="noopener noreferrer">${escapeHtml(strings.suggested_copy.replace('%s', suggested.id))}</a>`
                : escapeHtml(entry.editedTarget === null ? entry.target_name : '');
            const title = escapeHtml(`${entry.title} #${entry.id}`);
            table.append(`<tr data-id="${id}">
                <td>${renderItemIdentity(entry)}${entry.isTranslation ? `<span class="fsdm-muted">${escapeHtml(strings.translations)}</span>` : ''}</td>
                <td>
                    <label class="fsdm-review-redirect">
                        <input type="checkbox" class="fsdm-review-enable" ${entry.redirectEnabled ? 'checked' : ''}>
                        ${escapeHtml(strings.add_redirect)}
                    </label>
                    <input type="text" inputmode="url" class="fsdm-url-input fsdm-review-url" value="${escapeHtml(target)}"
                        aria-label="${escapeHtml(strings.redirect_target)} ${title}" placeholder="https://..."
                        ${!entry.redirectEnabled || reviewPending ? 'disabled' : ''}>
                    <div class="fsdm-target-hint">${hint}</div>
                </td>
                <td><button type="button" class="button button-link fsdm-remove-selection" aria-label="${escapeHtml(strings.remove_from_selection)} ${title}">${escapeHtml(strings.remove_from_selection)}</button></td>
            </tr>`);
        });
        syncSelection();
    };

    const refreshReview = async () => {
        const request = ++reviewRequest;
        const entries = Array.from(wizardSelection.values());
        const ids = entries.filter(entry => entry.type === 'product' && !entry.custom_target && entry.editedTarget === null)
            .map(entry => entry.id);
        const excluded = entries.map(entry => entry.id).join(',');
        suggestions = {};
        suggestionsFailed = false;
        reviewPending = ids.length > 0;
        renderReview();

        try {
            for (let offset = 0; offset < ids.length; offset += SUGGESTION_BATCH_SIZE) {
                const result = await $.post(fsdm_vars.ajaxurl, {
                    action: 'fsdm_get_redirect_suggestions',
                    ids: ids.slice(offset, offset + SUGGESTION_BATCH_SIZE).join(','),
                    excluded,
                    security: fsdm_vars.nonce
                });
                if (request !== reviewRequest) return;
                if (!result?.success) {
                    suggestionsFailed = true;
                    break;
                }
                Object.assign(suggestions, result.data);
            }
        } catch (error) {
            if (request !== reviewRequest) return;
            suggestionsFailed = true;
        } finally {
            if (request === reviewRequest) {
                reviewPending = false;
                renderReview();
            }
        }
    };

    $('#fsdm-open-review').on('click', function () {
        if (!wizardSelection.size || searchPending) return;
        wizardStep('review');
        refreshReview();
    });

    $('#fsdm-back-to-selection').on('click', function () {
        reviewRequest++;
        reviewPending = false;
        wizardStep('select');
    });

    const reviewEntry = (input) => wizardSelection.get(Number($(input).closest('tr').data('id')));

    $('#fsdm-review-items').on('input', '.fsdm-review-url', function () {
        reviewEntry(this).editedTarget = this.value;
        $(this).next('.fsdm-target-hint').empty();
    }).on('change', '.fsdm-review-enable', function () {
        reviewEntry(this).redirectEnabled = this.checked;
        $(this).closest('td').find('.fsdm-review-url').prop('disabled', !this.checked || reviewPending);
    }).on('click', '.fsdm-remove-selection', function () {
        wizardSelection.delete(reviewEntry(this).id);
        if (!wizardSelection.size) {
            $('#fsdm-back-to-selection').trigger('click');
            syncSelection();
        } else {
            refreshReview();
            $('#fsdm-review-heading').trigger('focus');
        }
    });

    // Execute AJAX Delete Request in sequential batches (prevents max_input_vars & timeouts)
    const executeAction = (selection, forceDelete, callback, onBatch) => {
        if (deletionPending) return;
        if (!selection.length) {
            alert(fsdm_vars.strings.no_items_selected || 'No items selected.');
            return;
        }

        const confirmMsg = forceDelete ?
            (fsdm_vars.strings.confirm_force || 'Are you sure you want to PERMANENTLY delete these items? They cannot be restored.') :
            (fsdm_vars.strings.confirm_trash || 'Move selected items to trash?');

        const uniqueItems = new Map();
        selection.forEach(item => {
            if (!uniqueItems.has(item.id) || !item.isTranslation) {
                uniqueItems.set(item.id, item);
            }
        });
        const selectedItems = Array.from(uniqueItems.values());
        const items = selectedItems.map(({ isTranslation, ...item }) => item);
        const selectionSummary = formatCounts(strings.confirm_selection_counts, ...selectionCounts(selectedItems));

        if (!confirm(`${confirmMsg}\n\n${selectionSummary}`)) return;

        const total = items.length;
        let processedTotal = 0;
        let allErrors = [];
        let lastRedirectTo = '';

        const chunks = [];
        for (let i = 0; i < total; i += CHUNK_SIZE) {
            chunks.push(items.slice(i, i + CHUNK_SIZE));
        }

        const setDeletionPending = (pending) => {
            deletionPending = pending;
            $('#fsdm-back-to-selection, #fsdm-review-items :input, #fsdm-delete-attached-media, #fsdm-cart-trash, #fsdm-cart-force').prop('disabled', pending);
            if (onBatch && !pending) renderReview();
            else syncSelection();
        };

        setDeletionPending(true);
        $('.fsdm-loader').addClass('is-active');
        updateProgress('#fsdm-progress-wrap', '#fsdm-progress-fill', '#fsdm-progress-text', 0, total, fsdm_vars.strings.processing_batch || 'Processing batch');

        const runChunk = (index) => {
            if (index >= chunks.length) {
                $('.fsdm-loader').removeClass('is-active');
                setDeletionPending(false);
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
                    if (onBatch && Array.isArray(res.data?.processed_ids)) {
                        onBatch(res.data.processed_ids);
                    }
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
                    setDeletionPending(false);
                    const msg = (res && typeof res.data === 'string') ? res.data : (fsdm_vars.strings.action_failed || 'Action failed.');
                    alert(msg);
                }
            }).fail(function () {
                $('.fsdm-loader').removeClass('is-active');
                setDeletionPending(false);
                alert(fsdm_vars.strings.request_failed || 'Request failed. Please check your connection and try again.');
            });
        };

        runChunk(0);
    };

    const validReviewTarget = (target) => {
        if (!/^(https?:\/\/|\/(?![\/\\]))/i.test(target)) return false;
        try {
            const url = new URL(target, location.origin);
            return url.protocol === 'https:' || url.protocol === 'http:';
        } catch (error) {
            return false;
        }
    };

    $('#btn-trash-bulk, #btn-del-bulk').on('click', function () {
        if (reviewPending || deletionPending) return;
        const items = Array.from(wizardSelection.values(), entry => ({
            id: entry.id,
            title: entry.title,
            redirect: entry.redirectEnabled.toString(),
            target_url: currentTarget(entry).trim(),
            isTranslation: entry.isTranslation
        }));
        const invalid = items.find(item => item.redirect === 'true' && !validReviewTarget(item.target_url));
        if (invalid) {
            alert(strings.review_target_error);
            $(`#fsdm-review-items tr[data-id="${invalid.id}"] .fsdm-review-url`).trigger('focus');
            return;
        }

        executeAction(items, this.id === 'btn-del-bulk', () => location.reload(), (deletedIds) => {
            deletedIds.forEach(id => wizardSelection.delete(Number(id)));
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
                                        <input type="checkbox" class="fsdm-cart-tr-check" data-id="${safeTrId}" data-title="${safeTrTitle}" data-url="${safeTrUrl}" />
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
                        target_url: $(this).data('url'),
                        isTranslation: true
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
