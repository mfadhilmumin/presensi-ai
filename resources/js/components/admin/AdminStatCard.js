/**
 * AdminStatCard - Reusable stat card component for admin dashboard.
 *
 * Props:
 *   title   - Card title (string)
 *   value   - Main value to display (string|number)
 *   description - Secondary description text (string)
 */
export function AdminStatCard({ title, value, description }) {
    return `
        <div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200">
            <div class="px-4 py-5 sm:p-6">
                <dt class="text-sm font-medium text-gray-500 truncate">${title}</dt>
                <dd class="mt-1 flex items-baseline justify-between">
                    <span class="text-3xl font-bold text-gray-900">${value}</span>
                </dd>
                ${description ? `<p class="mt-2 text-sm text-gray-600">${description}</p>` : ''}
            </div>
        </div>
    `;
}