// PWA Registration Script for GulayGuideAI
console.log('[PWA] Initializing Progressive Web App...');

if ('serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
        try {
            const registration = await navigator.serviceWorker.register('/service-worker.js', {
                scope: '/'
            });
            console.log('[PWA] Service Worker registered successfully:', registration);
            
            // Check for updates periodically
            setInterval(() => {
                registration.update().catch(err => {
                    console.warn('[PWA] Error checking for service worker updates:', err);
                });
            }, 60000); // Check every minute
            
        } catch (error) {
            console.warn('[PWA] Service Worker registration failed:', error);
        }
    });
} else {
    console.warn('[PWA] Service Workers not supported');
}

// PWA Installation Prompt
let deferredPrompt;

window.addEventListener('beforeinstallprompt', event => {
    console.log('[PWA] Install prompt available');
    event.preventDefault();
    deferredPrompt = event;
    
    // Show install button
    showInstallPrompt();
});

window.addEventListener('appinstalled', () => {
    console.log('[PWA] App installed successfully');
    deferredPrompt = null;
    hideInstallPrompt();
});

function showInstallPrompt() {
    const installPrompt = document.getElementById('pwa-install-prompt');
    if (installPrompt) {
        installPrompt.style.display = 'flex';
    }
}

function hideInstallPrompt() {
    const installPrompt = document.getElementById('pwa-install-prompt');
    if (installPrompt) {
        installPrompt.style.display = 'none';
    }
}

// Install button handler
function installPWA() {
    if (deferredPrompt) {
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then(choiceResult => {
            if (choiceResult.outcome === 'accepted') {
                console.log('[PWA] User accepted the install prompt');
            } else {
                console.log('[PWA] User dismissed the install prompt');
            }
            deferredPrompt = null;
        });
    }
}

// Detect if app is running standalone
function isStandalone() {
    return (
        (navigator.standalone === true) ||
        (window.matchMedia('(display-mode: standalone)').matches)
    );
}

console.log('[PWA] Standalone mode:', isStandalone());

// Export for use in other scripts
window.PWA = {
    installPWA,
    isStandalone
};

console.log('[PWA] Initialization complete');
