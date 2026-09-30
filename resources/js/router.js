const routes = [];

export function addRoute(path, handler, options = {}) {
    const route = {
        path: pathToRegex(path),
        handler,
        originalPath: path,
        guards: options.guards || [],
    };
    routes.push(route);
}

function pathToRegex(path) {
    const regexStr = path
        .replace(/\//g, '\\/')
        .replace(/:(\w+)/g, '([^/]+)');
    return new RegExp(`^${regexStr}$`);
}

function extractParams(path, regex, originalPath) {
    const match = path.match(regex);
    if (!match) return {};
    const paramNames = (originalPath || path).match(/:(\w+)/g) || [];
    return match.slice(1).reduce((params, value, index) => {
        const paramName = paramNames[index]?.replace(':', '');
        if (paramName) params[paramName] = value;
        return params;
    }, {});
}

export function navigate(path) {
    window.location.hash = `#${path}`;
}

export function initRouter() {
    function handleHashChange() {
        const hash = window.location.hash.slice(1) || '/';
        const [path] = hash.split('?');
        
        for (const route of routes) {
            const match = path.match(route.path);
            if (match) {
                const params = extractParams(path, route.path, route.originalPath);
                
                for (const guard of route.guards) {
                    if (!guard()) {
                        return;
                    }
                }
                
                const result = route.handler({ path, params, hash });
                if (result && typeof result.then === 'function') {
                    result.catch(() => {});
                }
                return;
            }
        }
        
        navigate('/login');
    }
    
    window.addEventListener('hashchange', handleHashChange);
    handleHashChange();
}

export function getCurrentPath() {
    return window.location.hash.slice(1) || '/';
}