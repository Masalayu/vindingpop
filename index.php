<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Popcorn Machine Premium Simulation</title>
    <!-- Google Fonts for Premium Look -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="main-container">
        <!-- HEADER -->
        <header>
            <h1>🍿 PopcornMatic 3000</h1>
            <p>Automatic Mealy Machine Simulation</p>
        </header>

        <div class="machine-wrapper">
            <!-- LEFT PANEL: CONTROLS -->
            <div class="control-panel glass-panel">
                <h2>1. Pilih Ukuran</h2>
                <div class="btn-group" id="size-controls">
                    <button class="btn btn-outline" onclick="triggerAction('SELECT_SIZE', 'Small')">Small (50g)</button>
                    <button class="btn btn-outline" onclick="triggerAction('SELECT_SIZE', 'Medium')">Medium (100g)</button>
                    <button class="btn btn-outline" onclick="triggerAction('SELECT_SIZE', 'Large')">Large (150g)</button>
                </div>

                <h2>2. Pilih Rasa</h2>
                <div class="btn-group-grid" id="flavor-controls">
                    <button class="btn btn-flavor" onclick="triggerAction('SELECT_FLAVOR', 'Original')">Original</button>
                    <button class="btn btn-flavor" onclick="triggerAction('SELECT_FLAVOR', 'Caramel')">Caramel</button>
                    <button class="btn btn-flavor" onclick="triggerAction('SELECT_FLAVOR', 'Cheese')">Cheese</button>
                    <button class="btn btn-flavor" onclick="triggerAction('SELECT_FLAVOR', 'BBQ')">BBQ</button>
                    <button class="btn btn-flavor" onclick="triggerAction('SELECT_FLAVOR', 'Chocolate')">Chocolate</button>
                    <button class="btn btn-flavor" onclick="triggerAction('SELECT_FLAVOR', 'Spicy')">Spicy</button>
                </div>

                <div class="action-buttons">
                    <button id="btn-start" class="btn btn-primary" onclick="triggerAction('START')" disabled>START PROCESS</button>
                    <button id="btn-cancel" class="btn btn-danger" onclick="triggerAction('CANCEL')">CANCEL</button>
                </div>
            </div>

            <!-- CENTER PANEL: MACHINE ANIMATION -->
            <div class="machine-display glass-panel">
                <div class="display-screen">
                    <h3 id="status-text">Pilih ukuran dan rasa</h3>
                    <div id="countdown" class="hidden">00:00</div>
                </div>
                
                <div class="machine-interior">
                    <!-- Heating Element -->
                    <div id="heater" class="machine-part"></div>
                    <!-- Kettle/Pot -->
                    <div id="kettle" class="machine-part">
                        <div id="corn-container"></div>
                        <div id="shower" class="shower hidden"></div>
                        <div id="seasoning-mist" class="mist hidden"></div>
                    </div>
                    <!-- Popcorn Output Area -->
                    <div id="popcorn-bucket" class="popcorn-bucket">
                        <div class="bucket-popcorn-pile"></div>
                    </div>
                </div>

                <div class="machine-bottom">
                     <button id="btn-take" class="btn btn-success hidden" onclick="triggerAction('TAKE_POPCORN')">AMBIL POPCORN 🍿</button>
                </div>
            </div>

            <!-- RIGHT PANEL: INFO & HISTORY -->
            <div class="info-panel glass-panel">
                <div class="price-display">
                    Harga: <span id="current-price">Rp 0</span>
                </div>

                <h3>Riwayat Transaksi</h3>
                <ul id="history-list">
                    <?php
                    // PHP Render Initial History if exists
                    $history = $_SESSION['history'] ?? [];
                    foreach ($history as $h) {
                        echo "<li>{$h['size']} - {$h['flavor']} (Rp " . number_format($h['price'], 0, ',', '.') . ")</li>";
                    }
                    ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Audio Elements (Optional) -->
    <audio id="sound-pop" src="assets/pop.mp3"></audio>

    <script src="assets/js/script.js"></script>
</body>
</html>
