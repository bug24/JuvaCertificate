<?php
require_once __DIR__ . '/../mappers/webbing_sling_mapper.php';
require_once __DIR__ . '/flat_webbing_sling.php';

function webbing_sling_render_certificate_pdf(string $path, array $payload): void
{
    flat_webbing_sling_render_certificate_pdf($path, $payload);
}
