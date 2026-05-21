import {useNavigate, Link} from "react-router-dom"
import {useEffect} from "react"

export default function AuthProtectedRoute({children}) {
    const navigate = useNavigate()
    const userToken = localStorage.getItem("token")

    useEffect(() => {
        if (userToken) {
            navigate("/pages")
            }
    }, [userToken])

    return children
}