import apiClient from '../api/client.js';
import { navigate } from '../router.js';
import { getUser, isAuthenticated, isStudent } from '../auth/auth.js';
import { getSchoolName } from '../services/schoolProfileService.js';

export function renderAttendanceHistoryPage() {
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
                <div class="max-w-4xl mx-auto">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">Riwayat Presensi</h1>
                            <p class="text-gray-600 mt-1">Lihat riwayat presensi Anda sebelumnya</p>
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

                    <div id="history-content">
                        ${renderLoadingState()}
                    </div>
                </div>
            </main>
        </div>
    `;

    document.getElementById('back-btn')?.addEventListener('click', () => {
        navigate('/dashboard');
    });

    fetchHistory();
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
            <h2 class="mt-4 text-lg font-semibold text-gray-900">Memuat riwayat presensi...</h2>
            <p class="text-gray-600 mt-2">Mohon tunggu sebentar</p>
        </div>
    `;
}

function renderEmptyState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 2v2m6-2v2M9 8h6a2 2 0 110 4H9a2 2 0 010-4z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Belum Ada Riwayat Presensi</h2>
            <p class="text-gray-600 mb-6">Anda belum memiliki riwayat presensi. Silakan lakukan presensi terlebih dahulu.</p>
            <button 
                id="go-to-attendance-btn"
                class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
            >
                Lakukan Presensi
            </button>
        </div>
    `;
}

function renderErrorState(message) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Gagal Memuat Riwayat Presensi</h2>
            <p class="text-gray-600 mb-6">${message}</p>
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

function renderHistoryList(records, summary) {
    const totalRecords = records.length;
    const summaryHtml = summary ? renderSummary(summary) : '';

    const tableRows = records.map((record) => {
        const date = formatDate(record.attendance_date);
        const sessionName = record.session?.name || '-';
        const statusLabel = record.status_label || record.status || '-';
        const statusColor = getStatusColor(record.status);
        const checkInTime = record.check_in_at ? formatDateTime(record.check_in_at) : '-';
        const schoolLocation = record.school_location?.name || '-';
        const faceSimilarity = record.face_similarity !== null && record.face_similarity !== undefined
            ? parseFloat(record.face_similarity).toFixed(2)
            : '-';
        const livenessScore = record.liveness_score !== null && record.liveness_score !== undefined
            ? parseFloat(record.liveness_score).toFixed(2)
            : '-';

        return `
            <tr class="border-t border-gray-200 hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${date}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${sessionName}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 py-0.5 text-xs font-medium ${statusColor} rounded-full">${statusLabel}</span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${checkInTime}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${schoolLocation}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${faceSimilarity}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${livenessScore}</td>
            </tr>
        `;
    }).join('');

    return `
        <div class="space-y-6">
            ${summaryHtml}
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sesi</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jam Masuk</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lokasi Sekolah</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Face Similarity</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Liveness Score</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            ${tableRows}
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="text-sm text-gray-500 text-center">${totalRecords} catatan ditemukan</p>
        </div>
    `;
}

function renderSummary(summary) {
    const rate = summary.attendance_rate ?? 0;
    const present = summary.present ?? 0;
    const late = summary.late ?? 0;
    const absent = summary.absent ?? 0;
    const sick = summary.sick ?? 0;
    const permission = summary.permission ?? 0;
    const total = summary.total ?? 0;

    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Ringkasan Kehadiran</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="text-center p-4 bg-blue-50 rounded-lg">
                    <div class="text-2xl font-bold text-blue-600">${rate}%</div>
                    <div class="text-sm text-gray-500">Tingkat Kehadiran</div>
                </div>
                <div class="text-center p-4 bg-green-50 rounded-lg">
                    <div class="text-2xl font-bold text-green-600">${present}</div>
                    <div class="text-sm text-gray-500">Hadir</div>
                </div>
                <div class="text-center p-4 bg-yellow-50 rounded-lg">
                    <div class="text-2xl font-bold text-yellow-600">${late}</div>
                    <div class="text-sm text-gray-500">Telat</div>
                </div>
                <div class="text-center p-4 bg-red-50 rounded-lg">
                    <div class="text-2xl font-bold text-red-600">${absent + sick + permission}</div>
                    <div class="text-sm text-gray-500">Tidak Hadir</div>
                </div>
            </div>
            <p class="text-xs text-gray-400 text-center mt-4">Total: ${total} presensi</p>
        </div>
    `;
}

function formatDate(dateString) {
    if (!dateString) return '-';
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', {
            weekday: 'short',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
        });
    } catch {
        return dateString;
    }
}

function formatDateTime(dateString) {
    if (!dateString) return '-';
    try {
        const date = new Date(dateString);
        return date.toLocaleString('id-ID', {
            weekday: 'short',
            year: 'numeric',
            month: 'short',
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
        case 'present':
            return 'bg-green-100 text-green-800';
        case 'late':
            return 'bg-yellow-100 text-yellow-800';
        case 'absent':
            return 'bg-red-100 text-red-800';
        case 'sick':
            return 'bg-orange-100 text-orange-800';
        case 'permission':
            return 'bg-blue-100 text-blue-800';
        case 'provisional':
            return 'bg-gray-100 text-gray-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}

async function fetchHistory() {
    const contentEl = document.getElementById('history-content');
    if (!contentEl) return;

    try {
        const response = await apiClient.get('/student/attendance/history');
        const { data, meta } = response.data;

        if (data.length === 0) {
            contentEl.innerHTML = renderEmptyState();
            document.getElementById('go-to-attendance-btn')?.addEventListener('click', () => {
                navigate('/attendance');
            });
            return;
        }

        contentEl.innerHTML = renderHistoryList(data, meta?.summary || null);
    } catch (error) {
        let errorMessage = 'Gagal memuat riwayat presensi';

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

        contentEl.innerHTML = renderErrorState(errorMessage);

        document.getElementById('retry-btn')?.addEventListener('click', () => {
            contentEl.innerHTML = renderLoadingState();
            fetchHistory();
        });

        document.getElementById('back-to-dashboard-btn')?.addEventListener('click', () => {
            navigate('/dashboard');
        });
    }
}
