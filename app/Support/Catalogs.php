<?php

declare(strict_types=1);

function certificate_catalog(): array
{
    return [
        'barangay_clearance' => [
            'label' => 'Barangay Clearance',
            'short_label' => 'Clearance',
            'fee_setting' => 'clearance_fee',
            'default_fee' => '50.00',
            'days' => 3,
            'icon' => 'bi-file-earmark-check',
            'color' => '#1f8a37',
        ],
        'certificate_of_residency' => [
            'label' => 'Certificate of Residency',
            'short_label' => 'Residency',
            'fee_setting' => 'residency_fee',
            'default_fee' => '50.00',
            'days' => 3,
            'icon' => 'bi-house-check',
            'color' => '#059669',
        ],
        'indigency_certificate' => [
            'label' => 'Indigency Certificate',
            'short_label' => 'Indigency',
            'fee_setting' => 'indigency_fee',
            'default_fee' => '0.00',
            'days' => 2,
            'icon' => 'bi-heart',
            'color' => '#db2777',
        ],
        'business_clearance' => [
            'label' => 'Business Clearance',
            'short_label' => 'Business',
            'fee_setting' => 'business_fee',
            'default_fee' => '200.00',
            'days' => 5,
            'icon' => 'bi-briefcase',
            'color' => '#ea580c',
        ],
        'good_moral_certificate' => [
            'label' => 'Good Moral Certificate',
            'short_label' => 'Good Moral',
            'fee_setting' => 'good_moral_fee',
            'default_fee' => '50.00',
            'days' => 3,
            'icon' => 'bi-award',
            'color' => '#7c3aed',
        ],
    ];
}

function certificate_options(): array
{
    $options = certificate_catalog();
    foreach ($options as &$option) {
        $option['fee'] = get_setting($option['fee_setting'], $option['default_fee']);
    }
    unset($option);

    return $options;
}

function cert_type_label(string $type): string
{
    return certificate_catalog()[$type]['label'] ?? ucwords(str_replace('_', ' ', $type));
}

function cert_type_short_label(string $type): string
{
    return certificate_catalog()[$type]['short_label'] ?? cert_type_label($type);
}

function cert_fee_amount(string $type): float
{
    $certificate = certificate_catalog()[$type] ?? null;
    if ($certificate === null) {
        return 0.0;
    }

    return (float) get_setting($certificate['fee_setting'], $certificate['default_fee']);
}

function cert_claim_message(string $type): string
{
    $fee = cert_fee_amount($type);
    if ($fee <= 0) {
        return 'Please bring a valid ID when claiming your document. No processing fee is required.';
    }

    return 'Pay the Treasurer after verification and before processing. Bring a valid ID when claiming your document.';
}

function issue_category_catalog(): array
{
    return [
        'road_damage' => ['label' => 'Road Damage', 'icon' => 'bi-cone-striped', 'color' => '#ea580c'],
        'garbage' => ['label' => 'Garbage Concerns', 'icon' => 'bi-trash', 'color' => '#059669'],
        'flooding' => ['label' => 'Flooding', 'icon' => 'bi-water', 'color' => '#0891b2'],
        'street_light' => ['label' => 'Street Light Problem', 'icon' => 'bi-lightbulb', 'color' => '#d97706'],
        'noise_complaint' => ['label' => 'Noise Complaint', 'icon' => 'bi-volume-up', 'color' => '#7c3aed'],
        'public_safety' => ['label' => 'Public Safety', 'icon' => 'bi-shield-exclamation', 'color' => '#dc2626'],
        'other' => ['label' => 'Other Concerns', 'icon' => 'bi-three-dots', 'color' => '#64748b'],
    ];
}

function issue_category_label(string $category): string
{
    return issue_category_catalog()[$category]['label'] ?? ucwords(str_replace('_', ' ', $category));
}

function generate_tracking(string $prefix = 'BC'): string
{
    $safePrefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $prefix) ?: 'BC');
    $availableLength = max(8, 20 - strlen($safePrefix) - 6);
    $randomPart = strtoupper(substr(bin2hex(random_bytes(8)), 0, $availableLength));

    return $safePrefix . '-' . date('Y') . '-' . $randomPart;
}

function status_label(string $status): string
{
    return match ($status) {
        'approved' => 'Ready for Release',
        'released' => 'Released',
        default => ucwords(str_replace('_', ' ', $status)),
    };
}

function status_badge(string $status): string
{
    $colors = [
        'pending' => 'warning',
        'processing' => 'info',
        'approved' => 'success',
        'rejected' => 'danger',
        'released' => 'secondary',
        'acknowledged' => 'info',
        'in_progress' => 'primary',
        'resolved' => 'success',
        'closed' => 'secondary',
    ];

    return '<span class="badge bg-' . ($colors[$status] ?? 'secondary') . '">' . h(status_label($status)) . '</span>';
}
