<?php
require_once __DIR__ . '/general_thorough_examination_mapper.php';

function sling_clamp_general_readiness(array $inspection, array $rows, string $number, string $issuedAt, string $expiry, array $attachments = [], bool $requireEvidence = false, int $minimumEvidenceFiles = 0): array
{
    return general_thorough_examination_readiness($inspection, $rows, $number, $issuedAt, $expiry, $attachments, $requireEvidence, $minimumEvidenceFiles);
}

function sling_clamp_general_validate(array $inspection, array $rows, string $number, string $issuedAt, string $expiry, array $attachments = [], bool $requireEvidence = false, int $minimumEvidenceFiles = 0): void
{
    $result = sling_clamp_general_readiness($inspection, $rows, $number, $issuedAt, $expiry, $attachments, $requireEvidence, $minimumEvidenceFiles);
    if (!$result['ready']) throw new CertificateIssueException('Certificate cannot be issued. Complete the listed fields.', 422, $result);
}

function sling_clamp_general_payload(array $inspection, array $rows, string $number, int $revision, string $verifyUrl, string $issuedAt, string $expiry): array
{
    $payload = general_thorough_examination_payload($inspection, $rows, $number, $revision, $verifyUrl, $issuedAt, $expiry);
    $payload['layout_profile'] = 'sling_clamp_general';
    $payload['category_name'] = (string) ($inspection['category_name'] ?? '');
    $payload['field_rows'] = [];
    foreach ($rows as $row) {
        $key = (string) ($row['field_key'] ?? '');
        if (in_array($key, ['client_name','inspector_name','inspector_qualification','authenticator_name','authenticator_qualification','next_due_date','inspection_date'], true)) continue;
        $payload['field_rows'][] = ['label' => (string) ($row['label'] ?? ucwords(str_replace('_', ' ', $key))), 'value' => (string) ($row['value_text'] ?? '')];
    }
    return $payload;
}
