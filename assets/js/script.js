let currentState = 'S0_IDLE';
let timerInterval = null;
let currentTransactionPrice = 0;

// Definitions for UI elements
const statusText = document.getElementById('status-text');
const currentPriceDisplay = document.getElementById('current-price');
const countdownDisplay = document.getElementById('countdown');
const heater = document.getElementById('heater');
const kettle = document.getElementById('kettle');
const popcornBucket = document.getElementById('popcorn-bucket');
const btnStart = document.getElementById('btn-start');
const btnTake = document.getElementById('btn-take');
const btnCancel = document.getElementById('btn-cancel');

// Sound
const popSound = document.getElementById('sound-pop');

async function triggerAction(trigger, payload = '') {
    // Stop any existing timer if we are manually triggering an action (except TIMER_DONE itself)
    if (trigger !== 'TIMER_DONE') {
        clearInterval(timerInterval);
        countdownDisplay.classList.add('hidden');
    }

    // Play sound on user interaction to unlock audio context for later
    if (trigger !== 'TIMER_DONE' && popSound) {
        popSound.volume = 0.1; // Low volume just to unlock
        popSound.play().catch(() => { });
        popSound.pause();
        popSound.currentTime = 0;
    }

    try {
        const response = await fetch('api/transition.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ currentState, trigger, payload })
        });

        const data = await response.json();

        if (data.error) {
            console.error(data.error);
            return;
        }

        updateUI(data);

    } catch (e) {
        console.error("API Error", e);
        statusText.innerText = "Error connecting to machine brain.";
    }
}

function updateUI(data) {
    // Update State Variables
    currentState = data.nextState;
    statusText.innerText = data.output;

    // Update History/Price info if available
    if (data.current_transaction) {
        currentPriceDisplay.innerText = `Rp ${new Intl.NumberFormat('id-ID').format(data.current_transaction.price)}`;
    } else {
        currentPriceDisplay.innerText = "Rp 0";
    }

    // Update History List
    if (data.history) {
        const historyList = document.getElementById('history-list');
        historyList.innerHTML = '';
        data.history.forEach(h => {
            const li = document.createElement('li');
            li.innerText = `${h.size} - ${h.flavor} (Rp ${new Intl.NumberFormat('id-ID').format(h.price)})`;
            historyList.appendChild(li);
        });
    }

    // Handle Active Button States
    updateButtonStates();

    // Handle Animation triggering
    handleAnimations(data.animation);

    // Handle Timer
    if (data.duration > 0) {
        startTimer(data.duration);
    }
}

function updateButtonStates() {
    // Reset all actives
    document.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));

    // Based on State, enable/disable controls
    const sizeBtns = document.getElementById('size-controls').querySelectorAll('button');
    const flavorBtns = document.getElementById('flavor-controls').querySelectorAll('button');

    // Default Disabled
    btnStart.disabled = true;
    btnTake.classList.add('hidden');

    // Logic mapping
    if (currentState === 'S0_IDLE') {
        // Enable Size only
    } else if (currentState === 'S1_UKURAN_DIPILIH') {
        // Size still active, enable Flavor
    } else if (currentState === 'S2_SIAP') {
        // Enable Start
        btnStart.disabled = false;
    } else if (currentState === 'S7_SELESAI') {
        btnTake.classList.remove('hidden');
    }

    // Visual feedback for selected items is hard without persistence in JS var 
    // unless we parse output or keep local state. 
    // For simplicity, we trust the user sees the text output.
}

function handleAnimations(animName) {
    // Reset Animations
    heater.classList.remove('heating');
    kettle.classList.remove('popping');
    popcornBucket.classList.remove('show');

    // Reset specific parts
    document.getElementById('shower').classList.add('hidden');
    // Stop Seasoning
    const seasoningContainer = document.getElementById('seasoning-mist');
    seasoningContainer.classList.add('hidden');
    seasoningContainer.innerHTML = ''; // Clear particles

    // Clear any flying particles
    document.querySelectorAll('.flying-particle').forEach(p => p.remove());

    if (animName === 'heating') {
        heater.classList.add('heating');
    } else if (animName === 'input_corn') {
        // Show Corn Shower
        document.getElementById('shower').classList.remove('hidden');
        heater.classList.add('heating'); // Keep it hot
    } else if (animName === 'popping') {
        heater.classList.add('heating'); // Keep hot
        kettle.classList.add('popping');
        // Loop sound
        if (popSound) {
            popSound.volume = 1.0;
            popSound.loop = true;
            popSound.play().catch(e => console.log(e));
        }
        // Spawn particles
        spawnPopcornParticles();
    } else if (animName === 'seasoning') {
        const seasoningContainer = document.getElementById('seasoning-mist');
        seasoningContainer.classList.remove('hidden');
        spawnSeasoningParticles();
        heater.classList.remove('heating'); // Heater off
    } else if (animName === 'finished') {
        popcornBucket.classList.add('show');
        if (popSound) {
            popSound.pause();
            popSound.currentTime = 0;
        }
    } else {
        // Stop Sound
        if (popSound) {
            popSound.pause();
            popSound.currentTime = 0;
        }
    }
}

function spawnSeasoningParticles() {
    const container = document.getElementById('seasoning-mist');
    const interval = setInterval(() => {
        if (container.classList.contains('hidden')) {
            clearInterval(interval);
            return;
        }

        const particle = document.createElement('div');
        particle.classList.add('seasoning-pixel');

        // Random Position logic
        particle.style.left = Math.random() * 100 + '%';
        particle.style.animationDuration = (Math.random() * 0.5 + 0.5) + 's';

        container.appendChild(particle);

        // Cleanup
        setTimeout(() => particle.remove(), 1000);
    }, 50); // High frequency
}

function spawnPopcornParticles() {
    // Create random flying popcorn every 100ms (Faster)
    const interval = setInterval(() => {
        if (!kettle.classList.contains('popping')) {
            clearInterval(interval);
            return;
        }

        const particle = document.createElement('div');
        particle.classList.add('flying-particle');

        // Random direction (up and out)
        const tx = (Math.random() - 0.5) * 200 + 'px'; // -100 to 100px X
        const ty = (Math.random() * -150) - 50 + 'px'; // -50 to -200px Y

        particle.style.setProperty('--tx', tx);
        particle.style.setProperty('--ty', ty);

        // Center start
        particle.style.left = '50%';
        particle.style.top = '50%';

        kettle.appendChild(particle);

        // Cleanup
        setTimeout(() => particle.remove(), 1000);

    }, 300);
}

function startTimer(durationMs) {
    let timeLeft = durationMs / 1000;
    countdownDisplay.innerText = timeLeft.toFixed(0) + "s";
    countdownDisplay.classList.remove('hidden');

    timerInterval = setInterval(() => {
        timeLeft--;
        countdownDisplay.innerText = timeLeft.toFixed(0) + "s";

        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            countdownDisplay.classList.add('hidden');
            triggerAction('TIMER_DONE');
        }
    }, 1000);
}
