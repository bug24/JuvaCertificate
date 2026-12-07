<?php
require_once __DIR__ . '/../_bootstrap.php';

require_method('POST');
$user = require_permission('inspections.delete');
require_csrf();
$input = json_input();
$ids = $input['ids'] ?? (isset($input['id']) ? [$input['id']] : []);
if (!is_array($ids) || !$ids || count($ids) > 100) {
    api_error('Select between 1 and 100 inspections to delete.', 422, ['ids' => 'Invalid selection.']);
}
$normalizedIds = [];
foreach ($ids as $candidate) {
    $id = is_scalar($candidate) ? filter_var($candidate, FILTER_VALIDATE_INT) : false;
    if ($id === false || $id < 1) api_error('Inspection selection contains an invalid id.', 422, ['ids' => 'Invalid selection.']);
    $normalizedIds[] = (int) $id;
}
$ids = array_values(array_unique($normalizedIds));

$db = db();
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$db->beginTransaction();
try {
    $stmt = $db->prepare("SELECT id, reference, status FROM inspections WHERE id IN ({$placeholders}) FOR UPDATE");
    $stmt->execute($ids);
    $inspections = $stmt->fetchAll() ?: [];
    if (count($inspections) !== count($ids)) {
        throw new DomainException('One or more selected inspections no longer exist. Refresh the register and try again.');
    }
    $certificateStmt = $db->prepare('SELECT id, certificate_number, status FROM certificates WHERE inspection_id = ? FOR UPDATE');
    $preserveVerificationLog = $db->prepare('UPDATE verification_logs SET certificate_id = NULL WHERE certificate_id = ?');
    $deleteCertificate = $db->prepare('DELETE FROM certificates WHERE id = ?');
    $deleteApprovals = $db->prepare('DELETE FROM approvals WHERE inspection_id = ?');
    $deleteInspection = $db->prepare('DELETE FROM inspections WHERE id = ?');
    foreach ($inspections as $inspection) {
        $inspectionId = (int) $inspection['id'];
        $certificateStmt->execute([$inspectionId]);
        foreach ($certificateStmt->fetchAll() ?: [] as $certificate) {
            audit_log((int) $user['id'], 'certificates.deleted_with_inspection', 'certificate', (int) $certificate['id'], [
                'certificate_number' => $certificate['certificate_number'],
                'inspection_reference' => $inspection['reference'],
                'previous_status' => $certificate['status'],
            ]);
            $preserveVerificationLog->execute([(int) $certificate['id']]);
            $deleteCertificate->execute([(int) $certificate['id']]);
        }
        $deleteApprovals->execute([$inspectionId]);
        audit_log((int) $user['id'], 'inspections.deleted', 'inspection', $inspectionId, [
            'reference' => $inspection['reference'],
            'previous_status' => $inspection['status'],
        ]);
        $deleteInspection->execute([$inspectionId]);
    }
    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    if ($error instanceof DomainException) api_error($error->getMessage(), 409);
    throw $error;
}

respond(['deleted_ids' => $ids, 'deleted_count' => count($ids), 'message' => count($ids) === 1 ? 'Inspection and any linked certificate records were deleted.' : count($ids) . ' inspections and their linked certificate records were deleted.']);
