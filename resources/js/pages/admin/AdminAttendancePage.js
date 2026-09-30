import apiClient from '../../api/client.js';
import { getUser, isAuthenticated, logout } from '../../auth/auth.js';
import { navigate } from '../../router.js';
import { AdminLayout, attachAdminLayoutHandlers } from '../../components/admin/AdminLayout.js';
import { getSchoolName } from '../../services/schoolProfileService.js';

const STATUS_OPTIONS = [
    { value: 'present', label: 'Hadir' },
    { value: 'permission', label: 'Izin' },
    { value: 'absent', label: 'Alpha' },
];

const STATUS_LABELS = {
    'present': { label: 'Hadir', class: 'bg-green-100 text-green-800' },
    'late': { label: 'Telat', class: 'bg-yellow-100 text-yellow-800' },
    'absent': { label: 'Alpa', class: 'bg-red-100 text-red-800' },
    'sick': { label: 'Sakit', class: 'bg-blue-100 text-blue-800' },
    'permission': { label: 'Izin', class: 'bg-purple-100 text-purple-800' },
    'provisional': { label: 'Provisional', class: 'bg-gray-100 text-gray-800' },
};

const QUEUE_STATUS_LABELS = {
    'pending': { label: 'Tertunda', class: 'bg-yellow-100 text-yellow-800' },
    'processing': { label: 'Diproses', class: 'bg-blue-100 text-blue-800' },
    'processed': { label: 'Selesai', class: 'bg-green-100 text-green-800' },
    'failed': { label: 'Gagal', class: 'bg-red-100 text-red-800' },
};

let classesCache = [];
let currentFilters = {
    date: '',
    class_id: '',
    status: '',
};

let verificationFilters = {
    class_id: '',
};

export function renderAdminAttendancePage() {
    if (!isAuthenticated()) {
        navigate('/login');
        return;
    }

    const user = getUser();
    if (!user || user.role !== 'admin') {
        navigate('/login');
        return;
    }

    const app = document.getElementById('app');

    try {
        app.innerHTML = renderLoadingState();
        attachAdminLayoutHandlers();
        loadPage();
    } catch (error) {
        app.innerHTML = renderErrorState('Terjadi kesalahan saat memuat data absensi.');
        attachErrorHandlers();
    }
}

async function loadPage() {
    try {
        const [classes, data, pending, failed] = await Promise.all([
            fetchClasses(),
            fetchAttendance(currentFilters),
            fetchQueues('pending', verificationFilters),
            fetchQueues('failed', verificationFilters),
        ]);

        classesCache = classes;

        const app = document.getElementById('app');
        app.innerHTML = renderMainContent(data, classesCache, currentFilters, pending, failed);
        attachMainHandlers();
    } catch (error) {
        console.error('Failed to load attendance page:', error);

        const app = document.getElementById('app');
        app.innerHTML = renderErrorState('Gagal memuat data absensi. Silakan coba lagi.');
        attachErrorHandlers();
    }
}

async function loadVerification() {
    try {
        const [pending, failed] = await Promise.all([
            fetchQueues('pending', verificationFilters),
            fetchQueues('failed', verificationFilters),
        ]);

        const container = document.getElementById('verification-sections');
        if (container) {
            container.innerHTML = renderVerificationSections(classesCache, pending, failed);
            attachVerificationHandlers();
        }
    } catch (error) {
        console.error('Failed to load verification queues:', error);

        const container = document.getElementById('verification-sections');
        if (container) {
            container.innerHTML = `
                <div class="text-center py-6 text-sm text-gray-500">
                    Gagal memuat data verifikasi.
                </div>
            `;
        }
    }
}

async function fetchClasses() {
    if (classesCache.length > 0) {
        return classesCache;
    }

    try {
        const response = await apiClient.get('/admin/classes/active');
        return response.data?.data || [];
    } catch (error) {
        console.error('Failed to load classes:', error);
        return [];
    }
}

async function fetchAttendance(filters) {
    const params = {};
    if (filters.date) {
        params.date = filters.date;
    }
    if (filters.class_id) {
        params.class_id = filters.class_id;
    }
    if (filters.status) {
        params.status = filters.status;
    }

    const response = await apiClient.get('/admin/attendance', { params });
    return response.data?.data || [];
}

async function fetchQueues(type, filters) {
    const params = {};
    if (filters.class_id) {
        params.class_id = filters.class_id;
    }

    const response = await apiClient.get(`/admin/monitoring/queues/${type}`, { params });
    return response.data?.data || [];
}

function formatDateTime(value) {
    if (!value) return '-';
    try {
        const d = new Date(value);
        if (isNaN(d.getTime())) return value;
        return new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(d);
    } catch (e) {
        return value;
    }
}

function renderLoadingState() {
    return AdminLayout({
        content: `
            <div class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-gray-200 rounded-full animate-pulse flex items-center justify-center">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2z"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Memuat data absensi...</h3>
                <p class="mt-1 text-sm text-gray-500">Mohon tunggu sebentar</p>
            </div>
        `,
        activeMenu: 'Attendance'
    });
}

function renderErrorState(message) {
    return AdminLayout({
        content: `
            <div class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Gagal Memuat Data Absensi</h3>
                <p class="mt-1 text-sm text-gray-500">${message}</p>
                <button
                    id="retry-attendance-btn"
                    class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
            </div>
        `,
        activeMenu: 'Attendance'
    });
}

function renderFilterBar(classes, filters) {
    const classOptions = Array.isArray(classes)
        ? classes.map(c =>
            `<option value="${c.id}" ${String(c.id) === String(filters.class_id) ? 'selected' : ''}>${c.name}</option>`
        ).join('')
        : '';

    const statusOptions = STATUS_OPTIONS.map(s =>
        `<option value="${s.value}" ${s.value === filters.status ? 'selected' : ''}>${s.label}</option>`
    ).join('');

    return `
        <div class="bg-white px-6 py-5 rounded-lg shadow-sm border border-gray-200 mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="filter-date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal</label>
                    <input
                        id="filter-date"
                        type="date"
                        value="${filters.date || ''}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                    >
                </div>
                <div>
                    <label for="filter-class" class="block text-sm font-medium text-gray-700 mb-1">Kelas</label>
                    <select
                        id="filter-class"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                    >
                        <option value="">Semua Kelas</option>
                        ${classOptions}
                    </select>
                </div>
                <div>
                    <label for="filter-status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select
                        id="filter-status"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                    >
                        <option value="">Semua Status</option>
                        ${statusOptions}
                    </select>
                </div>
                <div class="flex items-end space-x-2">
                    <button
                        id="apply-filters-btn"
                        type="button"
                        class="flex-1 px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Terapkan
                    </button>
                    <button
                        id="reset-filters-btn"
                        type="button"
                        class="flex-1 px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>
    `;
}

function renderQueueTable(data, headers, rowBuilder, emptyMessage) {
    const rows = Array.isArray(data) && data.length > 0
        ? data.map(item => rowBuilder(item)).join('')
        : `<tr><td colspan="${headers.length}" class="px-6 py-4 text-center text-sm text-gray-500">${emptyMessage}</td></tr>`;

    return `
        <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        ${headers.map(h =>
                            `<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">${h}</th>`
                        ).join('')}
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    ${rows}
                </tbody>
            </table>
        </div>
    `;
}

function renderVerificationSections(classes, pending, failed) {
    const pendingHeaders = ['Siswa', 'Waktu Request', 'Attempts', 'Status'];
    const failedHeaders = ['Siswa', 'Error Message', 'Attempts', 'Waktu Gagal'];

    const classOptions = Array.isArray(classes)
        ? classes.map(c =>
            `<option value="${c.id}" ${String(c.id) === String(verificationFilters.class_id) ? 'selected' : ''}>${c.name}</option>`
        ).join('')
        : '';

    return `
        <div class="mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                <div class="flex items-center gap-4">
                    <h2 class="text-lg font-semibold text-gray-900">Verifikasi Tertunda</h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                        ${Array.isArray(pending) ? pending.length : 0} antrian
                    </span>
                </div>
                <div class="flex items-end gap-2">
                    <label for="verification-class" class="block text-sm font-medium text-gray-700 mb-1">Kelas</label>
                    <select
                        id="verification-class"
                        class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                    >
                        <option value="">Semua Kelas</option>
                        ${classOptions}
                    </select>
                </div>
            </div>
            ${renderQueueTable(
                pending,
                pendingHeaders,
                (item) => renderPendingQueueRow(item),
                'Tidak ada verifikasi tertunda'
            )}
        </div>

        <div class="mb-8">
            <div class="flex items-center gap-4 mb-4">
                <h2 class="text-lg font-semibold text-gray-900">Verifikasi Gagal</h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                    ${Array.isArray(failed) ? failed.length : 0} entri
                </span>
            </div>
            ${renderQueueTable(
                failed,
                failedHeaders,
                (item) => renderFailedQueueRow(item),
                'Tidak ada verifikasi gagal'
            )}
        </div>
    `;
}

function renderPendingQueueRow(item) {
    const status = item.status || 'unknown';
    const statusInfo = QUEUE_STATUS_LABELS[status] || { label: status, class: 'bg-gray-100 text-gray-800' };
    const studentName = item.student?.name || '-';
    const nis = item.student?.nis || '';

    return `
        <tr class="hover:bg-gray-50 border-b border-gray-100 last:border-0">
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                ${studentName}
                ${nis ? `<span class="block text-xs text-gray-500">NIS: ${nis}</span>` : ''}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${formatDateTime(item.created_at)}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${item.attempts ?? 0} / ${item.max_attempts ?? '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusInfo.class}">
                    ${statusInfo.label}
                </span>
            </td>
        </tr>
    `;
}

function renderFailedQueueRow(item) {
    const status = item.status || 'unknown';
    const statusInfo = QUEUE_STATUS_LABELS[status] || { label: status, class: 'bg-gray-100 text-gray-800' };
    const studentName = item.student?.name || '-';
    const nis = item.student?.nis || '';
    const errorMessage = item.error_message || '-';

    return `
        <tr class="hover:bg-gray-50 border-b border-gray-100 last:border-0">
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                ${studentName}
                ${nis ? `<span class="block text-xs text-gray-500">NIS: ${nis}</span>` : ''}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${errorMessage}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${item.attempts ?? 0} / ${item.max_attempts ?? '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${formatDateTime(item.updated_at)}</td>
        </tr>
    `;
}

function renderMainContent(data, classes, filters, pending, failed) {
    const attendanceList = Array.isArray(data) ? data : [];
    const schoolName = getSchoolName();

    const rows = attendanceList.map(item => {
        const status = item.status || 'unknown';
        const statusInfo = STATUS_LABELS[status] || { label: status, class: 'bg-gray-100 text-gray-800' };

        const faceSimilarity = item.face_similarity != null ? item.face_similarity : '-';
        const livenessScore = item.liveness_score != null ? item.liveness_score : '-';

        return `
            <tr class="hover:bg-gray-50 border-b border-gray-100 last:border-0">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${item.student_name || '-'}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.nis || '-'}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${item.class || '-'}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${item.attendance_date || '-'}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusInfo.class}">
                        ${statusInfo.label}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${item.check_in_at || '-'}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${faceSimilarity}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${livenessScore}</td>
            </tr>
        `;
    }).join('');

    return AdminLayout({
        content: `
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-900">Daftar Absensi</h1>
                <p class="mt-1 text-sm text-gray-500">Daftar absensi siswa ${schoolName}</p>
            </div>

            ${renderFilterBar(classes, filters)}

            <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Siswa</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIS</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jam Masuk</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Face Similarity</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Liveness Score</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        ${rows || `
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada data absensi</td>
                            </tr>
                        `}
                    </tbody>
                </table>
            </div>

            <div id="verification-sections">
                ${renderVerificationSections(classes, pending, failed)}
            </div>
        `,
        activeMenu: 'Attendance'
    });
}

function attachMainHandlers() {
    attachAdminLayoutHandlers();

    const applyBtn = document.getElementById('apply-filters-btn');
    if (applyBtn) {
        applyBtn.addEventListener('click', handleApplyFilters);
    }

    const resetBtn = document.getElementById('reset-filters-btn');
    if (resetBtn) {
        resetBtn.addEventListener('click', handleResetFilters);
    }

    attachVerificationHandlers();
}

function attachVerificationHandlers() {
    const cls = document.getElementById('verification-class');
    if (cls) {
        cls.addEventListener('change', handleVerificationClassChange);
    }
}

function handleApplyFilters() {
    const dateInput = document.getElementById('filter-date');
    const classSelect = document.getElementById('filter-class');
    const statusSelect = document.getElementById('filter-status');

    currentFilters = {
        date: dateInput?.value || '',
        class_id: classSelect?.value || '',
        status: statusSelect?.value || '',
    };

    const app = document.getElementById('app');
    app.innerHTML = renderLoadingState();
    attachAdminLayoutHandlers();
    loadPage();
}

function handleResetFilters() {
    currentFilters = {
        date: '',
        class_id: '',
        status: '',
    };

    const app = document.getElementById('app');
    app.innerHTML = renderLoadingState();
    attachAdminLayoutHandlers();
    loadPage();
}

function handleVerificationClassChange() {
    const cls = document.getElementById('verification-class');
    verificationFilters.class_id = cls?.value || '';
    loadVerification();
}

function attachErrorHandlers() {
    attachAdminLayoutHandlers();
    const retryBtn = document.getElementById('retry-attendance-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            renderAdminAttendancePage();
        });
    }
}
