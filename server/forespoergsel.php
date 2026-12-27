<?php
/**
 * Formularen på hjemmesiden. Forespørgslen lægges i hubben, og logoet følger med.
 *
 * Mailen til info@ og kvitteringen til kunden sendes herfra, når hubben ikke selv har sendt dem.
 * Er hubben nede, kommer mailen med alle oplysninger og logoet vedhæftet, så ingen forespørgsel går tabt.
 */

declare(strict_types=1);

require __DIR__ . '/hub.php';

const LM_FEJL = 'Noget gik galt, da vi skulle sende. Prøv igen, eller skriv direkte til info@logomarketing.dk.';
const LM_MAKS_LOGO = 20971520;
const LM_VAEGGE = ['kun tag', 'tag + bagvæg', 'bagvæg + 2 halve sidevægge', 'bagvæg + 3 halve vægge', '3 hele vægge (bag + 2 sider)', 'lukket – alle 4 vægge'];

/** Højst 6 forespørgsler i timen fra samme sted og 40 i alt. */
function lm_for_mange(string $ip): bool
{
    $fil = sys_get_temp_dir() . '/lm-graense-' . md5(__DIR__) . '.json';
    $h = @fopen($fil, 'c+');
    if (!$h) {
        return false;
    }
    flock($h, LOCK_EX);
    $nu = time();
    $data = json_decode((string)stream_get_contents($h), true);
    $data = array_filter(is_array($data) ? $data : [], static function ($x) use ($nu) {
        return is_array($x) && ($x[0] ?? 0) > $nu - 3600;
    });
    $noegle = md5($ip);
    $mine = count(array_filter($data, static function ($x) use ($noegle) {
        return ($x[1] ?? '') === $noegle;
    }));
    $stop = $mine >= 6 || count($data) >= 40;
    if (!$stop) {
        $data[] = [$nu, $noegle];
        ftruncate($h, 0);
        rewind($h);
        fwrite($h, (string)json_encode(array_values($data)));
    }
    fclose($h);
    return $stop;
}

function lm_send(string $til, string $svarTil, string $emne, string $tekst, ?array $fil = null): bool
{
    $hoved = ['From: LogoMarketing <' . LM_MAIL . '>', 'Reply-To: <' . $svarTil . '>', 'MIME-Version: 1.0'];
    $tekstdel = "Content-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: base64";
    $krop = chunk_split(base64_encode($tekst));
    if ($fil !== null) {
        $skel = 'lm-' . bin2hex(random_bytes(12));
        $krop = "--$skel\r\n$tekstdel\r\n\r\n$krop\r\n--$skel\r\nContent-Type: application/octet-stream\r\nContent-Transfer-Encoding: base64\r\n"
            . "Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($fil['navn']) . "\r\n\r\n"
            . chunk_split(base64_encode((string)file_get_contents($fil['sti']))) . "--$skel--\r\n";
        $hoved[] = 'Content-Type: multipart/mixed; boundary="' . $skel . '"';
    } else {
        $hoved = array_merge($hoved, explode("\r\n", $tekstdel));
    }
    $ok = @mail($til, '=?UTF-8?B?' . base64_encode($emne) . '?=', $krop, implode("\r\n", $hoved), '-f' . LM_MAIL);
    if (!$ok) {
        error_log('LogoMarketing: mail til ' . ($til === LM_MAIL ? 'info@' : 'kunden') . ' blev ikke sendt');
    }
    return $ok;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    lm_json(405, ['fejl' => LM_FEJL]);
}
if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    lm_json(413, ['fejl' => 'Logoet er for stort. Det må højst være 20 MB. Send forespørgslen uden, og mail logoet til info@logomarketing.dk.']);
}
$d = json_decode((string)($_POST['data'] ?? ''), true);
if (!is_array($d)) {
    lm_json(400, ['fejl' => LM_FEJL]);
}
// Feltet kan kun robotter se.
if (!empty($d['website'])) {
    lm_json(200, ['ok' => true]);
}

$tekst = static function (string $felt, int $maks) use ($d): string {
    $v = $d[$felt] ?? '';
    return is_scalar($v) ? mb_substr(trim((string)$v), 0, $maks) : '';
};
$linje = static function (string $felt, int $maks) use ($tekst): string {
    return trim((string)preg_replace('/\s+/u', ' ', $tekst($felt, $maks)));
};
$org = $linje('org', 200);
$navn = $linje('name', 200);
$mail = $linje('email', 200);
if ($org === '' || $navn === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
    lm_json(400, ['fejl' => 'Vi mangler forening/virksomhed, navn og en gyldig e-mail for at kunne sende tilbuddet.']);
}
if (lm_for_mange((string)($_SERVER['REMOTE_ADDR'] ?? ''))) {
    lm_json(429, ['fejl' => 'Vi har fået flere forespørgsler fra jer inden for kort tid. Prøv igen om lidt, eller ring til os på 97 47 31 78.']);
}

$logo = null;
$f = $_FILES['logo'] ?? null;
if (is_array($f) && $f['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > LM_MAKS_LOGO) {
        lm_json(413, ['fejl' => 'Logoet kunne ikke sendes. Det må højst være 20 MB. Send forespørgslen uden, og mail logoet til info@logomarketing.dk.']);
    }
    $logo = ['sti' => $f['tmp_name'], 'navn' => mb_substr(basename((string)$f['name']), -100)];
}

$felter = ['data' => json_encode($d, JSON_UNESCAPED_UNICODE)];
if ($logo) {
    $felter['logo'] = new CURLFile($logo['sti'], 'application/octet-stream', $logo['navn']);
}
$svar = lm_hub('/logo-link/forespoergsel', $felter, 30);
$hub = json_decode($svar['krop'], true);
$gemt = $svar['kode'] === 200 && is_array($hub) && !empty($hub['ok']);
if (!$gemt && $svar['kode'] === 400 && lm_besked($svar) !== null) {
    lm_json(400, ['fejl' => lm_besked($svar)]);
}

$antal = (int)($d['tentQty'] ?? 0);
$telt = $antal > 0 ? implode(', ', array_filter([$antal . ' × ' . str_replace('x', '×', $linje('tentSize', 5)) . ' m', LM_VAEGGE[(int)($d['tentWalls'] ?? 1)] ?? '', $linje('color', 50)])) : 'Ingen';
$andet = implode(', ', array_map('strval', array_filter(array_slice((array)($d['items'] ?? []), 0, 30), 'is_scalar'))) ?: '–';
$anledning = implode(' · ', array_filter([$linje('eventName', 200), $linje('eventDate', 10)])) ?: '–';

$sendt = $gemt && !empty($hub['mailed']);
if (!$sendt) {
    $linjer = [
        "Kontakt: $navn · $mail · " . ($linje('phone', 50) ?: 'intet telefonnummer'),
        "Telte: $telt",
        "Andet: $andet",
        "Anledning: $anledning",
        'Sponsor på mockup: ' . ($linje('sponsor', 200) ?: '–'),
        'Vejledende værdi: ' . number_format((float)($d['estDkk'] ?? 0), 0, ',', '.') . ' kr. ekskl. moms',
        'Logo: ' . ($logo ? ($gemt ? 'Ligger på ordren i hubben' : 'Vedhæftet') : 'Ikke vedhæftet'),
        'Besked: ' . ($tekst('message', 4000) ?: '–'),
        '',
        $gemt ? 'Forespørgslen ligger i hubben under Bookinger og ordrer.' : 'OBS: Hubben kunne ikke nås, så forespørgslen er IKKE lagt ind. Tilføj den selv under Bookinger og ordrer.',
        'Husk: mockup og tilbud inden 2 hverdage.',
    ];
    $sendt = lm_send(LM_MAIL, $mail, "Ny forespørgsel: $org – " . ($antal > 0 ? $telt : $andet), implode("\n", $linjer), $gemt ? null : $logo);
}
if (!$gemt && !$sendt) {
    lm_json(502, ['fejl' => LM_FEJL]);
}
if (!$gemt || empty($hub['receipt'])) {
    lm_send($mail, LM_MAIL, 'Vi har modtaget jeres forespørgsel – LogoMarketing', implode("\n\n", [
        "Hej $navn,",
        'Tak for jeres forespørgsel. Vi har modtaget den, og I hører fra os inden 2 hverdage med en mockup og et konkret tilbud.',
        "Det, I har bedt om:\nTelte: $telt\nAndet: $andet" . ($linje('eventName', 200) !== '' ? "\nAnledning: " . $linje('eventName', 200) : ''),
        'Har I noget at tilføje – et bedre logo, et andet antal, en dato – så svar bare på denne mail.',
        "Venlig hilsen\nKenneth Storm\nLogoMarketing · Aulum · 97 47 31 78",
    ]));
}
lm_json(200, ['ok' => true]);
