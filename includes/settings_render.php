<?php
/**
 * HR Settings - shared HTML renderers.
 *
 * These helpers build the small fragments of the Settings page so that the same
 * markup is used for the initial server-side render (hr/settings.php) and for
 * the AJAX responses (hr/settings_api.php). Keeping the rendering in one place
 * means an update made through AJAX always looks identical to a page reload.
 */

/** Escapes and shortens a block of text for use inside a table cell. */
function settings_excerpt(?string $text, int $length = 90): string
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }

    return e(mb_strimwidth($text, 0, $length, '…'));
}

/** Small soft badge used for booleans / active state. */
function settings_flag(bool $on, string $onText, string $offText): string
{
    return $on
        ? '<span class="badge badge-soft bg-success">' . e($onText) . '</span>'
        : '<span class="badge badge-soft bg-secondary">' . e($offText) . '</span>';
}

/* -------------------------------------------------------------------------
 * Company profile card
 * ---------------------------------------------------------------------- */

function settings_company_card(?array $profile): string
{
    $name = trim((string) ($profile['company_name'] ?? ''));
    if ($name === '') {
        $name = 'Company name not set';
    }

    // A JS-safe record for the edit modal.
    $record = e(json_encode([
        'company_name'   => $profile['company_name'] ?? '',
        'address'        => $profile['address'] ?? '',
        'contact_number' => $profile['contact_number'] ?? '',
        'email'          => $profile['email'] ?? '',
        'website'        => $profile['website'] ?? '',
    ], JSON_UNESCAPED_UNICODE));

    $logo = upload_url($profile['logo_path'] ?? null);
    if ($logo !== null) {
        $logoHtml = '<img src="' . e($logo) . '" alt="Company logo" class="company-logo-img">';
    } else {
        $logoHtml = '<span class="company-logo-ph"><i class="bi bi-building"></i></span>';
    }

    $removeLogo = $logo !== null
        ? '<button type="button" class="btn btn-sm btn-outline-danger settings-delete"'
            . ' data-endpoint="company.removeLogo" data-label="the company logo"'
            . ' data-confirm-text="Remove the company logo?"><i class="bi bi-trash3 me-1"></i>Remove logo</button>'
        : '';

    $rows = [
        ['bi-telephone', 'Contact number', $profile['contact_number'] ?? ''],
        ['bi-envelope',  'Email address',  $profile['email'] ?? ''],
        ['bi-globe',     'Website',        $profile['website'] ?? ''],
        ['bi-geo-alt',   'Address',        $profile['address'] ?? ''],
    ];

    $infoHtml = '';
    foreach ($rows as [$icon, $label, $value]) {
        $value = trim((string) $value);
        $value = $value !== '' ? e($value) : '<span class="text-muted">Not provided</span>';
        $infoHtml .= '<div class="col-sm-6">'
            . '<div class="mini-stat text-start">'
            . '<div class="label mb-1"><i class="bi ' . $icon . ' me-1"></i>' . e($label) . '</div>'
            . '<div class="fw-semibold text-break">' . $value . '</div>'
            . '</div></div>';
    }

    return '<div class="d-flex flex-wrap align-items-center gap-3 mb-3">'
        . '<div class="company-logo">' . $logoHtml . '</div>'
        . '<div class="flex-grow-1 min-w-0">'
        . '<h5 class="mb-1 text-truncate">' . e($name) . '</h5>'
        . '<p class="text-muted mb-0 small">Company profile information shown across the HRM system.</p>'
        . '</div>'
        . '<div class="d-flex gap-2">'
        . $removeLogo
        . '<button type="button" class="btn btn-sm btn-brand settings-edit" data-bs-toggle="modal"'
        . ' data-bs-target="#companyModal" data-record=\'' . $record . '\'>'
        . '<i class="bi bi-pencil-square me-1"></i>Edit profile</button>'
        . '</div>'
        . '</div>'
        . '<div class="row g-3">' . $infoHtml . '</div>';
}

/* -------------------------------------------------------------------------
 * Leave policies
 * ---------------------------------------------------------------------- */

function settings_leave_rows(array $rows): string
{
    if (!$rows) {
        return '<tr><td colspan="7" class="text-center text-muted py-4">'
            . '<i class="bi bi-inbox fs-4 d-block mb-2"></i>No leave policies yet. Add your first policy.</td></tr>';
    }

    $html = '';
    foreach ($rows as $row) {
        $record = e(json_encode($row, JSON_UNESCAPED_UNICODE));
        $desc   = settings_excerpt($row['description']);

        $html .= '<tr>'
            . '<td><div class="fw-semibold">' . e($row['policy_name']) . '</div>'
            . ($desc !== '' ? '<div class="text-muted small">' . $desc . '</div>' : '')
            . '</td>'
            . '<td><span class="badge badge-soft bg-primary">' . e($row['leave_type']) . '</span></td>'
            . '<td class="text-center fw-semibold">' . (int) $row['total_days'] . '</td>'
            . '<td>' . ((int) $row['is_paid'] === 1
                ? '<span class="badge badge-soft bg-success">Paid</span>'
                : '<span class="badge badge-soft bg-warning">Unpaid</span>') . '</td>'
            . '<td>' . settings_flag((int) $row['carry_forward'] === 1, 'Yes', 'No') . '</td>'
            . '<td>' . settings_flag((int) $row['is_active'] === 1, 'Active', 'Inactive') . '</td>'
            . '<td class="text-end text-nowrap">'
            . '<button type="button" class="btn btn-sm btn-outline-primary settings-edit" data-bs-toggle="modal"'
            . ' data-bs-target="#leaveModal" data-record=\'' . $record . '\' title="Edit">'
            . '<i class="bi bi-pencil-square"></i></button> '
            . '<button type="button" class="btn btn-sm btn-outline-danger settings-delete"'
            . ' data-endpoint="leave.delete" data-id="' . (int) $row['id'] . '"'
            . ' data-label="' . e($row['policy_name']) . '" title="Delete">'
            . '<i class="bi bi-trash3"></i></button>'
            . '</td>'
            . '</tr>';
    }

    return $html;
}

/* -------------------------------------------------------------------------
 * Company policies
 * ---------------------------------------------------------------------- */

function settings_policy_rows(array $rows): string
{
    if (!$rows) {
        return '<tr><td colspan="5" class="text-center text-muted py-4">'
            . '<i class="bi bi-inbox fs-4 d-block mb-2"></i>No company policies yet.</td></tr>';
    }

    $html = '';
    foreach ($rows as $row) {
        $record = e(json_encode($row, JSON_UNESCAPED_UNICODE));
        $excerpt = settings_excerpt($row['content']);
        $category = trim((string) $row['category']);

        $html .= '<tr>'
            . '<td><div class="fw-semibold">' . e($row['title']) . '</div>'
            . ($excerpt !== '' ? '<div class="text-muted small">' . $excerpt . '</div>' : '')
            . '</td>'
            . '<td>' . ($category !== ''
                ? '<span class="badge badge-soft bg-primary">' . e($category) . '</span>'
                : '<span class="text-muted">--</span>') . '</td>'
            . '<td>' . e(format_date($row['effective_date'])) . '</td>'
            . '<td>' . settings_flag((int) $row['is_active'] === 1, 'Active', 'Inactive') . '</td>'
            . '<td class="text-end text-nowrap">'
            . '<button type="button" class="btn btn-sm btn-outline-secondary settings-view" data-bs-toggle="modal"'
            . ' data-bs-target="#policyViewModal" data-record=\'' . $record . '\' title="View">'
            . '<i class="bi bi-eye"></i></button> '
            . '<button type="button" class="btn btn-sm btn-outline-primary settings-edit" data-bs-toggle="modal"'
            . ' data-bs-target="#policyModal" data-record=\'' . $record . '\' title="Edit">'
            . '<i class="bi bi-pencil-square"></i></button> '
            . '<button type="button" class="btn btn-sm btn-outline-danger settings-delete"'
            . ' data-endpoint="policy.delete" data-id="' . (int) $row['id'] . '"'
            . ' data-label="' . e($row['title']) . '" title="Delete">'
            . '<i class="bi bi-trash3"></i></button>'
            . '</td>'
            . '</tr>';
    }

    return $html;
}

/* -------------------------------------------------------------------------
 * Departments & designations (simple name lists)
 * ---------------------------------------------------------------------- */

function settings_name_rows(array $rows, string $endpoint, string $emptyText): string
{
    if (!$rows) {
        return '<div class="text-center text-muted py-4">'
            . '<i class="bi bi-inbox fs-4 d-block mb-2"></i>' . e($emptyText) . '</div>';
    }

    $html = '<div class="list-group list-group-flush">';
    foreach ($rows as $row) {
        $record = e(json_encode($row, JSON_UNESCAPED_UNICODE));
        $html .= '<div class="list-group-item d-flex align-items-center justify-content-between px-0">'
            . '<span class="fw-semibold text-break">' . e($row['name']) . '</span>'
            . '<span class="text-nowrap">'
            . '<button type="button" class="btn btn-sm btn-outline-primary settings-edit" data-bs-toggle="modal"'
            . ' data-bs-target="#nameModal" data-record=\'' . $record . '\''
            . ' data-endpoint="' . e($endpoint) . '.save" data-modal-label="' . e(ucfirst($endpoint)) . '" title="Edit">'
            . '<i class="bi bi-pencil-square"></i></button> '
            . '<button type="button" class="btn btn-sm btn-outline-danger settings-delete"'
            . ' data-endpoint="' . e($endpoint) . '.delete" data-id="' . (int) $row['id'] . '"'
            . ' data-label="' . e($row['name']) . '" title="Delete">'
            . '<i class="bi bi-trash3"></i></button>'
            . '</span>'
            . '</div>';
    }

    return $html . '</div>';
}

/* -------------------------------------------------------------------------
 * Holidays
 * ---------------------------------------------------------------------- */

function settings_holiday_rows(array $rows): string
{
    if (!$rows) {
        return '<tr><td colspan="3" class="text-center text-muted py-4">'
            . '<i class="bi bi-inbox fs-4 d-block mb-2"></i>No holidays added yet.</td></tr>';
    }

    $html = '';
    foreach ($rows as $row) {
        $record  = e(json_encode($row, JSON_UNESCAPED_UNICODE));
        $excerpt = settings_excerpt($row['description']);

        $html .= '<tr>'
            . '<td class="fw-semibold text-nowrap">' . e(format_date($row['holiday_date'])) . '</td>'
            . '<td><div class="fw-semibold">' . e($row['title']) . '</div>'
            . ($excerpt !== '' ? '<div class="text-muted small">' . $excerpt . '</div>' : '')
            . '</td>'
            . '<td class="text-end text-nowrap">'
            . '<button type="button" class="btn btn-sm btn-outline-primary settings-edit" data-bs-toggle="modal"'
            . ' data-bs-target="#holidayModal" data-record=\'' . $record . '\' title="Edit">'
            . '<i class="bi bi-pencil-square"></i></button> '
            . '<button type="button" class="btn btn-sm btn-outline-danger settings-delete"'
            . ' data-endpoint="holiday.delete" data-id="' . (int) $row['id'] . '"'
            . ' data-label="' . e($row['title']) . '" title="Delete">'
            . '<i class="bi bi-trash3"></i></button>'
            . '</td>'
            . '</tr>';
    }

    return $html;
}
