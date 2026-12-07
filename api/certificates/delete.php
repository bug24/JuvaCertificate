<?php
require_once __DIR__ . '/../_bootstrap.php';

require_method('POST');
$user = require_permission('certificates.delete');
require_csrf();
$input = json_input();
$ids = $input['ids'] ?? (isset($input['id']) ? [$input['id']] : []);
if (!is_array($ids) || !$ids || count($ids) > 100) {
    api_error('Select between 1 and 100 certificates to delete.', 422, ['ids' => 'Invalid selection.']);
}
$normalizedIds = [];
foreach ($ids as $candidate) {
    $id = is_scalar($candidate) ? filter_var($candidate, FILTER_VALIDATE_INT) : false;
    if ($id === false || $id < 1) api_error('Certificate selection contains an invalid id.', 422, ['ids' => 'Invalid selection.']);
    $normalizedIds[] = (int) $id;
}
$ids = array_values(array_unique($normalizedIds));

$db = db();
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$db->beginTransaction();
try {
    $stmt = $db->prepare("SELECT c.id, c.certificate_number, c.inspection_id, c.status, i.reference FROM certificates c JOIN inspections i ON i.id = c.inspection_id WHERE c.id IN ({$placeholders}) FOR UPDATE");
    $stmt->execute($ids);
    $certificates = $stmt->fetchAll() ?: [];
    if (count($certificates) !== count($ids)) {
        throw new DomainException('One or more selected certificates no longer exist. Refresh the register and try again.');
    }
    $updateInspection = $db->prepare("UPDATE inspections SET status = 'approved', updated_at = ? WHERE id = ? AND status IN ('issued', 'revoked', 'expired')");
    $preserveVerificationLog = $db->prepare('UPDATE verification_logs SET certificate_id = NULL WHERE certificate_id = ?');
    $deleteCertificate = $db->prepare('DELETE FROM certificates WHERE id = ?');
    foreach ($certificates as $certificate) {
        audit_log((int) $user['id'], 'certificates.deleted', 'certificate', (int) $certificate['id'], [
            'certificate_number' => $certificate['certificate_number'],
            'inspection_reference' => $certificate['reference'],
            'previous_status' => $certificate['status'],
        ]);
        $preserveVerificationLog->execute([(int) $certificate['id']]);
        $deleteCertificate->execute([(int) $certificate['id']]);
        $updateInspection->execute([now_sql(), (int) $certificate['inspection_id']]);
    }
    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    if ($error instanceof DomainException) api_error($error->getMessage(), 409);
    throw $error;
}

respond(['deleted_ids' => $ids, 'deleted_count' => count($ids), 'message' => count($ids) === 1 ? 'Certificate deleted. Its inspection remains available for review and re-issuance.' : count($ids) . ' certificates deleted. Their inspections remain available for review and re-issuance.']);
