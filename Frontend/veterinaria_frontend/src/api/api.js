import axios from 'axios';

export const API_URL = import.meta.env.VITE_BACKEND_CONN;

const api = axios.create({
    baseURL: API_URL,
    headers: {
        "Content-Type": "application/json",
        "Accept": "application/json"
    },
    timeout: 10000
})

const TOKEN_KEY = "clinica_access_token";

api.interceptors.request.use((config) => {
    const token = sessionStorage.getItem(TOKEN_KEY);
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401 && !error.config?.url?.endsWith("/login")) {
            sessionStorage.removeItem(TOKEN_KEY);
        }
        return Promise.reject(error);
    }
);

export { TOKEN_KEY };

export default api;
