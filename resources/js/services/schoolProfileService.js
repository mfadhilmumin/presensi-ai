const STORAGE_KEY = 'school_profile_cache';
const CACHE_TIMESTAMP_KEY = 'school_profile_cache_ts';
const CACHE_TTL = 5 * 60 * 1000; // 5 minutes

let memoryCache = null;

function getFromStorage() {
    try {
        const cached = localStorage.getItem(STORAGE_KEY);
        const ts = localStorage.getItem(CACHE_TIMESTAMP_KEY);
        if (cached && ts) {
            const age = Date.now() - parseInt(ts, 10);
            if (age < CACHE_TTL) {
                return JSON.parse(cached);
            }
        }
    } catch (e) {
        // ignore
    }
    return null;
}

function saveToStorage(profile) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(profile));
        localStorage.setItem(CACHE_TIMESTAMP_KEY, String(Date.now()));
    } catch (e) {
        // ignore
    }
}

function clearStorage() {
    try {
        localStorage.removeItem(STORAGE_KEY);
        localStorage.removeItem(CACHE_TIMESTAMP_KEY);
    } catch (e) {
        // ignore
    }
}

function getCachedProfile() {
    if (memoryCache) {
        return memoryCache;
    }
    const fromStorage = getFromStorage();
    if (fromStorage) {
        memoryCache = fromStorage;
        return fromStorage;
    }
    return null;
}

function setCachedProfile(profile) {
    memoryCache = profile;
    saveToStorage(profile);
}

function clearCache() {
    memoryCache = null;
    clearStorage();
}

async function loadSchoolProfile(apiClient) {
    try {
        const response = await apiClient.get('/school-profile');
        const profile = response.data?.data || {};
        setCachedProfile(profile);
        return profile;
    } catch (error) {
        const cached = getCachedProfile();
        if (cached) {
            return cached;
        }
        return {};
    }
}

function getSchoolName() {
    const profile = getCachedProfile();
    return profile?.name || '';
}

function getSchoolLogo() {
    const profile = getCachedProfile();
    return profile?.logo || '';
}

export {
    loadSchoolProfile,
    getCachedProfile,
    getSchoolName,
    getSchoolLogo,
    clearCache,
    setCachedProfile
};