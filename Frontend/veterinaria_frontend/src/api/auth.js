import api from "./api";

export const login = async(credenciales) => {
    const response = await api.post("/login", credenciales);
    return response.data;
}

export const register = async(usuario) => {
    const response = await api.post("/register",usuario);
    return response.data;
}

export const obtenerUsuarioActual = async () => {
    const response = await api.get("/yo");
    return response.data;
};

export const cerrarSesion = async () => {
    await api.post("/logout");
};
