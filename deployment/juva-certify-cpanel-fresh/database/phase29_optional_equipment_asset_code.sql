-- Allow equipment records to be saved before the client provides an asset code.
-- Multiple equipment records may omit the code; the existing unique key permits multiple NULL values.
ALTER TABLE equipment
  MODIFY asset_code VARCHAR(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;
