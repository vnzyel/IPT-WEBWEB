<?php
// ============================================================
//  api/currency.php
//  Currency converter — converts PHP (Philippine Peso) to
//  other currencies using ExchangeRate-API (free tier)
//
//  GET  api/currency.php?amount=1000&to=USD
//  GET  api/currency.php?rates=1          ← fetch all rates
//
//  Returns JSON: { success, from, to, amount, converted,
//                  rate, symbol, updated }
// ============================================================

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: public, max-age=3600'); // cache 1 hr

$apiKey = defined('EXCHANGERATE_API_KEY') ? EXCHANGERATE_API_KEY : '';
$base   = 'PHP'; // Philippine Peso — always the source

// ── Mode: fetch all rates (for populating dropdowns) ──────
if (isset($_GET['rates'])) {
    $rates = fetchRates($apiKey, $base);
    echo json_encode($rates);
    exit;
}

// ── Mode: convert amount ──────────────────────────────────
$amount = isset($_GET['amount']) ? (float) $_GET['amount'] : 1000;
$to     = strtoupper(trim($_GET['to'] ?? 'USD'));

// Validate
if ($amount <= 0)     { echo json_encode(['success'=>false,'error'=>'Invalid amount']);   exit; }
if (strlen($to) !== 3){ echo json_encode(['success'=>false,'error'=>'Invalid currency']); exit; }

$rates = fetchRates($apiKey, $base);

if (!$rates['success']) {
    echo json_encode($rates);
    exit;
}

if (!isset($rates['rates'][$to])) {
    echo json_encode(['success'=>false,'error'=>"Currency '{$to}' not found"]);
    exit;
}

$rate      = $rates['rates'][$to];
$converted = round($amount * $rate, 2);
$symbols   = currencySymbols();

echo json_encode([
    'success'   => true,
    'from'      => $base,
    'to'        => $to,
    'amount'    => $amount,
    'converted' => $converted,
    'rate'      => $rate,
    'symbol'    => $symbols[$to] ?? $to,
    'updated'   => $rates['updated'] ?? date('Y-m-d'),
]);

// ── Helper: fetch rates from ExchangeRate-API ─────────────
function fetchRates(string $apiKey, string $base): array {
    // Fallback static rates if no API key is configured
    if (empty($apiKey) || $apiKey === 'YOUR_EXCHANGERATE_API_KEY_HERE') {
        return [
            'success' => true,
            'base'    => $base,
            'updated' => date('Y-m-d'),
            'note'    => 'Static fallback rates — configure EXCHANGERATE_API_KEY for live rates',
            'rates'   => [
                'USD' => 0.01746, 'EUR' => 0.01604, 'GBP' => 0.01369,
                'JPY' => 2.6300,  'KRW' => 23.940,  'AUD' => 0.02722,
                'SGD' => 0.02326, 'HKD' => 0.13607, 'CNY' => 0.12580,
                'MYR' => 0.07440, 'THB' => 0.58620, 'IDR' => 285.12,
                'VND' => 441.00,  'INR' => 1.48700, 'CAD' => 0.02419,
                'NZD' => 0.02985, 'CHF' => 0.01524, 'SAR' => 0.06550,
                'AED' => 0.06410, 'QAR' => 0.06350,
            ],
        ];
    }

    $url = "https://v6.exchangerate-api.com/v6/{$apiKey}/latest/{$base}";
    $ctx = stream_context_create([
        'http' => ['timeout' => 6, 'ignore_errors' => true, 'method' => 'GET']
    ]);
    $raw = @file_get_contents($url, false, $ctx);

    if ($raw === false) {
        return ['success' => false, 'error' => 'Could not reach ExchangeRate-API'];
    }

    $data = json_decode($raw, true);

    if (($data['result'] ?? '') !== 'success') {
        return ['success' => false, 'error' => $data['error-type'] ?? 'API error'];
    }

    return [
        'success' => true,
        'base'    => $base,
        'updated' => $data['time_last_update_utc'] ?? date('Y-m-d'),
        'rates'   => $data['conversion_rates'] ?? [],
    ];
}

// ── Currency symbols map ──────────────────────────────────
function currencySymbols(): array {
    return [
        'USD' => '$',  'EUR' => '€',  'GBP' => '£',  'JPY' => '¥',
        'KRW' => '₩',  'AUD' => 'A$', 'SGD' => 'S$', 'HKD' => 'HK$',
        'CNY' => '¥',  'MYR' => 'RM', 'THB' => '฿',  'IDR' => 'Rp',
        'VND' => '₫',  'INR' => '₹',  'CAD' => 'C$', 'NZD' => 'NZ$',
        'CHF' => 'Fr', 'SAR' => '﷼',  'AED' => 'د.إ','QAR' => 'ر.ق',
        'PHP' => '₱',
    ];
}
