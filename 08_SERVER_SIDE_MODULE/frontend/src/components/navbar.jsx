import {useNavigate, Link} from "react-router-dom"
import {useEffect} from "react"
import { removeUserLocalStorage } from "../services/user"

export default function Navbar() {
    const navigate = useNavigate()
    const userToken = localStorage.getItem("token")
    const userName = localStorage.getItem("name")

    const handleLogout = () => {
        removeUserLocalStorage()
        navigate("/login")
    }

    useEffect(() => {
        if (!userToken) {
            navigate("/login")
            }
    }, [userToken])

    return (
        <>
    
    <nav class="navbar">
      <a href="/pages" class="navbar__brand"> 
        WelBuilder
      </a>
      <div class="navbar__actions">
        <button class="navbar__menu-toggle" type="button" aria-label="Menu">
          <span></span>
          <span></span>
          <span></span>
        </button>
        <button class="btn btn--ghost btn--sm" type="button">
          <svg width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="6.5" cy="4.5" r="2.5" stroke="currentColor" stroke-width="1.5"/>
            <path d="M1 12c0-2.485 2.462-4.5 5.5-4.5S12 9.515 12 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/>
          </svg>
          {userName}
        </button>
        <button onClick={handleLogout} class="btn btn--ghost btn--sm" type="button">Logout</button>
      </div>
    </nav>
    </>
    )
}