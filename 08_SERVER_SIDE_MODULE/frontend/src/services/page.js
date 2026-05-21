import api from "../api/axios";

export async function getPages() {
    return await api.get("/pages").then(response => {
        const responseData = response.data

        return responseData
    }).catch(error => {
        return error.response.data
    })
}

export async function getPageBySlug() {
    return await api.get("/pages").then(response => {
        const responseData = response.data

        return responseData
    }).catch(error => {
        return error.response.data
    })
}

export async function postPage(title, slug, summary) {
    return await api.post("/pages", {
        title: title,
        summary: summary,
        slug: slug
    }).then(response => {
        const responseData = response.data

        return responseData
    }).catch(error => {
        return error.response.data
    })
}

export async function putPage(currentSlug, title, slug, summary) {
    return await api.put(`/pages/${currentSlug}`, {
        title: title,
        summary: summary,
        slug: slug
    }).then(response => {
        const responseData = response.data

        return responseData
    }).catch(error => {
        return error.response.data
    })
}


export async function deletePage(slug) {
    return await api.delete(`/pages/${slug}`).then(response => {
        const responseData = response.data

        return responseData
    }).catch(error => {
        return error.response.data
    })
}

