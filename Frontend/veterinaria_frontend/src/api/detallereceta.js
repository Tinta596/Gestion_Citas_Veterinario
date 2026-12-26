import api from "./api";

export const recetaDetalleId = async (idReceta) => {
    const response = await api.get(`/recetas/${idReceta}/detalles`);
    return response.data;
}

export const crearDetalles = async (detalles) => {
    const response = await api.post(`/recetas`,detalles);
    return response.data;
}

export const actualizarDetalles = async (id,detalles) => {
    const response = await api.put(`/recetas/detalles/${id}`,detalles);
    return response.data;
}

export const supenderReceta = async (id) => {
    const response = await api.patch(`/recetas/detalles/${id}/suspender`);
    return response.data;
}

