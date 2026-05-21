import api from "../api/axios";

export async function getTemplates() {
    return await api.get("/pages").then(response => {
        const responseData = response.data

        return responseData
    }).catch(error => {
        return error.response.data
    })
}
