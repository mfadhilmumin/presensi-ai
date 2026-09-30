import { getUser, setUser, logout, isAuthenticated } from '../auth/auth.js';
import { navigate } from '../router.js';
import apiClient from '../api/client.js';
import { getSchoolName, getSchoolLogo, loadSchoolProfile } from '../services/schoolProfileService.js';

function renderSchoolLogo() {
    const schoolLogo = getSchoolLogo();

    return schoolLogo
        ? `<img src="${schoolLogo}" alt="Logo Sekolah" class="h-8 w-8 rounded-full object-cover">`
        : `<svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c1.746 0 3.332.477 4.5 1.253"></path>
        </svg>`;
}

export async function renderDashboardPage() {
    if (!isAuthenticated()) {
        navigate('/login');
        return;
    }

    let user = getUser();
    const app = document.getElementById('app');

    try {
        await loadSchoolProfile(apiClient);
        app.innerHTML = renderLoadingState();

        if (!user) {
            app.innerHTML = renderEmptyState();
            attachEmptyStateHandlers();
            return;
        }

        let student = user?.student;

        try {
            const response = await apiClient.get('/me');
            const { user: apiUser } = response.data;
            if (apiUser?.student) {
                user = apiUser;
                student = apiUser.student;
                setUser(apiUser);
            }
        } catch {
            // Fallback to localStorage data
        }

        if (!student) {
            app.innerHTML = renderEmptyState();
            attachEmptyStateHandlers();
            return;
        }

        app.innerHTML = renderMainContent(user, student);
        attachMainHandlers();
    } catch (error) {
        app.innerHTML = renderErrorState('Terjadi kesalahan saat memuat dashboard. Silakan coba lagi.');
        attachErrorHandlers();
    }
}

function renderLoadingState() {
    const schoolName = getSchoolName();
    return `
        <div class="min-h-screen bg-gray-50">
            <header class="bg-white shadow-sm">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between items-center h-16">
                        <div class="flex items-center">
                            ${renderSchoolLogo()}
                            <span class="ml-2 text-xl font-bold text-gray-900">${schoolName}</span>
                        </div>
                        <div class="flex items-center space-x-4">
                            <span class="text-sm text-gray-700">Siswa</span>
                            <div class="h-8 w-8 bg-gray-200 rounded-full animate-pulse"></div>
                        </div>
                    </div>
                </div>
            </header>
            <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="text-center">
                    <div class="mx-auto w-24 h-24 bg-gray-200 rounded-full animate-pulse mb-6"></div>
                    <h1 class="text-xl font-semibold text-gray-900 animate-pulse">Memuat dashboard...</h1>
                    <p class="text-gray-600 mt-2 animate-pulse">Mohon tunggu sebentar</p>
                </div>
            </main>
        </div>
    `;
}

function renderEmptyState() {
    const schoolName = getSchoolName();
    return `
        <div class="min-h-screen bg-gray-50">
            <header class="bg-white shadow-sm">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between items-center h-16">
                        <div class="flex items-center">
                            ${renderSchoolLogo()}
                            <span class="ml-2 text-xl font-bold text-gray-900">${schoolName}</span>
                        </div>
                        <div class="flex items-center space-x-4">
                            <span class="text-sm text-gray-700">Siswa</span>
                            <button 
                                id="logout-btn"
                                class="px-3 py-1.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                Keluar
                            </button>
                        </div>
                    </div>
                </div>
            </header>
            <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="max-w-md mx-auto">
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
                        <div class="mx-auto w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-6">
                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <h2 class="text-xl font-semibold text-gray-900 mb-2">Data Siswa Tidak Tersedia</h2>
                        <p class="text-gray-600 mb-6">Informasi siswa tidak ditemukan. Silakan login kembali.</p>
                        <button 
                            id="logout-empty-btn"
                            class="px-6 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                        >
                            Login Ulang
                        </button>
                    </div>
                </div>
            </main>
        </div>
    `;
}

function renderMainContent(user, student) {
    const schoolName = getSchoolName();
    const studentName = student?.user?.name || user?.name || 'Siswa';
    const nis = student?.nis || '-';
    const className = student?.class?.name || '-';
    const studentStatus = student?.status || '-';
    const role = user?.role || '-';

    const lastAttendance = student?.last_attendance;
    const todayAttendance = student?.today_attendance;

    let lastAttendanceText = 'Belum ada data';
    if (lastAttendance && lastAttendance.check_in_at) {
        const dateStr = lastAttendance.attendance_date || '-';
        const timeStr = lastAttendance.check_in_at ? lastAttendance.check_in_at.substring(11, 16) : '-';
        lastAttendanceText = `${dateStr} ${timeStr}`;
    } else if (lastAttendance && lastAttendance.attendance_date) {
        lastAttendanceText = lastAttendance.attendance_date;
    }

    const hasTodayAttendance = !!todayAttendance;
    const attendanceStatusText = hasTodayAttendance
        ? 'Sudah Presensi'
        : 'Belum Presensi';
    const attendanceStatusClass = hasTodayAttendance
        ? 'bg-green-100 text-green-800'
        : 'bg-gray-100 text-gray-800';

    return `
        <div class="min-h-screen bg-gray-50">
            <header class="bg-white shadow-sm">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between items-center h-16">
                        <div class="flex items-center">
                            ${renderSchoolLogo()}
                            <span class="ml-2 text-xl font-bold text-gray-900">${schoolName}</span>
                        </div>
                        <div class="flex items-center space-x-4">
                            <span class="text-sm text-gray-700">Siswa</span>
                            <button 
                                id="logout-btn"
                                class="px-3 py-1.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                Keluar
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="text-center mb-10">
                    <div class="mx-auto w-24 h-24 bg-blue-100 rounded-full flex items-center justify-center mb-6">
                        <svg class="w-12 h-12 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">
                        Selamat datang, ${studentName}
                    </h1>
                    <p class="text-gray-600">Dashboard Siswa - Sistem Presensi Berbasis AI</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Profil Siswa</h3>
                        <dl class="space-y-3">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Nama</dt>
                                <dd class="font-medium text-gray-900">${studentName}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">NIS</dt>
                                <dd class="font-medium text-gray-900">${nis}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Kelas</dt>
                                <dd class="font-medium text-gray-900">${className}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Role</dt>
                                <dd class="font-medium text-gray-900 capitalize">${role}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Status Terakhir</h3>
                        <dl class="space-y-3">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Status Siswa</dt>
                                <dd class="font-medium text-gray-900 capitalize">${studentStatus}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Presensi Terakhir</dt>
                                <dd class="font-medium text-gray-900">${lastAttendanceText}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Status Presensi</dt>
                                <dd>
                                    <span class="px-2 py-0.5 text-xs font-medium rounded-full ${attendanceStatusClass}">
                                        ${attendanceStatusText}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Presensi</h3>
                    <p class="text-gray-500 mb-4 text-center">Klik tombol di bawah untuk memulai presensi hari ini</p>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <button 
                            id="start-attendance-btn"
                            class="flex-1 px-4 py-3 text-base font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                        >
                            Mulai Presensi
                        </button>
                        <button 
                            id="view-history-btn"
                            class="flex-1 px-4 py-3 text-base font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                        >
                            <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Riwayat Presensi
                        </button>
                    </div>
                </div>
            </main>
        </div>
    `;
}

function renderErrorState(message) {
    const schoolName = getSchoolName();
    return `
        <div class="min-h-screen bg-gray-50">
            <header class="bg-white shadow-sm">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between items-center h-16">
                        <div class="flex items-center">
                            ${renderSchoolLogo()}
                            <span class="ml-2 text-xl font-bold text-gray-900">${schoolName}</span>
                        </div>
                        <div class="flex items-center space-x-4">
                            <span class="text-sm text-gray-700">Siswa</span>
                            <button 
                                id="logout-error-btn"
                                class="px-3 py-1.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                Keluar
                            </button>
                        </div>
                    </div>
                </div>
            </header>
            <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="max-w-md mx-auto">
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
                                id="retry-dashboard-btn"
                                class="px-6 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                Coba Lagi
                            </button>
                            <button 
                                id="logout-error-btn2"
                                class="px-6 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                Keluar
                            </button>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    `;
}

function attachMainHandlers() {
    document.getElementById('logout-btn')?.addEventListener('click', () => {
        logout();
        navigate('/login');
    });

    document.getElementById('start-attendance-btn')?.addEventListener('click', async () => {
        try {
            const response = await apiClient.get('/student/attendance/today');
            const { data } = response.data;
            if (data?.attended) {
                alert('Anda sudah melakukan presensi hari ini.');
                navigate('/attendance/history');
                return;
            }
            navigate('/attendance');
        } catch {
            navigate('/attendance');
        }
    });

    document.getElementById('view-history-btn')?.addEventListener('click', () => {
        navigate('/attendance/history');
    });
}

function attachEmptyStateHandlers() {
    document.getElementById('logout-btn')?.addEventListener('click', () => {
        logout();
        navigate('/login');
    });

    document.getElementById('logout-empty-btn')?.addEventListener('click', () => {
        logout();
        navigate('/login');
    });
}

function attachErrorHandlers() {
    document.getElementById('logout-error-btn')?.addEventListener('click', () => {
        logout();
        navigate('/login');
    });

    document.getElementById('logout-error-btn2')?.addEventListener('click', () => {
        logout();
        navigate('/login');
    });

    document.getElementById('retry-dashboard-btn')?.addEventListener('click', () => {
        renderDashboardPage();
    });
}
