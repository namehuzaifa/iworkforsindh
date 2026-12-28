{{-- CSS of the booking tables (candidate's and counselor's): a booking's buttons are on a line of their own under it. --}}
<style>
    .cb-list table tbody tr:hover { box-shadow: 0 1px 0 0 var(--gray-100); }
    .cb-list table tbody tr:has(+ tr.cb-actions), .cb-list table tbody tr:has(+ tr.cb-actions):hover { box-shadow: none; }
    .cb-list table tbody tr.cb-actions td { padding-top: 4px; white-space: normal; }
    .cb-line { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 8px; }
    /* the site's table CSS turns every button of a hovered row blue: keep each button's own colour */
    .cb-list table tbody tr:hover .btn.btn-outline-danger { color: var(--danger-500) !important; background-color: transparent !important; }
    .cb-list table tbody tr:hover .btn.btn-outline-danger:hover { background-color: var(--danger-50) !important; }
    .cb-list table tbody tr:hover .btn.btn-outline-success { color: var(--warning-500) !important; background-color: transparent !important; }
    .cb-list table tbody tr:hover .btn.btn-outline-success:hover { background-color: var(--warning-50) !important; }
    .cb-list table tbody tr:hover .btn.btn-outline-primary { color: var(--primary-500) !important; background-color: transparent !important; }
    .cb-list table tbody tr:hover .btn.btn-outline-primary:hover { background-color: var(--primary-50) !important; }
    @media (max-width: 767px) {
        .cb-list table tbody tr td { padding-left: 12px; padding-right: 12px; }
        .cb-list table tbody tr.cb-actions td > * { max-width: calc(100vw - 50px); }
    }
</style>
