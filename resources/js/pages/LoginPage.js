import apiClient from '../api/client.js';
import { login } from '../auth/auth.js';
import { navigate } from '../router.js';
import { loadSchoolProfile, getSchoolName, getSchoolLogo } from '../services/schoolProfileService.js';

export async function renderLoginPage() {
    await loadSchoolProfile(apiClient);
    const schoolName = getSchoolName();
    const schoolLogo = getSchoolLogo();

    const app = document.getElementById('app');

    const logoElement = schoolLogo
        ? `<img src="${schoolLogo}" alt="Logo" class="h-12 w-12">`
        : `<svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
        </svg>`;

    app.innerHTML = `
        <div class="min-h-screen flex items-center justify-center bg-gray-50 px-4 py-12">
            <div class="max-w-md w-full space-y-8">
                <div>
                    <div class="mx-auto h-12 w-12 text-blue-600">
                        ${logoElement}
                    </div>
                    <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                        ${schoolName || ''}
                    </h2>
                    <p class="mt-2 text-center text-sm text-gray-600">
                        Sistem Presensi Berbasis AI
                    </p>
                </div>
                <form id="login-form" class="mt-8 space-y-6" novalidate>
                    <div class="rounded-md shadow-sm -space-y-px">
                        <div>
                            <label for="identifier" class="sr-only">Email atau NIS</label>
                            <input 
                                id="identifier" 
                                name="identifier" 
                                type="text" 
                                required 
                                autocomplete="username"
                                placeholder="Email atau NIS"
                                class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                            >
                            <p id="identifier-error" class="mt-1 text-sm text-red-600 hidden" aria-live="polite"></p>
                        </div>
                        <div>
                            <label for="password" class="sr-only">Password</label>
                            <input 
                                id="password" 
                                name="password" 
                                type="password" 
                                required 
                                autocomplete="current-password"
                                placeholder="Password"
                                class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                            >
                            <p id="password-error" class="mt-1 text-sm text-red-600 hidden" aria-live="polite"></p>
                        </div>
                    </div>
                    
                    <div id="form-error" class="text-center text-sm text-red-600 hidden" aria-live="assertive"></div>
                    
                    <div>
                        <button 
                            id="login-btn"
                            type="submit" 
                            class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span id="btn-text">Masuk</span>
                            <svg id="btn-spinner" class="ml-2 -mr-1 h-4 w-4 animate-spin hidden" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </button>
                    </div>
                </form>
                
                <div class="text-center">
                    <p class="text-sm text-gray-600">
                        Belum punya akun? 
                        <a href="#" id="register-link" class="font-medium text-blue-600 hover:text-blue-500">
                            Daftar
                        </a>
                    </p>
                </div>
            </div>
        </div>
    `;
    
    setupLoginForm();
}

function setupLoginForm() {
    const form = document.getElementById('login-form');
    const identifierInput = document.getElementById('identifier');
    const passwordInput = document.getElementById('password');
    const loginBtn = document.getElementById('login-btn');
    const btnText = document.getElementById('btn-text');
    const btnSpinner = document.getElementById('btn-spinner');
    const formError = document.getElementById('form-error');
    const identifierError = document.getElementById('identifier-error');
    const passwordError = document.getElementById('password-error');
    
    function clearErrors() {
        formError.classList.add('hidden');
        formError.textContent = '';
        identifierError.classList.add('hidden');
        identifierError.textContent = '';
        passwordError.classList.add('hidden');
        passwordError.textContent = '';
        identifierInput.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        passwordInput.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
    }
    
    function showFieldError(field, message) {
        if (field === 'identifier') {
            identifierError.textContent = message;
            identifierError.classList.remove('hidden');
            identifierInput.classList.add('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        } else if (field === 'password') {
            passwordError.textContent = message;
            passwordError.classList.remove('hidden');
            passwordInput.classList.add('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        }
    }
    
    function showFormError(message) {
        formError.textContent = message;
        formError.classList.remove('hidden');
    }
    
    function setLoading(loading) {
        loginBtn.disabled = loading;
        if (loading) {
            btnText.textContent = 'Memproses...';
            btnSpinner.classList.remove('hidden');
        } else {
            btnText.textContent = 'Masuk';
            btnSpinner.classList.add('hidden');
        }
    }
    
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearErrors();
        
        const identifier = identifierInput.value.trim();
        const password = passwordInput.value;
        
        if (!identifier) {
            showFieldError('identifier', 'Email atau NIS wajib diisi');
            identifierInput.focus();
            return;
        }
        
        if (!password) {
            showFieldError('password', 'Password wajib diisi');
            passwordInput.focus();
            return;
        }
        
        if (password.length < 8) {
            showFieldError('password', 'Password minimal 8 karakter');
            passwordInput.focus();
            return;
        }
        
        setLoading(true);
        
        try {
            const deviceName = identifier.includes('@') ? 'admin-web' : 'student-web';
            const response = await apiClient.post('/login', {
                identifier,
                password,
                device_name: deviceName
            });
            
            const { token, user } = response.data;

            login(token, user);

            if (user.role === 'admin') {
                navigate('/admin/dashboard');
            } else {
                navigate('/dashboard');
            }
            
        } catch (error) {
            setLoading(false);
            
            if (error.response?.status === 401) {
                showFormError('Email/NIS atau password salah');
            } else if (error.response?.status === 422) {
                const details = error.response.data.error?.details || {};
                if (details.identifier) {
                    showFieldError('identifier', details.identifier[0]);
                }
                if (details.password) {
                    showFieldError('password', details.password[0]);
                }
                if (!details.identifier && !details.password) {
                    showFormError(error.response.data.error?.message || 'Data tidak valid');
                }
            } else if (error.response?.status === 429) {
                showFormError('Terlalu banyak percobaan. Silakan coba lagi nanti.');
            } else if (error.response?.status >= 500) {
                showFormError('Terjadi kesalahan server. Silakan coba lagi nanti.');
            } else if (error.code === 'ECONNABORTED' || error.message === 'Network Error') {
                showFormError('Tidak dapat terhubung ke server. Periksa koneksi internet Anda.');
            } else {
                showFormError(error.response?.data?.error?.message || 'Terjadi kesalahan. Silakan coba lagi.');
            }
        }
    });
    
    identifierInput.addEventListener('input', () => {
        if (identifierError.classList.contains('hidden') === false) {
            identifierError.classList.add('hidden');
            identifierInput.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        }
        if (!formError.classList.contains('hidden')) {
            formError.classList.add('hidden');
        }
    });
    
    passwordInput.addEventListener('input', () => {
        if (passwordError.classList.contains('hidden') === false) {
            passwordError.classList.add('hidden');
            passwordInput.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
        }
        if (!formError.classList.contains('hidden')) {
            formError.classList.add('hidden');
        }
    });

    const registerLink = document.getElementById('register-link');
    if (registerLink) {
        registerLink.addEventListener('click', (e) => {
            e.preventDefault();
            navigate('/register');
        });
    }
}