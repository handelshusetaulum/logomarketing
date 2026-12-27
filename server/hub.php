<?php
/**
 * Fælles for de tre filer, der taler med hubben, hvor ordrer og tilbud ligger.
 * Hjemmesiden gemmer intet selv, og kunden ser aldrig hubbens adresse.
 * Skrevet til PHP 7.4, som webhotellet kan køre.
 */

declare(strict_types=1);

@ini_set('display_errors', '0');

const LM_HUB = 'https://hub.handelshusetaulum.dk/api';
const LM_MAIL = 'info@logomarketing.dk';
const LM_KODE = '/^[A-Za-z0-9]{8,40}$/';

function lm_json(int $kode, array $data): void
{
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Kalder hubben. $krop = null er en GET. Et array af felter sendes som formular (med filer), en tekst som JSON. */
function lm_hub(string $sti, $krop = null, int $sekunder = 15): array
{
    $c = curl_init((getenv('LM_HUB_URL') ?: LM_HUB) . $sti);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => $sekunder]);
    if ($krop !== null) {
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $krop]);
        if (is_string($krop)) {
            curl_setopt($c, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
    }
    $svar = curl_exec($c);
    $ud = [
        'kode' => (int)curl_getinfo($c, CURLINFO_HTTP_CODE),
        'type' => (string)curl_getinfo($c, CURLINFO_CONTENT_TYPE),
        'krop' => is_string($svar) ? $svar : '',
    ];
    curl_close($c);
    return $ud;
}

/** Hubbens besked til kunden. Kun 4xx er skrevet til kunden, alt andet er vores fejl og giver null. */
function lm_besked(array $svar): ?string
{
    if (!in_array($svar['kode'], [400, 404, 409], true)) {
        return null;
    }
    $data = json_decode($svar['krop'], true);
    $besked = is_array($data) && is_string($data['message'] ?? null) ? $data['message'] : '';
    // "Cannot GET ..." betyder, at hubben ikke har LogoMarketing endnu.
    return $besked !== '' && strpos($besked, 'Cannot ') !== 0 ? $besked : null;
}
