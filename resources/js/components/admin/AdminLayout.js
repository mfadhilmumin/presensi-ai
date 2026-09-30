/**
 * AdminLayout - Layout wrapper for admin pages.
 *
 * Structure:
 *   - Header (top bar with admin name + logout)
 *   - Sidebar (navigation menu)
 *   - Content Area (rendered child content)
 */
import { getUser, logout, isAuthenticated } from '../../auth/auth.js';
import { navigate } from '../../router.js';
import { AdminSidebar } from './AdminSidebar.js';
import { getSchoolName, getSchoolLogo } from '../../services/schoolProfileService.js';

export function AdminLayout({ content, activeMenu = 'Dashboard' }) {
    const user = getUser();
    const adminName = user?.name || 'Admin';
    const schoolName = getSchoolName();
    const schoolLogo = getSchoolLogo();

    const logoElement = schoolLogo
        ? `<img src="${schoolLogo}" alt="Logo" class="h-8 w-8 rounded-full object-cover">`
        : `<svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
        </svg>`;

    return `
        <div class="flex h-screen bg-gray-100">
            <!-- Sidebar -->
            ${AdminSidebar()}

            <!-- Main content area -->
            <div class="flex flex-col flex-1 overflow-hidden">
                <!-- Top header -->
                <div class="bg-white shadow-sm border-b border-gray-200">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="flex justify-between items-center h-16">
                            <div class="flex items-center">
                                <button
                                    id="admin-mobile-menu-btn"
                                    type="button"
                                    class="md:hidden -ml-0.5 -mt-0.5 h-12 w-12 inline-flex items-center justify-center rounded-md text-gray-500 hover:text-gray-900 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500"
                                >
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
                                    </svg>
                                </button>
                                <div class="flex items-center ml-3">
                                    ${logoElement}
                                    <span class="ml-2 text-xl font-bold text-gray-900">${schoolName}</span>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4">
                                <span class="text-sm text-gray-700">${adminName}</span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    Admin
                                </span>
                                <button
                                    id="admin-logout-btn"
                                    type="button"
                                    class="text-sm font-medium text-gray-700 hover:text-gray-900"
                                >
                                    Keluar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Content -->
                <main class="flex-1 overflow-y-auto">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                        ${content}
                    </div>
                </main>
            </div>
        </div>
    `;
}

export function attachAdminLayoutHandlers() {
    const logoutBtn = document.getElementById('admin-logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', () => {
            logout();
            navigate('/login');
        });
    }

    const mobileMenuBtn = document.getElementById('admin-mobile-menu-btn');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', () => {
            // Toggle mobile sidebar if implemented
            // For now, just navigate to dashboard
            navigate('/admin/dashboard');
        });
    }
}