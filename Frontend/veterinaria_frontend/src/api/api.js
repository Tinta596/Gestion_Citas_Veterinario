import axios from 'axios';

export const API_URL = import.meta.env.VITE_BACKEND_CONN;

const api = axios.create({
    baseURL: API_URL,
    headers: {
        "Content-Type": "application/json",
        "Accept": "application/json"
    },
    withCredentials: true,
    timeout: 10000
})

export default api;
