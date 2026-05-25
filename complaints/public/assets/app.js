document.addEventListener('DOMContentLoaded', function() {
    document.body.classList.add('js-enabled');
    const form = document.getElementById('complaintForm');
    if (!form) return;

    const steps = Array.from(document.querySelectorAll('.form-step'));
    const progressBar = document.querySelector('.progress-bar');
    const nextBtns = document.querySelectorAll('.next-btn');
    const prevBtns = document.querySelectorAll('.prev-btn');
    let currentStep = 0;

    // --- Navigation Logic ---

    function showStep(index) {
        steps.forEach((step, i) => {
            step.classList.toggle('active', i === index);
        });

        // Update progress bar
        const progress = ((index + 1) / steps.length) * 100;
        progressBar.style.width = progress + '%';

        window.scrollTo(0, 0);
    }

    nextBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            if (validateStep(currentStep)) {
                currentStep++;
                showStep(currentStep);
            }
        });
    });

    prevBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            currentStep--;
            showStep(currentStep);
        });
    });

    function validateStep(index) {
        const currentStepEl = steps[index];
        const inputs = currentStepEl.querySelectorAll('input[required], select[required], textarea[required]');
        let valid = true;

        inputs.forEach(input => {
            if (!input.value.trim()) {
                input.style.borderColor = 'red';
                valid = false;
            } else {
                input.style.borderColor = '#ccc';
            }
        });

        // Special handling for step 3 (Anonymity)
        if (index === 2) {
             const anonymity = document.querySelector('input[name="anonymity_type"]:checked');
             if (!anonymity) {
                 alert('Bitte wählen Sie eine Kontaktoption.');
                 valid = false;
             } else if (anonymity.value !== 'Ich möchte anonym bleiben') {
                 const name = document.getElementById('name');
                 const email = document.getElementById('email');
                 if (!name.value || !email.value) {
                     alert('Bitte geben Sie Ihren Namen und Ihre E-Mail-Adresse an.');
                     valid = false;
                 }
             }
        }

        return valid;
    }

    // --- Anonymity Toggle ---
    const anonymityRadios = document.querySelectorAll('input[name="anonymity_type"]');
    const contactFields = document.getElementById('contactFields');

    anonymityRadios.forEach(radio => {
        radio.addEventListener('change', () => {
            if (radio.value === 'Ich möchte anonym bleiben') {
                contactFields.style.display = 'none';
            } else {
                contactFields.style.display = 'block';
            }
        });
    });

    // --- Technical Data Collection ---
    function collectTechnicalData() {
        document.getElementById('screen_width').value = screen.width;
        document.getElementById('screen_height').value = screen.height;
        document.getElementById('viewport_width').value = window.innerWidth;
        document.getElementById('viewport_height').value = window.innerHeight;
        document.getElementById('browser_language').value = navigator.language || navigator.userLanguage;
        document.getElementById('user_agent_raw').value = navigator.userAgent;

        // Simple Device Detection
        let deviceType = 'Desktop/Laptop';
        if (/tablet|ipad/i.test(navigator.userAgent)) {
            deviceType = 'Tablet';
        } else if (/mobile|iphone|android/i.test(navigator.userAgent)) {
            deviceType = 'Smartphone';
        }
        document.getElementById('device_type').value = deviceType;

        // Operating System
        let os = 'unbekannt';
        if (navigator.userAgent.indexOf("Win") != -1) os = "Windows";
        if (navigator.userAgent.indexOf("Mac") != -1) os = "macOS";
        if (navigator.userAgent.indexOf("Linux") != -1) os = "Linux";
        if (navigator.userAgent.indexOf("Android") != -1) os = "Android";
        if (/iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream) os = "iOS";
        document.getElementById('operating_system').value = os;

        // Browser Name
        let browser = 'unbekannt';
        if (navigator.userAgent.indexOf("Chrome") != -1) browser = "Chrome";
        else if (navigator.userAgent.indexOf("Safari") != -1) browser = "Safari";
        else if (navigator.userAgent.indexOf("Firefox") != -1) browser = "Firefox";
        else if (navigator.userAgent.indexOf("MSIE") != -1 || !!document.documentMode == true) browser = "IE";
        else if (navigator.userAgent.indexOf("Edge") != -1) browser = "Edge";
        document.getElementById('browser_name').value = browser;

        // Input Type
        document.getElementById('input_type').value = ('ontouchstart' in window || navigator.maxTouchPoints > 0) ? 'Touch' : 'Maus/Tastatur';
    }

    collectTechnicalData();
});
