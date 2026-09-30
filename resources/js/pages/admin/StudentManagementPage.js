import apiClient from '../../api/client.js';
import { getUser, isAuthenticated, logout } from '../../auth/auth.js';
import { navigate } from '../../router.js';
import { AdminLayout, attachAdminLayoutHandlers } from '../../components/admin/AdminLayout.js';
import { getSchoolName } from '../../services/schoolProfileService.js';

export function renderStudentManagementPage() {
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
        loadStudentsData();
    } catch (error) {
        app.innerHTML = renderErrorState('Terjadi kesalahan saat memuat halaman siswa.');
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
                <h3 class="mt-4 text-lg font-medium text-gray-900">Memuat data siswa...</h3>
                <p class="mt-1 text-sm text-gray-500">Mohon tunggu sebentar</p>
            </div>
        `,
        activeMenu: 'Students'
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
                <h3 class="mt-4 text-lg font-medium text-gray-900">Gagal Memuat Siswa</h3>
                <p class="mt-1 text-sm text-gray-500">${message}</p>
                <button
                    id="retry-students-btn"
                    class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
            </div>
        `,
        activeMenu: 'Students'
    });
}

function renderMainContent(students) {
    const schoolName = getSchoolName();
    const studentList = Array.isArray(students) ? students : [];

    const rows = studentList.map(student => `
        <tr class="hover:bg-gray-50">
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${student.user?.name || '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${student.nis || '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${student.class?.name || '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                    (student.status || '').toLowerCase() === 'aktif' || (student.status || '').toLowerCase() === 'active'
                        ? 'bg-green-100 text-green-800'
                        : 'bg-yellow-100 text-yellow-800'
                }">
                    ${student.status || '-'}
                </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 space-x-2">
                <button
                    data-student-id="${student.id}"
                    class="edit-student-btn px-3 py-1 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Edit
                </button>
                <button
                    data-student-id="${student.id}"
                    class="delete-student-btn px-3 py-1 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                >
                    Hapus
                </button>
            </td>
        </tr>
    `).join('');

    return AdminLayout({
        content: `
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Manajemen Siswa</h1>
                        <p class="mt-1 text-sm text-gray-500">Daftar siswa ${schoolName}</p>
                    </div>
                    <div class="relative">
                        <input
                            id="student-search"
                            type="text"
                            placeholder="Cari siswa..."
                            class="w-full sm:w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                        <svg class="absolute left-3 top-2.5 h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIS</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        ${rows || `
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada data siswa</td>
                            </tr>
                        `}
                    </tbody>
                </table>
            </div>
        `,
        activeMenu: 'Students'
    });
}

async function loadStudentsData() {
    try {
        const response = await apiClient.get('/admin/students');
        const data = response.data?.data || [];

        const app = document.getElementById('app');
        app.innerHTML = renderMainContent(data);
        attachMainHandlers();
    } catch (error) {
        console.error('Failed to load students:', error);

        const app = document.getElementById('app');
        app.innerHTML = renderErrorState('Gagal memuat data siswa. Silakan coba lagi.');
        attachErrorHandlers();
    }
}

function attachMainHandlers() {
    attachAdminLayoutHandlers();

    document.querySelectorAll('.edit-student-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const studentId = btn.getAttribute('data-student-id');
            navigate(`/admin/students/${studentId}/edit`);
        });
    });

    document.querySelectorAll('.delete-student-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const studentId = btn.getAttribute('data-student-id');
            if (confirm('Apakah Anda yakin ingin menghapus siswa ini? Tindakan ini tidak dapat dibatalkan.')) {
                deleteStudent(studentId);
            }
        });
    });

    const searchInput = document.getElementById('student-search');
    if (searchInput) {
        searchInput.addEventListener('input', handleSearch);
    }
}

function handleSearch() {
    const input = document.getElementById('student-search');
    const searchTerm = (input?.value || '').toLowerCase();
    const rows = document.querySelectorAll('tbody tr');

    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
}

async function deleteStudent(studentId) {
    try {
        await apiClient.delete('/admin/students/' + studentId);
        loadStudentsData();
    } catch (error) {
        console.error('Failed to delete student:', error);
        alert('Gagal menghapus siswa. Silakan coba lagi.');
    }
}

function attachErrorHandlers() {
    attachAdminLayoutHandlers();
    const retryBtn = document.getElementById('retry-students-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            renderStudentManagementPage();
        });
    }
}