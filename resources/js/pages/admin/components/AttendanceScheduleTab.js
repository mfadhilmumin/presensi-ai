import apiClient from '../../../api/client.js';
import { attachAdminLayoutHandlers } from '../../../components/admin/AdminLayout.js';

let attendanceSessions = [];
let availableClasses = [];
let isCreatingSession = false;
let isEditingSession = false;
let editingSessionId = null;
let classSelectionMode = 'all';
let selectedClassIds = [];

export function renderAttendanceScheduleTab() {
    loadSessionsData();
}

export function attachAttendanceScheduleHandlers() {
    attachAdminLayoutHandlers();
    attachMainHandlers();
}

function renderLoadingState() {
    return `
        <div class="text-center py-12">
            <div class="mx-auto w-16 h-16 bg-gray-200 rounded-full animate-pulse flex items-center justify-center">
                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17h2M7 17h10M7 17l1-3h8l1 3M7 17L5 14h14l-2 3M7 17l2-3h10l2 3"></path>
                </svg>
            </div>
            <h3 class="mt-4 text-lg font-medium text-gray-900">Memuat jadwal presensi...</h3>
            <p class="mt-1 text-sm text-gray-500">Mohon tunggu sebentar</p>
        </div>
    `;
}

function renderErrorState(message) {
    return `
        <div class="text-center py-12">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h3 class="mt-4 text-lg font-medium text-gray-900">Gagal Memuat Halaman</h3>
            <p class="mt-1 text-sm text-gray-500">${message}</p>
            <button id="retry-schedule-btn" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Coba Lagi</button>
        </div>
    `;
}

function renderTableContent(sessions) {
    attendanceSessions = Array.isArray(sessions) ? sessions : [];

    if (isCreatingSession) {
        return renderCreateSessionForm();
    }

    if (isEditingSession) {
        return renderEditSessionForm();
    }

    const rows = attendanceSessions.map(session => {
        const startTime = session.start_time ? formatTime(session.start_time) : '-';
        const endTime = session.end_time ? formatTime(session.end_time) : '-';
        const lateThreshold = session.late_threshold_minutes !== undefined ? `${session.late_threshold_minutes} menit` : '-';

        return `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${session.name || '-'}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${startTime}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${lateThreshold}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${endTime}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 space-x-2">
                    <button
                        data-session-id="${session.id}"
                        class="edit-session-btn px-3 py-1 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Edit
                    </button>
                    <button
                        data-session-id="${session.id}"
                        class="delete-session-btn px-3 py-1 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                    >
                        Hapus
                    </button>
                </td>
            </tr>
        `;
    }).join('');

    return `
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Jadwal Presensi</h1>
                        <p class="mt-1 text-sm text-gray-500">Kelola jadwal sesi absensi sekolah</p>
                    </div>
                    <button id="add-session-btn" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Tambah Jadwal Presensi
                    </button>
                </div>
            </div>

            <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Jadwal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mulai</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Toleransi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Batas Akhir</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        ${rows || `
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada jadwal presensi</td>
                            </tr>
                        `}
                    </tbody>
                </table>
            </div>
        `;
}

function formatTime(timeStr) {
    if (!timeStr) return '-';
    try {
        const [hours, minutes] = timeStr.split(':');
        return `${hours}:${minutes}`;
    } catch {
        return timeStr;
    }
}

function renderCreateSessionForm() {
    return `
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Jadwal Presensi</h1>
                        <p class="mt-1 text-sm text-gray-500">Kelola jadwal sesi absensi sekolah</p>
                    </div>
                    <button id="back-to-list-btn" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                        Kembali
                    </button>
                </div>
            </div>

            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-900">Nama Jadwal Presensi</h2>
                        <p class="mt-1 text-sm text-gray-500">Isi form di bawah untuk membuat jadwal baru</p>
                    </div>
                    <div class="p-6">
                        <form id="create-session-form" class="space-y-5" novalidate>
                            <div id="create-session-error" class="text-sm text-red-600 hidden" role="alert"></div>

                            <div>
                                <label for="session-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Jadwal</label>
                                <input id="session-name" type="text" required placeholder="contoh: Masuk Pagi" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <p id="name-error" class="mt-1 text-sm text-red-600 hidden"></p>
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="session-start-time" class="block text-sm font-medium text-gray-700 mb-1">Mulai Presensi</label>
                                    <input id="session-start-time" type="time" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                    <p id="start-time-error" class="mt-1 text-sm text-red-600 hidden"></p>
                                </div>
                                <div>
                                    <label for="session-end-time" class="block text-sm font-medium text-gray-700 mb-1">Batas Akhir Presensi</label>
                                    <input id="session-end-time" type="time" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                    <p id="end-time-error" class="mt-1 text-sm text-red-600 hidden"></p>
                                </div>
                            </div>

                            <div>
                                <label for="session-late-threshold" class="block text-sm font-medium text-gray-700 mb-1">Toleransi Keterlambatan (menit)</label>
                                <input id="session-late-threshold" type="number" min="0" required value="0" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <p id="late-threshold-error" class="mt-1 text-sm text-red-600 hidden"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Berlaku Untuk Kelas</label>
                                <div class="space-y-3">
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="class-selection-mode" value="all" ${classSelectionMode === 'all' ? 'checked' : ''} class="class-mode-radio h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                                        <span class="ml-2 text-sm text-gray-700">Semua Kelas</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="class-selection-mode" value="specific" ${classSelectionMode === 'specific' ? 'checked' : ''} class="class-mode-radio h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                                        <span class="ml-2 text-sm text-gray-700">Pilih Kelas</span>
                                    </label>
                                </div>
                                <div id="class-checkboxes" class="${classSelectionMode === 'specific' ? '' : 'hidden'} mt-3 space-y-2 max-h-48 overflow-y-auto border border-gray-200 rounded-md p-3 bg-gray-50">
                                    ${availableClasses.map(cls => `
                                        <label class="inline-flex items-center">
                                            <input type="checkbox" name="class-id" value="${cls.id}" class="class-checkbox h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                            <span class="ml-2 text-sm text-gray-700">${cls.name} (${cls.grade} ${cls.major})</span>
                                        </label>
                                    `).join('')}
                                </div>
                                <p id="class-error" class="mt-1 text-sm text-red-600 hidden"></p>
                            </div>
                        </form>
                    </div>
                    <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-3">
                        <button id="cancel-create-btn" type="button" class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Batal</button>
                        <button id="submit-create-btn" type="button" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Simpan Jadwal</button>
                    </div>
                </div>
            </div>
        `;
}

function renderEditSessionForm() {
    const session = attendanceSessions.find(s => s.id === editingSessionId) || {};
    const startTime = session.start_time ? session.start_time.substring(0, 5) : '';
    const endTime = session.end_time ? session.end_time.substring(0, 5) : '';
    const lateThreshold = session.late_threshold_minutes !== undefined ? session.late_threshold_minutes : 0;
    const classIds = session.class_ids || [];
    const editClassSelectionMode = classIds.length > 0 ? 'specific' : 'all';
    const editSelectedClassIds = classIds;

    return `
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Jadwal Presensi</h1>
                        <p class="mt-1 text-sm text-gray-500">Kelola jadwal sesi absensi sekolah</p>
                    </div>
                    <button id="back-to-list-btn" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                        Kembali
                    </button>
                </div>
            </div>

            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-900">Edit Jadwal Presensi</h2>
                        <p class="mt-1 text-sm text-gray-500">Perbarui data jadwal presensi</p>
                    </div>
                    <div class="p-6">
                        <form id="edit-session-form" class="space-y-5" novalidate>
                            <div id="edit-session-error" class="text-sm text-red-600 hidden" role="alert"></div>

                            <div>
                                <label for="session-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Jadwal</label>
                                <input id="session-name" type="text" required placeholder="contoh: Masuk Pagi" value="${session.name || ''}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <p id="name-error" class="mt-1 text-sm text-red-600 hidden"></p>
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="session-start-time" class="block text-sm font-medium text-gray-700 mb-1">Mulai Presensi</label>
                                    <input id="session-start-time" type="time" required value="${startTime}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                    <p id="start-time-error" class="mt-1 text-sm text-red-600 hidden"></p>
                                </div>
                                <div>
                                    <label for="session-end-time" class="block text-sm font-medium text-gray-700 mb-1">Batas Akhir Presensi</label>
                                    <input id="session-end-time" type="time" required value="${endTime}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                    <p id="end-time-error" class="mt-1 text-sm text-red-600 hidden"></p>
                                </div>
                            </div>

                            <div>
                                <label for="session-late-threshold" class="block text-sm font-medium text-gray-700 mb-1">Toleransi Keterlambatan (menit)</label>
                                <input id="session-late-threshold" type="number" min="0" required value="${lateThreshold}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <p id="late-threshold-error" class="mt-1 text-sm text-red-600 hidden"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Berlaku Untuk Kelas</label>
                                <div class="space-y-3">
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="class-selection-mode" value="all" ${editClassSelectionMode === 'all' ? 'checked' : ''} class="class-mode-radio h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                                        <span class="ml-2 text-sm text-gray-700">Semua Kelas</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="class-selection-mode" value="specific" ${editClassSelectionMode === 'specific' ? 'checked' : ''} class="class-mode-radio h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                                        <span class="ml-2 text-sm text-gray-700">Pilih Kelas</span>
                                    </label>
                                </div>
                                <div id="class-checkboxes" class="${editClassSelectionMode === 'specific' ? '' : 'hidden'} mt-3 space-y-2 max-h-48 overflow-y-auto border border-gray-200 rounded-md p-3 bg-gray-50">
                                    ${availableClasses.map(cls => `
                                        <label class="inline-flex items-center">
                                            <input type="checkbox" name="class-id" value="${cls.id}" ${editSelectedClassIds.includes(cls.id) ? 'checked' : ''} class="class-checkbox h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                            <span class="ml-2 text-sm text-gray-700">${cls.name} (${cls.grade} ${cls.major})</span>
                                        </label>
                                    `).join('')}
                                </div>
                                <p id="class-error" class="mt-1 text-sm text-red-600 hidden"></p>
                            </div>
                        </form>
                    </div>
                    <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-3">
                        <button id="cancel-edit-btn" type="button" class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Batal</button>
                        <button id="submit-edit-btn" type="button" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Simpan Perubahan</button>
                    </div>
                </div>
            </div>
        `;
}

function renderSubmittingState() {
    return `
            <div class="text-center py-12">
                <div class="flex justify-center items-center">
                    <svg class="animate-spin h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Menyimpan jadwal...</h3>
                <p class="mt-1 text-sm text-gray-500">Mohon tunggu sebentar</p>
            </div>
        `;
}

function renderSuccessState() {
    return `
            <div class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-xl font-bold text-gray-900">Jadwal Berhasil Ditambahkan</h3>
                <p class="mt-2 text-gray-600">Jadwal presensi baru telah dibuat.</p>
            </div>
        `;
}

function renderApiErrorState(message, retryBtnId = 'retry-create-btn') {
    return `
            <div class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Gagal Menyimpan Jadwal</h3>
                <p class="mt-1 text-sm text-gray-500">${message}</p>
                <button id="${retryBtnId}" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Coba Lagi</button>
            </div>
        `;
}

async function loadSessionsData() {
    try {
        const [sessionsResponse, classesResponse] = await Promise.all([
            apiClient.get('admin/sessions'),
            apiClient.get('admin/classes/active')
        ]);
        const sessionsData = sessionsResponse.data?.data?.data || [];
        availableClasses = classesResponse.data?.data?.data || [];
        renderAttendanceScheduleContent(sessionsData);
    } catch (error) {
        console.error('Failed to load sessions:', error);

        let message = 'Gagal memuat data jadwal presensi. Silakan coba lagi.';
        if (error.response?.status === 401) {
            message = 'Sesi tidak valid. Silakan login ulang.';
        } else if (error.response?.status >= 500) {
            message = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            message = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        }
        renderAttendanceScheduleContent(null, message);
    }
}

function renderAttendanceScheduleContent(sessions, errorMessage = null) {
    const content = errorMessage ? renderErrorState(errorMessage) : renderTableContent(sessions);
    const container = document.getElementById('settings-tab-content');
    if (container) {
        container.innerHTML = content;
    }
    attachAttendanceScheduleHandlers();
}

function attachMainHandlers() {
    attachAdminLayoutHandlers();

    if (isCreatingSession) {
        attachCreateSessionHandlers();
        return;
    }

    if (isEditingSession) {
        attachEditSessionHandlers();
        return;
    }

    const addBtn = document.getElementById('add-session-btn');
    if (addBtn) {
        addBtn.addEventListener('click', handleAddSessionClick);
    }

    document.querySelectorAll('.edit-session-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const sessionId = btn.getAttribute('data-session-id');
            handleEditSessionClick(sessionId);
        });
    });

    document.querySelectorAll('.delete-session-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const sessionId = btn.getAttribute('data-session-id');
            handleDeleteSessionClick(sessionId);
        });
    });
}

function handleAddSessionClick() {
    isCreatingSession = true;
    const container = document.getElementById('settings-tab-content');
    if (container) {
        container.innerHTML = renderCreateSessionForm();
    }
    attachAttendanceScheduleHandlers();
}

function attachCreateSessionHandlers() {
    attachAdminLayoutHandlers();

    const backBtn = document.getElementById('back-to-list-btn');
    if (backBtn) {
        backBtn.addEventListener('click', () => {
            isCreatingSession = false;
            classSelectionMode = 'all';
            selectedClassIds = [];
            loadSessionsData();
        });
    }

    const cancelBtn = document.getElementById('cancel-create-btn');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => {
            isCreatingSession = false;
            classSelectionMode = 'all';
            selectedClassIds = [];
            loadSessionsData();
        });
    }

    // Class selection mode radio buttons
    document.querySelectorAll('.class-mode-radio').forEach(radio => {
        radio.addEventListener('change', (e) => {
            classSelectionMode = e.target.value;
            const checkboxes = document.getElementById('class-checkboxes');
            if (checkboxes) {
                checkboxes.classList.toggle('hidden', classSelectionMode !== 'specific');
            }
        });
    });

    // Class checkboxes
    document.querySelectorAll('.class-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', (e) => {
            const classId = parseInt(e.target.value, 10);
            if (e.target.checked) {
                if (!selectedClassIds.includes(classId)) {
                    selectedClassIds.push(classId);
                }
            } else {
                selectedClassIds = selectedClassIds.filter(id => id !== classId);
            }
        });
    });

    const submitBtn = document.getElementById('submit-create-btn');
    if (submitBtn) {
        submitBtn.addEventListener('click', handleCreateSession);
    }
}

function handleEditSessionClick(sessionId) {
    isEditingSession = true;
    editingSessionId = sessionId;
    const container = document.getElementById('settings-tab-content');
    if (container) {
        container.innerHTML = renderEditSessionForm();
    }
    attachAttendanceScheduleHandlers();
}

function attachEditSessionHandlers() {
    attachAdminLayoutHandlers();

    const backBtn = document.getElementById('back-to-list-btn');
    if (backBtn) {
        backBtn.addEventListener('click', () => {
            isEditingSession = false;
            editingSessionId = null;
            classSelectionMode = 'all';
            selectedClassIds = [];
            loadSessionsData();
        });
    }

    const cancelBtn = document.getElementById('cancel-edit-btn');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => {
            isEditingSession = false;
            editingSessionId = null;
            classSelectionMode = 'all';
            selectedClassIds = [];
            loadSessionsData();
        });
    }

    // Class selection mode radio buttons
    document.querySelectorAll('.class-mode-radio').forEach(radio => {
        radio.addEventListener('change', (e) => {
            classSelectionMode = e.target.value;
            const checkboxes = document.getElementById('class-checkboxes');
            if (checkboxes) {
                checkboxes.classList.toggle('hidden', classSelectionMode !== 'specific');
            }
        });
    });

    // Class checkboxes
    document.querySelectorAll('.class-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', (e) => {
            const classId = parseInt(e.target.value, 10);
            if (e.target.checked) {
                if (!selectedClassIds.includes(classId)) {
                    selectedClassIds.push(classId);
                }
            } else {
                selectedClassIds = selectedClassIds.filter(id => id !== classId);
            }
        });
    });

    const submitBtn = document.getElementById('submit-edit-btn');
    if (submitBtn) {
        submitBtn.addEventListener('click', handleUpdateSession);
    }
}

async function handleUpdateSession() {
    const submitBtn = document.getElementById('submit-edit-btn');
    if (!submitBtn || !editingSessionId) return;

    const nameInput = document.getElementById('session-name');
    const startTimeInput = document.getElementById('session-start-time');
    const endTimeInput = document.getElementById('session-end-time');
    const lateThresholdInput = document.getElementById('session-late-threshold');
    const formError = document.getElementById('edit-session-error');

    function clearFieldErrors() {
        const errorIds = ['name-error', 'start-time-error', 'end-time-error', 'late-threshold-error'];
        errorIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) { el.classList.add('hidden'); el.textContent = ''; }
        });
        [nameInput, startTimeInput, endTimeInput, lateThresholdInput].forEach(el => {
            el?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        });
    }

    function showFieldError(fieldId, message) {
        const el = document.getElementById(fieldId);
        if (el) { el.textContent = message; el.classList.remove('hidden'); }
    }

    function showFormError(message) {
        if (formError) { formError.textContent = message; formError.classList.remove('hidden'); }
    }

    function clearFormErrors() {
        if (formError) { formError.classList.add('hidden'); formError.textContent = ''; }
    }

    function clearAllErrors() { clearFieldErrors(); clearFormErrors(); }

    clearAllErrors();

    const name = nameInput?.value.trim() || '';
    const startTime = startTimeInput?.value || '';
    const endTime = endTimeInput?.value || '';
    const lateThreshold = parseInt(lateThresholdInput?.value || '0', 10);
    const classIds = classSelectionMode === 'specific' ? selectedClassIds : [];

    let valid = true;
    if (!name) { showFieldError('name-error', 'Nama jadwal wajib diisi'); nameInput?.focus(); valid = false; }
    if (!startTime) { showFieldError('start-time-error', 'Mulai presensi wajib diisi'); startTimeInput?.focus(); valid = false; }
    if (!endTime) { showFieldError('end-time-error', 'Batas akhir presensi wajib diisi'); endTimeInput?.focus(); valid = false; }
    if (isNaN(lateThreshold) || lateThreshold < 0) { showFieldError('late-threshold-error', 'Toleransi tidak valid'); lateThresholdInput?.focus(); valid = false; }
    if (classSelectionMode === 'specific' && classIds.length === 0) { showFieldError('class-error', 'Pilih minimal satu kelas'); valid = false; }

    if (!valid) return;

    submitBtn.disabled = true;
    submitBtn.textContent = 'Menyimpan...';

    const container = document.getElementById('settings-tab-content');
    if (container) {
        container.innerHTML = renderSubmittingState();
    }
    attachAdminLayoutHandlers();

    try {
        await apiClient.put(`/admin/sessions/${editingSessionId}`, {
            name,
            start_time: startTime,
            end_time: endTime,
            late_threshold_minutes: lateThreshold,
            class_ids: classIds,
        });

        isEditingSession = false;
        editingSessionId = null;
        classSelectionMode = 'all';
        selectedClassIds = [];
        loadSessionsData();
    } catch (error) {
        let errorMessage = 'Gagal memperbarui jadwal. Silakan coba lagi.';

        if (error.response?.status === 401) {
            errorMessage = 'Sesi tidak valid. Silakan login ulang.';
        } else if (error.response?.status === 422) {
            const errorData = error.response.data?.error || {};
            const details = errorData.details || {};
            const messages = errorData.message || 'Data tidak valid.';
            const hasFieldErrors = Object.keys(details).some(key => Array.isArray(details[key]));
            if (hasFieldErrors) {
                for (const [field, errs] of Object.entries(details)) {
                    const fieldErrorId = field.replace(/_/g, '-') + '-error';
                    showFieldError(fieldErrorId, Array.isArray(errs) ? errs.join(', ') : errs);
                }
                errorMessage = Object.values(details).flat().join('; ') || messages;
            } else {
                errorMessage = messages;
            }
        } else if (error.response?.status >= 500) {
            errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        }

        if (container) {
            container.innerHTML = renderApiErrorState(errorMessage);
        }
        attachAdminLayoutHandlers();

        document.getElementById('retry-create-btn')?.addEventListener('click', () => {
            isEditingSession = true;
            const c = document.getElementById('settings-tab-content');
            if (c) {
                c.innerHTML = renderEditSessionForm();
            }
            attachAttendanceScheduleHandlers();
        });
    }
}

async function handleCreateSession() {
    const submitBtn = document.getElementById('submit-create-btn');
    if (!submitBtn) return;

    const nameInput = document.getElementById('session-name');
    const startTimeInput = document.getElementById('session-start-time');
    const endTimeInput = document.getElementById('session-end-time');
    const lateThresholdInput = document.getElementById('session-late-threshold');
    const formError = document.getElementById('create-session-error');

    function clearFieldErrors() {
        const errorIds = ['name-error', 'start-time-error', 'end-time-error', 'late-threshold-error'];
        errorIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) { el.classList.add('hidden'); el.textContent = ''; }
        });
        [nameInput, startTimeInput, endTimeInput, lateThresholdInput].forEach(el => {
            el?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        });
    }

    function showFieldError(fieldId, message) {
        const el = document.getElementById(fieldId);
        if (el) { el.textContent = message; el.classList.remove('hidden'); }
    }

    function showFormError(message) {
        if (formError) { formError.textContent = message; formError.classList.remove('hidden'); }
    }

    function clearFormErrors() {
        if (formError) { formError.classList.add('hidden'); formError.textContent = ''; }
    }

    function clearAllErrors() { clearFieldErrors(); clearFormErrors(); }

    clearAllErrors();

    const name = nameInput?.value.trim() || '';
    const startTime = startTimeInput?.value || '';
    const endTime = endTimeInput?.value || '';
    const lateThreshold = parseInt(lateThresholdInput?.value || '0', 10);
    const classIds = classSelectionMode === 'specific' ? selectedClassIds : [];

    let valid = true;
    if (!name) { showFieldError('name-error', 'Nama jadwal wajib diisi'); nameInput?.focus(); valid = false; }
    if (!startTime) { showFieldError('start-time-error', 'Mulai presensi wajib diisi'); startTimeInput?.focus(); valid = false; }
    if (!endTime) { showFieldError('end-time-error', 'Batas akhir presensi wajib diisi'); endTimeInput?.focus(); valid = false; }
    if (isNaN(lateThreshold) || lateThreshold < 0) { showFieldError('late-threshold-error', 'Toleransi tidak valid'); lateThresholdInput?.focus(); valid = false; }
    if (classSelectionMode === 'specific' && classIds.length === 0) { showFieldError('class-error', 'Pilih minimal satu kelas'); valid = false; }

    if (!valid) return;

    submitBtn.disabled = true;
    submitBtn.textContent = 'Menyimpan...';

    const container = document.getElementById('settings-tab-content');
    if (container) {
        container.innerHTML = renderSubmittingState();
    }
    attachAdminLayoutHandlers();

    try {
        await apiClient.post('/admin/sessions', {
            name,
            start_time: startTime,
            end_time: endTime,
            late_threshold_minutes: lateThreshold,
            class_ids: classIds,
            type: 'check_in',
            is_active: true,
        });

        if (container) {
            container.innerHTML = renderSuccessState();
        }
        attachAdminLayoutHandlers();

        setTimeout(() => {
            isCreatingSession = false;
            classSelectionMode = 'all';
            selectedClassIds = [];
            loadSessionsData();
        }, 1500);

    } catch (error) {
        let errorMessage = 'Gagal menyimpan jadwal. Silakan coba lagi.';

        if (error.response?.status === 401) {
            errorMessage = 'Sesi tidak valid. Silakan login ulang.';
        } else if (error.response?.status === 422) {
            const errorData = error.response.data?.error || {};
            const details = errorData.details || {};
            const messages = errorData.message || 'Data tidak valid.';
            const hasFieldErrors = Object.keys(details).some(key => Array.isArray(details[key]));
            if (hasFieldErrors) {
                for (const [field, errs] of Object.entries(details)) {
                    const fieldErrorId = field.replace(/_/g, '-') + '-error';
                    showFieldError(fieldErrorId, Array.isArray(errs) ? errs.join(', ') : errs);
                }
                errorMessage = Object.values(details).flat().join('; ') || messages;
            } else {
                errorMessage = messages;
            }
        } else if (error.response?.status >= 500) {
            errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        }

        if (container) {
            container.innerHTML = renderApiErrorState(errorMessage);
        }
        attachAdminLayoutHandlers();

        document.getElementById('retry-create-btn')?.addEventListener('click', () => {
            isCreatingSession = true;
            const c = document.getElementById('settings-tab-content');
            if (c) {
                c.innerHTML = renderCreateSessionForm();
            }
            attachAttendanceScheduleHandlers();
        });
    }
}

function attachErrorHandlers() {
    attachAdminLayoutHandlers();
    const retryBtn = document.getElementById('retry-schedule-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            renderAttendanceScheduleTab();
        });
    }
}

function handleDeleteSessionClick(sessionId) {
    if (!sessionId) return;

    const confirmed = confirm('Apakah Anda yakin ingin meng-delete jadwal presensi ini? Tindakan ini tidak dapat dibatalkan.');
    if (!confirmed) return;

    const container = document.getElementById('settings-tab-content');
    if (container) {
        container.innerHTML = renderSubmittingState();
    }
    attachAdminLayoutHandlers();

    deleteSession(sessionId);
}

async function deleteSession(sessionId) {
    try {
        await apiClient.delete(`/admin/sessions/${sessionId}`);
        loadSessionsData();
    } catch (error) {
        console.error('Failed to delete session:', error);

        let errorMessage = 'Gagal meng-delete jadwal. Silakan coba lagi.';
        if (error.response?.status === 401) {
            errorMessage = 'Sesi tidak valid. Silakan login ulang.';
        } else if (error.response?.status === 404) {
            errorMessage = 'Jadwal presensi tidak ditemukan.';
        } else if (error.response?.status >= 500) {
            errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        }

        const container = document.getElementById('settings-tab-content');
        if (container) {
            container.innerHTML = renderErrorState(errorMessage);
        }
        attachAttendanceScheduleHandlers();
    }
}