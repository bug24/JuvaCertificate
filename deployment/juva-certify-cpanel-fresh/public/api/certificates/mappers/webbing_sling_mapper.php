<?php
require_once __DIR__ . '/flat_webbing_sling_mapper.php';

function webbing_sling_items(array $items): array
{
    $grouped = [];
    foreach ($items as $item) {
        if ((string) ($item['section_key'] ?? '') !== 'webbing_sling_items') continue;
        $index = (int) ($item['row_index'] ?? 0);
        $grouped[$index][(string) ($item['column_key'] ?? '')] = trim((string) ($item['value_text'] ?? ''));
    }
    ksort($grouped);
    return array_values(array_filter($grouped, static function (array $row): bool {
        foreach ($row as $value) if (trim((string) $value) !== '') return true;
        return false;
    }));
}

function webbing_sling_readiness(array $inspection, array $rows, array $items, string $number, string $issuedAt, string $expiry, array $attachments = [], bool $requireEvidence = false, int $minimumEvidenceFiles = 0): array
{
    $result = flat_webbing_sling_readiness($inspection, $rows, $number, $issuedAt, $expiry, $attachments, $requireEvidence, $minimumEvidenceFiles);
    $list = webbing_sling_items($items);
    if (!$list) $result['missing_fields'][] = flat_webbing_sling_blocker('section','webbing_sling_items','Webbing Sling Equipment Register','Inspection fields','Add at least one registered sling.');
    if (count($list) > 4) $result['validation_errors']['webbing_sling_items'] = 'A certificate can include up to four webbing slings.';
    foreach ($list as $index => $item) {
        foreach (['equipment_id'=>'Registered Equipment','description'=>'Description','identification_number'=>'Identification Number'] as $key=>$label) {
            if (trim((string) ($item[$key] ?? '')) === '') $result['missing_fields'][] = flat_webbing_sling_blocker('item','webbing_sling_items.'.($index+1).'.'.$key,'Item '.($index+1).' - '.$label,'Webbing Sling Equipment Register','No value has been saved.');
        }
    }
    $result['blocking_items'] = [];
    foreach ($result['missing_fields'] as $missing) $result['blocking_items'][] = flat_webbing_sling_blocker((string)($missing['type']??'field'),(string)($missing['key']??''),(string)($missing['label']??''),(string)($missing['section']??'Inspection fields'),(string)($missing['reason']??'No value has been saved.'));
    foreach ($result['validation_errors'] as $key=>$reason) $result['blocking_items'][] = flat_webbing_sling_blocker('validation',(string)$key,ucwords(str_replace('_',' ',(string)$key)),'Inspection fields',(string)$reason);
    if (isset($result['validation_errors']['webbing_sling_items'])) $result['blocking_items'][] = flat_webbing_sling_blocker('validation','webbing_sling_items','Webbing Sling Equipment Register','Inspection fields',$result['validation_errors']['webbing_sling_items']);
    $result['ready'] = empty($result['blocking_items']);
    $result['missing_sections'] = empty($list) ? ['webbing_sling_items'] : [];
    return $result;
}

function webbing_sling_validate(array $inspection, array $rows, array $items, string $number, string $issuedAt, string $expiry, array $attachments = [], bool $requireEvidence = false, int $minimumEvidenceFiles = 0): void
{
    $result = webbing_sling_readiness($inspection,$rows,$items,$number,$issuedAt,$expiry,$attachments,$requireEvidence,$minimumEvidenceFiles);
    if (!$result['ready']) throw new CertificateIssueException('Webbing Sling certificate cannot be issued. Complete the listed fields.',422,$result);
}

function webbing_sling_payload(array $inspection, array $rows, array $items, string $number, int $revision, string $verifyUrl, string $issuedAt, string $expiry): array
{
    $payload = flat_webbing_sling_payload($inspection,$rows,$number,$revision,$verifyUrl,$issuedAt,$expiry);
    $payload['layout_profile'] = 'webbing_sling';
    $payload['equipment_name'] = 'WEBBING SLING';
    $payload['items'] = webbing_sling_items($items);
    return $payload;
}
