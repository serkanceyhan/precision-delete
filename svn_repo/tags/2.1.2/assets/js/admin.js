jQuery(document).ready(function ($) {
    let queue = JSON.parse(localStorage.getItem('fsdm_queue')) || [];

    const updateUI = () => {
        $('#q-list').empty();
        queue.forEach((item, i) => {
            $('#q-list').append(`<li style="font-size:11px; padding:5px 0; border-bottom:1px solid #f9f9f9; display:flex; justify-content:space-between;"><span>#${item.id} ${item.title.substring(0, 25)}</span><span style="color:red; cursor:pointer;" onclick="removeItem(${i})">✕</span></li>`);
        });
        $('#q-count').text(queue.length);
        localStorage.setItem('fsdm_queue', JSON.stringify(queue));
    };

    window.removeItem = (i) => { queue.splice(i, 1); updateUI(); };
    updateUI();

    $('#btn-match').click(function () {
        const inputVal = $('#fsdm-input').val().trim();
        if (inputVal.length < 3) {
            alert('Lütfen en az 3 karakter giriniz.');
            return;
        }

        $('.fsdm-loader').addClass('is-active');
        $.post(fsdm_vars.ajaxurl, {
            action: 'fsdm_match_items',
            list: inputVal,
            mode: $('input[name="fsdm_mode"]:checked').val(),
            match_type: $('input[name="fsdm_match_type"]:checked').val(),
            lang: $('#fsdm-lang').val(),
            media: $('#fsdm-media').is(':checked'),
            security: fsdm_vars.nonce
        }, function (res) {
            $('.fsdm-loader').removeClass('is-active');
            if (res.success) {
                $('#res-wrap').show(); $('#match-results').empty();
                res.data.forEach(item => {
                    let trHtml = '';
                    if (item.translations.length > 0) {
                        trHtml = `<div class="tr-box"><strong>${fsdm_vars.strings.translations}:</strong><br>`;
                        item.translations.forEach(tr => { trHtml += `<label style="margin-right:12px; display:inline-block;"><input type="checkbox" class="fsdm-tr-check" data-id="${tr.id}" data-title="${tr.title}" data-target-url="${tr.target_url}" checked> <span class="input-badge">${tr.lang}</span> ${tr.title}</label>`; });
                        trHtml += `</div>`;
                    }
                    $('#match-results').append(`
                        <tr data-id="${item.id}" data-title="${item.title}" data-target-url="${item.target_url}">
                            <td><input type="checkbox" class="fsdm-main-check" checked data-id="${item.id}" data-title="${item.title}"></td>
                            <td><div style="display:flex; align-items:center;"><span class="input-badge">${item.input}</span> &nbsp; <a href="${item.permalink}" target="_blank"><strong>${item.title}</strong></a></div>${trHtml}</td>
                            <td><span class="target-box"><a href="${item.target_url}" target="_blank">${item.target_name}</a></span></td>
                            <td><input type="checkbox" class="fsdm-redir-check" checked></td>
                            <td><button class="button sdm-add-btn">${fsdm_vars.strings.add}</button></td>
                        </tr>`);
                });
            }
        });
    });

    const addToQueue = (row) => {
        const main = row.find('.fsdm-main-check'), id = main.data('id'), title = main.data('title'), targetUrl = row.data('target-url'), redir = row.find('.fsdm-redir-check').is(':checked');
        if (!queue.find(x => x.id == id)) { queue.push({ id: id, title: title, redirect: redir.toString(), target_url: targetUrl }); }
        row.find('.fsdm-tr-check:checked').each(function () {
            let trId = $(this).data('id'), trTitle = $(this).data('title'), trTarget = $(this).data('target-url');
            if (!queue.find(x => x.id == trId)) { queue.push({ id: trId, title: trTitle, redirect: redir.toString(), target_url: trTarget }); }
        });
    }

    $(document).on('click', '.sdm-add-btn', function () {
        addToQueue($(this).closest('tr'));
        updateUI(); $(this).text(fsdm_vars.strings.added).prop('disabled', true).css('background', '#7ad03a');
    });

    $('#btn-add-bulk').click(function () {
        $('.fsdm-main-check:checked').each(function () { addToQueue($(this).closest('tr')); });
        updateUI(); alert(fsdm_vars.strings.selected_added);
    });

    $('#btn-del-all').click(function () {
        if (!queue.length || !confirm(fsdm_vars.strings.trash_confirm)) return;
        $.post(fsdm_vars.ajaxurl, { action: 'fsdm_process_delete', items: queue, security: fsdm_vars.nonce }, function () { location.reload(); });
    });
    $('#btn-clear').click(function () { queue = []; updateUI(); });
});
