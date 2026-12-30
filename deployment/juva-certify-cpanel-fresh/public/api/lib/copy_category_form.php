<?php

function copy_category_form_contents(PDO $pdo, int $sourceId, int $targetId): void
{
    $fields = $pdo->prepare('INSERT INTO form_fields (template_id, field_key, label, help_text, placeholder_text, field_type, is_required, options_json, validation_json, appears_on_pdf, editable_after_approval, pdf_section, repeatable_group, sort_order, created_at)
        SELECT ?, field_key, label, help_text, placeholder_text, field_type, is_required, options_json, validation_json, appears_on_pdf, editable_after_approval, pdf_section, repeatable_group, sort_order, ? FROM form_fields WHERE template_id = ?');
    $fields->execute([$targetId, now_sql(), $sourceId]);

    $sections = $pdo->prepare('SELECT * FROM form_repeatable_sections WHERE template_id = ? ORDER BY sort_order, id');
    $sections->execute([$sourceId]);
    $insertSection = $pdo->prepare('INSERT INTO form_repeatable_sections (template_id, section_key, label, help_text, min_rows, max_rows, pdf_section, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $columns = $pdo->prepare('INSERT INTO form_repeatable_columns (section_id, column_key, label, column_type, is_required, options_json, validation_json, placeholder_text, appears_on_pdf, editable_after_approval, sort_order, created_at, updated_at)
        SELECT ?, column_key, label, column_type, is_required, options_json, validation_json, placeholder_text, appears_on_pdf, editable_after_approval, sort_order, ?, ? FROM form_repeatable_columns WHERE section_id = ?');
    foreach ($sections->fetchAll() as $section) {
        $insertSection->execute([$targetId, $section['section_key'], $section['label'], $section['help_text'], $section['min_rows'], $section['max_rows'], $section['pdf_section'], $section['sort_order'], now_sql(), now_sql()]);
        $sectionId = (int) $pdo->lastInsertId();
        $columns->execute([$sectionId, now_sql(), now_sql(), $section['id']]);
    }
}
