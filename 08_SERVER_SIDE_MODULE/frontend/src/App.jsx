import {BrowserRouter, Routes, Route} from "react-router-dom"
import Home from "./pages/home"
import "./app.css"
import Login from "./pages/login"
import AuthProtectedRoute from "./components/auth-protected-route"
import Register from "./pages/register"
import Builder from "./pages/builder"

function App() {

  window.document.title = "WelBuilder"

  return (
    <>
      <BrowserRouter>
        <Routes>
          <Route path="/pages" element={<Home />}></Route>
          <Route path="/login" element={<AuthProtectedRoute> <Login /></AuthProtectedRoute>}></Route>
          <Route path="/register" element={<AuthProtectedRoute> <Register /></AuthProtectedRoute>}></Route>
          <Route path="/pages/:slug/builder" element={<Builder />}></Route>

        </Routes>
      </BrowserRouter>
    </>
  )
}

export default App
