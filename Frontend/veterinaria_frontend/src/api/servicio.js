import api from "./api";

export const obtenerServicio = async () => {
    response = await api.get("/servicio");
    return response.data;
}

export const obtenerServicioId = async (id) => {
    response = await api.get(`/servicio/${id}`);
    return response.data;
}

export const obtenerTodosLosServicios = async () => {
    const response = await api.get("/servicios/todos");
    return response.data;
};

export const crearServicio = async (servicio) => {
    const response = await api.post("/servicios", servicio);
    return response.data;
};

export const actualizarServicio = async (id, servicio) => {
    const response = await api.put(`/servicio/${id}`, servicio);
    return response.data;
}

export const cambioEstado = async (id) => {
    const response = await api.patch(`/servicio/${id}/estado`);
    return response.data;
}

export const cambioPrecio = async (id) => {
    const response = await api.patch(`/servicio/${id}/precio`);
    return response;
}
