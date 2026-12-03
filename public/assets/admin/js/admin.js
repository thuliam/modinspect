(function ($) {
    'use strict';

    $('.js-sidebar-toggle').on('click', function () {
        $('body').toggleClass('mi-sidebar-collapsed');
    });

    $('[data-toggle="tooltip"]').tooltip();

    $('.js-table-filter').on('input', function () {
        var target = $(this).data('target');
        var needle = String($(this).val() || '').toLowerCase();
        $(target).find('tbody tr').each(function () {
            var haystack = String($(this).data('filter-row') || $(this).text()).toLowerCase();
            $(this).toggle(haystack.indexOf(needle) !== -1);
        });
    });

    var serverTables = [];
    var params = new URLSearchParams(window.location.search || '');
    $('.js-datatable-filters').each(function () {
        $(this).find('input,select').each(function () {
            var name = $(this).attr('name');
            if (name && params.has(name) && !$(this).val()) {
                $(this).val(params.get(name));
            }
        });
    });

    // texts for the chosen language come from the page (a JSON block written by admin_footer.php from app/Lang); English is the fallback
    var i18n = {};
    try { i18n = JSON.parse(document.getElementById('mi-i18n').textContent) || {}; } catch (e) { i18n = {}; }
    function tx(key, fallback) { return i18n[key] || fallback; }
    var dtLanguage = i18n.dt || undefined;

    $('.js-confirm-form').on('submit', function (event) {
        var message = $(this).data('confirm') || tx('continue', 'Continue?');
        if (!window.confirm(message)) event.preventDefault();
    });
    $(document).on('click', 'button[data-confirm]', function (event) {
        var message = $(this).data('confirm') || tx('continue', 'Continue?');
        if (!window.confirm(message)) event.preventDefault();
    });

    // LS-94 Q: a header box ticks every box of its list
    $(document).on('change', '.js-check-all', function () { $($(this).data('target')).prop('checked', this.checked); });

    function activeFilters($table) {
        var selector = $table.data('filters');
        var data = {};
        if (!selector) return data;
        $(selector).find('input,select').each(function () {
            var name = $(this).attr('name');
            if (!name) return;
            data[name] = $(this).val();
        });
        return data;
    }

    if ($.fn.DataTable) {
        // LS-96: a plain server-rendered table (e.g. the per-model review summary) gets DataTables sorting/search/paging
        $('.js-client-data-table').each(function () {
            if ($.fn.DataTable.isDataTable(this)) return;
            // an empty table shows DataTables' own emptyTable row (correct column count), not a hand-written colspan row
            var emptyText = $(this).data('empty-text');
            var language = emptyText ? $.extend(true, {}, dtLanguage || {}, { emptyTable: String(emptyText) }) : dtLanguage;
            $(this).DataTable({
                pageLength: parseInt($(this).data('page-length') || 25, 10),
                lengthMenu: [10, 25, 50, 100],
                language: language,
                autoWidth: false,
                order: []
            });
        });
        $('.js-server-data-table').each(function () {
            var $table = $(this);
            if ($.fn.DataTable.isDataTable(this)) return;
            var instance = $table.DataTable({
                pageLength: parseInt($table.data('page-length') || 25, 10),
                lengthMenu: [10, 25, 50, 100],
                language: dtLanguage,
                autoWidth: false,
                processing: true,
                serverSide: true,
                order: [],
                ajax: {
                    url: $table.data('source-url'),
                    type: 'GET',
                    // Official DataTables uses a returned object INSTEAD of its own request params,
                    // so extend `d` (draw/start/length/search/order) and return that. The server does
                    // not read `columns`, so drop it to keep the query string short.
                    data: function (d) {
                        delete d.columns;
                        return $.extend(d, activeFilters($table));
                    }
                }
            });
            serverTables.push({ table: $table, instance: instance });
            // LS-91: the checkbox in the header ticks every row of this page that can be decided; a redraw starts unticked
            $table.on('change', '.js-select-page', function () {
                $table.find('.js-pick-row').prop('checked', this.checked);
            });
            instance.on('draw', function () { $table.find('.js-select-page').prop('checked', false); });
        });

        // LS-90: send the ids of the ticked rows with the bulk form (the server shows them again before anything is saved)
        $('.js-bulk-review').on('submit', function (event) {
            var form = $(this);
            var ids = [];
            serverTables.forEach(function (item) {
                if (!item.table.is(form.data('table'))) return;
                item.table.find('.js-pick-row:checked').each(function () {
                    ids.push($(this).data('observation-id'));
                });
            });
            form.find('[name=ids]').val(ids.join(','));
            if (!ids.length) {
                event.preventDefault();
                window.alert(form.data('empty'));
            }
        });

        function redrawServerTable(item) {
            // draw() resets paging to the first page by default (resetPaging = true).
            item.instance.draw();
        }

        $('.js-datatable-filters').on('submit', function (event) {
            event.preventDefault();
            var selector = $(this).data('target');
            serverTables.forEach(function (item) {
                if (!selector || item.table.is(selector)) {
                    redrawServerTable(item);
                }
            });
        });
        $('.js-datatable-filters').on('change', 'select,input', function () {
            $(this).closest('form').trigger('submit');
        });
    }

    // LS-93 B3: on the review detail page a physical key presses the button marked with it (the key code, so a Thai keyboard layout works too); one decision per page load
    var $reviewKeys = $('[data-review-key]');
    if ($reviewKeys.length) {
        $(document).on('keydown', function (event) {
            var e = event.originalEvent;
            if (e.repeat || e.ctrlKey || e.metaKey || e.altKey || e.shiftKey || $('.modal.show').length || $(event.target).closest('input,textarea,select,[contenteditable],.select2-container').length) return;
            var $hit = $reviewKeys.filter('[data-review-key="' + e.code + '"]');
            if (!$hit.length) return;
            event.preventDefault();
            $hit[0].click();
        });
        $('.js-review-decision').on('submit', function (event) {
            if ($(this).data('sent')) { event.preventDefault(); return; }
            $(this).data('sent', true);
        });
    }

    // Picture fields: the Dropify library draws the drop area. A field with data-needs makes the fields marked data-needed there required once a file is in.
    if ($.fn.dropify) {
        $('.dropify').dropify(i18n.drop || {})
            .on('change dropify.afterClear', function () {
                var needs = $(this).data('needs');
                if (needs) { $(needs).find('[data-needed]').prop('required', this.files.length > 0); }
            });
    }

    // Lightbox2 opens a thumbnail large (a[data-lightbox]); titles are shown as plain text.
    if (window.lightbox) { window.lightbox.option({ sanitizeTitle: true, albumLabel: tx('photo_of', 'Image %1 of %2') }); }

    // A chosen picture fills in its credit (shown on the public page), so an upload is not stopped by two empty boxes; the editor can change both.
    $(document).on('change dropify.afterClear', 'input[type=file]', function () {
        var chosen = this.files.length > 0;
        $(this).closest('form').find('[data-autofill]').each(function () {
            var $field = $(this), text = $field.data('autofill');
            if (chosen && $field.val() === '') { $field.val(text); } else if (!chosen && $field.val() === text) { $field.val(''); }
        });
    });
    $(document).on('change', 'input[name=source_url]', function () {   // with a source address, its site is the source
        var $name = $(this).closest('form').find('[name=source_name][data-autofill]');
        var host = (this.value.match(/^https?:\/\/(?:www\.)?([^\/?#:]+)/i) || [])[1];
        if (host && ($name.val() === '' || $name.val() === $name.data('autofill'))) { $name.val(host); }
    });

    // One standard for every edit window: the fields take the saved record (keys are field names), so a list shows what is stored, not "choose".
    // labels = text for a saved value that the list does not offer (an inactive product, for example); an empty record means a new entry.
    function fillWindow($form, record, labels) {
        $form[0].reset();
        $form.find('input.dropify').each(function () {
            var drop = $(this).data('dropify');
            if (drop) { drop.resetPreview(); drop.clearElement(); }
        });
        $form.find('[data-needed]').prop('required', false);
        $form.find('option[data-saved]').remove();
        $.each(record, function (name, value) {
            var $field = $form.find('[name="' + name + '"]').filter(function () { return !$(this).closest('fieldset:disabled').length; });
            if ($field.is(':checkbox')) { $field.prop('checked', String(value) === '1'); return; }
            if ($field.is('select') && value && !$field.find('option').filter(function () { return this.value === String(value); }).length) {
                $(new Option((labels || {})[name] || value, value)).attr('data-saved', '').appendTo($field);
            }
            $field.val(value === null || value === undefined ? '' : String(value));
        });
        $form.find('select').trigger('change');   // Select2 redraws only when told
        $form.closest('.modal').modal('show');
    }

    function productTexts(title, subtitle, submit) {
        $('#product-form-title').text(title);
        $('#product-form-subtitle').text(subtitle);
        $('#product-form-submit-label').empty().append('<i class="fas fa-save mr-2"></i>').append(document.createTextNode(submit));
    }

    // The product window: the spec block of the chosen category, its required fields, and a preview of the names with warnings about double entries.
    var $product = $('#product-form');
    function showSpec(slug) {
        var found = false;
        $product.find('fieldset.js-spec').each(function () {
            var on = $(this).data('category') === slug;
            found = found || on;
            $(this).toggleClass('d-none', !on).prop('disabled', !on);
        });
        $('#product-spec-none').toggleClass('d-none', found);
        var ram = slug === 'ram';
        $('#product-model').prop('required', !ram);
        $('.js-model-mark').toggleClass('d-none', ram);
        $('.js-ram-help').toggleClass('d-none', !ram);
    }
    // a new model must state every required spec; an older one only has to keep what it already states
    function applyRequired(isNew) {
        var generic = $product.find('[name=brand_id] option:selected').is('[data-generic]');
        $product.find('[data-required]').each(function () {
            var optional = generic && this.name === 'spec[kit_modules]';
            if ($(this).data('had') === undefined || isNew) { $(this).data('had', !isNew && $(this).val() !== ''); }
            $(this).prop('required', !optional && (isNew || $(this).data('had')));
        });
    }
    function categorySlug() { return $product.find('[name=category_id] option:selected').data('slug') || ''; }
    // #product-alerts: why a save was refused. #product-preview-alerts: what the live check says about the fields as they are now.
    function alerts(list, box) {
        var $box = $(box || '#product-alerts').empty();
        $.each(list, function (i, item) { $('<div class="alert d-block py-2"></div>').addClass('alert-' + item[0]).text(item[1]).appendTo($box); });
    }
    function openProduct(record, labels, slug) {
        $product.find('[data-required]').removeData('had');
        showSpec(slug);
        alerts([]);
        alerts([], '#product-preview-alerts');
        $('#product-linked').addClass('d-none');
        $('#product-tab-main-link').tab('show');
        var $more = $('#product-pictures-link'), saved = parseInt(record.id, 10) || 0;
        $('#product-pictures-more').toggleClass('d-none', !saved);
        $more.attr('href', saved ? $more.data('base') + saved + '/pictures' : '#');
        var spec = {};
        $product.find('fieldset.js-spec:not(:disabled) [name^="spec["]').each(function () {
            var column = this.name.replace(/^spec\[([a-z0-9_]+)\].*$/, '$1');
            if (record[column] !== undefined && this.type !== 'checkbox') { spec[this.name] = record[column]; }
        });
        fillWindow($product, $.extend({}, record, spec), labels);
        $product.find('fieldset.js-spec:not(:disabled) [data-multi]').each(function () {   // a list stored as "AM4;AM5": tick its boxes, add a box for a value not offered
            var $group = $(this), column = $group.data('multi');
            $.each(String(record[column] || '').split(/[;,\/]+/), function (i, value) {
                value = $.trim(value);
                if (!value) { return; }
                var $box = $group.find('input').filter(function () { return this.value.toUpperCase() === value.toUpperCase(); });
                if (!$box.length) {
                    var $copy = $group.find('.custom-control').first().clone().attr('data-added', ''), id = 'spec-extra-' + i;
                    $copy.find('input').attr({ id: id, value: value });
                    $copy.find('label').attr('for', id).text(value);
                    $box = $copy.appendTo($group).find('input');
                }
                $box.prop('checked', true);
            });
        });
        applyRequired(!record.id);
    }

    $(document).on('click', '.js-product-edit', function () {
        var data = $(this).data('product') || {};
        $('#product-current-picture').empty().append($(this).closest('tr').find('.js-thumb').contents().clone());
        $('#product-current-picture a[data-lightbox]').attr('data-lightbox', 'p-current');   // not one gallery with the row it was copied from
        $('#product-current-picture-row').removeClass('d-none');
        productTexts(tx('edit_product', 'Edit Product'), tx('edit_product_sub', 'Update the canonical Product Master record without changing market observations.'), tx('save_changes', 'Save Changes'));
        $product.find('[data-added]').remove();
        openProduct($.extend({}, data, { product_id: data.id }), { category_id: data.category, brand_id: data.brand }, data.category_slug);
        var listings = Number(data.approved_count || 0) + Number(data.pending_count || 0);
        if (listings) { $('#product-linked').text($('#product-linked').data('text').replace('{n}', listings)).removeClass('d-none'); }
    });

    $('.js-product-new').on('click', function () {
        $('#product-current-picture-row').addClass('d-none');
        productTexts(tx('add_product', 'Add Product'), tx('add_product_sub', 'Create a canonical Product Master record for resolver and price workflows.'), tx('save_product', 'Save Product'));
        $product.find('[data-added]').remove();
        openProduct({ product_id: '' }, {}, '');
    });

    $product.on('change', '[name=category_id]', function () { showSpec(categorySlug()); applyRequired(!$product.find('[name=product_id]').val()); });
    $product.on('change', '[name=brand_id]', function () { applyRequired(!$product.find('[name=product_id]').val()); });
    if ($product.length) {   // a required box on a tab that is not shown would stop the save without a word: open its tab
        $product[0].addEventListener('invalid', function (event) {
            var pane = $(event.target).closest('.tab-pane').attr('id');
            if (pane) { $('#' + pane + '-link').tab('show'); }
        }, true);
    }
    var previewTimer = null;
    $product.on('change input', '[name=category_id], [name=brand_id], [name=model_name], [name=full_name], [name=slug], [name^="spec["]', function () {
        window.clearTimeout(previewTimer);
        previewTimer = window.setTimeout(function () {
            if (!categorySlug() || !$product.find('[name=brand_id]').val()) { return; }
            var query = $product.find(':input').not('[name=_token], [type=file]').serialize();
            $.getJSON($product.data('preview-url'), query).done(function (res) {
                var isNew = !$product.find('[name=product_id]').val();
                $.each({ full_name: res.names.full, slug: res.names.slug, spec_summary: res.names.summary }, function (name, value) {
                    var $field = $product.find('[name=' + name + ']');
                    if (isNew || $field.val() === '') { $field.attr('placeholder', value ? tx('will_be', 'Will be:') + ' ' + value : ''); }
                });
                var list = $.map(res.problems, function (text) { return [['danger', text]]; });
                if (res.duplicates.length) { list.push(['warning', tx('duplicate', 'A model with this name exists:') + ' ' + res.duplicates.join(', ')]); }
                if (res.similar.length) { list.push(['info', tx('similar', 'Same brand and specs:') + ' ' + res.similar.join(', ')]); }
                alerts(list, '#product-preview-alerts');
            });
        }, 450);
    });
    var $old = $('#product-old');
    if ($old.length) {   // a refused save comes back with what was typed
        var record = $old.data('record'), editing = !!record.product_id;
        productTexts(editing ? tx('edit_product', 'Edit Product') : tx('add_product', 'Add Product'), '', editing ? tx('save_changes', 'Save Changes') : tx('save_product', 'Save Product'));
        var slug = $product.find('[name=category_id] option[value="' + parseInt(record.category_id, 10) + '"]').data('slug') || '';
        openProduct($.extend({ id: record.product_id }, record), {}, slug);
        alerts($.map($old.data('errors'), function (text) { return [['danger', text]]; }));
    }
    $(document).on('click', '.js-alias-edit', function () {
        var data = $(this).data('alias') || {};
        $('#alias-form-title').text(tx('edit_alias', 'Edit Alias'));
        fillWindow($('#alias-form'), $.extend({}, data, { alias_id: data.id }), { product_id: data.full_name });
    });

    $('.js-alias-new').on('click', function () {
        $('#alias-form-title').text(tx('add_alias', 'Add Alias'));
        fillWindow($('#alias-form'), { alias_id: '' });
    });

    $(document).on('click', '.js-article-edit', function () {
        var data = $(this).data('article') || {};
        $('#article-form-title').text(tx('edit_article', 'Edit Article'));
        fillWindow($('#article-form'), $.extend({}, data, { article_id: data.id }));
    });

    $('.js-article-new').on('click', function () {
        $('#article-form-title').text(tx('add_article', 'Add Article'));
        fillWindow($('#article-form'), { article_id: '' });
    });

    $('[data-show-on-load]').closest('.modal').modal('show');   // the alias import check comes back with its result inside the window
})(jQuery);
