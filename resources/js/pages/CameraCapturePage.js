import { navigate } from '../router.js';
import { isAuthenticated, isStudent } from '../auth/auth.js';
import { getLocationResult } from './LocationValidationPage.js';
import { getSchoolName } from '../services/schoolProfileService.js';

const CAPTURE_IMAGE_KEY = 'captured_image';
let videoStream = null;

export function saveCapturedImage(base64Image) {
    sessionStorage.setItem(CAPTURE_IMAGE_KEY, base64Image);
}

export function getCapturedImage() {
    return sessionStorage.getItem(CAPTURE_IMAGE_KEY);
}

export function clearCapturedImage() {
    sessionStorage.removeItem(CAPTURE_IMAGE_KEY);
}

function stopCameraStream() {
    if (videoStream) {
        videoStream.getTracks().forEach(track => track.stop());
        videoStream = null;
    }
}

export function renderCameraCapturePage() {
    if (!isAuthenticated() || !isStudent()) {
        navigate('/login');
        return;
    }

    const locationResult = getLocationResult();
    if (!locationResult || !locationResult.valid) {
        navigate('/attendance/location');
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
                <div class="max-w-2xl mx-auto">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">Capture Wajah</h1>
                            <p class="text-gray-600 mt-1">Ambil foto wajah untuk presensi</p>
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

                    <div id="camera-content">
                        ${renderRequestCameraState()}
                    </div>
                </div>
            </main>
        </div>
    `;

    document.getElementById('back-btn')?.addEventListener('click', () => {
        stopCameraStream();
        navigate('/attendance/location');
    });

    activateCamera();
}

function renderRequestCameraState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="flex justify-center items-center">
                <svg class="animate-spin h-10 w-10 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-semibold text-gray-900">Mengaktifkan kamera...</h2>
            <p class="text-gray-600 mt-2">Mohon izinkan akses kamera untuk presensi</p>
        </div>
    `;
}

function renderCameraActiveState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div class="flex justify-center mb-6">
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
            <div class="flex justify-center">
                <button 
                    id="capture-btn"
                    class="px-8 py-3 text-base font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Ambil Foto
                </button>
            </div>
        </div>
    `;
}

function renderPermissionDeniedState() {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Izin Kamera Ditolak</h2>
            <p class="text-gray-600 mb-6">Izin kamera diperlukan untuk presensi. Silakan aktifkan izin kamera pada pengaturan browser Anda.</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retry-camera-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
                <button 
                    id="back-to-location-btn"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Kembali
                </button>
            </div>
        </div>
    `;
}

function renderCameraErrorState(message) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Terjadi Kesalahan</h2>
            <p class="text-gray-600 mb-6">${message}</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retry-camera-btn"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Coba Lagi
                </button>
                <button 
                    id="back-to-location-btn"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Kembali
                </button>
            </div>
        </div>
    `;
}

function renderCaptureSuccessState(base64Image) {
    return `
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div class="flex justify-center mb-6">
                <div class="bg-gray-900 rounded-lg overflow-hidden" style="max-width: 480px; width: 100%;">
                    <img 
                        id="captured-preview" 
                        src="${base64Image}" 
                        alt="Hasil capture" 
                        class="w-full"
                        style="aspect-ratio: 4/3; object-fit: cover;"
                    >
                </div>
            </div>
            <p class="text-center text-gray-600 mb-4">Foto berhasil diambil</p>
            <div class="flex justify-center space-x-3">
                <button 
                    id="retake-btn"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Ambil Ulang
                </button>
                <button 
                    id="continue-btn"
                    class="px-6 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Lanjutkan
                </button>
            </div>
        </div>
    `;
}

async function activateCamera() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        const contentEl = document.getElementById('camera-content');
        contentEl.innerHTML = renderCameraErrorState('Browser tidak mendukung akses kamera.');
        attachRetryButton();
        attachBackButton();
        return;
    }

    try {
        console.log("Camera initialization started");

        const contentEl = document.getElementById('camera-content');
        contentEl.innerHTML = renderCameraActiveState();

        const videoEl = document.getElementById('camera-preview');
        console.log("Video element:", videoEl);

        const stream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: "user",
                width: { ideal: 640 },
                height: { ideal: 480 }
            },
            audio: false
        });
        videoStream = stream;
        console.log("Stream:", stream);

        if (videoEl) {
            videoEl.srcObject = stream;
            videoEl.autoplay = true;
            videoEl.muted = true;
            videoEl.playsInline = true;
            console.log("Video srcObject:", videoEl.srcObject);

            videoEl.onloadedmetadata = async () => {
                console.log("Video metadata loaded");
                try {
                    await videoEl.play();
                } catch (playErr) {
                    console.error("Video play error:", playErr);
                }
            };
        }

        document.getElementById('capture-btn')?.addEventListener('click', captureFace);

    } catch (error) {
        const contentEl = document.getElementById('camera-content');

        switch (error.name) {
            case 'NotAllowedError':
            case 'PermissionDeniedError':
                contentEl.innerHTML = renderPermissionDeniedState();
                break;
            case 'NotFoundError':
            case 'DevicesNotFoundError':
                contentEl.innerHTML = renderCameraErrorState('Kamera tidak ditemukan. Pastikan perangkat memiliki kamera.');
                break;
            case 'NotReadableError':
            case 'TrackStartError':
                contentEl.innerHTML = renderCameraErrorState('Kamera sedang digunakan oleh aplikasi lain.');
                break;
            case 'OverconstrainedError':
            case 'ConstraintNotSatisfiedError':
                contentEl.innerHTML = renderCameraErrorState('Pengaturan kamera tidak memenuhi persyaratan.');
                break;
            case 'SecurityError':
                contentEl.innerHTML = renderCameraErrorState('Akses kamera diblokir oleh kebijakan keamanan. Pastikan halaman diakses via HTTPS.');
                break;
            default:
                contentEl.innerHTML = renderCameraErrorState('Gagal mengaktifkan kamera. Silakan coba lagi.');
                break;
        }

        attachRetryButton();
        attachBackButton();
    }
}

function captureFace() {
    const videoEl = document.getElementById('camera-preview');
    if (!videoEl) return;

    const canvas = document.createElement('canvas');
    const targetWidth = 320;
    const targetHeight = 240;

    canvas.width = targetWidth;
    canvas.height = targetHeight;

    const ctx = canvas.getContext('2d');
    ctx.drawImage(videoEl, 0, 0, targetWidth, targetHeight);

    const base64Image = canvas.toDataURL('image/jpeg', 0.7);

    console.log("Image captured");
    console.log("Base64 length:", base64Image.length, "characters");
    console.log("Estimated size:", Math.round(base64Image.length * 0.75 / 1024, 2), "KB");

    saveCapturedImage(base64Image);

    stopCameraStream();

    const contentEl = document.getElementById('camera-content');
    contentEl.innerHTML = renderCaptureSuccessState(base64Image);

    document.getElementById('retake-btn')?.addEventListener('click', () => {
        activateCamera();
    });

    document.getElementById('continue-btn')?.addEventListener('click', () => {
        navigate('/attendance/submit');
    });
}

function attachRetryButton() {
    document.getElementById('retry-camera-btn')?.addEventListener('click', () => {
        activateCamera();
    });
}

function attachBackButton() {
    document.getElementById('back-to-location-btn')?.addEventListener('click', () => {
        navigate('/attendance/location');
    });
}
