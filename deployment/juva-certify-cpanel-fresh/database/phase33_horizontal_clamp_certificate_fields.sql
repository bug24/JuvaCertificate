-- Add the sample certificate's selectable inspection answers to Horizontal Clamp.
-- Existing form values and templates are preserved; only missing optional fields are added.
START TRANSACTION;

SET @hclamp_category_id := (SELECT id FROM certification_categories WHERE code = 'HCLMP' OR short_code = 'HCLAMP' ORDER BY id LIMIT 1);
SET @hclamp_template_id := (SELECT id FROM form_templates WHERE category_id = @hclamp_category_id AND status = 'active' ORDER BY version DESC LIMIT 1);

INSERT INTO form_fields (template_id, field_key, label, field_type, is_required, options_json, sort_order, created_at)
SELECT @hclamp_template_id, f.field_key, f.label, f.field_type, 0, f.options_json, f.sort_order, UTC_TIMESTAMP()
FROM (
    SELECT 'asset_number' field_key, 'OEM Cert Number' label, 'text' field_type, NULL options_json, 205 sort_order UNION ALL
    SELECT 'standard', 'Standard', 'text', NULL, 210 UNION ALL
    SELECT 'first_examination_after_installation', 'Is this the first examination after installation or assembly at a new site or location?', 'select', '["Yes","No"]', 220 UNION ALL
    SELECT 'installed_correctly', 'If yes, has the equipment been installed correctly?', 'select', '["Yes","No"]', 230 UNION ALL
    SELECT 'examined_within_six_months', 'Was the examination carried out within an interval of 6 months?', 'select', '["Yes","No"]', 240 UNION ALL
    SELECT 'examined_within_twelve_months', 'Was the examination carried out within an interval of 12 months?', 'select', '["Yes","No"]', 250 UNION ALL
    SELECT 'examined_under_scheme', 'Was the examination carried out in accordance with an examination scheme?', 'select', '["Yes","No"]', 260 UNION ALL
    SELECT 'examined_after_exceptional_circumstances', 'Was the examination carried out after exceptional circumstances?', 'select', '["Yes","No"]', 270 UNION ALL
    SELECT 'defect_immediate_danger', 'Is the above a defect which is of immediate danger to persons?', 'select', '["Yes","No"]', 280 UNION ALL
    SELECT 'defect_future_danger', 'Is the defect not yet dangerous but could become a danger to persons?', 'select', '["Yes","No"]', 290 UNION ALL
    SELECT 'action_due_date', 'Date by Which Corrective Action Must Be Completed', 'date', NULL, 300 UNION ALL
    SELECT 'tests_carried_out', 'Tests Carried Out', 'textarea', NULL, 310 UNION ALL
    SELECT 'fit_for_purpose', 'Is This Equipment Fit for Purpose?', 'select', '["Yes","No"]', 320
) AS f
WHERE @hclamp_template_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM form_fields existing
      WHERE existing.template_id = @hclamp_template_id AND existing.field_key = f.field_key
  );

COMMIT;
