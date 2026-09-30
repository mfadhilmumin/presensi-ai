/**
 * AdminSidebar - Sidebar navigation for admin layout.
 *
 * Menu items:
 *   - Dashboard
 *   - Students
 *   - Reports
 *   - Settings
 */
import { getSchoolName, getSchoolLogo } from '../../services/schoolProfileService.js';

export function AdminSidebar() {
    const currentPath = window.location.hash.slice(1) || '/';

    const menuItems = [
        { path: '/admin/dashboard', label: 'Dashboard', active: currentPath === '/admin/dashboard' },
        { path: '/admin/students', label: 'Students', active: currentPath === '/admin/students' || currentPath.startsWith('/admin/students/') },
        { path: '/admin/attendance', label: 'Attendance', active: currentPath === '/admin/attendance' },
        { path: '/admin/reports', label: 'Reports', active: currentPath === '/admin/reports' },
        { path: '/admin/settings', label: 'Settings', active: currentPath === '/admin/settings' },
    ];

    const navItems = menuItems.map(item => {
        const activeClass = item.active
            ? 'bg-blue-50 text-blue-700 border-r-2 border-blue-700'
            : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900';

        return `
            <a
                href="#${item.path}"
                class="block px-4 py-2.5 text-sm font-medium ${activeClass} rounded-md transition-colors"
            >
                ${item.label}
            </a>
        `;
    }).join('');

    const schoolName = getSchoolName();
    const schoolLogo = getSchoolLogo();

    const logoElement = schoolLogo
        ? `<img src="${schoolLogo}" alt="Logo" class="h-8 w-8 rounded-full object-cover">`
        : `<svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
        </svg>`;

    return `
        <div class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0">
            <div class="flex-1 flex flex-col min-h-0 border-r border-gray-200 bg-white">
                <div class="flex-1 flex flex-col pt-5 pb-4 overflow-y-auto">
                    <div class="flex items-center flex-shrink-0 px-4">
                        ${logoElement}
                        <span class="ml-2 text-lg font-bold text-gray-900">${schoolName}</span>
                    </div>
                    <nav class="flex-1 px-2 bg-white space-y-1 mt-5">
                        ${navItems}
                    </nav>
                </div>
            </div>
        </div>
    `;
}