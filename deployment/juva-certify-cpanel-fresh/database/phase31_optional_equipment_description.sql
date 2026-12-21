-- Store an optional equipment description separately from the equipment name.
-- Asset codes remain in the database for existing records and compatibility,
-- but new equipment registration uses this description field instead.
ALTER TABLE equipment
  ADD COLUMN description TEXT NULL AFTER name;

-- Keep the Webbing Sling item description optional for installations where
-- the earlier category migration has already been applied.
UPDATE form_repeatable_columns frc
JOIN form_repeatable_sections frs ON frs.id = frc.section_id
JOIN form_templates ft ON ft.id = frs.template_id
JOIN certification_categories cc ON cc.id = ft.category_id
SET frc.is_required = 0
WHERE cc.code = 'WBSL'
  AND frs.section_key = 'webbing_sling_items'
  AND frc.column_key = 'description';
