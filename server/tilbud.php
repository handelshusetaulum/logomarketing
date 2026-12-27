<?php
/** Kundens side (/t/?k=KODE): vis tilbud og ordre, sig ja, udfyld fakturaoplysninger, og godkend korrekturen. */

declare(strict_types=1);

require __DIR__ . '/hub.php';

const LM_NEDE = 'Vi kan ikke hente jeres side lige nu. Prøv igen om lidt, eller ring til os på 97 47 31 78.';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    lm_json(405, ['fejl' => 'Linket virker ikke']);
}
$ind = json_decode((string)file_get_contents('php://input', false, null, 0, 10000), true);
$ind = is_array($ind) ? $ind : [];
$kode = is_string($ind['kode'] ?? null) ? $ind['kode'] : '';
$handling = is_string($ind['handling'] ?? null) ? $ind['handling'] : 'vis';
if (!preg_match(LM_KODE, $kode) || !in_array($handling, ['vis', 'ja', 'faktura', 'godkend'], true)) {
    lm_json(404, ['fejl' => 'Vi kunne ikke finde tilbuddet']);
}

if ($handling === 'vis') {
    $svar = lm_hub('/logo-link/' . $kode . (empty($ind['preview']) ? '' : '?preview=1'));
} else {
    $data = is_array($ind['data'] ?? null) ? $ind['data'] : [];
    $svar = lm_hub('/logo-link/' . $kode . '/' . $handling, json_encode((object)$data, JSON_UNESCAPED_UNICODE));
}
$tilbud = json_decode($svar['krop'], true);
if ($svar['kode'] === 200 && is_array($tilbud)) {
    lm_json(200, ['tilbud' => $tilbud]);
}
$besked = lm_besked($svar);
lm_json($besked === null ? 502 : $svar['kode'], ['fejl' => $besked ?? LM_NEDE]);
