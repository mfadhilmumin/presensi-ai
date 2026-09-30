import apiClient from '../../api/client.js';
import { requireAdmin } from '../../auth/auth.js';
import { navigate } from '../../router.js';
import { AdminLayout, attachAdminLayoutHandlers } from '../../components/admin/AdminLayout.js';

let currentStudentId = '';
let classesCache = [];

export function renderStudentEditPage({ params }) {
    if (!requireAdmin()) {
        return;
    }

    const app = document.getElementById('app');

    try {
        app.innerHTML = renderLoadingState();
        attachAdminLayoutHandlers();
        loadStudentData(params);
    } catch (error) {
        app.innerHTML = renderErrorState('Terjadi kesalahan saat memuat halaman.');
        attachErrorHandlers(currentStudentId);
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
                <h3 class="mt-4 text-lg font-medium text-gray-900">Memuat form...</h3>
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
                <h3 class="mt-4 text-lg font-medium text-gray-900">Gagal Memuat Halaman</h3>
                <p class="mt-1 text-sm text-gray-500">${message}</p>
                <button id="retry-edit-student-btn" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Coba Lagi</button>
            </div>
        `,
        activeMenu: 'Students'
    });
}

function renderFormContent(student, classes = []) {
    const user = student?.user || {};
    const cls = student?.class || {};
    const parent = student?.parent || {};

    const nameValue = user.name || student?.name || '';
    const emailValue = parent.email || '';
    const nisValue = student?.nis || '';
    const genderValue = student?.gender || '';
    const classIdValue = cls.id || '';

    const classOptions = Array.isArray(classes) && classes.length > 0
        ? classes.map(c => `<option value="${c.id}" ${classIdValue == c.id ? 'selected' : ''}>${c.name}</option>`).join('')
        : '';

    return AdminLayout({
        content: `
            <div class="mb-6">
                <a href="#/admin/students" class="inline-flex items-center text-sm text-blue-600 hover:text-blue-800 mb-4">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    Kembali ke Siswa
                </a>
                <h1 class="text-2xl font-bold text-gray-900">Edit Siswa</h1>
                <p class="mt-1 text-sm text-gray-500">${nameValue || 'Siswa'}</p>
            </div>

            <div class="max-w-3xl mx-auto">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-900">Data Siswa</h2>
                    </div>
                    <div class="p-6">
                        <form id="edit-student-form" class="space-y-5" novalidate>
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="edit-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Siswa</label>
                                    <input id="edit-name" type="text" required value="${nameValue}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                    <p id="name-error" class="mt-1 text-sm text-red-600 hidden"></p>
                                </div>
                                <div>
                                    <label for="edit-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                    <input id="edit-email" type="email" required value="${emailValue}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                    <p id="email-error" class="mt-1 text-sm text-red-600 hidden"></p>
                                </div>
                                <div>
                                    <label for="edit-nis" class="block text-sm font-medium text-gray-700 mb-1">NIS</label>
                                    <input id="edit-nis" type="text" required value="${nisValue}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                    <p id="nis-error" class="mt-1 text-sm text-red-600 hidden"></p>
                                </div>
                                <div>
                                    <label for="edit-gender" class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                                    <select id="edit-gender" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                        <option value="">Pilih Jenis Kelamin</option>
                                        <option value="male" ${genderValue === 'male' ? 'selected' : ''}>Laki-laki</option>
                                        <option value="female" ${genderValue === 'female' ? 'selected' : ''}>Perempuan</option>
                                    </select>
                                    <p id="gender-error" class="mt-1 text-sm text-red-600 hidden"></p>
                                </div>
                                <div>
                                    <label for="edit-class" class="block text-sm font-medium text-gray-700 mb-1">Kelas</label>
                                    <select id="edit-class" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                        <option value="">Pilih Kelas</option>
                                        ${classOptions}
                                    </select>
                                    <p id="class-error" class="mt-1 text-sm text-red-600 hidden"></p>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                        <button id="update-student-btn" type="button" class="w-full px-4 py-3 text-base font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Simpan Perubahan</button>
                    </div>
                    <div id="form-error" class="px-6 py-3 bg-red-50 border-t border-red-100 text-sm text-red-700 hidden" role="alert"></div>
                </div>
            </div>
        `,
        activeMenu: 'Students'
    });
}

function renderSubmittingState() {
    return AdminLayout({
        content: `
            <div class="text-center py-12">
                <div class="flex justify-center items-center">
                    <svg class="animate-spin h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Menyimpan perubahan...</h3>
                <p class="mt-1 text-sm text-gray-500">Mohon tunggu sebentar</p>
            </div>
        `,
        activeMenu: 'Students'
    });
}

function renderSuccessState() {
    return AdminLayout({
        content: `
            <div class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-xl font-bold text-gray-900">Perubahan Berhasil Disimpan</h3>
                <p class="mt-2 text-gray-600">Data siswa telah diperbarui.</p>
            </div>
        `,
        activeMenu: 'Students'
    });
}

function renderApiErrorState(message) {
    return AdminLayout({
        content: `
            <div class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Gagal Menyimpan Perubahan</h3>
                <p class="mt-1 text-sm text-gray-500">${message}</p>
                <button id="retry-update-btn" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Coba Lagi</button>
            </div>
        `,
        activeMenu: 'Students'
    });
}

async function loadStudentData(params) {
    const studentId = params?.studentId;
    if (!studentId) {
        const app = document.getElementById('app');
        app.innerHTML = renderErrorState('ID siswa tidak ditemukan.');
        attachErrorHandlers(currentStudentId);
        return;
    }

    currentStudentId = studentId;

    try {
        const [studentResponse, classesResponse] = await Promise.all([
            apiClient.get('/admin/students/' + studentId),
            fetchClasses()
        ]);
        const data = studentResponse.data?.data || {};

        const app = document.getElementById('app');
        app.innerHTML = renderFormContent(data, classesCache);
        attachMainHandlers();
    } catch (error) {
        console.error('Failed to load student for edit:', error);

        const app = document.getElementById('app');
        app.innerHTML = renderErrorState('Gagal memuat data siswa. Silakan coba lagi.');
        attachErrorHandlers(studentId);
    }
}

async function fetchClasses() {
    if (classesCache.length > 0) {
        return classesCache;
    }
    try {
        const response = await apiClient.get('/admin/classes/active');
        classesCache = response.data?.data || [];
        return classesCache;
    } catch (error) {
        console.error('Failed to load classes:', error);
        return [];
    }
}

function attachMainHandlers() {
    attachAdminLayoutHandlers();
    const updateBtn = document.getElementById('update-student-btn');
    if (updateBtn) {
        updateBtn.addEventListener('click', handleUpdate);
    }
}

async function handleUpdate() {
    const updateBtn = document.getElementById('update-student-btn');
    if (!updateBtn) return;

    const nameInput = document.getElementById('edit-name');
    const emailInput = document.getElementById('edit-email');
    const nisInput = document.getElementById('edit-nis');
    const genderSelect = document.getElementById('edit-gender');
    const classSelect = document.getElementById('edit-class');
    const formError = document.getElementById('form-error');

    function clearFieldErrors() {
        const errorIds = [
            'name-error', 'email-error', 'nis-error',
            'class-error'
        ];
        errorIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) { el.classList.add('hidden'); el.textContent = ''; }
        });
        [nameInput, emailInput, nisInput, genderSelect, classSelect].forEach(el => {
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
    const email = emailInput?.value.trim() || '';
    const nis = nisInput?.value.trim() || '';
    const gender = genderSelect?.value || '';
    const classId = classSelect?.value || '';

    let valid = true;
    if (!name) { showFieldError('name-error', 'Nama siswa wajib diisi'); nameInput?.focus(); valid = false; }
    if (!email) { showFieldError('email-error', 'Email wajib diisi'); emailInput?.focus(); valid = false; }
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showFieldError('email-error', 'Format email tidak valid'); emailInput?.focus(); valid = false; }
    if (!nis) { showFieldError('nis-error', 'NIS wajib diisi'); nisInput?.focus(); valid = false; }
    if (!gender) { showFieldError('gender-error', 'Jenis kelamin wajib dipilih'); genderSelect?.focus(); valid = false; }
    if (!classId) { showFieldError('class-error', 'Kelas wajib dipilih'); classSelect?.focus(); valid = false; }

    if (!valid) return;

    updateBtn.disabled = true;
    updateBtn.textContent = 'Menyimpan...';

    const app = document.getElementById('app');
    app.innerHTML = renderSubmittingState();
    attachAdminLayoutHandlers();

    try {
        await apiClient.put('/admin/students/' + currentStudentId, {
            name,
            email,
            nis,
            gender,
            class_id: parseInt(classId),
        });

        app.innerHTML = renderSuccessState();
        attachAdminLayoutHandlers();

        setTimeout(() => {
            navigate('#/admin/students');
        }, 1500);

    } catch (error) {
        let errorMessage = 'Gagal menyimpan perubahan. Silakan coba lagi.';

        if (error.response?.status === 401) {
            errorMessage = 'Sesi tidak valid. Silakan login ulang.';
        } else if (error.response?.status === 422) {
            const errorData = error.response.data?.error || {};
            const details = errorData.details || {};
            const messages = errorData.message || 'Data tidak valid.';
            const hasFieldErrors = Object.keys(details).some(key => Array.isArray(details[key]));
            if (hasFieldErrors) {
                for (const [field, errs] of Object.entries(details)) {
                    const fieldErrorId = field + '-error';
                    showFieldError(fieldErrorId, Array.isArray(errs) ? errs.join(', ') : errs);
                }
                errorMessage = Object.values(details).flat().join('; ') || messages;
            } else {
                errorMessage = messages;
            }
        } else if (error.response?.status === 403) {
            errorMessage = 'Anda tidak memiliki akses untuk mengedit siswa ini.';
        } else if (error.response?.status === 404) {
            errorMessage = 'Siswa tidak ditemukan.';
        } else if (error.response?.status === 409) {
            errorMessage = error.response.data?.error?.message || 'Data sudah ada duplikat.';
        } else if (error.response?.status === 429) {
            errorMessage = 'Terlalu banyak percobaan. Silakan coba lagi nanti.';
        } else if (error.response?.status >= 500) {
            errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        }

        app.innerHTML = renderApiErrorState(errorMessage);
        attachAdminLayoutHandlers();

        document.getElementById('retry-update-btn')?.addEventListener('click', () => {
            const studentId = currentStudentId;
            renderStudentEditPage({ params: { studentId } });
        });
    }
}

function attachErrorHandlers(studentId) {
    attachAdminLayoutHandlers();
    const retryBtn = document.getElementById('retry-edit-student-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            renderStudentEditPage({ params: { studentId } });
        });
    }
}
