import api from "./api";

export const crearFactura = async (factura) => {
    const response = await api.post(`/facturas`,factura);
    return response.data;
}

export const obtenerFactura = async () => {
    const response = await api.get(`/facturas`);
    return response.data;
}

export const obtenerFacturaId = async (id) => {
    const response = await api.get(`/facturas/${id}`);
    return response.data;
}

export const obtenerFacturaPDF = async (id) => {
    const response =  await api.get(`/facturas/${id}/pdf`);
    return response.data;
}

export const obtenerPago = async (id) => {
    const response = await api.post(`/facturas/${id}/pago`);
    return response.data;
}

export const anularPago = async (id) => {
    const response =  await api.patch(`/facturas/${id}/anular`);
    return response.data;
}