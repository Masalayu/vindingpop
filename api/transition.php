<?php
header("Content-Type: application/json");
session_start();

// Get JSON input
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if (!$input) {
    echo json_encode(['error' => 'Invalid Input']);
    exit;
}

$currentState = $input['currentState'] ?? 'S0_IDLE';
$trigger = $input['trigger'] ?? '';
$payload = $input['payload'] ?? ''; // e.g., "Large", "Caramel"

$response = [
    'nextState' => $currentState,
    'output' => '',
    'duration' => 0,
    'animation' => 'idle'
];

// Calculation of Price (Simple Logic)
$prices = [
    'Small' => 15000,
    'Medium' => 20000,
    'Large' => 25000
];

// Mealy Machine Logic
// Output depends on (State + Input)

switch ($currentState) {
    case 'S0_IDLE':
        if ($trigger === 'SELECT_SIZE') {
            $response['nextState'] = 'S1_UKURAN_DIPILIH';
            $response['output'] = "Ukuran $payload dipilih. Silakan pilih rasa.";
            // Store size in session purely for "memory" of the current transaction
            $_SESSION['current_transaction'] = ['size' => $payload, 'price' => $prices[$payload] ?? 0];
        } else {
            $response['output'] = "Selamat Datang! Pilih ukuran wadah.";
        }
        break;

    case 'S1_UKURAN_DIPILIH':
        if ($trigger === 'SELECT_FLAVOR') {
            $response['nextState'] = 'S2_SIAP';
            $response['output'] = "Rasa $payload dipilih. Tekan START.";
            // Update session
            if (isset($_SESSION['current_transaction'])) {
                $_SESSION['current_transaction']['flavor'] = $payload;
            }
        } elseif ($trigger === 'SELECT_SIZE') {
             // Allow changing size
            $response['nextState'] = 'S1_UKURAN_DIPILIH';
            $response['output'] = "Ukuran diubah menjadi $payload.";
            $_SESSION['current_transaction'] = ['size' => $payload, 'price' => $prices[$payload] ?? 0];
        }
        break;

    case 'S2_SIAP':
        if ($trigger === 'START') {
            $response['nextState'] = 'S3_PANASKAN';
            $response['output'] = "Memanaskan mesin...";
            $response['duration'] = 10000; // 10s (reduced to 3s for faster testing if needed, keeping 10s per req)
            $response['animation'] = 'heating';
        } elseif ($trigger === 'SELECT_FLAVOR') {
             // Allow changing flavor
            $response['nextState'] = 'S2_SIAP';
            $response['output'] = "Rasa diubah menjadi $payload.";
             if (isset($_SESSION['current_transaction'])) {
                $_SESSION['current_transaction']['flavor'] = $payload;
            }
        } elseif ($trigger === 'SELECT_SIZE') {
             // Go back if size changed
            $response['nextState'] = 'S1_UKURAN_DIPILIH';
            $response['output'] = "Ukuran diubah menjadi $payload. Pilih rasa lagi.";
            $_SESSION['current_transaction'] = ['size' => $payload, 'price' => $prices[$payload] ?? 0];
        }
        break;

    case 'S3_PANASKAN':
        if ($trigger === 'TIMER_DONE') {
            $response['nextState'] = 'S4_MASUKKAN_JAGUNG';
            $response['output'] = "Memasukkan jagung & minyak...";
            $response['duration'] = 5000; // 5s
            $response['animation'] = 'input_corn';
        } elseif ($trigger == 'CANCEL') {
             $response['nextState'] = 'S0_IDLE';
             $response['output'] = "Dibatalkan. Kembali ke awal.";
        }
        break;
    
    case 'S4_MASUKKAN_JAGUNG':
        if ($trigger === 'TIMER_DONE') {
            $response['nextState'] = 'S5_POPPING';
            $response['output'] = "Popping! POP POP POP!";
            
            // Duration depends on size (Mealy feature: Input affecting transition/output logic)
            $size = $_SESSION['current_transaction']['size'] ?? 'Medium';
            $popDuration = match($size) {
                'Small' => 5000,
                'Medium' => 8000,
                'Large' => 12000,
                default => 8000
            };
            
            $response['duration'] = $popDuration;
            $response['animation'] = 'popping';
        }
        break;

    case 'S5_POPPING':
        if ($trigger === 'TIMER_DONE') {
            $response['nextState'] = 'S6_TAMBAH_BUMBU';
            $response['output'] = "Menambahkan bumbu...";
            $response['duration'] = 8000; // 8s
            $response['animation'] = 'seasoning';
        }
        break;

    case 'S6_TAMBAH_BUMBU':
        if ($trigger === 'TIMER_DONE') {
            $response['nextState'] = 'S7_SELESAI';
            $flavor = $_SESSION['current_transaction']['flavor'] ?? 'Original';
            $response['output'] = "Selesai! Popcorn rasa $flavor siap dinikmati.";
            $response['animation'] = 'finished';
            
            // Save to history
            if (!isset($_SESSION['history'])) {
                $_SESSION['history'] = [];
            }
            // Add to front, keep only 5
            array_unshift($_SESSION['history'], $_SESSION['current_transaction']);
            if (count($_SESSION['history']) > 5) {
                array_pop($_SESSION['history']);
            }
        }
        break;

    case 'S7_SELESAI':
        if ($trigger === 'TAKE_POPCORN') {
            $response['nextState'] = 'S0_IDLE';
            $response['output'] = "Terima kasih! Silakan pesan lagi.";
            $response['animation'] = 'idle';
            // Clear current transaction
            unset($_SESSION['current_transaction']);
        }
        break;
}

// Global Cancel Handler (except S7)
if ($trigger === 'CANCEL' && $currentState !== 'S0_IDLE' && $currentState !== 'S7_SELESAI') {
    $response['nextState'] = 'S0_IDLE';
    $response['output'] = "Proses dibatalkan.";
    $response['animation'] = 'idle';
    unset($_SESSION['current_transaction']);
}

// Return extra data for UI
$response['history'] = $_SESSION['history'] ?? [];
$response['current_transaction'] = $_SESSION['current_transaction'] ?? null;

echo json_encode($response);
exit;
