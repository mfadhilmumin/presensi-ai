import apiClient from '../api/client.js';
import { navigate } from '../router.js';
import { isAuthenticated, isStudent } from '../auth/auth.js';
import { getQueueId, saveQueueId, clearQueueId } from './AttendanceSubmitPage.js';
import { getSchoolName } from '../services/schoolProfileService.js';

let pollingInterval = null;
let pollingCleanupListeners = [];

export function renderProcessingStatusPage() {
    stopPollingCleanup();

    if (!isAuthenticated() || !isStudent()) {
        navigate('/login');
        return;
    }

    const queueId = getQueueId();
    if (!queueId) {
        navigate('/attendance/submit');
        return;
    }

    saveQueueId(queueId);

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
                            <h1 class="text-2xl font-bold text-gray-900">Status Presensi</h1>
                            <p class="text-gray-600 mt-1">Memantau proses verifikasi presensi Anda</p>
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

                    <div id="status-content">
                        ${renderLoadingState()}
                    </div>
                </div>
            </main>
        </div>
    `;

    document.getElementById('back-btn')?.addEventListener('click', () => {
        stopPolling();
        navigate('/attendance/submit');
    });

    checkStatus();
    startPolling();
    setupPollingCleanup();
}

function setupPollingCleanup() {
    const onLogout = () => {
        stopPolling();
    };

    const onPageHide = () => {
        stopPolling();
    };

    const onHashChange = () => {
        stopPolling();
    };

    window.addEventListener('auth:logout', onLogout);
    window.addEventListener('pagehide', onPageHide);
    window.addEventListener('hashchange', onHashChange);

    pollingCleanupListeners = [
        { event: 'auth:logout', handler: onLogout },
        { event: 'pagehide', handler: onPageHide },
        { event: 'hashchange', handler: onHashChange },
    ];
}

function stopPollingCleanup() {
    pollingCleanupListeners.forEach(({ event, handler }) => {
        window.removeEventListener(event, handler);
    });
    pollingCleanupListeners = [];
}

function renderLoadingState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="flex justify-center items-center">
                <svg class="animate-spin h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-semibold text-gray-900">Memuat status presensi...</h2>
            <p class="text-gray-600 mt-2">Mohon tunggu sebentar</p>
        </div>
    `;
}

function renderPendingState(queueId, submittedAt) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Presensi sedang menunggu proses AI</h2>
            <p class="text-gray-600 mb-6">Presensi Anda sedang menunggu untuk diproses oleh sistem AI.</p>
            <div class="bg-gray-50 rounded-lg p-4 mb-6 text-left">
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Queue ID</span>
                        <span class="text-sm font-medium text-gray-900">${queueId}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Waktu Submit</span>
                        <span class="text-sm font-medium text-gray-900">${submittedAt || '-'}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-500">Status</span>
                        <span class="px-2 py-0.5 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full capitalize">pending</span>
                    </div>
                </div>
            </div>
            <div class="flex justify-center">
                <div class="flex items-center space-x-2 text-sm text-gray-500">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Memantau perkembangan...</span>
                </div>
            </div>
        </div>
    `;
}

function renderProcessingState(queueId) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">AI sedang melakukan verifikasi wajah</h2>
            <p class="text-gray-600 mb-6">Sistem AI sedang memverifikasi wajah Anda. Silakan tunggu.</p>
            <div class="bg-gray-50 rounded-lg p-4 mb-6 text-left">
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Queue ID</span>
                        <span class="text-sm font-medium text-gray-900">${queueId}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-500">Status</span>
                        <span class="px-2 py-0.5 text-xs font-medium bg-blue-100 text-blue-800 rounded-full capitalize">processing</span>
                    </div>
                </div>
            </div>
            <div class="flex justify-center">
                <div class="flex items-center space-x-2 text-sm text-gray-500">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Memantau perkembangan...</span>
                </div>
            </div>
        </div>
    `;
}

function renderProcessedState(queueId, processedAt, attendanceRecord, aiResult) {
    const attendanceStatus = attendanceRecord?.status || 'unknown';
    const attendanceStatusLabel = attendanceRecord?.status_label || attendanceStatus;
    const checkInTime = attendanceRecord?.check_in_at ? formatDateTime(attendanceRecord.check_in_at) : '-';
    const similarity = aiResult?.similarity ?? attendanceRecord?.face_similarity ?? '-';
    const livenessScore = aiResult?.liveness_score ?? attendanceRecord?.liveness_score ?? '-';
    const livenessPassed = aiResult?.liveness_passed ?? false;
    const livenessLabel = livenessPassed ? 'Liveness Lulus' : 'Liveness Gagal';
    const faceQuality = aiResult?.face_quality ?? '-';
    const processingTime = aiResult?.processing_time_ms ? `${aiResult.processing_time_ms} ms` : '-';

    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Presensi Berhasil</h2>
            <p class="text-gray-600 mb-6">Presensi Anda telah berhasil diverifikasi.</p>
            <div class="bg-gray-50 rounded-lg p-4 mb-6 text-left">
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Queue ID</span>
                        <span class="text-sm font-medium text-gray-900">${queueId}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-500">Status</span>
                        <span class="px-2 py-0.5 text-xs font-medium bg-green-100 text-green-800 rounded-full capitalize">processed</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Waktu Proses</span>
                        <span class="text-sm font-medium text-gray-900">${processedAt || '-'}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Status Presensi</span>
                        <span class="text-sm font-medium text-gray-900">${attendanceStatusLabel}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Jam Masuk</span>
                        <span class="text-sm font-medium text-gray-900">${checkInTime}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Similarity Score</span>
                        <span class="text-sm font-medium text-gray-900">${similarity}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Liveness</span>
                        <span class="text-sm font-medium text-gray-900">${livenessLabel} (${livenessScore})</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Face Quality</span>
                        <span class="text-sm font-medium text-gray-900">${faceQuality}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Processing Time</span>
                        <span class="text-sm font-medium text-gray-900">${processingTime}</span>
                    </div>
                </div>
            </div>
            <div class="flex justify-center">
                <button 
                    id="back-to-dashboard-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Kembali ke Dashboard
                </button>
            </div>
        </div>
    `;
}

function renderFailedState(queueId, errorMessage, processedAt) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Presensi Gagal</h2>
            <p class="text-gray-600 mb-6">${errorMessage || 'Terjadi kesalahan saat memproses presensi Anda.'}</p>
            <div class="bg-gray-50 rounded-lg p-4 mb-6 text-left">
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Queue ID</span>
                        <span class="text-sm font-medium text-gray-900">${queueId}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-500">Status</span>
                        <span class="px-2 py-0.5 text-xs font-medium bg-red-100 text-red-800 rounded-full capitalize">failed</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Waktu Proses</span>
                        <span class="text-sm font-medium text-gray-900">${processedAt || '-'}</span>
                    </div>
                </div>
            </div>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retry-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
                <button 
                    id="back-to-dashboard-btn"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Kembali ke Dashboard
                </button>
            </div>
        </div>
    `;
}

function renderApiErrorState(message) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Terjadi Kesalahan</h2>
            <p class="text-gray-600 mb-6">${message}</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retry-status-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
                <button 
                    id="back-to-submit-btn"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Kembali ke Submit
                </button>
            </div>
        </div>
    `;
}

async function checkStatus() {
    const queueId = getQueueId();
    if (!queueId) {
        navigate('/attendance/submit');
        return;
    }

    const contentEl = document.getElementById('status-content');

    try {
        const response = await apiClient.get(`/student/attendance/queue/${queueId}`);

        const { data } = response.data;
        const status = data.status;
        const submittedAt = data.created_at ? formatDateTime(data.created_at) : '-';
        const processedAt = data.processed_at ? formatDateTime(data.processed_at) : '-';
        const aiResult = data.result ?? {};
        const attendanceRecord = data.attendance_record ?? null;
        const errorMessage = data.error_message;

        switch (status) {
            case 'pending':
                contentEl.innerHTML = renderPendingState(queueId, submittedAt);
                startPolling();
                break;
            case 'processing':
                contentEl.innerHTML = renderProcessingState(queueId, submittedAt);
                startPolling();
                break;
            case 'processed':
                contentEl.innerHTML = renderProcessedState(queueId, processedAt, attendanceRecord, aiResult);
                stopPolling();
                document.getElementById('back-to-dashboard-btn')?.addEventListener('click', () => {
                    navigate('/dashboard');
                });
                break;
            case 'failed':
                contentEl.innerHTML = renderFailedState(queueId, errorMessage, processedAt);
                stopPolling();
                document.getElementById('retry-btn')?.addEventListener('click', () => {
                    navigate('/attendance/submit');
                });
                document.getElementById('back-to-dashboard-btn')?.addEventListener('click', () => {
                    navigate('/dashboard');
                });
                break;
            default:
                contentEl.innerHTML = renderApiErrorState(`Status tidak diketahui: ${status}`);
                stopPolling();
                break;
        }

        attachBackButton();

    } catch (error) {
        const contentEl = document.getElementById('status-content');
        let errorMessage = 'Gagal memuat status presensi';

        if (error.response?.status === 401) {
            errorMessage = 'Sesi login berakhir. Silakan login ulang.';
        } else if (error.response?.status === 403) {
            errorMessage = 'Akses ditolak.';
        } else if (error.response?.status === 404) {
            errorMessage = 'Queue tidak ditemukan.';
        } else if (error.response?.status >= 500) {
            errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        } else if (error.response?.data?.error?.message) {
            errorMessage = error.response.data.error.message;
        }

        stopPolling();
        contentEl.innerHTML = renderApiErrorState(errorMessage);

        document.getElementById('retry-status-btn')?.addEventListener('click', () => {
            startPolling();
            checkStatus();
        });

        document.getElementById('back-to-submit-btn')?.addEventListener('click', () => {
            navigate('/attendance/submit');
        });

        attachBackButton();
    }
}

function startPolling() {
    stopPolling();
    pollingInterval = setInterval(() => {
        checkStatus();
    }, 5000);
}

function stopPolling() {
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }
}

function attachBackButton() {
    document.getElementById('back-btn')?.addEventListener('click', () => {
        stopPolling();
        navigate('/attendance/submit');
    });
}

function formatDateTime(dateString) {
    if (!dateString) return '-';
    try {
        const date = new Date(dateString);
        return date.toLocaleString('id-ID', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        });
    } catch {
        return dateString;
    }
}
