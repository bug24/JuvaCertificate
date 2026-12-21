START TRANSACTION;

INSERT INTO certification_categories (
  code,short_code,name,description,validity_months,certificate_template,template_family,layout_key,
  source_sample,schema_version,certificate_prefix,identifier_label,theme_color,requires_review,status,created_at,updated_at
)
VALUES (
  'WBSL','WEBSLING','Webbing Sling','One thorough examination certificate for multiple registered flat, round and other webbing slings.',
  6,'Certificate of Thorough Examination','webbing_sling','webbing-sling-multi-v1','Webbing Sling Certificate',1,
  'JUVA-WBSL','Certificate Number','#E67E22',1,'active',UTC_TIMESTAMP(),UTC_TIMESTAMP()
)
ON DUPLICATE KEY UPDATE short_code=VALUES(short_code),name=VALUES(name),description=VALUES(description),validity_months=VALUES(validity_months),certificate_template=VALUES(certificate_template),template_family=VALUES(template_family),layout_key=VALUES(layout_key),source_sample=VALUES(source_sample),schema_version=VALUES(schema_version),identifier_label=VALUES(identifier_label),theme_color=VALUES(theme_color),updated_at=UTC_TIMESTAMP();

SET @category_id := (SELECT id FROM certification_categories WHERE code='WBSL' LIMIT 1);
UPDATE form_templates SET status='archived',updated_at=UTC_TIMESTAMP() WHERE category_id=@category_id AND status='active';
INSERT INTO form_templates (category_id,name,version,status,show_inspector_signature,show_authenticator_signature,show_company_stamp,requires_evidence,minimum_evidence_files,allowed_evidence_types,requires_inspection_photo,requires_inspector_signature,requires_authenticator_signature,requires_company_stamp,created_at,updated_at)
SELECT @category_id,'Webbing Sling Thorough Examination',COALESCE(MAX(version),0)+1,'active',1,1,0,0,0,'image/jpeg,image/png,image/webp,application/pdf',0,0,0,0,UTC_TIMESTAMP(),UTC_TIMESTAMP() FROM form_templates WHERE category_id=@category_id;
SET @template_id := LAST_INSERT_ID();

INSERT INTO form_fields (template_id,field_key,label,help_text,field_type,is_required,options_json,validation_json,appears_on_pdf,editable_after_approval,pdf_section,sort_order,created_at) VALUES
(@template_id,'report_date','Date of Report','Defaults to the thorough examination date when blank.','date',0,NULL,NULL,1,0,'certificate',10,UTC_TIMESTAMP()),
(@template_id,'first_examination_after_installation','First Examination After Installation or Assembly at a New Site?','', 'select',1,'["Yes","No"]',NULL,1,0,'checklist',200,UTC_TIMESTAMP()),
(@template_id,'installed_correctly','If Yes, Has the Equipment Been Installed Correctly?','', 'select',1,'["Yes","No"]',NULL,1,0,'checklist',210,UTC_TIMESTAMP()),
(@template_id,'examined_within_six_months','Examination Carried Out Within 6 Months?','', 'select',1,'["Yes","No"]',NULL,1,0,'checklist',220,UTC_TIMESTAMP()),
(@template_id,'examined_within_twelve_months','Examination Carried Out Within 12 Months?','', 'select',1,'["Yes","No"]',NULL,1,0,'checklist',230,UTC_TIMESTAMP()),
(@template_id,'examined_under_scheme','Examination Carried Out Under an Examination Scheme?','', 'select',1,'["Yes","No"]',NULL,1,0,'checklist',240,UTC_TIMESTAMP()),
(@template_id,'examined_after_exceptional_circumstances','Examination Carried Out After Exceptional Circumstances?','', 'select',1,'["Yes","No"]',NULL,1,0,'checklist',250,UTC_TIMESTAMP()),
(@template_id,'defect_description','Identification of Any Part Found Defective and Description','Enter NONE where there are no defects.','textarea',1,NULL,NULL,1,0,'defects',300,UTC_TIMESTAMP()),
(@template_id,'defect_immediate_danger','Is the Defect of Immediate Danger to Persons?','', 'select',0,'["Yes","No"]',NULL,1,0,'defects',310,UTC_TIMESTAMP()),
(@template_id,'defect_future_danger','Could the Defect Become Dangerous to Persons?','', 'select',0,'["Yes","No"]',NULL,1,0,'defects',320,UTC_TIMESTAMP()),
(@template_id,'action_due_date','Date by Which Corrective Action Must Be Completed','', 'date',0,NULL,NULL,1,0,'defects',330,UTC_TIMESTAMP()),
(@template_id,'repair_required','Particulars of Repair, Renewal or Alteration Required','Enter NONE where no repair is required.','textarea',1,NULL,NULL,1,0,'results',340,UTC_TIMESTAMP()),
(@template_id,'tests_carried_out','Particulars of Tests Carried Out','Enter NONE where no tests were carried out.','textarea',1,NULL,NULL,1,0,'results',350,UTC_TIMESTAMP()),
(@template_id,'observations','Observations / Additional Comments','', 'textarea',0,NULL,NULL,1,0,'results',360,UTC_TIMESTAMP()),
(@template_id,'fit_for_purpose','Is This Equipment Fit for Purpose?','', 'select',1,'["Yes","No"]',NULL,1,0,'fitness',400,UTC_TIMESTAMP()),
(@template_id,'inspector_name_snapshot','Inspector Name on Certificate','Defaults to the assigned inspector profile.','text',0,NULL,NULL,1,0,'signoff',500,UTC_TIMESTAMP()),
(@template_id,'inspector_qualification_snapshot','Inspector Qualifications on Certificate','Defaults to the inspector profile.','text',0,NULL,NULL,1,0,'signoff',510,UTC_TIMESTAMP()),
(@template_id,'authenticator_name','Authenticator Name','', 'text',0,NULL,NULL,1,0,'signoff',520,UTC_TIMESTAMP()),
(@template_id,'authenticator_qualification','Authenticator Qualifications','', 'text',0,NULL,NULL,1,0,'signoff',530,UTC_TIMESTAMP());

INSERT INTO form_repeatable_sections (template_id,section_key,label,help_text,min_rows,max_rows,pdf_section,sort_order,created_at,updated_at)
VALUES (@template_id,'webbing_sling_items','Webbing Sling Equipment Register','Select each registered sling covered by this certificate. Flat, round and other webbing slings can be listed together. Maximum four items per certificate.',1,4,'equipment_register',100,UTC_TIMESTAMP(),UTC_TIMESTAMP());
SET @section_id := LAST_INSERT_ID();
INSERT INTO form_repeatable_columns (section_id,column_key,label,column_type,is_required,options_json,validation_json,placeholder_text,appears_on_pdf,editable_after_approval,sort_order,created_at,updated_at) VALUES
(@section_id,'equipment_id','Registered Equipment','text',1,NULL,NULL,NULL,1,0,10,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(@section_id,'equipment_type','Type','text',1,NULL,NULL,NULL,1,0,20,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(@section_id,'description','Description','text',1,NULL,NULL,NULL,1,0,30,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(@section_id,'sling_length','Length','text',0,NULL,NULL,NULL,1,0,40,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(@section_id,'manufacturer','Manufacturer','text',0,NULL,NULL,NULL,1,0,50,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(@section_id,'identification_number','Identification Number','text',1,NULL,NULL,NULL,1,0,60,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(@section_id,'standard','Standard','text',0,NULL,NULL,NULL,1,0,70,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(@section_id,'safe_working_load','Safe Working Load','text',0,NULL,NULL,NULL,1,0,80,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(@section_id,'date_of_manufacture','Date of Manufacture','text',0,NULL,NULL,NULL,1,0,90,UTC_TIMESTAMP(),UTC_TIMESTAMP()),
(@section_id,'last_thorough_examination_date','Date of Last Thorough Examination','text',0,NULL,NULL,NULL,1,0,100,UTC_TIMESTAMP(),UTC_TIMESTAMP());

COMMIT;
