<?php

function webbing_sling_blueprint(): array
{
    $yesNo = ['Yes', 'No'];
    $field = static function (string $key, string $label, string $type, bool $required, int $sort, string $section, ?array $options = null): array {
        return ['field_key'=>$key,'label'=>$label,'field_type'=>$type,'is_required'=>$required?1:0,'sort_order'=>$sort,'pdf_section'=>$section,'options'=>$options];
    };
    return [
        'code'=>'WBSL','short_code'=>'WEBSLING','name'=>'Webbing Sling',
        'description'=>'One thorough examination certificate for multiple registered flat, round and other webbing slings.',
        'validity_months'=>6,'certificate_template'=>'Certificate of Thorough Examination',
        'template_family'=>'webbing_sling','layout_key'=>'webbing-sling-multi-v1',
        'source_sample'=>'Webbing Sling Certificate','schema_version'=>1,'theme_color'=>'#E67E22','identifier_label'=>'Certificate Number',
        'fields'=>[
            $field('report_date','Date of Report','date',false,10,'certificate'),
            $field('first_examination_after_installation','First Examination After Installation or Assembly at a New Site?','select',true,200,'checklist',$yesNo),
            $field('installed_correctly','If Yes, Has the Equipment Been Installed Correctly?','select',true,210,'checklist',$yesNo),
            $field('examined_within_six_months','Examination Carried Out Within 6 Months?','select',true,220,'checklist',$yesNo),
            $field('examined_within_twelve_months','Examination Carried Out Within 12 Months?','select',true,230,'checklist',$yesNo),
            $field('examined_under_scheme','Examination Carried Out Under an Examination Scheme?','select',true,240,'checklist',$yesNo),
            $field('examined_after_exceptional_circumstances','Examination Carried Out After Exceptional Circumstances?','select',true,250,'checklist',$yesNo),
            $field('defect_description','Identification of Any Part Found Defective and Description','textarea',true,300,'defects'),
            $field('defect_immediate_danger','Is the Defect of Immediate Danger to Persons?','select',false,310,'defects',$yesNo),
            $field('defect_future_danger','Could the Defect Become Dangerous to Persons?','select',false,320,'defects',$yesNo),
            $field('action_due_date','Date by Which Corrective Action Must Be Completed','date',false,330,'defects'),
            $field('repair_required','Repair, Renewal or Alteration Required','textarea',true,340,'results'),
            $field('tests_carried_out','Particulars of Tests Carried Out','textarea',true,350,'results'),
            $field('observations','Observations / Additional Comments','textarea',false,360,'results'),
            $field('fit_for_purpose','Is This Equipment Fit for Purpose?','select',true,400,'fitness',$yesNo),
            $field('inspector_name_snapshot','Inspector Name on Certificate','text',false,500,'signoff'),
            $field('inspector_qualification_snapshot','Inspector Qualifications on Certificate','text',false,510,'signoff'),
            $field('authenticator_name','Authenticator Name','text',false,520,'signoff'),
            $field('authenticator_qualification','Authenticator Qualifications','text',false,530,'signoff'),
        ],
        'sections'=>[[
            'section_key'=>'webbing_sling_items','label'=>'Webbing Sling Equipment Register',
            'help_text'=>'Select each registered sling covered by this certificate. Flat, round and other webbing slings can be listed together. Maximum four items per certificate.',
            'min_rows'=>1,'max_rows'=>4,'pdf_section'=>'equipment_register','sort_order'=>100,
            'columns'=>[
                ['column_key'=>'equipment_id','label'=>'Registered equipment','column_type'=>'text','is_required'=>1,'sort_order'=>10],
                ['column_key'=>'equipment_type','label'=>'Type','column_type'=>'text','is_required'=>1,'sort_order'=>20],
                ['column_key'=>'description','label'=>'Description','column_type'=>'text','is_required'=>0,'sort_order'=>30],
                ['column_key'=>'sling_length','label'=>'Length','column_type'=>'text','is_required'=>0,'sort_order'=>40],
                ['column_key'=>'manufacturer','label'=>'Manufacturer','column_type'=>'text','is_required'=>0,'sort_order'=>50],
                ['column_key'=>'identification_number','label'=>'Identification Number','column_type'=>'text','is_required'=>1,'sort_order'=>60],
                ['column_key'=>'standard','label'=>'Standard','column_type'=>'text','is_required'=>0,'sort_order'=>70],
                ['column_key'=>'safe_working_load','label'=>'Safe Working Load','column_type'=>'text','is_required'=>0,'sort_order'=>80],
                ['column_key'=>'date_of_manufacture','label'=>'Date of Manufacture','column_type'=>'text','is_required'=>0,'sort_order'=>90],
                ['column_key'=>'last_thorough_examination_date','label'=>'Last Thorough Examination','column_type'=>'text','is_required'=>0,'sort_order'=>100],
            ],
        ]],
    ];
}
