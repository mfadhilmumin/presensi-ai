import apiClient from '../api/client.js';
import { navigate } from '../router.js';
import { isAuthenticated, isStudent } from '../auth/auth.js';
import { getSessionId } from './AttendancePage.js';
import { getLocationResult, clearLocationResult } from './LocationValidationPage.js';
import { getCapturedImage, clearCapturedImage } from './CameraCapturePage.js';
import { getSchoolName } from '../services/schoolProfileService.js';

const SUBMIT_ATTEMPT_KEY = 'submit_attempt_count';
const QUEUE_ID_KEY = 'attendance_queue_id';

export function saveQueueId(queueId) {
    sessionStorage.setItem(QUEUE_ID_KEY, queueId);
}

export function getQueueId() {
    return sessionStorage.getItem(QUEUE_ID_KEY);
}

export function clearQueueId() {
    sessionStorage.removeItem(QUEUE_ID_KEY);
}

export function renderAttendanceSubmitPage() {
    if (!isAuthenticated() || !isStudent()) {
        navigate('/login');
        return;
    }

    const locationResult = getLocationResult();
    if (!locationResult || !locationResult.valid) {
        navigate('/attendance/location');
        return;
    }

    const capturedImage = getCapturedImage();
    if (!capturedImage) {
        navigate('/attendance/camera');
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
                            <h1 class="text-2xl font-bold text-gray-900">Kirim Presensi</h1>
                            <p class="text-gray-600 mt-1">Kirimkan permintaan presensi Anda</p>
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

                    <div id="submit-content">
                        ${renderPreparingState()}
                    </div>
                </div>
            </main>
        </div>
    `;

    document.getElementById('back-btn')?.addEventListener('click', () => {
        navigate('/attendance/camera');
    });

    submitAttendance();
}

function renderPreparingState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="flex justify-center items-center">
                <svg class="animate-spin h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-semibold text-gray-900">Menyiapkan presensi...</h2>
            <p class="text-gray-600 mt-2">Memuat data sesi dan foto wajah</p>
        </div>
    `;
}

function renderSubmittingState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="flex justify-center items-center">
                <svg class="animate-spin h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-semibold text-gray-900">Mengirim presensi...</h2>
            <p class="text-gray-600 mt-2">Mohon tunggu, data sedang diproses</p>
        </div>
    `;
}

function renderSuccessState(data) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Presensi Berhasil Dikirim</h2>
            <p class="text-gray-600 mb-6">${data.meta?.message || 'Permintaan presensi berhasil dikirim ke server.'}</p>
            <div class="bg-gray-50 rounded-lg p-4 mb-6 text-left">
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Queue ID</span>
                        <span class="text-sm font-medium text-gray-900">${data.data?.id || '-'}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Status</span>
                        <span class="px-2 py-0.5 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full capitalize">${data.data?.status || 'pending'}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Student ID</span>
                        <span class="text-sm font-medium text-gray-900">${data.data?.student_id || '-'}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Session ID</span>
                        <span class="text-sm font-medium text-gray-900">${data.data?.session_id || '-'}</span>
                    </div>
                </div>
            </div>
            <div class="flex justify-center space-x-3">
                <button 
                    id="status-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Lihat Status Presensi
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

function renderErrorState(message) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Gagal Mengirim Presensi</h2>
            <p class="text-gray-600 mb-6">${message}</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retry-submit-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
                <button 
                    id="back-to-camera-btn"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Kembali ke Kamera
                </button>
            </div>
        </div>
    `;
}

async function submitAttendance() {
    const sessionId = getSessionId();
    const capturedImage = getCapturedImage();
    const locationResult = getLocationResult();

    if (!sessionId) {
        navigate('/attendance');
        return;
    }

    if (!capturedImage) {
        navigate('/attendance/camera');
        return;
    }

    const contentEl = document.getElementById('submit-content');

    console.log("Attendance submit started");
    console.log("Session ID:", sessionId);
    console.log("Captured image base64 length:", capturedImage.length, "characters");
    console.log("Estimated image size:", Math.round(capturedImage.length * 0.75 / 1024, 2), "KB");

    try {
        const payload = {
            attendance_session_id: sessionId,
            face_image: capturedImage,
        };

        // Include location data if available from validation step
        if (locationResult && locationResult.valid) {
            payload.latitude = locationResult.latitude;
            payload.longitude = locationResult.longitude;
        }

        const response = await apiClient.post('/student/attendance', payload);

        const { data, meta } = response.data;

        saveSubmitAttempt(1);
        saveQueueId(data.id);

        clearCapturedImage();
        clearLocationResult();

        contentEl.innerHTML = renderSuccessState({ data, meta });

        document.getElementById('status-btn')?.addEventListener('click', () => {
            navigate('/attendance/status');
        });

        document.getElementById('back-to-dashboard-btn')?.addEventListener('click', () => {
            navigate('/dashboard');
        });

    } catch (error) {
        let errorMessage = 'Gagal mengirim presensi';

        if (error.response?.status === 401) {
            errorMessage = 'Sesi login berakhir. Silakan login ulang.';
        } else if (error.response?.status === 400) {
            errorMessage = error.response.data?.error?.message || 'Data tidak valid.';
        } else if (error.response?.status === 403) {
            // Check if it's a location validation error
            const errorCode = error.response?.data?.error?.code;
            if (errorCode === 'OUTSIDE_SCHOOL_AREA') {
                errorMessage = error.response.data?.error?.message || 'Anda berada di luar area sekolah.';
            } else {
                errorMessage = error.response.data?.error?.message || 'Akses ditolak.';
            }
        } else if (error.response?.status === 404) {
            errorMessage = error.response.data?.error?.message || 'Sesi presensi tidak ditemukan.';
        } else if (error.response?.status >= 500) {
            errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        } else if (error.response?.data?.error?.message) {
            errorMessage = error.response.data.error.message;
        }

        contentEl.innerHTML = renderErrorState(errorMessage);

        document.getElementById('retry-submit-btn')?.addEventListener('click', () => {
            submitAttendance();
        });

        document.getElementById('back-to-camera-btn')?.addEventListener('click', () => {
            navigate('/attendance/camera');
        });
    }
}

function saveSubmitAttempt(count) {
    sessionStorage.setItem(SUBMIT_ATTEMPT_KEY, String(count));
}

export function getSubmitAttempt() {
    return sessionStorage.getItem(SUBMIT_ATTEMPT_KEY);
}
