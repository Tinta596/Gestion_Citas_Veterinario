import api from "./api";

export const obtenerMascota = async () => {
    response = await api.get("/mascotas");
    return response.data;
}

export const obtenerMascotaPorId = async (id) => {
    response = await api.get(`/mascotas/${id}`);
    return response.data;
}

export const crearMascota = async (mascota) => {
    response = await api.post("/mascotas");
    return response.data;
}

export const actualizarMascota = async (mascota, id) => {
    response = await api.put(`/mascostas/${id}`, mascota);
    return response.data;
}