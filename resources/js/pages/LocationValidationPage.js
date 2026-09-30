import apiClient from '../api/client.js';
import { navigate } from '../router.js';
import { isAuthenticated, isStudent } from '../auth/auth.js';
import { getSchoolName } from '../services/schoolProfileService.js';

const LOCATION_STATE_KEY = 'location_validation_result';

export function saveLocationResult(result) {
    sessionStorage.setItem(LOCATION_STATE_KEY, JSON.stringify(result));
}

export function getLocationResult() {
    const stored = sessionStorage.getItem(LOCATION_STATE_KEY);
    return stored ? JSON.parse(stored) : null;
}

export function clearLocationResult() {
    sessionStorage.removeItem(LOCATION_STATE_KEY);
}

export function renderLocationValidationPage() {
    if (!isAuthenticated() || !isStudent()) {
        navigate('/login');
        return;
    }

    const schoolName = getSchoolName();
    const app = document.getElementById('app');
    app.innerHTML = `
        <div class="min-h-screen bg-gray-50">
            <header class="bg-white shadow-sm">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between items-center h-16">
                        <div class="flex items-center">
                            <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                            <span class="ml-2 text-xl font-bold text-gray-900">${schoolName}</span>
                        </div>
                        <div class="flex items-center space-x-4">
                            <span class="text-sm text-gray-700">Siswa</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="max-w-2xl mx-auto">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">Validasi Lokasi</h1>
                            <p class="text-gray-600 mt-1">Sistem akan memverifikasi lokasi Anda sebelum presensi</p>
                        </div>
                        <button 
                            id="back-btn"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                        >
                            <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                            </svg>
                            Kembali
                        </button>
                    </div>

                    <div id="location-content">
                        ${renderRequestLocationState()}
                    </div>
                </div>
            </main>
        </div>
    `;

    document.getElementById('back-btn')?.addEventListener('click', () => {
        navigate('/attendance');
    });

    requestLocation();
}

function renderRequestLocationState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="flex justify-center items-center">
                <svg class="animate-spin h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-semibold text-gray-900">Mengambil lokasi perangkat...</h2>
            <p class="text-gray-600 mt-2">Mohon izinkan akses lokasi untuk melanjutkan presensi</p>
        </div>
    `;
}

function renderPermissionDeniedState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Izin Lokasi Ditolak</h2>
            <p class="text-gray-600 mb-6">Izin lokasi diperlukan untuk presensi. Silakan aktifkan izin lokasi pada pengaturan browser Anda.</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retry-location-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
                <button 
                    id="back-to-attendance-btn"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Kembali
                </button>
            </div>
        </div>
    `;
}

function renderLocationValidState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Lokasi Berhasil Diverifikasi</h2>
            <p class="text-gray-600 mb-6">Lokasi Anda berada dalam radius sekolah. Anda dapat melanjutkan presensi.</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="continue-btn"
                    class="px-6 py-2.5 text-base font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Lanjutkan
                </button>
            </div>
        </div>
    `;
}

function renderLocationInvalidState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Penolakan Presensi</h2>
            <p class="text-gray-600 mb-6">Anda berada di luar area sekolah. Silakan berada dalam radius sekolah untuk melakukan presensi.</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retry-location-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
                <button 
                    id="back-to-attendance-btn"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Kembali
                </button>
            </div>
        </div>
    `;
}

function renderApiErrorState(message) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Terjadi Kesalahan</h2>
            <p class="text-gray-600 mb-6">${message}</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retry-location-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
                <button 
                    id="back-to-attendance-btn"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Kembali
                </button>
            </div>
        </div>
    `;
}

function requestLocation() {
    if (!navigator.geolocation) {
        const contentEl = document.getElementById('location-content');
        contentEl.innerHTML = renderApiErrorState('Browser tidak mendukung geolocation.');
        attachRetryButton();
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (position) => {
            const { latitude, longitude } = position.coords;
            validateLocation(latitude, longitude);
        },
        (error) => {
            const contentEl = document.getElementById('location-content');

            switch (error.code) {
                case error.PERMISSION_DENIED:
                    contentEl.innerHTML = renderPermissionDeniedState();
                    break;
                case error.POSITION_UNAVAILABLE:
                    contentEl.innerHTML = renderApiErrorState('Lokasi tidak tersedia. Pastikan perangkat memiliki GPS aktif.');
                    break;
                case error.TIMEOUT:
                    contentEl.innerHTML = renderApiErrorState('Waktu pengambilan lokasi habis. Silakan coba lagi.');
                    break;
                default:
                    contentEl.innerHTML = renderApiErrorState('Gagal mengambil lokasi. Silakan coba lagi.');
                    break;
            }

            attachRetryButton();
            attachBackButton();
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0,
        }
    );
}

async function validateLocation(latitude, longitude) {
    const contentEl = document.getElementById('location-content');
    contentEl.innerHTML = renderRequestLocationState();

    try {
        const response = await apiClient.post('/student/location/validate', {
            latitude,
            longitude,
        });

        const { valid, message } = response.data;

        if (valid) {
            saveLocationResult({
                valid: true,
                latitude,
                longitude,
                message,
                timestamp: new Date().toISOString(),
            });
            contentEl.innerHTML = renderLocationValidState();
        } else {
            saveLocationResult({
                valid: false,
                latitude,
                longitude,
                message,
                timestamp: new Date().toISOString(),
            });
            contentEl.innerHTML = renderLocationInvalidState();
        }

        attachRetryButton();
        attachBackButton();

        if (valid) {
            document.getElementById('continue-btn')?.addEventListener('click', () => {
                navigate('/attendance/camera');
            });
        }
    } catch (error) {
        let errorMessage = 'Gagal memvalidasi lokasi';

        if (error.response?.status === 401) {
            errorMessage = 'Sesi login berakhir. Silakan login ulang.';
        } else if (error.response?.status === 403) {
            errorMessage = 'Akses ditolak.';
        } else if (error.response?.status === 422) {
            errorMessage = 'Data lokasi tidak valid.';
        } else if (error.response?.status >= 500) {
            errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        } else if (error.response?.data?.error?.message) {
            errorMessage = error.response.data.error.message;
        }

        contentEl.innerHTML = renderApiErrorState(errorMessage);
        attachRetryButton();
        attachBackButton();
    }
}

function attachRetryButton() {
    document.getElementById('retry-location-btn')?.addEventListener('click', () => {
        requestLocation();
    });
}

function attachBackButton() {
    document.getElementById('back-to-attendance-btn')?.addEventListener('click', () => {
        navigate('/attendance');
    });
}
