-- Rename the displayed field label without changing its stable storage key.
-- Existing inspection values stay attached to their form_field IDs.
UPDATE form_fields
SET label = 'OEM Cert Number'
WHERE field_key = 'asset_number';
