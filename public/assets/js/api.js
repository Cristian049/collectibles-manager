/**
 * API client — wraps fetch calls to PHP JSON endpoints.
 * Controllers return JSON; this module consumes it for Handlebars rendering.
 */
const API = {
    async get(url, params = {}) {
        const query = new URLSearchParams(params).toString();
        const res   = await fetch(query ? `${url}?${query}` : url, {
            headers: { 'Accept': 'application/json' },
        });
        if (!res.ok) throw new Error(`API error ${res.status}`);
        return res.json();
    },

    collectibles: {
        list: (params) => API.get('/api/collectibles', params),
        get:  (id)     => API.get(`/api/collectibles/${id}`),
    },

    collections: {
        list: () => API.get('/api/collections'),
    },

    dashboard: {
        stats: () => API.get('/api/dashboard/stats'),
    },
};
