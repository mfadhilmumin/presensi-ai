import './bootstrap';
import { initRouter, addRoute } from './router.js';
import { renderLoginPage } from './pages/LoginPage.js';
import { renderDashboardPage } from './pages/DashboardPage.js';
import { renderAttendancePage } from './pages/AttendancePage.js';
import { renderLocationValidationPage } from './pages/LocationValidationPage.js';
import { renderCameraCapturePage } from './pages/CameraCapturePage.js';
import { renderAttendanceSubmitPage } from './pages/AttendanceSubmitPage.js';
import { renderProcessingStatusPage } from './pages/ProcessingStatusPage.js';
import { renderAttendanceResultPage } from './pages/AttendanceResultPage.js';
import { renderAttendanceHistoryPage } from './pages/AttendanceHistoryPage.js';
import { renderRegisterPage } from './pages/RegisterPage.js';
import { renderAdminDashboardPage } from './pages/admin/AdminDashboardPage.js';
import { renderStudentManagementPage } from './pages/admin/StudentManagementPage.js';
import { renderStudentEditPage } from './pages/admin/StudentEditPage.js';
import { renderAdminAttendancePage } from './pages/admin/AdminAttendancePage.js';
import { renderSettingsPage } from './pages/admin/SettingsPage.js';
import { renderReportsPage } from './pages/admin/ReportsPage.js';
import { isAuthenticated, isStudent, isAdmin } from './auth/auth.js';
import { getLocationResult } from './pages/LocationValidationPage.js';
import { getCapturedImage } from './pages/CameraCapturePage.js';
import { getSessionId } from './pages/AttendancePage.js';
import { getQueueId } from './pages/AttendanceSubmitPage.js';
import { navigate } from './router.js';
import { loadSchoolProfile } from './services/schoolProfileService.js';
import apiClient from './api/client.js';

function requireStudentGuard() {
    if (!isAuthenticated() || !isStudent()) {
        navigate('/login');
        return false;
    }
    return true;
}

function requireGuestGuard() {
    if (!isAuthenticated()) {
        return true;
    }
    if (isStudent()) {
        navigate('/dashboard');
        return false;
    }
    if (isAdmin()) {
        navigate('/admin/dashboard');
        return false;
    }
    return true;
}

function requireAdminGuard() {
    if (!isAuthenticated() || !isAdmin()) {
        navigate('/login');
        return false;
    }
    return true;
}

addRoute('/login', renderLoginPage, { guards: [requireGuestGuard] });
addRoute('/dashboard', renderDashboardPage, { guards: [requireStudentGuard] });
    addRoute('/admin/dashboard', renderAdminDashboardPage, { guards: [requireAdminGuard] });
    addRoute('/admin/students/:studentId/edit', renderStudentEditPage, { guards: [requireAdminGuard] });
    addRoute('/admin/students', renderStudentManagementPage, { guards: [requireAdminGuard] });
    addRoute('/admin/attendance', renderAdminAttendancePage, { guards: [requireAdminGuard] });
    addRoute('/admin/reports', renderReportsPage, { guards: [requireAdminGuard] });
    addRoute('/admin/settings', renderSettingsPage, { guards: [requireAdminGuard] });
addRoute('/attendance', renderAttendancePage, { guards: [requireStudentGuard] });
addRoute('/attendance/location', renderLocationValidationPage, { guards: [requireStudentGuard] });
addRoute('/attendance/camera', renderCameraCapturePage, { guards: [requireCameraGuard] });
addRoute('/attendance/submit', renderAttendanceSubmitPage, { guards: [requireSubmitGuard] });
addRoute('/attendance/status', renderProcessingStatusPage, { guards: [requireStatusGuard] });
addRoute('/attendance/result', renderAttendanceResultPage, { guards: [requireResultGuard] });
addRoute('/attendance/history', renderAttendanceHistoryPage, { guards: [requireStudentGuard] });
addRoute('/register', renderRegisterPage, { guards: [requireGuestGuard] });

function requireCameraGuard() {
    if (!isAuthenticated() || !isStudent()) {
        navigate('/login');
        return false;
    }
    const locationResult = getLocationResult();
    if (!locationResult || !locationResult.valid) {
        navigate('/attendance/location');
        return false;
    }
    return true;
}

function requireSubmitGuard() {
    if (!isAuthenticated() || !isStudent()) {
        navigate('/login');
        return false;
    }
    const locationResult = getLocationResult();
    if (!locationResult || !locationResult.valid) {
        navigate('/attendance/location');
        return false;
    }
    const capturedImage = getCapturedImage();
    if (!capturedImage) {
        navigate('/attendance/camera');
        return false;
    }
    const sessionId = getSessionId();
    if (!sessionId) {
        navigate('/attendance');
        return false;
    }
    return true;
}

function requireStatusGuard() {
    if (!isAuthenticated() || !isStudent()) {
        navigate('/login');
        return false;
    }
    const queueId = getQueueId();
    if (!queueId) {
        navigate('/attendance/submit');
        return false;
    }
    return true;
}

function requireResultGuard() {
    if (!isAuthenticated() || !isStudent()) {
        navigate('/login');
        return false;
    }
    const queueId = getQueueId();
    if (!queueId) {
        navigate('/attendance/submit');
        return false;
    }
    return true;
}

document.addEventListener('DOMContentLoaded', async () => {
    initRouter();
    
    if (!isAuthenticated()) {
        return;
    }

    // Load school profile in background
    loadSchoolProfile(apiClient).catch(() => {});

    const currentPath = window.location.hash.slice(1) || '/';
    const entryPaths = ['/login', '/'];

    if (entryPaths.includes(currentPath)) {
        if (isStudent()) {
            navigate('/dashboard');
        } else if (isAdmin()) {
            navigate('/admin/dashboard');
        }
    }
});

console.log('Student Attendance System - Frontend initialized');