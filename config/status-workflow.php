<?php

const CH_STATUS_PENDING = 'PENDING';
const CH_STATUS_UNDER_REVIEW = 'UNDER REVIEW';
const CH_STATUS_INTERVIEW = 'INTERVIEW';
const CH_STATUS_ACCEPTED = 'ACCEPTED';
const CH_STATUS_REJECTED = 'REJECTED';

function normalize_application_status(string $status): string {
    return [
        'Pending' => CH_STATUS_PENDING,
        'Under review' => CH_STATUS_UNDER_REVIEW,
        'Under interview' => CH_STATUS_INTERVIEW,
        'Interview' => CH_STATUS_INTERVIEW,
        'Approved' => CH_STATUS_ACCEPTED,
        'Accepted' => CH_STATUS_ACCEPTED,
        'Declined' => CH_STATUS_REJECTED,
        'Rejected' => CH_STATUS_REJECTED,
        'Changes requested' => CH_STATUS_UNDER_REVIEW,
        'PENDING' => CH_STATUS_PENDING,
        'UNDER REVIEW' => CH_STATUS_UNDER_REVIEW,
        'INTERVIEW' => CH_STATUS_INTERVIEW,
        'ACCEPTED' => CH_STATUS_ACCEPTED,
        'REJECTED' => CH_STATUS_REJECTED,
    ][trim($status)] ?? CH_STATUS_PENDING;
}

function application_status_class(string $status): string {
    return [
        CH_STATUS_PENDING => 'pending',
        CH_STATUS_UNDER_REVIEW => 'under-review',
        CH_STATUS_INTERVIEW => 'interview',
        CH_STATUS_ACCEPTED => 'accepted',
        CH_STATUS_REJECTED => 'rejected',
    ][normalize_application_status($status)] ?? 'pending';
}

function application_status_transition_allowed(string $current, string $action): bool {
    $current = normalize_application_status($current);
    $allowed = [
        'under_review' => [CH_STATUS_PENDING, CH_STATUS_UNDER_REVIEW],
        'interview' => [CH_STATUS_PENDING, CH_STATUS_UNDER_REVIEW, CH_STATUS_INTERVIEW],
        'approve' => [CH_STATUS_UNDER_REVIEW, CH_STATUS_INTERVIEW],
        'decline' => [CH_STATUS_PENDING, CH_STATUS_UNDER_REVIEW, CH_STATUS_INTERVIEW],
        'request_changes' => [CH_STATUS_PENDING, CH_STATUS_UNDER_REVIEW, CH_STATUS_INTERVIEW],
        'message' => [CH_STATUS_PENDING, CH_STATUS_UNDER_REVIEW, CH_STATUS_INTERVIEW, CH_STATUS_ACCEPTED, CH_STATUS_REJECTED],
        'resubmit' => [CH_STATUS_UNDER_REVIEW],
    ];
    return in_array($current, $allowed[$action] ?? [], true);
}
