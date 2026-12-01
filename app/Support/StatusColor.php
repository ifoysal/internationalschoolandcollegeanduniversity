<?php

namespace App\Support;

/**
 * Canonical status → Bootstrap color resolution for badges.
 *
 * Only unambiguous lifecycle/workflow statuses live here. Domain-specific
 * statuses that legitimately differ (e.g. `open` = success for academic
 * years but danger for complaints, `issued` = info for loans but success
 * for documents) are intentionally absent — pass an explicit color to
 * <x-status-badge> for those.
 */
class StatusColor
{
    private const COLORS = [
        // lifecycle
        'active' => 'success',
        'inactive' => 'secondary',
        'enabled' => 'success',
        'disabled' => 'secondary',
        'published' => 'success',
        'draft' => 'warning',
        'scheduled' => 'info',
        'cancelled' => 'danger',
        'canceled' => 'danger',
        'archived' => 'dark',
        'closed' => 'secondary',
        'retired' => 'secondary',
        // workflow
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'submitted' => 'info',
        'under_review' => 'warning',
        'in_progress' => 'warning',
        'resolved' => 'success',
        'completed' => 'success',
        // finance / documents
        'paid' => 'success',
        'unpaid' => 'danger',
        'partial' => 'warning',
        'posted' => 'success',
        'received' => 'success',
        // academic
        'applicant' => 'info',
        'registered' => 'success',
        'waitlisted' => 'warning',
        'enrolled' => 'success',
        'graduated' => 'primary',
        'suspended' => 'warning',
        'withdrawn' => 'secondary',
        'transferred' => 'dark',
        // attendance / inventory
        'present' => 'success',
        'absent' => 'danger',
        'available' => 'success',
        'issued' => 'info',
        'returned' => 'success',
        'in_use' => 'info',
        'maintenance' => 'warning',
        'lost' => 'danger',
        'damaged' => 'danger',
        // messaging
        'new' => 'primary',
        'read' => 'success',
        'replied' => 'success',
    ];

    public static function for(?string $status, string $fallback = 'secondary'): string
    {
        $key = strtolower(str_replace([' ', '-'], '_', trim((string) $status)));

        return self::COLORS[$key] ?? $fallback;
    }
}
