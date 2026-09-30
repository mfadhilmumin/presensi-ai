import apiClient from '../api/client.js';
import { navigate } from '../router.js';
import { isAuthenticated, isStudent } from '../auth/auth.js';
import { getSchoolName } from '../services/schoolProfileService.js';

const SESSION_ID_KEY = 'attendance_session_id';

export function saveSessionId(sessionId) {
    sessionStorage.setItem(SESSION_ID_KEY, sessionId);
}

export function getSessionId() {
    return sessionStorage.getItem(SESSION_ID_KEY);
}

export function clearSessionId() {
    sessionStorage.removeItem(SESSION_ID_KEY);
}

export function renderAttendancePage() {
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
                            <h1 class="text-2xl font-bold text-gray-900">Cek Sesi Presensi</h1>
                            <p class="text-gray-600 mt-1">Periksa jadwal presensi aktif untuk hari ini</p>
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

                    <div id="session-content">
                        ${renderLoadingState()}
                    </div>
                </div>
            </main>
        </div>
    `;

    document.getElementById('back-btn')?.addEventListener('click', () => {
        navigate('/dashboard');
    });

    fetchSession();
}

function renderLoadingState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="flex justify-center items-center">
                <svg class="animate-spin h-8 w-8 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <p class="mt-4 text-gray-600">Memeriksa sesi presensi...</p>
        </div>
    `;
}

function renderNoSessionState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Presensi Belum Dibuka</h2>
            <p class="text-gray-600 mb-6">Tidak ada sesi presensi aktif saat ini. Silakan cek kembali nanti.</p>
            <button 
                id="back-to-dashboard"
                class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
            >
                Kembali ke Dashboard
            </button>
        </div>
    `;
}

function renderActiveSessionState(session) {
    const startTime = formatDateTime(session.start_time);
    const endTime = formatDateTime(session.end_time);
    const statusColor = getStatusColor(session.status);
    const statusLabel = getStatusLabel(session.status);
    const className = session.class?.name || 'Semua Kelas (Global)';
    const sessionName = session.name || session.type === 'check_in' ? 'Presensi Masuk' : 'Presensi Pulang';

    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-blue-50 px-6 py-4 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">Sesi Presensi Aktif</h2>
                    <span class="px-2 py-1 text-xs font-medium ${statusColor} rounded-full">${statusLabel}</span>
                </div>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-sm text-gray-500">Nama Sesi</dt>
                        <dd class="mt-1 text-lg font-medium text-gray-900">${sessionName}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Kelas</dt>
                        <dd class="mt-1 text-lg font-medium text-gray-900">${className}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Tipe</dt>
                        <dd class="mt-1 text-lg font-medium text-gray-900 capitalize">${session.type || '-'}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Status</dt>
                        <dd class="mt-1 text-lg font-medium text-gray-900 capitalize">${session.status || '-'}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sm text-gray-500">Waktu Mulai</dt>
                        <dd class="mt-1 text-lg font-medium text-gray-900">${startTime}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sm text-gray-500">Waktu Selesai</dt>
                        <dd class="mt-1 text-lg font-medium text-gray-900">${endTime}</dd>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-200">
                    <button 
                        id="continue-btn"
                        class="w-full px-4 py-3 text-base font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Lanjutkan Presensi
                    </button>
                </div>
            </div>
        </div>
    `;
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
        });
    } catch {
        return dateString;
    }
}

function getStatusColor(status) {
    switch (status) {
        case 'active': return 'bg-green-100 text-green-800';
        case 'completed': return 'bg-blue-100 text-blue-800';
        case 'cancelled': return 'bg-red-100 text-red-800';
        default: return 'bg-gray-100 text-gray-800';
    }
}

function getStatusLabel(status) {
    switch (status) {
        case 'active': return 'Aktif';
        case 'completed': return 'Selesai';
        case 'cancelled': return 'Dibatalkan';
        default: return 'Tidak Diketahui';
    }
}

async function fetchSession() {
    try {
        const response = await apiClient.get('/student/session');
        const { data, meta } = response.data;

        const contentEl = document.getElementById('session-content');

        if (!data) {
            contentEl.innerHTML = renderNoSessionState();
            document.getElementById('back-to-dashboard')?.addEventListener('click', () => {
                navigate('/dashboard');
            });
        } else {
            saveSessionId(data.session_id);
            contentEl.innerHTML = renderActiveSessionState(data);
            document.getElementById('continue-btn')?.addEventListener('click', () => {
                navigate('/attendance/location');
            });
        }
    } catch (error) {
        const contentEl = document.getElementById('session-content');
        let errorMessage = 'Gagal memuat sesi presensi';

        if (error.response?.status === 401) {
            errorMessage = 'Sesi login berakhir. Silakan login ulang.';
        } else if (error.response?.status === 403) {
            errorMessage = 'Akses ditolak. Hanya untuk siswa.';
        } else if (error.response?.status >= 500) {
            errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        } else if (error.response?.data?.error?.message) {
            errorMessage = error.response.data.error.message;
        }

        contentEl.innerHTML = `
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
                <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <h2 class="text-xl font-semibold text-gray-900 mb-2">Gagal Memuat Data</h2>
                <p class="text-gray-600 mb-6">${errorMessage}</p>
                <div class="flex justify-center space-x-3">
                    <button 
                        id="retry-btn"
                        class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Coba Lagi
                    </button>
                    <button 
                        id="back-to-dashboard-error"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Kembali ke Dashboard
                    </button>
                </div>
            </div>
        `;

        document.getElementById('retry-btn')?.addEventListener('click', () => {
            contentEl.innerHTML = renderLoadingState();
            fetchSession();
        });

        document.getElementById('back-to-dashboard-error')?.addEventListener('click', () => {
            navigate('/dashboard');
        });
    }
}