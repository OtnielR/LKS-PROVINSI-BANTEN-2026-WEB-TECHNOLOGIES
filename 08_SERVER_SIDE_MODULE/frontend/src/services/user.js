import api from "../api/axios";

export async function loginUser(email, password) {
    return await api.post("/login", {
        email: email,
        password: password
    }).then(response => {
        const responseData = response.data

        return responseData
    }).catch(error => {
        return error.response.data
    })
}

export async function registerUser(name, email, password) {
    return await api.post("/register", {
        email: email,
        password: password,
        name: name
    }).then(response => {
        const responseData = response.data

        return responseData
    }).catch(error => {
        return error.response.data
    })
}

export async function setUserLocalStorage(data) {
    localStorage.setItem("email", data.email)
    localStorage.setItem("name", data.name)
    localStorage.setItem("token", data.token)
}

export async function removeUserLocalStorage() {
    localStorage.removeItem("email")
    localStorage.removeItem("name")
    localStorage.removeItem("token")
}