import { getAuthToken, setAuthToken, clearAuthToken } from '../api/client.js';

const USER_KEY = 'auth_user';

export function getUser() {
    const userData = localStorage.getItem(USER_KEY);
    if (userData) {
        try {
            return JSON.parse(userData);
        } catch {
            return null;
        }
    }
    return null;
}

export function setUser(user) {
    if (user) {
        localStorage.setItem(USER_KEY, JSON.stringify(user));
    } else {
        localStorage.removeItem(USER_KEY);
    }
}

export function clearUser() {
    localStorage.removeItem(USER_KEY);
}

export function isAuthenticated() {
    return !!getAuthToken() && !!getUser();
}

export function getUserRole() {
    const user = getUser();
    return user?.role || null;
}

export function isStudent() {
    return getUserRole() === 'student';
}

export function isAdmin() {
    return getUserRole() === 'admin';
}

export function login(token, user) {
    setAuthToken(token);
    setUser(user);
    window.dispatchEvent(new CustomEvent('auth:login', { detail: { user } }));
}

export function logout() {
    clearAuthToken();
    clearUser();
    window.dispatchEvent(new CustomEvent('auth:logout'));
}

export function requireAuth() {
    if (!isAuthenticated()) {
        window.location.hash = '#/login';
        return false;
    }
    return true;
}

export function requireStudent() {
    if (!requireAuth()) return false;
    if (!isStudent()) {
        window.location.hash = '#/login';
        return false;
    }
    return true;
}

export function requireAdmin() {
    if (!requireAuth()) return false;
    if (!isAdmin()) {
        window.location.hash = '#/login';
        return false;
    }
    return true;
}

window.addEventListener('auth:unauthorized', () => {
    logout();
    window.location.hash = '#/login';
});