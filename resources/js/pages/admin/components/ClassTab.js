import apiClient from '../../../api/client.js';
import { attachAdminLayoutHandlers } from '../../../components/admin/AdminLayout.js';

let classItems = [];
let isCreatingClass = false;
let isEditingClass = false;
let editingClassId = null;
let isSubmitting = false;
let isConfirmingDelete = false;
let pendingDeleteId = null;
let pendingDeleteName = '';

const ANIMATION_STYLE_ID = 'class-tab-animation-styles';
const TOAST_CONTAINER_ID = 'class-tab-toast';

export function renderClassTab() {
    loadClassesData();
    return renderLoadingState();
}

export function attachClassTabHandlers() {
    ensureAnimationStyles();
    attachAdminLayoutHandlers();
    attachMainHandlers();
    animateModalIn();
}

function ensureAnimationStyles() {
    if (document.getElementById(ANIMATION_STYLE_ID)) {
        return;
    }

    const style = document.createElement('style');
    style.id = ANIMATION_STYLE_ID;
    style.textContent = `
        @keyframes class-tab-toast-in {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes class-tab-toast-out {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(12px); }
        }
        .class-tab-toast {
            animation: class-tab-toast-in 200ms ease-out both;
        }
        .class-tab-toast.is-leaving {
            animation: class-tab-toast-out 200ms ease-in both;
        }
    `;
    document.head.appendChild(style);
}

function getActiveAcademicYear() {
    const now = new Date();
    const currentYear = now.getFullYear();
    const startYear = now.getMonth() + 1 >= 7 ? currentYear : currentYear - 1;
    return `${startYear}/${startYear + 1}`;
}

function showToast(message, type = 'success') {
    let container = document.getElementById(TOAST_CONTAINER_ID);

    if (!container) {
        container = document.createElement('div');
        container.id = TOAST_CONTAINER_ID;
        container.setAttribute('role', 'status');
        container.setAttribute('aria-live', 'polite');
        container.className = 'fixed top-5 right-5 z-[60] flex flex-col items-end gap-2';
        document.body.appendChild(container);
    }

    const isError = type === 'error';
    const icon = isError
        ? `<svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
               <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
           </svg>`
        : `<svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
               <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
           </svg>`;

    const toast = document.createElement('div');
    toast.className = `class-tab-toast flex items-start gap-3 w-72 max-w-[calc(100vw-2.5rem)] px-4 py-3 rounded-lg shadow-lg border bg-white ${
        isError ? 'border-red-200' : 'border-green-200'
    }`;
    toast.innerHTML = `
        ${icon}
        <p class="text-sm ${isError ? 'text-red-700' : 'text-gray-700'}">${message}</p>
    `;
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), 200);
    }, 3500);
}

function renderLoadingState() {
    return `
            <div class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-gray-200 rounded-full animate-pulse flex items-center justify-center">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17h2M7 17h10M7 17l1-3h8l1 3M7 17L5 14h14l-2 3M7 17l2-3h10l2 3"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Memuat daftar kelas...</h3>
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
                <h3 class="mt-4 text-lg font-medium text-gray-900">Gagal Memuat Daftar Kelas</h3>
                <p class="mt-1 text-sm text-gray-500">${message}</p>
                <button id="retry-class-btn" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Coba Lagi</button>
            </div>
        `;
}

function renderTableContent(classes) {
    classItems = Array.isArray(classes) ? classes : [];

    const rows = classItems.map(item => `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${item.name || '-'}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 space-x-2">
                    <button
                        type="button"
                        data-class-id="${item.id}"
                        class="edit-class-btn px-3 py-1 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Edit
                    </button>
                    <button
                        type="button"
                        data-class-id="${item.id}"
                        class="delete-class-btn px-3 py-1 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                    >
                        Hapus
                    </button>
                </td>
            </tr>
        `).join('');

    return `
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Daftar Kelas</h1>
                        <p class="mt-1 text-sm text-gray-500">Kelola daftar kelas yang tersedia di sekolah</p>
                    </div>
                    <button id="add-class-btn" type="button" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Tambah Kelas
                    </button>
                </div>
            </div>

            <div id="class-list-error" class="mb-4 text-sm text-red-600 hidden" role="alert"></div>

            <div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Daftar Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        ${rows || `
                            <tr>
                                <td colspan="2" class="px-6 py-12 text-center">
                                    <div class="mx-auto w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center">
                                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l4-4m0 0l4 4m-4-4v12m0-12L3 16m18 6l-4-4m0 0l-4 4m4-4V4m0 12L21 12"></path>
                                        </svg>
                                    </div>
                                    <p class="mt-3 text-sm font-medium text-gray-900">Belum ada kelas</p>
                                    <p class="mt-1 text-sm text-gray-500">Klik tombol "Tambah Kelas" untuk membuat kelas pertama, misalnya "X IPA 1".</p>
                                </td>
                            </tr>
                        `}
                    </tbody>
                </table>
            </div>
        `;
}

function renderModalShell(content, options = {}) {
    const { labelledBy = 'class-modal-title', widthClass = 'w-96' } = options;

    return `
        <div id="class-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 opacity-0 transition-opacity duration-200 ease-out">
            <div class="relative top-20 mx-auto p-5">
                <div
                    class="modal-panel mx-auto ${widthClass} bg-white rounded-lg shadow-xl border border-gray-200 scale-95 transition-transform duration-200 ease-out"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="${labelledBy}"
                >
                    ${content}
                </div>
            </div>
        </div>
    `;
}

function renderClassForm() {
    const isEditMode = isEditingClass;
    const editingClass = isEditMode ? classItems.find(item => String(item.id) === String(editingClassId)) : null;

    return renderModalShell(`
        <div class="flex items-start justify-between px-6 py-4 border-b border-gray-200">
            <div>
                <h3 id="class-modal-title" class="text-lg font-semibold text-gray-900">${isEditMode ? 'Edit Kelas' : 'Tambah Kelas'}</h3>
                <p class="mt-1 text-sm text-gray-500">${isEditMode ? 'Perbarui nama kelas yang sudah ada.' : 'Tambahkan kelas baru ke daftar kelas sekolah.'}</p>
            </div>
            <button id="close-class-modal-btn" type="button" class="ml-4 rounded-md p-1 text-gray-400 hover:text-gray-600 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form id="class-form" class="px-6 py-5" novalidate>
            <div id="class-form-error" class="mb-4 text-sm text-red-600 hidden" role="alert"></div>
            <div>
                <label for="class-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Kelas</label>
                <input id="class-name" type="text" maxlength="50" required placeholder="Contoh: X IPA 1" value="${editingClass?.name || ''}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                <p class="mt-1 text-xs text-gray-500">Maksimal 50 karakter.</p>
            </div>
        </form>

        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end space-x-3">
            <button id="cancel-class-form-btn" type="button" class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">Batal</button>
            <button id="submit-class-form-btn" type="button" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Simpan</button>
        </div>
    `);
}

function renderDeleteConfirmModal() {
    return renderModalShell(`
        <div class="flex items-start gap-4 px-6 py-5">
            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-red-100 flex items-center justify-center">
                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
            </div>
            <div>
                <h3 id="class-modal-title" class="text-lg font-semibold text-gray-900">Hapus Kelas?</h3>
                <p class="mt-2 text-sm text-gray-600">
                    Apakah Anda yakin ingin menghapus kelas <span class="font-semibold text-gray-900">${pendingDeleteName || '-'}</span>?
                </p>
                <p class="mt-1 text-sm text-gray-500">Kelas yang masih memiliki siswa tidak akan bisa dihapus.</p>
            </div>
        </div>

        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end space-x-3">
            <button id="cancel-delete-btn" type="button" class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">Batal</button>
            <button id="confirm-delete-btn" type="button" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">Hapus</button>
        </div>
    `);
}

function animateModalIn() {
    const modal = document.getElementById('class-modal');
    if (!modal) {
        return;
    }

    const panel = modal.querySelector('.modal-panel');
    const nameInput = document.getElementById('class-name');

    requestAnimationFrame(() => {
        modal.classList.remove('opacity-0');
        modal.classList.add('opacity-100');
        if (panel) {
            panel.classList.remove('scale-95');
            panel.classList.add('scale-100');
        }
    });

    if (nameInput) {
        nameInput.focus();
        nameInput.select();
    }
}

async function loadClassesData() {
    try {
        const response = await apiClient.get('/admin/classes', { params: { per_page: 100 } });
        const data = response.data?.data?.data || [];
        renderClassContent(data);
    } catch (error) {
        console.error('Failed to load classes:', error);
        renderClassContent(null, getErrorMessage(error, 'Gagal memuat daftar kelas. Silakan coba lagi.'));
    }
}

function getErrorMessage(error, fallback) {
    if (error.response?.status === 401) {
        return 'Sesi tidak valid. Silakan login ulang.';
    }
    if (error.response?.status === 422) {
        const errors = error.response?.data?.errors;
        if (errors) {
            const firstKey = Object.keys(errors)[0];
            if (firstKey && Array.isArray(errors[firstKey]) && errors[firstKey][0]) {
                return errors[firstKey][0];
            }
        }
        return 'Data yang dikirim tidak valid.';
    }
    if (error.response?.status >= 500) {
        return 'Terjadi kesalahan server. Silakan coba lagi nanti.';
    }
    if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
        return 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
    }
    return fallback;
}

function renderClassContent(classes, errorMessage = null) {
    if (errorMessage) {
        closeClassForm();
        closeDeleteConfirm();
    }

    const content = errorMessage ? renderErrorState(errorMessage) : renderTableContent(classes);
    const container = document.getElementById('settings-tab-content');
    if (container) {
        container.innerHTML = content + renderOverlayContent();
    }
    attachClassTabHandlers();
}

function renderOverlayContent() {
    if (isConfirmingDelete) {
        return renderDeleteConfirmModal();
    }
    if (isCreatingClass || isEditingClass) {
        return renderClassForm();
    }
    return '';
}

function closeClassForm() {
    isCreatingClass = false;
    isEditingClass = false;
    editingClassId = null;
    isSubmitting = false;
}

function closeDeleteConfirm() {
    isConfirmingDelete = false;
    pendingDeleteId = null;
    pendingDeleteName = '';
}

function attachMainHandlers() {
    const retryBtn = document.getElementById('retry-class-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', loadClassesData);
    }

    const listError = document.getElementById('class-list-error');
    if (listError) {
        listError.classList.add('hidden');
        listError.textContent = '';
    }

    const addBtn = document.getElementById('add-class-btn');
    if (addBtn) {
        addBtn.addEventListener('click', () => {
            isCreatingClass = true;
            isEditingClass = false;
            editingClassId = null;
            renderClassContent(classItems);
        });
    }

    document.querySelectorAll('.edit-class-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            isCreatingClass = false;
            isEditingClass = true;
            isConfirmingDelete = false;
            editingClassId = btn.getAttribute('data-class-id');
            renderClassContent(classItems);
        });
    });

    document.querySelectorAll('.delete-class-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            openDeleteConfirm(btn.getAttribute('data-class-id'));
        });
    });

    document.getElementById('close-class-modal-btn')?.addEventListener('click', () => {
        closeClassForm();
        renderClassContent(classItems);
    });

    document.getElementById('cancel-class-form-btn')?.addEventListener('click', () => {
        closeClassForm();
        renderClassContent(classItems);
    });

    document.getElementById('submit-class-form-btn')?.addEventListener('click', handleSubmitClassForm);

    document.getElementById('cancel-delete-btn')?.addEventListener('click', () => {
        closeDeleteConfirm();
        renderClassContent(classItems);
    });

    document.getElementById('confirm-delete-btn')?.addEventListener('click', handleConfirmDelete);

    const modal = document.getElementById('class-modal');
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeClassForm();
                closeDeleteConfirm();
                renderClassContent(classItems);
            }
        });
    }

    document.removeEventListener('keydown', handleModalKeydown);
    document.addEventListener('keydown', handleModalKeydown);
}

function handleModalKeydown(event) {
    if (event.key !== 'Escape') {
        return;
    }
    if (!isCreatingClass && !isEditingClass && !isConfirmingDelete) {
        return;
    }

    closeClassForm();
    closeDeleteConfirm();
    renderClassContent(classItems);
}

function openDeleteConfirm(classId) {
    isCreatingClass = false;
    isEditingClass = false;
    isConfirmingDelete = true;
    pendingDeleteId = classId;

    const target = classItems.find(item => String(item.id) === String(classId));
    pendingDeleteName = target?.name || '-';

    renderClassContent(classItems);
}

async function handleSubmitClassForm() {
    if (isSubmitting) {
        return;
    }

    const formError = document.getElementById('class-form-error');
    const submitBtn = document.getElementById('submit-class-form-btn');
    const nameInput = document.getElementById('class-name');
    const name = nameInput?.value?.trim() || '';

    if (!name) {
        if (formError) {
            formError.textContent = 'Nama kelas wajib diisi.';
            formError.classList.remove('hidden');
        }
        nameInput?.focus();
        return;
    }

    if (formError) {
        formError.classList.add('hidden');
        formError.textContent = '';
    }

    const isEditMode = isEditingClass;
    const classId = editingClassId;

    isSubmitting = true;
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';
    }

    try {
        if (isEditMode) {
            await apiClient.put(`/admin/classes/${classId}`, { name });
            showToast(`Kelas "${name}" berhasil diperbarui.`, 'success');
        } else {
            await apiClient.post('/admin/classes', {
                name,
                grade: '-',
                academic_year: getActiveAcademicYear(),
            });
            showToast(`Kelas "${name}" berhasil ditambahkan.`, 'success');
        }

        closeClassForm();
        await loadClassesData();
    } catch (error) {
        console.error('Failed to save class:', error);
        isSubmitting = false;

        const message = getErrorMessage(error, 'Gagal menyimpan kelas. Silakan coba lagi.');
        showToast(message, 'error');

        const liveFormError = document.getElementById('class-form-error');
        if (liveFormError) {
            liveFormError.textContent = message;
            liveFormError.classList.remove('hidden');
        } else {
            showListError(message);
        }

        const liveSubmitBtn = document.getElementById('submit-class-form-btn');
        if (liveSubmitBtn) {
            liveSubmitBtn.disabled = false;
            liveSubmitBtn.textContent = 'Simpan';
        }
    }
}

async function handleConfirmDelete() {
    if (!pendingDeleteId) {
        return;
    }

    const confirmBtn = document.getElementById('confirm-delete-btn');
    if (confirmBtn) {
        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Menghapus...';
    }

    const classId = pendingDeleteId;
    const className = pendingDeleteName;

    try {
        await apiClient.delete(`/admin/classes/${classId}`);
        closeDeleteConfirm();
        showToast(`Kelas "${className}" berhasil dihapus.`, 'success');
        await loadClassesData();
    } catch (error) {
        console.error('Failed to delete class:', error);

        const message = getErrorMessage(error, 'Gagal menghapus kelas. Silakan coba lagi.');
        closeDeleteConfirm();
        showToast(message, 'error');
        await loadClassesData();
    }
}

function showListError(message) {
    const listError = document.getElementById('class-list-error');
    if (listError) {
        listError.textContent = message;
        listError.classList.remove('hidden');
    }
}
