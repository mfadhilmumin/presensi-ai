import apiClient from '../../api/client.js';
import { getUser, isAuthenticated } from '../../auth/auth.js';
import { navigate } from '../../router.js';
import { AdminLayout, attachAdminLayoutHandlers } from '../../components/admin/AdminLayout.js';
import { AdminStatCard } from '../../components/admin/AdminStatCard.js';
import { getSchoolName } from '../../services/schoolProfileService.js';

let classesCache = [];
let sessionsCache = [];
let reportData = null;

let reportFilters = {
    type: 'daily',
    date: '',
    start_date: '',
    end_date: '',
    class_id: '',
    schedule_id: '',
};

const STATUS_BADGE_LABELS = {
    'Hadir': { class: 'bg-green-100 text-green-800' },
    'Telat': { class: 'bg-yellow-100 text-yellow-800' },
    'Alpa': { class: 'bg-red-100 text-red-800' },
    'Sakit': { class: 'bg-blue-100 text-blue-800' },
    'Izin': { class: 'bg-purple-100 text-purple-800' },
};

export function renderReportsPage() {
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
        loadReport();
    } catch (error) {
        app.innerHTML = renderErrorState('Terjadi kesalahan saat memuat halaman.');
        attachErrorHandlers();
    }
}

function renderLoadingState() {
    return AdminLayout({
        content: `
            <div class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-gray-200 rounded-full animate-pulse flex items-center justify-center">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17h2M7 17h10M7 17l1-3h8l1 3M7 17L5 14h14l-2 3M7 17l2-3h10l2 3"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Memuat laporan absensi...</h3>
                <p class="mt-1 text-sm text-gray-500">Mohon tunggu sebentar</p>
            </div>
        `,
        activeMenu: 'Reports'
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
                <h3 class="mt-4 text-lg font-medium text-gray-900">Gagal Memuat Laporan</h3>
                <p class="mt-1 text-sm text-gray-500">${message}</p>
                <button
                    id="retry-reports-btn"
                    class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
            </div>
        `,
        activeMenu: 'Reports'
    });
}

async function loadReport() {
    try {
        const [classes, sessions, report] = await Promise.all([
            fetchClasses(),
            fetchSessions(),
            reportFilters.type === 'weekly' ? fetchWeeklyReport(reportFilters) : fetchDailyReport(reportFilters),
        ]);

        console.log('REPORT CLASSES from fetch:', classes);
        console.log('REPORT CLASSES Cache:', classesCache);

        classesCache = Array.isArray(classes) ? classes : [];
        sessionsCache = Array.isArray(sessions) ? sessions : [];
        reportData = report || {};

        console.log('REPORT CLASSES Final Cache:', classesCache);

        const app = document.getElementById('app');
        app.innerHTML = renderMainContent(reportData, classesCache, sessionsCache, reportFilters);
        attachMainHandlers();
    } catch (error) {
        console.error('Failed to load report:', error);

        const app = document.getElementById('app');
        let message = 'Gagal memuat data laporan. Silakan coba lagi.';
        if (error.response?.status === 401) {
            message = 'Sesi tidak valid. Silakan login ulang.';
        } else if (error.response?.status >= 500) {
            message = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            message = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        }

        app.innerHTML = renderErrorState(message);
        attachErrorHandlers();
    }
}

async function fetchClasses() {
    if (classesCache.length > 0) {
        console.log('fetchClasses: returning cached classes:', classesCache);
        return classesCache;
    }

    try {
        const response = await apiClient.get('/admin/classes/active');
        console.log('CLASS API RESPONSE:', response);
        console.log('CLASS API DATA:', response.data);
        const classes = response.data?.data?.data || [];
        console.log('PARSED CLASSES:', classes);
        return classes;
    } catch (error) {
        console.error('FETCH CLASSES ERROR:', error.response?.data || error);
        return [];
    }
}

async function fetchSessions() {
    if (sessionsCache.length > 0) {
        console.log('fetchSessions: returning cached sessions:', sessionsCache);
        return sessionsCache;
    }

    try {
        const response = await apiClient.get('/admin/sessions');
        console.log('SESSION API RESPONSE:', response);
        console.log('SESSION API DATA:', response.data);
        const sessions = response.data?.data?.data || [];
        console.log('PARSED SESSIONS:', sessions);
        return sessions;
    } catch (error) {
        console.error('FETCH SESSIONS ERROR:', error.response?.data || error);
        return [];
    }
}

function renderMainContent(report, classes, sessions, filters) {
    const schoolName = getSchoolName();
    const isWeekly = filters.type === 'weekly';
    const reportDate = isWeekly
        ? `${filters.start_date || 'Senin'} - ${filters.end_date || 'Minggu'}`
        : (report?.date || new Date().toISOString().split('T')[0]);
    const title = isWeekly ? 'Weekly Attendance Report' : 'Daily Attendance Report';
    const subtitle = isWeekly
        ? `Laporan mingguan ${schoolName} - ${reportDate}`
        : `Laporan kehadiran ${schoolName} - ${reportDate}`;

    return AdminLayout({
        content: `
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-900">${title}</h1>
                <p class="mt-1 text-sm text-gray-500">${subtitle}</p>
            </div>

            ${renderReportTabs(filters.type)}

            ${renderFilterBar(classes, sessions, filters)}

            ${!isWeekly ? renderSummaryCards(report) : ''}

            ${isWeekly ? renderWeeklyChart(report) : ''}

            ${isWeekly ? renderWeeklyTable(report) : renderReportTable(report)}
        `,
        activeMenu: 'Reports'
    });
}

function renderFilterBar(classes, sessions, filters) {
    console.log('renderFilterBar received classes:', classes);
    console.log('renderFilterBar received sessions:', sessions);
    console.log('renderFilterBar filters:', filters);

    const classOptions = Array.isArray(classes) && classes.length > 0
        ? classes.map(c =>
            `<option value="${c.id}" ${String(c.id) === String(filters.class_id) ? 'selected' : ''}>${c.name}</option>`
        ).join('')
        : '';

    const scheduleOptions = Array.isArray(sessions) && sessions.length > 0
        ? sessions.map(s =>
            `<option value="${s.id}" ${String(s.id) === String(filters.schedule_id) ? 'selected' : ''}>${s.name}</option>`
        ).join('')
        : '';

    const isWeekly = filters.type === 'weekly';

    return `
        <div class="bg-white px-6 py-5 rounded-lg shadow-sm border border-gray-200 mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                ${isWeekly ? `
                    <div>
                        <label for="filter-start-date" class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                        <input
                            id="filter-start-date"
                            type="date"
                            value="${filters.start_date || ''}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                    </div>
                    <div>
                        <label for="filter-end-date" class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                        <input
                            id="filter-end-date"
                            type="date"
                            value="${filters.end_date || ''}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                    </div>
                ` : `
                    <div>
                        <label for="filter-date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal</label>
                        <input
                            id="filter-date"
                            type="date"
                            value="${filters.date || ''}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                    </div>
                `}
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
                    <label for="filter-schedule" class="block text-sm font-medium text-gray-700 mb-1">Jadwal Presensi</label>
                    <select
                        id="filter-schedule"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                    >
                        <option value="">Semua Jadwal</option>
                        ${scheduleOptions}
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
                    ${!isWeekly ? `
                        <button
                            id="export-pdf-btn"
                            type="button"
                            class="flex-1 px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
                        >
                            Export PDF
                        </button>
                        <button
                            id="export-excel-btn"
                            type="button"
                            class="flex-1 px-4 py-2 text-sm font-medium text-white bg-emerald-600 rounded-md hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500"
                        >
                            Export Excel
                        </button>
                    ` : `
                        <button
                            id="export-pdf-btn"
                            type="button"
                            class="flex-1 px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
                        >
                            Export PDF
                        </button>
                        <button
                            id="export-excel-btn"
                            type="button"
                            class="flex-1 px-4 py-2 text-sm font-medium text-white bg-emerald-600 rounded-md hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500"
                        >
                            Export Excel
                        </button>
                    `}
                </div>
            </div>
        </div>
    `;
}

function renderSummaryCards(report) {
    const attendance = report?.attendance || {};

    const cards = [
        { title: 'Hadir', value: attendance.hadir ?? 0, description: 'Siswa hadir' },
        { title: 'Terlambat', value: attendance.terlambat ?? 0, description: 'Siswa terlambat' },
        { title: 'Sakit', value: attendance.sakit ?? 0, description: 'Siswa sakit' },
        { title: 'Izin', value: attendance.izin ?? 0, description: 'Siswa izin' },
        { title: 'Alpa', value: attendance.alpa ?? 0, description: 'Siswa alpa' },
    ];

    return `
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-5 mb-8">
            ${cards.map(c => AdminStatCard(c)).join('')}
        </div>
    `;
}

function renderWeeklyChart(report) {
    const breakdown = report?.weekly_breakdown || [];
    if (!Array.isArray(breakdown) || breakdown.length === 0) {
        return '';
    }

    return `
        <div class="bg-white shadow rounded-lg border border-gray-200 p-6 mb-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Weekly Attendance Trend</h3>
            <div class="space-y-4">
                ${breakdown.map(day => {
                    const present = (day.hadir ?? 0) + (day.terlambat ?? 0);
                    const total = present + (day.sakit ?? 0) + (day.izin ?? 0) + (day.alpa ?? 0);
                    const pct = total > 0 ? Math.round((present / total) * 100) : 0;
                    const barWidth = `${pct}%`;

                    return `
                        <div class="flex items-center gap-4">
                            <span class="w-16 text-sm font-medium text-gray-700">${day.day_label || '-'}</span>
                            <div class="flex-1 h-4 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-blue-500 rounded-full transition-all" style="width: ${barWidth}"></div>
                            </div>
                            <span class="w-16 text-sm font-medium text-blue-600 text-right">${pct}%</span>
                        </div>
                    `;
                }).join('')}
            </div>
        </div>
    `;
}

function renderReportTable(report) {
    const rows = Array.isArray(report?.rows) && report.rows.length > 0
        ? report.rows.map(row => renderRow(row)).join('')
        : `<tr><td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada data absensi</td></tr>`;

    return `
        <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jam Masuk</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    ${rows}
                </tbody>
            </table>
        </div>
    `;
}

function renderWeeklyTable(report) {
    const rows = Array.isArray(report?.rows) && report.rows.length > 0
        ? report.rows.map(row => renderWeeklyRow(row)).join('')
        : `<tr><td colspan="10" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada data absensi</td></tr>`;

    const dayHeaders = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    return `
        <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                        ${dayHeaders.map(d => `<th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">${d}</th>`).join('')}
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    ${rows}
                </tbody>
            </table>
        </div>
    `;
}

function renderWeeklyRow(row) {
    const dayKeys = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];
    const totals = row.total || { hadir: 0, terlambat: 0, sakit: 0, izin: 0, alpa: 0 };

    return `
        <tr class="hover:bg-gray-50">
            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">${row.no ?? '-'}</td>
            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">${row.name || '-'}</td>
            ${dayKeys.map(key => {
                const status = row[key] || '-';
                const statusInfo = STATUS_BADGE_LABELS[status] || { class: 'bg-gray-100 text-gray-800' };
                return `
                    <td class="px-4 py-3 whitespace-nowrap text-center">
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${statusInfo.class}">
                            ${status}
                        </span>
                    </td>
                `;
            }).join('')}
            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 font-mono">
                H:${totals.hadir ?? 0} T:${totals.terlambat ?? 0} S:${totals.sakit ?? 0} I:${totals.izin ?? 0} A:${totals.alpa ?? 0}
            </td>
        </tr>
    `;
}

function renderRow(row) {
    const status = row.status || '-';
    const statusInfo = STATUS_BADGE_LABELS[status] || { class: 'bg-gray-100 text-gray-800' };
    const checkInTime = formatTime(row.check_in_time);

    return `
        <tr class="hover:bg-gray-50">
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${row.no ?? '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${row.name || '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${checkInTime}</td>
            <td class="px-6 py-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusInfo.class}">
                    ${status}
                </span>
            </td>
        </tr>
    `;
}

function formatTime(value) {
    if (!value) return '-';
    try {
        const d = new Date(value);
        if (isNaN(d.getTime())) return value;
        return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    } catch (e) {
        return value;
    }
}

function renderReportTabs(activeType) {
    return `
        <div class="mb-6 border-b border-gray-200">
            <nav class="flex space-x-8" aria-label="Report type">
                <button
                    id="tab-daily"
                    type="button"
                    class="py-3 px-1 border-b-2 font-medium text-sm ${activeType === 'daily' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'}"
                    data-type="daily"
                >
                    Daily Report
                </button>
                <button
                    id="tab-weekly"
                    type="button"
                    class="py-3 px-1 border-b-2 font-medium text-sm ${activeType === 'weekly' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'}"
                    data-type="weekly"
                >
                    Weekly Report
                </button>
            </nav>
        </div>
    `;
}

function getCurrentWeekRange() {
    const now = new Date();
    const day = now.getDay(); // 0 = Sunday, 1 = Monday, ...
    const diffToMonday = day === 0 ? -6 : 1 - day; // if Sunday, go back 6 days; else go to Monday
    const monday = new Date(now);
    monday.setDate(now.getDate() + diffToMonday);
    const sunday = new Date(monday);
    sunday.setDate(monday.getDate() + 6);

    const format = (d) => d.toISOString().split('T')[0];
    return { start_date: format(monday), end_date: format(sunday) };
}

async function fetchDailyReport(filters) {
    const params = {};
    if (filters.date) {
        params.date = filters.date;
    }
    if (filters.class_id) {
        params.class_id = filters.class_id;
    }
    if (filters.schedule_id) {
        params.schedule_id = filters.schedule_id;
    }

    const response = await apiClient.get('/admin/reports/daily', { params });
    return response.data?.data || {};
}

async function fetchWeeklyReport(filters) {
    const params = {};
    if (filters.start_date) {
        params.start_date = filters.start_date;
    }
    if (filters.end_date) {
        params.end_date = filters.end_date;
    }
    if (filters.class_id) {
        params.class_id = filters.class_id;
    }
    if (filters.schedule_id) {
        params.schedule_id = filters.schedule_id;
    }

    const response = await apiClient.get('/admin/reports/weekly', { params });
    return response.data?.data || {};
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

    const exportPdfBtn = document.getElementById('export-pdf-btn');
    if (exportPdfBtn) {
        exportPdfBtn.addEventListener('click', handleExportPdf);
    }

    const exportExcelBtn = document.getElementById('export-excel-btn');
    if (exportExcelBtn) {
        exportExcelBtn.addEventListener('click', handleExportExcel);
    }

    const dailyTab = document.getElementById('tab-daily');
    const weeklyTab = document.getElementById('tab-weekly');
    if (dailyTab) {
        dailyTab.addEventListener('click', () => handleTabSwitch('daily'));
    }
    if (weeklyTab) {
        weeklyTab.addEventListener('click', () => handleTabSwitch('weekly'));
    }
}

function handleTabSwitch(type) {
    if (reportFilters.type === type) return;

    if (type === 'weekly') {
        const weekRange = getCurrentWeekRange();
        reportFilters = {
            ...reportFilters,
            type,
            start_date: weekRange.start_date,
            end_date: weekRange.end_date,
        };
    } else {
        reportFilters = {
            ...reportFilters,
            type,
        };
    }

    const app = document.getElementById('app');
    app.innerHTML = renderLoadingState();
    attachAdminLayoutHandlers();
    loadReport();
}

function handleApplyFilters() {
    const isWeekly = reportFilters.type === 'weekly';
    const classSelect = document.getElementById('filter-class');
    const scheduleSelect = document.getElementById('filter-schedule');

    if (isWeekly) {
        const startDateInput = document.getElementById('filter-start-date');
        const endDateInput = document.getElementById('filter-end-date');

        reportFilters = {
            ...reportFilters,
            start_date: startDateInput?.value || '',
            end_date: endDateInput?.value || '',
            class_id: classSelect?.value || '',
            schedule_id: scheduleSelect?.value || '',
        };
    } else {
        const dateInput = document.getElementById('filter-date');

        reportFilters = {
            ...reportFilters,
            date: dateInput?.value || '',
            class_id: classSelect?.value || '',
            schedule_id: scheduleSelect?.value || '',
        };
    }

    const app = document.getElementById('app');
    app.innerHTML = renderLoadingState();
    attachAdminLayoutHandlers();
    loadReport();
}

function handleResetFilters() {
    const isWeekly = reportFilters.type === 'weekly';
    const weekRange = getCurrentWeekRange();

    if (isWeekly) {
        reportFilters = {
            ...reportFilters,
            start_date: weekRange.start_date,
            end_date: weekRange.end_date,
            class_id: '',
            schedule_id: '',
        };
    } else {
        reportFilters = {
            ...reportFilters,
            date: '',
            class_id: '',
            schedule_id: '',
        };
    }

    const app = document.getElementById('app');
    app.innerHTML = renderLoadingState();
    attachAdminLayoutHandlers();
    loadReport();
}

async function handleExportPdf() {
    const isWeekly = reportFilters.type === 'weekly';

    if (isWeekly) {
        const startDate = reportFilters.start_date || '';
        const endDate = reportFilters.end_date || '';
        const classId = reportFilters.class_id || '';
        const scheduleId = reportFilters.schedule_id || '';

        if (!startDate || !endDate) {
            alert('Start Date dan End Date wajib diisi untuk Weekly Report.');
            return;
        }

        const exportBtn = document.getElementById('export-pdf-btn');
        if (exportBtn) {
            exportBtn.disabled = true;
            exportBtn.textContent = 'Mengunduh...';
        }

        try {
            const params = new URLSearchParams({
                type: 'weekly',
                start_date: startDate,
                end_date: endDate,
            });
            if (classId) params.append('class_id', classId);
            if (scheduleId) params.append('schedule_id', scheduleId);

            const response = await apiClient.get(`/admin/reports/download-pdf?${params.toString()}`, {
                responseType: 'blob',
            });

            // Check if response is JSON error (not blob)
            const contentType = response.headers['content-type'] || '';
            if (contentType.includes('application/json')) {
                const errorData = response.data;
                throw new Error(errorData?.error?.message || errorData?.message || 'Gagal mengekspor PDF');
            }

            const blob = new Blob([response.data], { type: 'application/pdf' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', 'weekly-attendance-report.pdf');
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (error) {
            console.error('Export Weekly PDF failed:', error);
            const message = error.message || 'Gagal mengekspor PDF. Silakan coba lagi.';
            alert(message);
        } finally {
            if (exportBtn) {
                exportBtn.disabled = false;
                exportBtn.textContent = 'Export PDF';
            }
        }
    } else {
        const date = reportFilters.date || new Date().toISOString().split('T')[0];
        const classId = reportFilters.class_id || '';
        const scheduleId = reportFilters.schedule_id || '';

        const exportBtn = document.getElementById('export-pdf-btn');
        if (exportBtn) {
            exportBtn.disabled = true;
            exportBtn.textContent = 'Mengunduh...';
        }

        try {
            const params = new URLSearchParams({
                type: 'daily',
                date,
            });
            if (classId) params.append('class_id', classId);
            if (scheduleId) params.append('schedule_id', scheduleId);

            const response = await apiClient.get(`/admin/reports/download-pdf?${params.toString()}`, {
                responseType: 'blob',
            });

            // Check if response is JSON error (not blob)
            const contentType = response.headers['content-type'] || '';
            if (contentType.includes('application/json')) {
                const errorData = response.data;
                throw new Error(errorData?.error?.message || errorData?.message || 'Gagal mengekspor PDF');
            }

            const blob = new Blob([response.data], { type: 'application/pdf' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', 'daily-attendance-report.pdf');
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (error) {
            console.error('Export PDF failed:', error);
            const message = error.message || 'Gagal mengekspor PDF. Silakan coba lagi.';
            alert(message);
        } finally {
            if (exportBtn) {
                exportBtn.disabled = false;
                exportBtn.textContent = 'Export PDF';
            }
        }
    }
}

async function handleExportExcel() {
    const isWeekly = reportFilters.type === 'weekly';

    if (isWeekly) {
        const startDate = reportFilters.start_date || '';
        const endDate = reportFilters.end_date || '';
        const classId = reportFilters.class_id || '';
        const scheduleId = reportFilters.schedule_id || '';

        if (!startDate || !endDate) {
            alert('Start Date dan End Date wajib diisi untuk Weekly Report.');
            return;
        }

        const exportBtn = document.getElementById('export-excel-btn');
        if (exportBtn) {
            exportBtn.disabled = true;
            exportBtn.textContent = 'Mengunduh...';
        }

        try {
            const params = new URLSearchParams({
                type: 'weekly',
                start_date: startDate,
                end_date: endDate,
            });
            if (classId) params.append('class_id', classId);
            if (scheduleId) params.append('schedule_id', scheduleId);

            const response = await apiClient.get(`/admin/reports/download-excel?${params.toString()}`, {
                responseType: 'blob',
            });

            // Check if response is JSON error (not blob)
            const contentType = response.headers['content-type'] || '';
            if (contentType.includes('application/json')) {
                const errorData = response.data;
                throw new Error(errorData?.error?.message || errorData?.message || 'Gagal mengekspor Excel');
            }

            const blob = new Blob([response.data], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', 'weekly-attendance-report.xlsx');
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (error) {
            console.error('Export Weekly Excel failed:', error);
            const message = error.message || 'Gagal mengekspor Excel. Silakan coba lagi.';
            alert(message);
        } finally {
            if (exportBtn) {
                exportBtn.disabled = false;
                exportBtn.textContent = 'Export Excel';
            }
        }
    } else {
        const date = reportFilters.date || new Date().toISOString().split('T')[0];
        const classId = reportFilters.class_id || '';
        const scheduleId = reportFilters.schedule_id || '';

        const exportBtn = document.getElementById('export-excel-btn');
        if (exportBtn) {
            exportBtn.disabled = true;
            exportBtn.textContent = 'Mengunduh...';
        }

        try {
            const params = new URLSearchParams({
                type: 'daily',
                date,
            });
            if (classId) params.append('class_id', classId);
            if (scheduleId) params.append('schedule_id', scheduleId);

            const response = await apiClient.get(`/admin/reports/download-excel?${params.toString()}`, {
                responseType: 'blob',
            });

            // Check if response is JSON error (not blob)
            const contentType = response.headers['content-type'] || '';
            if (contentType.includes('application/json')) {
                const errorData = response.data;
                throw new Error(errorData?.error?.message || errorData?.message || 'Gagal mengekspor Excel');
            }

            const blob = new Blob([response.data], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', 'daily-attendance-report.xlsx');
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (error) {
            console.error('Export Excel failed:', error);
            const message = error.message || 'Gagal mengekspor Excel. Silakan coba lagi.';
            alert(message);
        } finally {
            if (exportBtn) {
                exportBtn.disabled = false;
                exportBtn.textContent = 'Export Excel';
            }
        }
    }
}

function attachErrorHandlers() {
    attachAdminLayoutHandlers();
    const retryBtn = document.getElementById('retry-reports-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            renderReportsPage();
        });
    }
}
