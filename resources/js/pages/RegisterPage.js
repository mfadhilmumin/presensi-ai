import apiClient from '../api/client.js';
import { navigate } from '../router.js';
import { isAuthenticated, isStudent } from '../auth/auth.js';
import { loadSchoolProfile, getSchoolName, getSchoolLogo } from '../services/schoolProfileService.js';

let videoStream = null;
let capturedImage = null;
let classesCache = [];

export async function renderRegisterPage() {
    if (isAuthenticated() && isStudent()) {
        navigate('/dashboard');
        return;
    }

    await loadSchoolProfile(apiClient);
    await fetchClasses();
    const schoolName = getSchoolName();
    const schoolLogo = getSchoolLogo();

    const app = document.getElementById('app');

    const logoElement = schoolLogo
        ? `<img src="${schoolLogo}" alt="Logo" class="h-8 w-8">`
        : `<svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
        </svg>`;

    app.innerHTML = `
        <div class="min-h-screen bg-gray-50">
            <header class="bg-white shadow-sm">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between items-center h-16">
                        <div class="flex items-center">
                            ${logoElement}
                            <span class="ml-2 text-xl font-bold text-gray-900">${schoolName || ''}</span>
                        </div>
                        <div class="flex items-center space-x-4">
                            <span class="text-sm text-gray-700">Pendaftaran</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="max-w-2xl mx-auto">
                    <div class="text-center mb-8">
                        <h1 class="text-3xl font-bold text-gray-900">Pendaftaran Siswa Baru</h1>
                        <p class="text-gray-600 mt-2">Daftarkan diri Anda untuk mulai menggunakan sistem presensi</p>
                    </div>

                    <div id="register-content">
                        ${renderFormState(classesCache)}
                    </div>
                </div>
            </main>
        </div>
    `;

    setupRegistrationForm();
}

async function fetchClasses() {
    if (classesCache.length > 0) {
        return classesCache;
    }
    try {
        const response = await apiClient.get('/school-classes');
        classesCache = response.data?.data || [];
        return classesCache;
    } catch (error) {
        console.error('Failed to load classes:', error);
        return [];
    }
}

function renderFormState(classes = []) {
    const classOptions = Array.isArray(classes) && classes.length > 0
        ? classes.map(c => `<option value="${c.id}">${c.name}</option>`).join('')
        : '';
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-xl font-semibold text-gray-900">Data Siswa</h2>
            </div>
            <div class="p-6">
                <form id="register-form" class="space-y-5" novalidate>
                    <div>
                        <label for="reg-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Siswa</label>
                        <input 
                            id="reg-name"
                            type="text" 
                            required
                            placeholder="Masukkan nama siswa"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                        <p id="name-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label for="reg-nis" class="block text-sm font-medium text-gray-700 mb-1">NIS</label>
                        <input 
                            id="reg-nis"
                            type="text" 
                            required
                            placeholder="Masukkan NIS"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                        <p id="nis-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label for="reg-gender" class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                        <select 
                            id="reg-gender"
                            required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="male">Laki-laki</option>
                            <option value="female">Perempuan</option>
                        </select>
                        <p id="gender-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label for="reg-class" class="block text-sm font-medium text-gray-700 mb-1">Kelas</label>
                        <select 
                            id="reg-class"
                            required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                            <option value="">Pilih Kelas</option>
                            ${classOptions}
                        </select>
                        <p id="class-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label for="reg-parent-email" class="block text-sm font-medium text-gray-700 mb-1">Email Orang Tua</label>
                        <input
                            id="reg-parent-email"
                            type="email"
                            required
                            placeholder="masih@contoh.com"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                        <p id="parent-email-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label for="reg-phone" class="block text-sm font-medium text-gray-700 mb-1">Nomor WhatsApp Siswa</label>
                        <input
                            id="reg-phone"
                            type="tel"
                            placeholder="08xxxxxxxxxx"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                        <p id="phone-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label for="reg-parent-phone" class="block text-sm font-medium text-gray-700 mb-1">Nomor WhatsApp Orang Tua</label>
                        <input
                            id="reg-parent-phone"
                            type="tel"
                            placeholder="08xxxxxxxxxx"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                        <p id="parent-phone-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label for="reg-password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <input 
                            id="reg-password"
                            type="password" 
                            required
                            minlength="8"
                            placeholder="Minimal 8 karakter"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                        <p id="password-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label for="reg-password-confirm" class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password</label>
                        <input 
                            id="reg-password-confirm"
                            type="password" 
                            required
                            placeholder="Ulangi password"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                        >
                        <p id="password-confirm-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>
                </form>
            </div>

            <div class="p-6 border-t border-gray-200 bg-gray-50">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Foto Wajah</h3>
                ${capturedImage ? `
                    <div class="mb-4">
                        <div class="flex justify-center">
                            <div class="relative bg-gray-900 rounded-lg overflow-hidden w-full" style="max-width: 320px; aspect-ratio: 4/3;">
                                <img
                                    id="form-captured-preview"
                                    src="${capturedImage}"
                                    alt="Foto wajah terakhir"
                                    class="w-full h-full"
                                    style="object-fit: cover;"
                                >
                            </div>
                        </div>
                    </div>
                    <div class="flex space-x-3">
                        <button 
                            id="activate-camera-btn"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                        >
                            Ambil Ulang
                        </button>
                    </div>
                ` : `
                    <div id="camera-section">
                        <p class="text-sm text-gray-600 mb-3">Ambil foto wajah untuk verifikasi identitas</p>
                        <div class="flex space-x-3">
                            <button 
                                id="activate-camera-btn"
                                class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                Aktifkan Kamera
                            </button>
                        </div>
                    </div>
                `}
                <p id="camera-error" class="mt-2 text-sm text-red-600 hidden"></p>
            </div>

            <div id="form-error" class="px-6 py-3 bg-red-50 border-t border-red-100 text-sm text-red-700 hidden" role="alert"></div>

            <div class="p-6 border-t border-gray-200">
                <button
                    id="register-btn"
                    type="button"
                    class="w-full px-4 py-3 text-base font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Daftar
                </button>
                <p class="mt-3 text-center text-sm text-gray-600">
                    Sudah memiliki akun?
                    <a href="#" id="login-link" class="font-medium text-blue-600 hover:text-blue-500">Login</a>
                </p>
            </div>
        </div>
    `;
}

function renderCameraPreviewState(base64Image) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-xl font-semibold text-gray-900">Preview Foto Wajah</h2>
            </div>
            <div class="p-6">
                <div class="flex justify-center mb-4">
                    <div class="relative bg-gray-900 rounded-lg overflow-hidden w-full" style="max-width: 480px; aspect-ratio: 4/3;">
                        <img
                            id="captured-preview"
                            src="${base64Image}"
                            alt="Hasil capture wajah"
                            class="w-full h-full"
                            style="object-fit: cover;"
                        >
                    </div>
                </div>
                <p class="text-center text-gray-600 mb-4">Foto wajah siap digunakan untuk registrasi</p>
                <div class="flex justify-center space-x-3">
                    <button
                        id="retake-btn"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Ambil Ulang
                    </button>
                    <button
                        id="confirm-camera-btn"
                        class="px-6 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Konfirmasi
                    </button>
                </div>
            </div>
        </div>
    `;
}

function renderSubmittingState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="flex justify-center items-center">
                <svg class="animate-spin h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-semibold text-gray-900">Mendaftar...</h2>
            <p class="text-gray-600 mt-2">Data sedang diproses</p>
        </div>
    `;
}

function renderSuccessState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">Registrasi Berhasil</h2>
            <p class="text-gray-600 mb-6">Akun Anda telah dibuat. Silakan login dengan NIS dan password.</p>
            <p class="text-sm text-blue-600 animate-pulse">Mengarahkan ke halaman login...</p>
        </div>
    `;
}

function renderErrorState(message) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Registrasi Gagal</h2>
            <p class="text-gray-600 mb-6">${message}</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retry-register-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
            </div>
        </div>
    `;
}

function renderApiErrorState(message) {
    return `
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
                    id="retry-register-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
            </div>
        </div>
    `;
}

function setupRegistrationForm() {
    const nameInput = document.getElementById('reg-name');
    const nisInput = document.getElementById('reg-nis');
    const genderSelect = document.getElementById('reg-gender');
    const classSelect = document.getElementById('reg-class');
    const parentEmailInput = document.getElementById('reg-parent-email');
    const phoneInput = document.getElementById('reg-phone');
    const parentPhoneInput = document.getElementById('reg-parent-phone');
    const passwordInput = document.getElementById('reg-password');
    const passwordConfirmInput = document.getElementById('reg-password-confirm');
    const registerBtn = document.getElementById('register-btn');
    const activateCameraBtn = document.getElementById('activate-camera-btn');
    const formError = document.getElementById('form-error');
    const cameraError = document.getElementById('camera-error');

    const registerContent = document.getElementById('register-content');

    const loginLink = document.getElementById('login-link');
    if (loginLink) {
        loginLink.addEventListener('click', (e) => {
            e.preventDefault();
            navigate('/login');
        });
    }

    function clearFieldErrors() {
        ['name-error', 'nis-error', 'gender-error', 'class-error', 'parent-email-error', 'phone-error', 'parent-phone-error', 'password-error', 'password-confirm-error', 'camera-error'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.classList.add('hidden');
                el.textContent = '';
            }
        });
        nameInput?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        nisInput?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        genderSelect?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        classSelect?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        parentEmailInput?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        phoneInput?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        parentPhoneInput?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        passwordInput?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        passwordConfirmInput?.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
    }

    function showFieldError(fieldId, message) {
        const el = document.getElementById(fieldId);
        if (el) {
            el.textContent = message;
            el.classList.remove('hidden');
        }
    }

    function showFormError(message) {
        if (formError) {
            formError.textContent = message;
            formError.classList.remove('hidden');
        }
    }

    function clearFormErrors() {
        if (formError) {
            formError.classList.add('hidden');
            formError.textContent = '';
        }
    }

    function clearAllErrors() {
        clearFieldErrors();
        clearFormErrors();
    }

    function validateForm() {
        let valid = true;
        clearAllErrors();

        const name = nameInput?.value.trim() || '';
        const nis = nisInput?.value.trim() || '';
        const gender = genderSelect?.value || '';
        const classId = classSelect?.value || '';
        const parentEmail = parentEmailInput?.value.trim() || '';
        const phone = phoneInput?.value.trim() || '';
        const parentPhone = parentPhoneInput?.value.trim() || '';
        const password = passwordInput?.value || '';
        const passwordConfirm = passwordConfirmInput?.value || '';

        if (!name) {
            showFieldError('name-error', 'Nama siswa wajib diisi');
            nameInput?.focus();
            valid = false;
        }

        if (!nis) {
            showFieldError('nis-error', 'NIS wajib diisi');
            nisInput?.focus();
            valid = false;
        }

        if (!gender) {
            showFieldError('gender-error', 'Jenis kelamin wajib dipilih');
            genderSelect?.focus();
            valid = false;
        }

        if (!classId) {
            showFieldError('class-error', 'Kelas wajib dipilih');
            classSelect?.focus();
            valid = false;
        }

        if (!parentEmail) {
            showFieldError('parent-email-error', 'Email orang tua wajib diisi');
            parentEmailInput?.focus();
            valid = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(parentEmail)) {
            showFieldError('parent-email-error', 'Format email tidak valid');
            parentEmailInput?.focus();
            valid = false;
        }

        if (phone && !/^[0-9+\-\s()]{6,20}$/.test(phone)) {
            showFieldError('phone-error', 'Nomor WhatsApp tidak valid');
            phoneInput?.focus();
            valid = false;
        }

        if (parentPhone && !/^[0-9+\-\s()]{6,20}$/.test(parentPhone)) {
            showFieldError('parent-phone-error', 'Nomor WhatsApp orang tua tidak valid');
            parentPhoneInput?.focus();
            valid = false;
        }

        if (!password) {
            showFieldError('password-error', 'Password wajib diisi');
            passwordInput?.focus();
            valid = false;
        } else if (password.length < 8) {
            showFieldError('password-error', 'Password minimal 8 karakter');
            passwordInput?.focus();
            valid = false;
        }

        if (!passwordConfirm) {
            showFieldError('password-confirm-error', 'Konfirmasi password wajib diisi');
            passwordConfirmInput?.focus();
            valid = false;
        } else if (password !== passwordConfirm) {
            showFieldError('password-confirm-error', 'Konfirmasi password tidak cocok');
            passwordConfirmInput?.focus();
            valid = false;
        }

        return valid;
    }

    function stopCameraStream() {
        if (videoStream) {
            videoStream.getTracks().forEach(track => track.stop());
            videoStream = null;
        }
    }

    let savedFormData = { name: '', nis: '', gender: '', classId: '', parentEmail: '', phone: '', parentPhone: '', password: '', passwordConfirm: '' };

    function saveFormData() {
        savedFormData = {
            name: nameInput?.value || '',
            nis: nisInput?.value || '',
            gender: genderSelect?.value || '',
            classId: classSelect?.value || '',
            parentEmail: parentEmailInput?.value || '',
            phone: phoneInput?.value || '',
            parentPhone: parentPhoneInput?.value || '',
            password: passwordInput?.value || '',
            passwordConfirm: passwordConfirmInput?.value || '',
        };
    }

    function restoreFormData() {
        const currentNameInput = document.getElementById('reg-name');
        const currentNisInput = document.getElementById('reg-nis');
        const currentGenderSelect = document.getElementById('reg-gender');
        const currentClassSelect = document.getElementById('reg-class');
        const currentParentEmailInput = document.getElementById('reg-parent-email');
        const currentPhoneInput = document.getElementById('reg-phone');
        const currentParentPhoneInput = document.getElementById('reg-parent-phone');
        const currentPasswordInput = document.getElementById('reg-password');
        const currentPasswordConfirmInput = document.getElementById('reg-password-confirm');

        if (currentNameInput) currentNameInput.value = savedFormData.name;
        if (currentNisInput) currentNisInput.value = savedFormData.nis;
        if (currentGenderSelect) currentGenderSelect.value = savedFormData.gender;
        if (currentClassSelect) currentClassSelect.value = savedFormData.classId;
        if (currentParentEmailInput) currentParentEmailInput.value = savedFormData.parentEmail;
        if (currentPhoneInput) currentPhoneInput.value = savedFormData.phone;
        if (currentParentPhoneInput) currentParentPhoneInput.value = savedFormData.parentPhone;
        if (currentPasswordInput) currentPasswordInput.value = savedFormData.password;
        if (currentPasswordConfirmInput) currentPasswordConfirmInput.value = savedFormData.passwordConfirm;
    }

    function startCamera() {
        saveFormData();

        if (cameraError) {
            cameraError.classList.add('hidden');
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showFieldError('camera-error', 'Browser tidak mendukung akses kamera.');
            return;
        }

        navigator.mediaDevices.getUserMedia({ video: true })
            .then(stream => {
                videoStream = stream;

                registerContent.innerHTML = `
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                        <div class="p-6 border-b border-gray-200">
                            <h2 class="text-xl font-semibold text-gray-900">Capture Wajah</h2>
                        </div>
                        <div class="p-6">
                            <div class="flex justify-center mb-4">
                                <div class="relative bg-gray-900 rounded-lg overflow-hidden" style="max-width: 480px; width: 100%;">
                                    <video 
                                        id="camera-preview" 
                                        autoplay 
                                        playsinline 
                                        muted
                                        class="w-full"
                                        style="aspect-ratio: 4/3;"
                                    ></video>
                                </div>
                            </div>
                            <p class="text-center text-gray-600 mb-4">Pastikan wajah terlihat jelas di frame</p>
                            <div class="flex justify-center space-x-3">
                                <button 
                                    id="capture-btn"
                                    class="px-6 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                                >
                                    Capture Wajah
                                </button>
                                <button 
                                    id="cancel-camera-btn"
                                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                                >
                                    Batal
                                </button>
                            </div>
                            <p id="camera-error-2" class="mt-2 text-sm text-red-600 hidden"></p>
                        </div>
                    </div>
                `;

                const videoEl = document.getElementById('camera-preview');
                if (videoEl) {
                    videoEl.srcObject = stream;
                }

                document.getElementById('capture-btn')?.addEventListener('click', captureFace);
                document.getElementById('cancel-camera-btn')?.addEventListener('click', () => {
                    stopCameraStream();
                    registerContent.innerHTML = renderFormState(classesCache);
                    restoreFormData();
                    setupRegistrationForm();
                });
            })
            .catch(error => {
                let msg = 'Tidak dapat mengakses kamera.';
                switch (error.name) {
                    case 'NotAllowedError':
                    case 'PermissionDeniedError':
                        msg = 'Izin kamera ditolak. Silakan aktifkan izin kamera pada pengaturan browser.';
                        break;
                    case 'NotFoundError':
                        msg = 'Kamera tidak ditemukan.';
                        break;
                    case 'NotReadableError':
                        msg = 'Kamera sedang digunakan oleh aplikasi lain.';
                        break;
                    default:
                        msg = 'Gagal mengaktifkan kamera. Silakan coba lagi.';
                }
                showFieldError('camera-error', msg);
            });
    }

    function captureFace() {
        const videoEl = document.getElementById('camera-preview');
        if (!videoEl) return;

        if (videoEl.readyState < 2) {
            showFieldError('camera-error', 'Kamera belum siap, silakan coba lagi.');
            return;
        }

        const canvasWidth = videoEl.videoWidth;
        const canvasHeight = videoEl.videoHeight;

        if (!canvasWidth || !canvasHeight || canvasWidth <= 0 || canvasHeight <= 0) {
            showFieldError('camera-error', 'Kamera belum siap, silakan coba lagi.');
            registerContent.innerHTML = renderFormState(classesCache);
            restoreFormData();
            setupRegistrationForm();
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = canvasWidth;
        canvas.height = canvasHeight;

        const ctx = canvas.getContext('2d');
        ctx.drawImage(videoEl, 0, 0, canvasWidth, canvasHeight);

        capturedImage = canvas.toDataURL('image/jpeg', 0.85);

        stopCameraStream();

        console.log('CAPTURE DEBUG', {
            videoWidth: canvasWidth,
            videoHeight: canvasHeight,
            canvasWidth: canvas.width,
            canvasHeight: canvas.height,
            capturedImageLength: capturedImage ? capturedImage.length : 0,
            capturedImagePrefix: capturedImage ? capturedImage.substring(0, 30) : 'EMPTY',
        });

        if (!capturedImage || capturedImage.length < 1000) {
            showFieldError('camera-error', 'Foto gagal diproses, silakan ambil ulang.');
            capturedImage = null;
            registerContent.innerHTML = renderFormState(classesCache);
            restoreFormData();
            setupRegistrationForm();
            return;
        }

        registerContent.innerHTML = renderCameraPreviewState(capturedImage);

        document.getElementById('retake-btn')?.addEventListener('click', () => {
            capturedImage = null;
            registerContent.innerHTML = renderFormState(classesCache);
            restoreFormData();
            setupRegistrationForm();
        });

        document.getElementById('confirm-camera-btn')?.addEventListener('click', () => {
            registerContent.innerHTML = renderFormState(classesCache);
            restoreFormData();
            setupRegistrationForm();
        });
    }

    function renderFormContent() {
        registerContent.innerHTML = renderFormState(classesCache);
        setupRegistrationForm();
    }

    registerBtn?.addEventListener('click', async () => {
        if (!validateForm()) return;
        if (!capturedImage || typeof capturedImage !== 'string') {
            showFieldError('camera-error', 'Foto wajah wajib diambil sebelum mendaftar.');
            return;
        }

        clearAllErrors();

        const name = nameInput?.value.trim() || '';
        const nis = nisInput?.value.trim() || '';
        const gender = genderSelect?.value || '';
        const classId = classSelect?.value || '';
        const parentEmail = parentEmailInput?.value.trim() || '';
        const phone = phoneInput?.value.trim() || '';
        const parentPhone = parentPhoneInput?.value.trim() || '';
        const password = passwordInput?.value || '';

        registerContent.innerHTML = renderSubmittingState();

        try {
            const response = await apiClient.post('/register', {
                name,
                nis,
                gender,
                class_id: parseInt(classId),
                parent_email: parentEmail,
                phone,
                parent_phone: parentPhone,
                password,
                password_confirmation: password,
                face_image: capturedImage,
            });

            registerContent.innerHTML = renderSuccessState();

            setTimeout(() => {
                navigate('/login');
            }, 2000);

        } catch (error) {
            let errorMessage = 'Registrasi gagal. Silakan coba lagi.';

            if (error.response?.status === 401) {
                errorMessage = 'Sesi tidak valid. Silakan login ulang.';
            } else if (error.response?.status === 422) {
                const errorData = error.response.data?.error || {};
                const details = errorData.details || {};
                const messages = errorData.message || 'Data tidak valid.';
                const hasFieldErrors = Object.keys(details).some(key => Array.isArray(details[key]));
                if (hasFieldErrors) {
                    const fieldErrors = Object.values(details).flat().join('; ');
                    errorMessage = fieldErrors || messages;
                } else if (details.enrollment) {
                    errorMessage = messages;
                } else {
                    errorMessage = messages;
                }
            } else if (error.response?.status === 429) {
                errorMessage = 'Terlalu banyak percobaan. Silakan coba lagi nanti.';
            } else if (error.response?.status === 503) {
                errorMessage = error.response.data?.error?.message || 'Layanan AI wajah sedang tidak tersedia. Silakan coba lagi nanti.';
            } else if (error.response?.status >= 500) {
                errorMessage = 'Terjadi kesalahan server. Silakan coba lagi nanti.';
            } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
                errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet.';
            }

            registerContent.innerHTML = renderApiErrorState(errorMessage);

            document.getElementById('retry-register-btn')?.addEventListener('click', () => {
                registerContent.innerHTML = renderFormState(classesCache);
                setupRegistrationForm();
            });
        }
    });

    activateCameraBtn?.addEventListener('click', startCamera);

    ['reg-name', 'reg-nis', 'reg-gender', 'reg-class', 'reg-parent-email', 'reg-phone', 'reg-parent-phone', 'reg-password', 'reg-password-confirm'].forEach(id => {
        document.getElementById(id)?.addEventListener('input', () => {
            clearAllErrors();
        });
    });
}
