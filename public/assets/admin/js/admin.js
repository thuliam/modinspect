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
        $('.js-server-data-table').each(function () {
            var $table = $(this);
            if ($.fn.DataTable.isDataTable(this)) return;
            var instance = $table.DataTable({
                // LS-90: DataTables Select, only on a table that has a bulk form; LS-91: ticked through the checkbox column
                select: $table.data('bulk-form') ? { style: 'multi', selector: 'td.select-checkbox' } : false,
                createdRow: function (row) {
                    if ($(row).find('[data-observation-id]').length) $(row).children('td').first().addClass('select-checkbox');
                },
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
                var rows = instance.rows(function (i, data, node) { return $(node).children('td.select-checkbox').length > 0; }, { page: 'current' });
                if (this.checked) { rows.select(); } else { rows.deselect(); }
            });
            instance.on('draw', function () { $table.find('.js-select-page').prop('checked', false); });
        });

        // LS-90: send the ids of the selected rows with the bulk form (the server shows them again before anything is saved)
        $('.js-bulk-review').on('submit', function (event) {
            var form = $(this);
            var ids = [];
            serverTables.forEach(function (item) {
                if (!item.table.is(form.data('table'))) return;
                item.instance.rows({ selected: true }).nodes().to$().find('[data-observation-id]').each(function () {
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

    function showProductForm() {
        var panel = $('#product-form-panel');
        if (panel.length && $.fn.collapse) {
            panel.collapse('show');
        } else {
            panel.show();
        }
        $('.js-product-new').attr('aria-expanded', 'true');
    }

    function hideProductForm() {
        var panel = $('#product-form-panel');
        if (panel.length && $.fn.collapse) {
            panel.collapse('hide');
        } else {
            panel.hide();
        }
        $('.js-product-new').attr('aria-expanded', 'false');
    }

    $(document).on('click', '.js-product-edit', function () {
        var data = $(this).data('product') || {};
        var form = $('#product-form');
        form.find('[name=product_id]').val(data.id || '');
        form.find('[name=category_id]').val(data.category_id || '');
        form.find('[name=brand_id]').val(data.brand_id || '');
        form.find('[name=model_name]').val(data.model_name || '');
        form.find('[name=slug]').val(data.slug || '');
        form.find('[name=full_name]').val(data.full_name || '');
        form.find('[name=generation]').val(data.generation || '');
        form.find('[name=spec_summary]').val(data.spec_summary || '');
        form.find('[name=image_path]').val(data.image_path || '');
        form.find('[name=is_active]').prop('checked', String(data.is_active) === '1');
        $('#product-form-title').text(tx('edit_product', 'Edit Product'));
        $('#product-form-subtitle').text(tx('edit_product_sub', 'Update the canonical Product Master record without changing market observations.'));
        $('#product-form-submit-label').empty().append('<i class="fas fa-save mr-2"></i>').append(document.createTextNode(tx('save_changes', 'Save Changes')));
        showProductForm();
        $('html, body').animate({ scrollTop: form.offset().top - 90 }, 200);
    });

    $('.js-product-new').on('click', function () {
        var form = $('#product-form');
        form[0].reset();
        form.find('[name=product_id]').val('');
        form.find('[name=is_active]').prop('checked', true);
        $('#product-form-title').text(tx('add_product', 'Add Product'));
        $('#product-form-subtitle').text(tx('add_product_sub', 'Create a canonical Product Master record for resolver and price workflows.'));
        $('#product-form-submit-label').empty().append('<i class="fas fa-save mr-2"></i>').append(document.createTextNode(tx('save_product', 'Save Product')));
        showProductForm();
        setTimeout(function () { form.find('[name=category_id]').trigger('focus'); }, 150);
    });

    $('.js-product-form-close').on('click', function () {
        hideProductForm();
    });

    $(document).on('click', '.js-alias-edit', function () {
        var data = $(this).data('alias') || {};
        var form = $('#alias-form');
        form.find('[name=alias_id]').val(data.id || '');
        form.find('[name=product_id]').val(data.product_id || '');
        form.find('[name=alias_text]').val(data.alias_text || '');
        form.find('[name=source_note]').val(data.source_note || '');
        form.find('[name=confidence]').val(data.confidence || 100);
        $('#alias-form-title').text(tx('edit_alias', 'Edit Alias'));
        $('html, body').animate({ scrollTop: form.offset().top - 90 }, 200);
    });

    $('.js-alias-new').on('click', function () {
        var form = $('#alias-form');
        form[0].reset();
        form.find('[name=alias_id]').val('');
        form.find('[name=confidence]').val(100);
        $('#alias-form-title').text(tx('add_alias', 'Add Alias'));
    });

    $(document).on('click', '.js-article-edit', function () {
        var data = $(this).data('article') || {};
        var form = $('#article-form');
        form.find('[name=article_id]').val(data.id || '');
        form.find('[name=title]').val(data.title || '');
        form.find('[name=slug]').val(data.slug || '');
        form.find('[name=excerpt]').val(data.excerpt || '');
        form.find('[name=body]').val(data.body || '');
        form.find('[name=status]').val(data.status || 'draft');
        form.find('[name=category]').val(data.category || '');
        $('#article-form-title').text(tx('edit_article', 'Edit Article'));
        $('html, body').animate({ scrollTop: form.offset().top - 90 }, 200);
    });

    $('.js-article-new').on('click', function () {
        var form = $('#article-form');
        form[0].reset();
        form.find('[name=article_id]').val('');
        $('#article-form-title').text(tx('add_article', 'Add Article'));
    });
})(jQuery);
