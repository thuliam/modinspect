/* LS-18 (owner request): every dropdown on the public site and in Admin uses Select2 4.0.13 (self-hosted, admin/vendor/select2).
   Glue only: one place for both layouts. A select keeps working without scripts (Select2 enhances the real <select>, the form posts it as before).
   Opt out with data-native (or a .js-select2-manual select that a page initialises itself, e.g. Compare); DataTables' own "show N rows" stays native.
   Long lists get a search box, short ones (8 options or fewer) do not. data-width="auto" keeps an inline control narrow.
   data-combo makes it a combo box (suggestions + any typed text, search box always shown); data-placeholder and data-allow-clear need an empty first <option>. */
jQuery(function ($) {
    if (!$.fn.select2) { return; }
    window.miSelect2Options = function ($s, extra) {
        var $modal = $s.closest('.modal');
        var tags = $s.is('[data-combo]');   // suggestions plus any typed text (search boxes, free values); the typed text is submitted as the value
        return $.extend({
            language: document.documentElement.lang === 'en' ? 'en' : 'th',   // Select2 ships English built in; Thai comes from th.js
            width: $s.data('width') || '100%',
            minimumResultsForSearch: (tags || $s.find('option').length > 8) ? 0 : Infinity,
            tags: tags,
            placeholder: $s.data('placeholder') || undefined,
            allowClear: $s.is('[data-allow-clear]'),
            dropdownParent: $modal.length ? $modal : $(document.body)
        }, extra || {});
    };
    window.miSelectInit = function (ctx) {
        $(ctx || document).find('select').not('[data-native], .js-select2-manual, .dataTables_length select, .select2-hidden-accessible').each(function () {
            var $s = $(this);
            $s.select2(window.miSelect2Options($s));
        });
    };
    window.miSelectInit(document);

    /* A <label> passes a click on to its control. For an enhanced select that is the hidden native one, so its own list opened over Select2. */
    $(document).on('click', 'label', function (e) { if ($(this.control).hasClass('select2-hidden-accessible')) { e.preventDefault(); } });

    /* LS-16 / LS-21: a sort or filter control marked data-autosubmit applies at once (the form still has a submit button when scripts are off).
       Here, not in site.js, so it works in Admin too. */
    $('[data-autosubmit]').on('change', function () { this.form.submit(); });
});
