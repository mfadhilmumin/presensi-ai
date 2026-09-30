import apiClient from '../../api/client.js';
import { requireAdmin } from '../../auth/auth.js';
import { navigate } from '../../router.js';
import { AdminLayout, attachAdminLayoutHandlers } from '../../components/admin/AdminLayout.js';
import { renderAttendanceScheduleTab, attachAttendanceScheduleHandlers } from './components/AttendanceScheduleTab.js';
import { renderClassTab, attachClassTabHandlers } from './components/ClassTab.js';
import { setCachedProfile } from '../../services/schoolProfileService.js';

let activeTab = 'school-profile';
let schoolLocation = null;
let selectedLogoFile = null;

export function renderSettingsPage() {
    if (!requireAdmin()) {
        return;
    }

    const app = document.getElementById('app');

    try {
        app.innerHTML = renderLoadingState();
        attachAdminLayoutHandlers();
        loadSettingsData();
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
                <h3 class="mt-4 text-lg font-medium text-gray-900">Memuat pengaturan...</h3>
                <p class="mt-1 text-sm text-gray-500">Mohon tunggu sebentar</p>
            </div>
        `,
        activeMenu: 'Settings'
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
                <button id="retry-settings-btn" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Coba Lagi</button>
            </div>
        `,
        activeMenu: 'Settings'
    });
}

function renderTabsContent(schoolProfile, schoolLocation) {
    return AdminLayout({
        content: `
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-900">Pengaturan</h1>
                <p class="mt-1 text-sm text-gray-500">Kelola profil sekolah dan pengaturan absensi</p>
            </div>

            <div class="border-b border-gray-200 mb-6">
                <nav class="-mb-px flex space-x-8 overflow-x-auto" id="settings-tabs">
                    <button type="button" data-tab="school-profile" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm ${activeTab === 'school-profile' ? 'border-blue-500 text-gray-900' : ''}">
                        Profil Sekolah
                    </button>
                    <button type="button" data-tab="attendance-schedule" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm ${activeTab === 'attendance-schedule' ? 'border-blue-500 text-gray-900' : ''}">
                        Jadwal Presensi
                    </button>
                    <button type="button" data-tab="class-list" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm ${activeTab === 'class-list' ? 'border-blue-500 text-gray-900' : ''}">
                        Daftar Kelas
                    </button>
                </nav>
            </div>

            <div id="settings-tab-content">
                ${renderTabContent(schoolProfile, schoolLocation)}
            </div>
        `,
        activeMenu: 'Settings'
    });
}

function renderTabContent(schoolProfile, schoolLocation) {
    if (activeTab === 'school-profile') {
        return renderSchoolProfileForm(schoolProfile, schoolLocation);
    }
    if (activeTab === 'attendance-schedule') {
        renderAttendanceScheduleTab();
        return '';
    }
    if (activeTab === 'class-list') {
        return renderClassTab();
    }
    return '';
}

function renderSchoolProfileForm(schoolProfile, schoolLocation) {
    const profile = schoolProfile || {};
    const location = schoolLocation || {};
    const nameValue = profile.name ?? '';
    const latitudeValue = location.latitude ?? '';
    const longitudeValue = location.longitude ?? '';
    const radiusValue = location.radius_meters ?? '';
    const logoValue = profile.logo ?? '';

    return `
        <div class="space-y-5">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-900">Profil Sekolah</h2>
                    <p class="mt-1 text-sm text-gray-500">Informasi dasar sekolah</p>
                </div>
                <div class="p-6">
                    <div id="school-profile-error" class="mb-4 text-sm text-red-600 hidden" role="alert"></div>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="sp-logo" class="block text-sm font-medium text-gray-700 mb-1">Logo Sekolah</label>
                            <div class="flex items-center space-x-4">
                                <div id="logo-preview" class="flex-shrink-0">
                                    ${logoValue
                                        ? `<img src="${logoValue}" alt="Logo" class="w-20 h-20 rounded-full object-cover border border-gray-300">`
                                        : `<div class="w-20 h-20 rounded-full bg-gray-200 flex items-center justify-center border border-gray-300">
                                                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                            </div>`
                                    }
                                </div>
                                <input id="sp-logo" type="file" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="sp-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Sekolah</label>
                            <input id="sp-name" type="text" value="${nameValue}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="sp-latitude" class="block text-sm font-medium text-gray-700 mb-1">Latitude</label>
                            <input id="sp-latitude" type="text" value="${latitudeValue}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="sp-longitude" class="block text-sm font-medium text-gray-700 mb-1">Longitude</label>
                            <input id="sp-longitude" type="text" value="${longitudeValue}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            <button id="take-location-btn" type="button" class="mt-2 inline-flex items-center px-3 py-2 text-sm font-medium text-blue-600 bg-blue-50 border border-blue-200 rounded-md hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                Ambil Lokasi Sekolah
                            </button>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="sp-radius" class="block text-sm font-medium text-gray-700 mb-1">Radius Absensi (meter)</label>
                            <input id="sp-radius" type="number" value="${radiusValue}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                    <button id="save-school-profile-btn" type="button" class="w-full px-4 py-3 text-base font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Simpan Profil Sekolah</button>
                </div>
            </div>
        </div>

        <div id="location-modal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Input Manual Lokasi Sekolah</h3>
                    <div class="space-y-4">
                        <div>
                            <label for="modal-latitude" class="block text-sm font-medium text-gray-700 mb-1">Latitude</label>
                            <input id="modal-latitude" type="text" value="${latitudeValue}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="Contoh: -6.200000">
                        </div>
                        <div>
                            <label for="modal-longitude" class="block text-sm font-medium text-gray-700 mb-1">Longitude</label>
                            <input id="modal-longitude" type="text" value="${longitudeValue}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="Contoh: 106.845630">
                        </div>
                    </div>
                    <div class="flex justify-end space-x-3 mt-6">
                        <button id="cancel-location-btn" type="button" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">Batal</button>
                        <button id="save-location-btn" type="button" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Simpan</button>
                    </div>
                </div>
            </div>
        </div>
    `;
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
        activeMenu: 'Settings'
    });
}

function renderSuccessState(message) {
    return AdminLayout({
        content: `
            <div class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="mt-4 text-xl font-bold text-gray-900">Pengaturan Berhasil Disimpan</h3>
                <p class="mt-2 text-gray-600">${message}</p>
            </div>
        `,
        activeMenu: 'Settings'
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
                <button id="retry-save-settings-btn" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Coba Lagi</button>
            </div>
        `,
        activeMenu: 'Settings'
    });
}

async function loadSettingsData() {
    try {
        const [schoolResponse, locationResponse] = await Promise.all([
            apiClient.get('/admin/settings/school-profile'),
            apiClient.get('/admin/school-locations/default'),
        ]);

        const schoolProfile = schoolResponse.data?.data || {};
        schoolLocation = locationResponse.data?.data || null;
        setCachedProfile(schoolProfile);

        const app = document.getElementById('app');
        app.innerHTML = renderTabsContent(schoolProfile, schoolLocation);
        attachMainHandlers();
    } catch (error) {
        console.error('Failed to load settings:', error);

        const app = document.getElementById('app');
        let message = 'Gagal memuat data pengaturan. Silakan coba lagi.';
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

function attachMainHandlers() {
    attachAdminLayoutHandlers();

    const tabButtons = document.querySelectorAll('#settings-tabs .tab-button');
    tabButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            activeTab = btn.getAttribute('data-tab');
            const app = document.getElementById('app');

            let content = '';
            if (activeTab === 'school-profile') {
                content = renderSchoolProfileForm(getCurrentSchoolProfile(), schoolLocation);
            } else if (activeTab === 'attendance-schedule') {
                content = renderAttendanceScheduleTab();
                attachAttendanceScheduleHandlers();
            } else if (activeTab === 'class-list') {
                content = renderClassTab();
                attachClassTabHandlers();
            }
            document.getElementById('settings-tab-content').innerHTML = content;

            tabButtons.forEach(b => {
                const tab = b.getAttribute('data-tab');
                if (tab === activeTab) {
                    b.classList.remove('text-gray-500', 'border-transparent');
                    b.classList.add('border-blue-500', 'text-gray-900');
                } else {
                    b.classList.remove('border-blue-500', 'text-gray-900');
                    b.classList.add('text-gray-500', 'border-transparent');
                }
            });
            attachTabHandlers();
        });
    });

    attachTabHandlers();
}

function attachTabHandlers() {
    const saveSchoolBtn = document.getElementById('save-school-profile-btn');
    if (saveSchoolBtn) {
        saveSchoolBtn.addEventListener('click', handleSaveSchoolProfile);
    }

    const logoInput = document.getElementById('sp-logo');
    if (logoInput) {
        logoInput.addEventListener('change', handleLogoFileChange);
    }

    const takeLocationBtn = document.getElementById('take-location-btn');
    if (takeLocationBtn) {
        takeLocationBtn.addEventListener('click', openLocationModal);
    }

    const cancelLocationBtn = document.getElementById('cancel-location-btn');
    if (cancelLocationBtn) {
        cancelLocationBtn.addEventListener('click', closeLocationModal);
    }

    const saveLocationBtn = document.getElementById('save-location-btn');
    if (saveLocationBtn) {
        saveLocationBtn.addEventListener('click', saveLocationFromModal);
    }

    const locationModal = document.getElementById('location-modal');
    if (locationModal) {
        locationModal.addEventListener('click', (e) => {
            if (e.target === locationModal) {
                closeLocationModal();
            }
        });
    }
}

function openLocationModal() {
    const modal = document.getElementById('location-modal');

    if (modal) {
        modal.classList.remove('hidden');
    }
}


function closeLocationModal() {
    const modal = document.getElementById('location-modal');

    if (modal) {
        modal.classList.add('hidden');
    }
}


function saveLocationFromModal() {
    const latitudeInput = document.getElementById('modal-latitude');
    const longitudeInput = document.getElementById('modal-longitude');

    const latitude = latitudeInput?.value || '';
    const longitude = longitudeInput?.value || '';

    if (!latitude || !longitude) {
        alert('Latitude dan longitude wajib diisi.');
        return;
    }

    const schoolLatitude = document.getElementById('sp-latitude');
    const schoolLongitude = document.getElementById('sp-longitude');

    if (schoolLatitude) {
        schoolLatitude.value = latitude;
    }

    if (schoolLongitude) {
        schoolLongitude.value = longitude;
    }

    closeLocationModal();
}

function attachErrorHandlers() {
    attachAdminLayoutHandlers();
    const retryBtn = document.getElementById('retry-settings-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            renderSettingsPage();
        });
    }
}

function handleLogoFileChange(event) {
    const file = event.target.files[0];
    if (!file) {
        selectedLogoFile = null;
        return;
    }

    if (!file.type.startsWith('image/')) {
        alert('Silakan pilih file gambar yang valid.');
        event.target.value = '';
        selectedLogoFile = null;
        return;
    }

    selectedLogoFile = file;

    const reader = new FileReader();
    reader.onload = (e) => {
        const preview = document.getElementById('logo-preview');
        if (preview) {
            preview.innerHTML = `<img src="${e.target.result}" alt="Logo" class="w-20 h-20 rounded-full object-cover border border-gray-300">`;
        }
    };
    reader.readAsDataURL(file);
}

function getCurrentSchoolProfile() {
    return {
        name: document.getElementById('sp-name')?.value || '',
        latitude: document.getElementById('sp-latitude')?.value || '',
        longitude: document.getElementById('sp-longitude')?.value || '',
        attendance_radius: document.getElementById('sp-radius')?.value || '',
    };
}

async function handleSaveSchoolProfile() {
    const saveBtn = document.getElementById('save-school-profile-btn');
    if (!saveBtn) return;

    const formError = document.getElementById('school-profile-error');
    if (formError) { formError.classList.add('hidden'); formError.textContent = ''; }

    const profile = getCurrentSchoolProfile();

    saveBtn.disabled = true;
    saveBtn.textContent = 'Menyimpan...';

    const app = document.getElementById('app');
    app.innerHTML = renderSubmittingState();
    attachAdminLayoutHandlers();

    try {
        const formData = new FormData();
        formData.append('name', profile.name);
        if (profile.latitude) formData.append('latitude', profile.latitude);
        if (profile.longitude) formData.append('longitude', profile.longitude);
        if (profile.attendance_radius) formData.append('attendance_radius', profile.attendance_radius);
        if (selectedLogoFile) {
            formData.append('logo', selectedLogoFile);
        }

        const response = await apiClient.put('/admin/settings/school-profile', formData, {
            headers: {
                'Content-Type': 'multipart/form-data',
            },
        });

        selectedLogoFile = null;
        setCachedProfile(response.data?.data || profile);

        app.innerHTML = renderSuccessState('Profil sekolah telah diperbarui.');
        attachAdminLayoutHandlers();

        setTimeout(() => {
            renderSettingsPage();
        }, 1500);
    } catch (error) {
        let errorMessage = 'Gagal menyimpan profil sekolah. Silakan coba lagi.';
        let schoolProfile = getCurrentSchoolProfile();

        if (error.response?.status === 401) {
            errorMessage = 'Sesi tidak valid. Silakan login ulang.';
        } else if (error.response?.status === 422) {
            errorMessage = 'Data yang dikirim tidak valid.';
        } else if (error.response?.status >= 500) {
            errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
        } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
            errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
        }

        app.innerHTML = renderTabsContent(schoolProfile, schoolLocation);
        const errorEl = document.getElementById('school-profile-error');
        if (errorEl) { errorEl.textContent = errorMessage; errorEl.classList.remove('hidden'); }
        attachMainHandlers();
    }
}
