let currentStep = 1;
const totalSteps = 4;

function validateStep(step) {
    console.log('validateStep called with step=' + step + ', currentStep=' + currentStep);
    if (step < currentStep) {
        console.log('validateStep: moving backward, skipping validation');
        return true;
    }

    const stepId = 'step-' + currentStep;
    const errorEl = document.getElementById('error-' + stepId);
    let isValid = true;

    if (currentStep === 1) {
        const expYears = document.querySelector('input[name="exp_years"]:checked');
        const goalMain = document.querySelector('input[name="goal_main"]:checked');
        console.log('Step 1 validation: expYears=' + (expYears ? expYears.value : 'NOT CHECKED') + ', goalMain=' + (goalMain ? goalMain.value : 'NOT CHECKED'));
        if (!expYears || !goalMain) {
            isValid = false;
        }
    } else if (currentStep === 2) {
        const setup = document.querySelector('input[name="setup"]:checked');
        const sunlight = document.querySelector('input[name="sunlight"]:checked');
        const watering = document.querySelector('input[name="watering"]:checked');
        console.log('Step 2 validation: setup=' + (setup ? setup.value : 'NOT CHECKED') + ', sunlight=' + (sunlight ? sunlight.value : 'NOT CHECKED') + ', watering=' + (watering ? watering.value : 'NOT CHECKED'));
        if (!setup || !sunlight || !watering) {
            isValid = false;
        }
    } else if (currentStep === 3) {
        const plants = document.querySelectorAll('input[name="plants"]:checked');
        console.log('Step 3 validation: ' + plants.length + ' plants selected');
        if (plants.length === 0) {
            isValid = false;
        }
    } else if (currentStep === 4) {
        const challenges = document.querySelectorAll('input[name="challenges"]:checked');
        console.log('Step 4 validation: ' + challenges.length + ' challenges selected');
        if (challenges.length === 0) {
            isValid = false;
        }
    }

    if (errorEl) {
        errorEl.classList.toggle('show', !isValid);
    }

    console.log('validateStep: isValid=' + isValid);
    return isValid;
}

function skipSurvey() {
    console.log('=== skipSurvey() called ===');
    fetch('/survey/skip', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
        }
    })
    .then(response => {
        console.log('Skip response status:', response.status);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Skip response data:', data);
        if (data.success) {
            console.log('Redirecting to dashboard');
            window.location.href = '/dashboard';
        } else {
            console.error('Skip failed:', data);
            appAlert('Error skipping survey: ' + (data.error || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Skip survey error:', error);
        appAlert('Error skipping survey. Please try again.');
    });
}

function goTo(step) {
    console.log('=== goTo(' + step + ') called, currentStep=' + currentStep + ' ===');
    if (step < 1 || step > totalSteps) {
        console.log('goTo: step out of bounds, returning');
        return;
    }

    if (!validateStep(step)) {
        console.log('goTo: validation failed for step ' + step);
        return;
    }

    console.log('goTo: validation passed, proceeding to step ' + step);
    document.getElementById('step-' + currentStep).classList.remove('active');

    for (let i = 1; i <= totalSteps; i++) {
        const dot   = document.getElementById('sdot-' + i);
        const label = document.getElementById('slabel-' + i);
        const desc  = document.getElementById('sdesc-' + i);

        dot.classList.remove('active', 'done');
        label.classList.remove('active', 'done');
        desc.classList.remove('active', 'done');

        if (i < step) {
            dot.classList.add('done');
            dot.textContent = '✓';
            label.classList.add('done');
            desc.classList.add('done');
        } else if (i === step) {
            dot.classList.add('active');
            dot.textContent = i;
            label.classList.add('active');
            desc.classList.add('active');
        } else {
            dot.textContent = i;
        }
    }

    const pct = (step / totalSteps) * 100;
    const fill = document.getElementById('progressFill');
    const label = document.getElementById('progressLabel');
    if (fill) { fill.style.width = pct + '%'; }
    if (label) { label.textContent = 'Step ' + step + ' of ' + totalSteps; }

    currentStep = step;
    document.getElementById('step-' + step).classList.add('active');
    const rightPanel = document.querySelector('.right-panel');
    if (rightPanel) {
        rightPanel.scrollTo({ top: 0, behavior: 'smooth' });
    }
    console.log('goTo: successfully moved to step ' + step);
}

function completeSurvey() {
    if (!validateStep(5)) {
        const errorEl = document.getElementById('error-step-4');
        const challenges = document.querySelectorAll('input[name="challenges"]:checked');
        if (challenges.length === 0 && errorEl) {
            errorEl.classList.add('show');
        }
        return;
    }

    const formData = new FormData();
    const inputs = document.querySelectorAll('input:checked, input[type="range"], textarea');
    console.log('Collecting form data...');

    inputs.forEach(input => {
        if (input.type === 'checkbox') {
            formData.append(input.name + '[]', input.value);
        } else if (input.type === 'radio' && input.checked) {
            formData.append(input.name, input.value);
        } else if (input.type === 'range') {
            formData.append(input.name, input.value);
        } else if (input.tagName === 'TEXTAREA') {
            formData.append(input.name, input.value);
        }
    });

    fetch('/survey', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
        },
        body: formData
    })
    .then(response => {
        console.log('Survey submission response status:', response.status);
        if (response.status === 401) {
            window.location.href = '/login';
            return null;
        }
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data === null) return;
        console.log('Survey submission response data:', data);
        if (data && data.success) {
            console.log('Survey submission successful, redirecting to dashboard');
            window.location.href = '/dashboard';
        } else {
            console.error('Survey submission failed:', data);
            appAlert('Error saving survey: ' + (data?.error || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Survey submission error:', error);
        appAlert('Error submitting survey. Please try again.');
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const retakeMessage = localStorage.getItem('retakeMessage');
    if (retakeMessage) {
        if (typeof toast === 'function') {
            toast(retakeMessage);
        } else {
            appAlert(retakeMessage);
        }
        localStorage.removeItem('retakeMessage');
    }
});
