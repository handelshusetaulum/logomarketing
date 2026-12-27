<?php
/** Mockup og korrektur til kundens side. Filen ligger i hubben og vises herfra, så adressen er logomarketing.dk. */

declare(strict_types=1);

require __DIR__ . '/hub.php';

$kode = is_string($_GET['k'] ?? null) ? $_GET['k'] : '';
$id = is_string($_GET['f'] ?? null) ? $_GET['f'] : '';
$svar = preg_match(LM_KODE, $kode) && preg_match('/^[A-Za-z0-9_-]{8,64}$/', $id) ? lm_hub('/logo-link/' . $kode . '/fil/' . $id, null, 60) : ['kode' => 404];

// Kun det, hubben selv viser: billeder og PDF.
$type = strtolower(trim(explode(';', $svar['type'] ?? '')[0]));
if ($svar['kode'] !== 200 || !in_array($type, ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'application/pdf'], true)) {
    http_response_code($svar['kode'] === 404 ? 404 : 502);
    header('Content-Type: text/plain; charset=utf-8');
    exit($svar['kode'] === 404 ? 'Filen findes ikke' : 'Filen kan ikke hentes lige nu. Prøv igen om lidt.');
}
header('Content-Type: ' . $type);
header('Content-Length: ' . strlen($svar['krop']));
header('Content-Disposition: inline; filename="logomarketing' . ($type === 'application/pdf' ? '.pdf' : '.' . str_replace('jpeg', 'jpg', substr($type, 6))) . '"');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: private, max-age=86400');
echo $svar['krop'];
