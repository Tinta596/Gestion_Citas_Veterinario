import api from "./api";

export const crearReceta = async (receta) => {
    const response = await api.post(`/recetas`, receta);
    return response.data;
}

export const obtenerRecetasId = async (id) => {
    const response = await api.get(`/recetas/${id}`);
    return response.data;
}

export const obtenerRecetaMascota = async (idMascota) => {
    const response = await api.get(`/recetas/mascota/${idMascota}`);
    return response.data;
}

export const actualizarReceta = async (id, recetas) => {
    const response = await api.put(`/recetas/${id}`,recetas);
    return response.data;
}

export const cancelarReceta = async (id) => {
    const response = await api.patch(`/recetas/${id}/cancelar`);
    return response.data;
}