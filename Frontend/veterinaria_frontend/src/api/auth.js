import api, { TOKEN_KEY } from "./api";

export const login = async (credenciales) => {
    const response = await api.post("/login", credenciales);
    sessionStorage.setItem(TOKEN_KEY, response.data.access_token);
    return response.data;
}

export const register = async (usuario) => {
    const response = await api.post("/registro", usuario);
    return response.data;
}

export const obtenerUsuarioActual = async () => {
    const response = await api.get("/yo");
    return response.data;
};

export const cerrarSesion = async () => {
    try {
        await api.post("/logout");
    } finally {
        sessionStorage.removeItem(TOKEN_KEY);
    }
};
