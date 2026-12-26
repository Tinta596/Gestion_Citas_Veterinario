import api from "./api";

export const obtenerPorCliente = async () => {
    const response = await api.get('/clientes');
    return response.data;
}

export const obtenerClientePorId = async (id) => {
    const response = await api.get(`/clientes/${id}`);
    return response.data;
};

export const crearCliente = async (clientes) => {
    const reponse = await api.post('/clientes',clientes);
    return reponse.data;
}

export const actualizarCliente = async (cliente, id) => {
    const response = await api.put(`clientes/${id}`,cliente);
    return response.data;
}

export const actualizarEstado = async (id) => {
    const response = await api.patch(`clientes/${id}/estado`);
    return response.data;
}