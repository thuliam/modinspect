<?php
/** The shared parts of every Admin add / edit window (owner standard 2026-11-29); loaded by layouts/admin_header.php. */
if (!function_exists('mi_modal_open')) {
    /* Every add / edit window of Admin has one shape: a Bootstrap modal that is the form. Open, fields, then mi_modal_close(). Title and attributes come escaped. */
    function mi_modal_open(string $id, string $title, string $formAttrs): string {
        return '<div class="modal fade" id="' . $id . '" tabindex="-1" role="dialog" aria-labelledby="' . $id . '-title" aria-hidden="true"><div class="modal-dialog modal-lg" role="document"><form class="modal-content" method="post" ' . $formAttrs . '>'
            . '<div class="modal-header"><h2 class="modal-title h5" id="' . $id . '-title">' . $title . '</h2><button type="button" class="close" data-dismiss="modal" aria-label="' . htmlspecialchars(t('v.close')) . '"><span aria-hidden="true">&times;</span></button></div><div class="modal-body">';
    }

    function mi_modal_close(string $buttons): string {
        return '</div><div class="modal-footer">' . $buttons . '<button type="button" class="btn btn-outline-secondary" data-dismiss="modal">' . htmlspecialchars(t('v.cancel')) . '</button></div></form></div></div>';
    }

    /** the red mark after the label of a required field */
    function mi_req(): string { return ' <span class="text-danger" aria-hidden="true">*</span>'; }

    /** an example of what to type, as the placeholder attribute: shown in a new entry only (the edit script clears it) */
    function mi_eg(string $example): string { return ' placeholder="' . htmlspecialchars(t('ph.eg') . ' ' . $example) . '"'; }

    /** the button that opens a window; $label comes escaped */
    function mi_modal_button(string $id, string $label, string $class = 'btn btn-primary', string $icon = 'fa-plus'): string {
        return '<button type="button" class="' . $class . '" data-toggle="modal" data-target="#' . $id . '">' . ($icon !== '' ? '<i class="fas ' . $icon . ' mr-2"></i>' : '') . $label . '</button>';
    }
}
