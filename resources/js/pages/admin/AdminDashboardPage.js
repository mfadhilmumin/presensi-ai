/**
 * AdminDashboardPage - Admin dashboard view.
 *
 * Fetches data from:
 *   GET /api/v1/admin/dashboard
 *
 * Displays:
 *   - Total Students
 *   - Today's Attendance
 *   - Pending Verification
 *   - Failed Verification
 *
 * Uses existing:
 *   - apiClient (api/client.js)
 *   - AdminLayout (components/admin/AdminLayout.js)
 *   - AdminStatCard (components/admin/AdminStatCard.js)
 */
import apiClient from '../../api/client.js';
import { getUser, isAuthenticated, logout } from '../../auth/auth.js';
import { navigate } from '../../router.js';
import { AdminLayout, attachAdminLayoutHandlers } from '../../components/admin/AdminLayout.js';
import { AdminStatCard } from '../../components/admin/AdminStatCard.js';
import { getSchoolName } from '../../services/schoolProfileService.js';

export function renderAdminDashboardPage() {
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
        loadDashboardData();
    } catch (error) {
        app.innerHTML = renderErrorState('Terjadi kesalahan saat memuat dashboard.');
        attachErrorHandlers();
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
                <h3 class="mt-4 text-lg font-medium text-gray-900">Memuat dashboard...</h3>
                <p class="mt-1 text-sm text-gray-500">Mohon tunggu sebentar</p>
            </div>
        `,
        activeMenu: 'Dashboard'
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
                <h3 class="mt-4 text-lg font-medium text-gray-900">Gagal Memuat Dashboard</h3>
                <p class="mt-1 text-sm text-gray-500">${message}</p>
                <button
                    id="retry-dashboard-btn"
                    class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
            </div>
        `,
        activeMenu: 'Dashboard'
    });
}

function renderMainContent(data) {
    const overview = data?.overview || {};
    const attendanceToday = data?.attendance_today || {};
    const attendanceWeek = data?.attendance_week || {};
    const recentActivity = data?.recent_activity || [];
    const schoolName = getSchoolName();

    const totalStudents = overview.total_students || 0;
    const todayTotal = attendanceToday.total || 0;
    const pendingVerification = 0;
    const failedVerification = 0;

    const weeklyChart = renderWeeklyAttendanceChart(attendanceWeek.days || []);
    const activityList = renderRecentActivityList(recentActivity);

    return AdminLayout({
        content: `
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-900">Admin Dashboard</h1>
                <p class="mt-1 text-sm text-gray-500">Overview sistem presensi ${schoolName}</p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-8">
                ${AdminStatCard({
                    title: 'Total Students',
                    value: totalStudents,
                    description: 'Siswa aktif terdaftar'
                })}

                ${AdminStatCard({
                    title: "Today's Attendance",
                    value: todayTotal,
                    description: 'Jumlah presensi hari ini'
                })}

                ${AdminStatCard({
                    title: 'Pending Verification',
                    value: pendingVerification,
                    description: 'Menunggu verifikasi AI'
                })}

                ${AdminStatCard({
                    title: 'Failed Verification',
                    value: failedVerification,
                    description: 'Verifikasi gagal'
                })}
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <div class="mb-6">
                        <h2 class="text-lg font-semibold text-gray-900">Weekly Attendance Trend</h2>
                        <p class="mt-1 text-sm text-gray-500">Jumlah kehadiran siswa 7 hari terakhir</p>
                    </div>
                    <div class="h-80">
                        ${weeklyChart}
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <div class="mb-6">
                        <h2 class="text-lg font-semibold text-gray-900">Recent Attendance Activity</h2>
                        <p class="mt-1 text-sm text-gray-500">Aktivitas presensi terbaru siswa</p>
                    </div>
                    <div>
                        ${activityList}
                    </div>
                </div>
            </div>
        `,
        activeMenu: 'Dashboard'
    });
}

async function loadDashboardData() {
    try {
        const [dashboardResponse, activityResponse] = await Promise.all([
            apiClient.get('/admin/dashboard'),
            apiClient.get('/admin/dashboard/recent-activity?limit=10')
        ]);

        const dashboardData = dashboardResponse.data?.data || {};
        const recentActivity = activityResponse.data?.data || [];

        const app = document.getElementById('app');
        app.innerHTML = renderMainContent({
            ...dashboardData,
            recent_activity: recentActivity
        });
        attachMainHandlers();
    } catch (error) {
        console.error('Failed to load admin dashboard:', error);

        const app = document.getElementById('app');
        app.innerHTML = renderErrorState('Gagal memuat data dashboard. Silakan coba lagi.');
        attachErrorHandlers();
    }
}

function attachMainHandlers() {
    attachAdminLayoutHandlers();
}

function attachErrorHandlers() {
    attachAdminLayoutHandlers();
    const retryBtn = document.getElementById('retry-dashboard-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            renderAdminDashboardPage();
        });
    }
}

function renderWeeklyAttendanceChart(days) {
    if (!days || days.length === 0) {
        return `
            <div class="flex items-center justify-center h-full text-gray-500">
                <p>Tidak ada data mingguan</p>
            </div>
        `;
    }

    const maxTotal = Math.max(...days.map(d => d.total || 0), 1);
    const chartHeight = 280;
    const chartWidth = '100%';
    const barWidth = 40;
    const gap = 12;
    const bottomPadding = 40;
    const topPadding = 20;

    const bars = days.map((day, index) => {
        const total = day.total || 0;
        const barHeight = maxTotal > 0 ? (total / maxTotal) * (chartHeight - topPadding - bottomPadding) : 0;
        const x = index * (barWidth + gap) + gap;
        const y = chartHeight - bottomPadding - barHeight;

        const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const dateObj = new Date(day.date + 'T00:00:00');
        const dayName = dayNames[dateObj.getDay()];
        const shortDate = dateObj.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit' });

        return `
            <g class="bar-group" style="cursor: pointer;" data-total="${total}" data-date="${day.date}" data-day="${dayName}">
                <rect
                    x="${x}"
                    y="${y}"
                    width="${barWidth}"
                    height="${barHeight}"
                    fill="#3b82f6"
                    rx="4"
                    ry="4"
                    class="bar-rect"
                    style="transition: fill 0.2s;"
                    onmouseover="this.setAttribute('fill', '#2563eb')"
                    onmouseout="this.setAttribute('fill', '#3b82f6')"
                />
                <text
                    x="${x + barWidth / 2}"
                    y="${y - 8}"
                    text-anchor="middle"
                    font-size="11"
                    font-weight="600"
                    fill="#1f2937"
                    class="bar-value"
                >${total}</text>
                <text
                    x="${x + barWidth / 2}"
                    y="${chartHeight - bottomPadding + 18}"
                    text-anchor="middle"
                    font-size="10"
                    fill="#6b7280"
                    class="bar-label"
                >${shortDate}</text>
                <text
                    x="${x + barWidth / 2}"
                    y="${chartHeight - bottomPadding + 30}"
                    text-anchor="middle"
                    font-size="9"
                    fill="#9ca3af"
                    class="bar-day"
                >${dayName}</text>
            </g>
        `;
    }).join('');

    const yAxisLabels = [0, Math.round(maxTotal * 0.25), Math.round(maxTotal * 0.5), Math.round(maxTotal * 0.75), maxTotal].map((val, i) => {
        const y = chartHeight - bottomPadding - (i / 4) * (chartHeight - topPadding - bottomPadding);
        return `
            <line x1="0" y1="${y}" x2="${days.length * (barWidth + gap) + gap}" y2="${y}" stroke="#e5e7eb" stroke-width="1" stroke-dasharray="4,4" />
            <text x="-8" y="${y + 4}" text-anchor="end" font-size="10" fill="#9ca3af">${val}</text>
        `;
    }).join('');

    const totalWidth = days.length * (barWidth + gap) + gap * 2;

    return `
        <div class="w-full h-full overflow-x-auto">
            <svg viewBox="0 0 ${totalWidth} ${chartHeight}" class="w-full h-full" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="barGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%" style="stop-color:#60a5fa;stop-opacity:1" />
                        <stop offset="100%" style="stop-color:#3b82f6;stop-opacity:1" />
                    </linearGradient>
                </defs>
                ${yAxisLabels}
                ${bars}
            </svg>
        </div>
        <style>
            .bar-group:hover .bar-rect {
                fill: #2563eb !important;
            }
            .bar-value { pointer-events: none; }
            .bar-label { pointer-events: none; }
            .bar-day { pointer-events: none; }
        </style>
    `;
}

function renderRecentActivityList(activities) {
    if (!activities || activities.length === 0) {
        return `
            <div class="text-center py-8 text-gray-500">
                <p>Belum ada aktivitas presensi</p>
            </div>
        `;
    }

    const statusLabels = {
        'present': { label: 'Hadir', class: 'bg-green-100 text-green-800' },
        'late': { label: 'Telat', class: 'bg-yellow-100 text-yellow-800' },
        'absent': { label: 'Alpa', class: 'bg-red-100 text-red-800' },
        'sick': { label: 'Sakit', class: 'bg-blue-100 text-blue-800' },
        'permission': { label: 'Izin', class: 'bg-purple-100 text-purple-800' },
        'provisional': { label: 'Provisional', class: 'bg-gray-100 text-gray-800' }
    };

    const formatTime = (isoString) => {
        if (!isoString) return '-';
        const date = new Date(isoString);
        return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    };

    const rows = activities.map(activity => {
        const status = activity.status || 'unknown';
        const statusInfo = statusLabels[status] || { label: status, class: 'bg-gray-100 text-gray-800' };
        const className = activity.class || '-';
        const checkInTime = formatTime(activity.check_in_at);

        return `
            <tr class="border-b border-gray-100 last:border-0 hover:bg-gray-50">
                <td class="px-4 py-3">
                    <div class="font-medium text-gray-900">${activity.student_name || 'Unknown'}</div>
                    <div class="text-sm text-gray-500">${activity.student_nis || '-'}</div>
                </td>
                <td class="px-4 py-3 text-sm text-gray-700">${className}</td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusInfo.class}">
                        ${statusInfo.label}
                    </span>
                </td>
                <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">${checkInTime}</td>
            </tr>
        `;
    }).join('');

    return `
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-sm text-gray-500 border-b border-gray-200">
                        <th class="px-4 py-2 font-medium">Nama Siswa</th>
                        <th class="px-4 py-2 font-medium">Kelas</th>
                        <th class="px-4 py-2 font-medium">Status</th>
                        <th class="px-4 py-2 font-medium">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    ${rows}
                </tbody>
            </table>
        </div>
    `;
}