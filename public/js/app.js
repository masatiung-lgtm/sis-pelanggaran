// Progressive Web App Features
class MobileApp {
    constructor() {
        this.init();
    }

    init() {
        // Register Service Worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/js/service-worker.js')
                .then(registration => {
                    console.log('ServiceWorker registration successful');
                    this.updateApp(registration);
                })
                .catch(error => {
                    console.log('ServiceWorker registration failed:', error);
                });
        }

        // Request Notification Permission
        this.requestNotificationPermission();

        // Install Prompt
        this.handleInstallPrompt();

        // Network Status
        this.handleNetworkStatus();

        // IndexedDB for offline
        this.initIndexedDB();
    }

    requestNotificationPermission() {
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission().then(permission => {
                if (permission === 'granted') {
                    console.log('Notification permission granted');
                }
            });
        }
    }

    handleInstallPrompt() {
        let deferredPrompt;
        
        window.addEventListener('beforeinstallprompt', (e) => {
            // Prevent Chrome 67 and earlier from automatically showing the prompt
            e.preventDefault();
            // Stash the event so it can be triggered later
            deferredPrompt = e;
            
            // Show install button
            this.showInstallButton();
            
            // Handle install button click
            document.getElementById('installAppBtn').addEventListener('click', () => {
                // Hide the install button
                this.hideInstallButton();
                
                // Show the install prompt
                deferredPrompt.prompt();
                
                // Wait for the user to respond to the prompt
                deferredPrompt.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        console.log('User accepted the install prompt');
                    } else {
                        console.log('User dismissed the install prompt');
                    }
                    deferredPrompt = null;
                });
            });
        });
    }

    showInstallButton() {
        if (!document.getElementById('installAppBtn')) {
            const installBtn = document.createElement('button');
            installBtn.id = 'installAppBtn';
            installBtn.className = 'btn btn-success btn-install-app';
            installBtn.innerHTML = '<i class="fas fa-download me-2"></i>Install App';
            installBtn.style.position = 'fixed';
            installBtn.style.bottom = '20px';
            installBtn.style.right = '20px';
            installBtn.style.zIndex = '1000';
            installBtn.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
            
            document.body.appendChild(installBtn);
        }
    }

    hideInstallButton() {
        const installBtn = document.getElementById('installAppBtn');
        if (installBtn) {
            installBtn.remove();
        }
    }

    handleNetworkStatus() {
        if (navigator.onLine) {
            this.showOnlineStatus();
        } else {
            this.showOfflineStatus();
        }

        window.addEventListener('online', () => {
            this.showOnlineStatus();
            this.syncOfflineData();
        });

        window.addEventListener('offline', () => {
            this.showOfflineStatus();
        });
    }

    showOnlineStatus() {
        this.showToast('Koneksi internet tersedia', 'success');
        document.body.classList.remove('offline');
    }

    showOfflineStatus() {
        this.showToast('Anda sedang offline. Data akan disimpan lokal.', 'warning');
        document.body.classList.add('offline');
    }

    initIndexedDB() {
        const request = indexedDB.open('PointPelanggaranDB', 1);

        request.onerror = function(event) {
            console.error('IndexedDB error:', event.target.error);
        };

        request.onupgradeneeded = function(event) {
            const db = event.target.result;
            
            // Create object store for pelanggaran
            if (!db.objectStoreNames.contains('pelanggaran')) {
                const pelanggaranStore = db.createObjectStore('pelanggaran', {
                    keyPath: 'id',
                    autoIncrement: true
                });
                pelanggaranStore.createIndex('siswa_id', 'siswa_id', { unique: false });
                pelanggaranStore.createIndex('tanggal', 'tanggal', { unique: false });
            }

            // Create object store for siswa
            if (!db.objectStoreNames.contains('siswa')) {
                const siswaStore = db.createObjectStore('siswa', {
                    keyPath: 'id'
                });
                siswaStore.createIndex('nis', 'nis', { unique: true });
                siswaStore.createIndex('kelas', 'kelas', { unique: false });
            }
        };
    }

    savePelanggaranOffline(pelanggaranData) {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open('PointPelanggaranDB', 1);

            request.onsuccess = function(event) {
                const db = event.target.result;
                const transaction = db.transaction(['pelanggaran'], 'readwrite');
                const store = transaction.objectStore('pelanggaran');
                
                const addRequest = store.add(pelanggaranData);

                addRequest.onsuccess = function() {
                    console.log('Pelanggaran saved offline:', addRequest.result);
                    resolve(addRequest.result);
                };

                addRequest.onerror = function(event) {
                    console.error('Error saving pelanggaran:', event.target.error);
                    reject(event.target.error);
                };
            };

            request.onerror = function(event) {
                reject(event.target.error);
            };
        });
    }

    syncOfflineData() {
        if ('serviceWorker' in navigator && 'SyncManager' in window) {
            navigator.serviceWorker.ready
                .then(registration => {
                    return registration.sync.register('sync-pelanggaran');
                })
                .then(() => {
                    console.log('Background sync registered');
                })
                .catch(err => {
                    console.error('Background sync failed:', err);
                });
        }
    }

    showToast(message, type = 'info') {
        // Remove existing toast
        const existingToast = document.querySelector('.mobile-toast');
        if (existingToast) {
            existingToast.remove();
        }

        // Create toast
        const toast = document.createElement('div');
        toast.className = `mobile-toast alert alert-${type}`;
        toast.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} me-2"></i>
                <span>${message}</span>
            </div>
        `;
        
        // Style toast
        toast.style.position = 'fixed';
        toast.style.top = '20px';
        toast.style.right = '20px';
        toast.style.zIndex = '9999';
        toast.style.minWidth = '300px';
        toast.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
        toast.style.animation = 'slideIn 0.3s ease';
        
        document.body.appendChild(toast);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    updateApp(registration) {
        if (registration.waiting) {
            // New service worker available
            this.showUpdateNotification(registration);
        }

        registration.addEventListener('updatefound', () => {
            const newWorker = registration.installing;
            
            newWorker.addEventListener('statechange', () => {
                if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                    // New content available
                    this.showUpdateNotification(registration);
                }
            });
        });
    }

    showUpdateNotification(registration) {
        if (!document.getElementById('updateAppBtn')) {
            const updateBtn = document.createElement('button');
            updateBtn.id = 'updateAppBtn';
            updateBtn.className = 'btn btn-warning btn-update-app';
            updateBtn.innerHTML = '<i class="fas fa-sync me-2"></i>Update Tersedia';
            updateBtn.style.position = 'fixed';
            updateBtn.style.top = '20px';
            updateBtn.style.right = '20px';
            updateBtn.style.zIndex = '1000';
            updateBtn.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
            
            updateBtn.addEventListener('click', () => {
                if (registration.waiting) {
                    registration.waiting.postMessage({ type: 'SKIP_WAITING' });
                }
                window.location.reload();
            });
            
            document.body.appendChild(updateBtn);
        }
    }

    // Camera API for mobile
    async capturePhoto() {
        try {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('Camera API not supported');
            }

            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment' },
                audio: false
            });

            const video = document.createElement('video');
            video.srcObject = stream;
            video.play();

            // Create canvas for photo
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            return new Promise((resolve) => {
                video.addEventListener('loadeddata', () => {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    context.drawImage(video, 0, 0);
                    
                    // Stop camera
                    stream.getTracks().forEach(track => track.stop());
                    
                    // Get image data
                    const imageData = canvas.toDataURL('image/jpeg', 0.8);
                    resolve(imageData);
                });
            });

        } catch (error) {
            console.error('Camera error:', error);
            this.showToast('Gagal mengakses kamera', 'error');
            return null;
        }
    }

    // Geolocation API
    getCurrentLocation() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Geolocation not supported'));
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    resolve({
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude,
                        accuracy: position.coords.accuracy
                    });
                },
                (error) => {
                    reject(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        });
    }

    // Vibration API
    vibrate(pattern = [100, 50, 100]) {
        if (navigator.vibrate) {
            navigator.vibrate(pattern);
        }
    }
}

// Initialize mobile app when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.mobileApp = new MobileApp();
    
    // Add mobile-specific styles
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        .mobile-toast {
            animation: slideIn 0.3s ease;
        }
        
        .btn-install-app, .btn-update-app {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(44, 122, 90, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(44, 122, 90, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(44, 122, 90, 0);
            }
        }
        
        /* Mobile optimizations */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0;
                padding: 10px;
            }
            
            .navbar-custom {
                padding: 10px 15px;
            }
            
            .stat-card {
                margin-bottom: 10px;
            }
            
            .btn {
                padding: 10px 15px;
                font-size: 14px;
            }
            
            .table-responsive {
                font-size: 14px;
            }
            
            .form-control, .form-select {
                font-size: 16px; /* Prevents zoom on iOS */
            }
        }
        
        /* Dark mode support */
        @media (prefers-color-scheme: dark) {
            body {
                background-color: #121212;
                color: #ffffff;
            }
            
            .card {
                background-color: #1e1e1e;
                color: #ffffff;
            }
            
            .table {
                color: #ffffff;
            }
            
            .table-hover tbody tr:hover {
                background-color: rgba(255, 255, 255, 0.05);
            }
        }
    `;
    document.head.appendChild(style);
});