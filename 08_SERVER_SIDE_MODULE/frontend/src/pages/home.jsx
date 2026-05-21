import {useState, useRef, useEffect} from "react"
import Navbar from "../components/navbar"
import { deletePage, getPages, postPage, putPage } from "../services/page"
export default function Home() {
    window.document.title = "Pages"

    const [isModalOpen, setIsModalOpen] = useState(false)
    const [isUpdateModalOpen, setIsUpdateModalOpen] = useState(false)
    const [isPageModalOpen, setIsPageModalOpen] = useState(false)
    const [pages, setPages] = useState([])
    const titleRef = useRef()
    const slugRef = useRef()
    const summaryRef = useRef()
    const titleRef2 = useRef()
    const slugRef2 = useRef()
    const summaryRef2 = useRef()
    const [selectedPageSlug, setSelectedPageSlug] = useState()
    const [handleShortcut, setHandleShortcut] = useState(false) 

    const handleUpdateModal = (page) => {
        setIsUpdateModalOpen(!isUpdateModalOpen)
        setSelectedPageSlug(page.slug)

        titleRef2.current.value = page.title
        slugRef2.current.value = page.slug
        summaryRef2.current.value = page.summary
    }
    const handlePageModal = () => setIsPageModalOpen(!isPageModalOpen)
    const handleDeleteModal = (slug) => {
        setSelectedPageSlug(slug)
        setIsModalOpen(!isModalOpen)
    }

    function onChangeSlug ()  {
        console.log(titleRef.current.value)
        slugRef.current.value = (titleRef.current.value).split(" ").join("-").toLowerCase()
    }

    function onChangeSlug2 ()  {
        console.log(titleRef2.current.value)
        slugRef2.current.value = (titleRef2.current.value).split(" ").join("-").toLowerCase()
    }


    async function onSubmitPage() {
        const title = titleRef.current.value
        const slug = slugRef.current.value
        const summary = summaryRef.current.value

        const response = await postPage(title, slug, summary) 

        console.log(response)

        if (response.status == "success") {
            fetchData()
            handlePageModal()
        }
    }

    async function onEditPage() {
        const title = titleRef2.current.value
        const slug = slugRef2.current.value
        const summary = summaryRef2.current.value

        const response = await putPage(selectedPageSlug, title, slug, summary) 

        console.log(response)

        if (response.status == "success") {
            fetchData()
            handleUpdateModal()
        }
    }

    async function onDeletePage() {
        const response = await deletePage(selectedPageSlug) 

        if (response.status == "success") {
            fetchData()
            handleDeleteModal()
        }
    }


    async function fetchData() {
        const pagesResponse = await getPages()

        if (pagesResponse.status == "success") {
            setPages(pagesResponse.data.pages)
        }
    }

    useEffect(() => {
        fetchData()
    }, [])

    return (
        <>
  <div class="app-layout">

    <Navbar />

    <main class="app-main">
      <div class="page-container">

        <div class="page-header">
          <div class="page-header__left">
            <h1 class="page-title">My Pages</h1>
            <p class="page-subtitle">{pages.length ?? "0"} pages · manage your web content</p>
          </div>
          <div>
            <button onClick={handlePageModal} class="btn btn--primary" type="button">
              <svg width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M6.5 1v11M1 6.5h11" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/>
              </svg>
              New Page
              <span class="kbd">Alt+N</span>
            </button>
          </div>
        </div>
        {pages ? 

        <div class="pages-grid">
            {pages.map((page, i) => (
          <div class="page-item">
            <div class="page-item__info">
              <span class="page-item__title">
                <a href="builder.html">{page.title}</a>
                <span class="page-item__title-arrow">→</span>
              </span>
              <div class="page-item__meta">
                <span class="page-item__slug">/{page.slug}</span>
                <span class="page-item__summary">{page.summary}</span>
              </div>
            </div>
            <div class="page-item__actions">
              <a href={`pages/${page.slug}/builder`} class="btn btn--ghost btn--sm">
                Build
              </a>
              <button onClick={() => handleUpdateModal(page) } class="btn btn--ghost btn--sm" type="button">
                Edit
              </button>
              <button onClick={() => handleDeleteModal(page.slug)} class="btn btn--danger btn--sm" type="button">
                Delete
              </button>
            </div>
          </div>
            )) }

        </div> 
        : null}
      </div>
    </main>

  </div>


  <div class={`modal-backdrop ${isPageModalOpen ? "" : "hidden"}`}>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-create-title">

      <div class="modal__header">
        <h2 class="modal__title" id="modal-create-title">New Page</h2>
        <button onClick={handlePageModal} class="modal__close" type="button" aria-label="Close">✕</button>
      </div>

      <div class="modal__body">

        <div class="form-group">
          <label class="form-label" for="new-title">Title</label>
          <input
            class="form-input"
            type="text"
            id="new-title"
            name="title"
            placeholder="e.g. Homepage"
            onChange={onChangeSlug}
            ref={titleRef}
          />
        </div>

        <div class="form-group">
          <label class="form-label" for="new-slug">Slug</label>
          <input
            class="form-input"
            type="text"
            id="new-slug"
            name="slug"
            placeholder="e.g. homepage"
            disabled
            ref={slugRef}
          />
          <span class="form-hint">Auto-generated from title. Lowercase, no spaces.</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="new-summary">Summary <span class="form-hint">(optional)</span></label>
          <textarea
            class="form-input"
            id="new-summary"
            name="summary"
            placeholder="Brief description of this page…"
            ref={summaryRef}
          ></textarea>
        </div>

      </div>

      <div class="modal__footer">
        <button class="btn btn--ghost" type="button" onClick={handlePageModal}>Cancel</button>
        <button class="btn btn--primary" type="button" onClick={onSubmitPage}>Save Page</button>
      </div>

    </div>
  </div>


  <div class={`modal-backdrop ${isUpdateModalOpen ? "" : "hidden"}`}>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-create-title">

      <div class="modal__header">
        <h2 class="modal__title" id="modal-create-title">Edit Page</h2>
        <button onClick={handleUpdateModal} class="modal__close" type="button" aria-label="Close">✕</button>
      </div>

      <div class="modal__body">

        <div class="form-group">
          <label class="form-label" for="new-title">Title</label>
          <input
            class="form-input"
            type="text"
            id="new-title"
            name="title"
            placeholder="e.g. Homepage"
            onChange={onChangeSlug2}
            ref={titleRef2}
          />
        </div>

        <div class="form-group">
          <label class="form-label" for="new-slug">Slug</label>
          <input
            class="form-input"
            type="text"
            id="new-slug"
            name="slug"
            placeholder="e.g. homepage"
            disabled
            ref={slugRef2}
          />
          <span class="form-hint">Auto-generated from title. Lowercase, no spaces.</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="new-summary">Summary <span class="form-hint">(optional)</span></label>
          <textarea
            class="form-input"
            id="new-summary"
            name="summary"
            placeholder="Brief description of this page…"
            ref={summaryRef2}
          ></textarea>
        </div>

      </div>

      <div class="modal__footer">
        <button class="btn btn--ghost" type="button" onClick={handleUpdateModal}>Cancel</button>
        <button class="btn btn--primary" type="button" onClick={onEditPage}>Save Page</button>
      </div>

    </div>
  </div>


{isModalOpen ? 
  <div class="modal-backdrop">
    <div class="modal confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-delete-title">

      <div class="modal__header">
        <h2 class="modal__title" id="modal-delete-title">Delete Page</h2>
        <button class="modal__close" type="button" aria-label="Close" onClick={handleDeleteModal} >✕</button>
      </div>

      <div class="modal__body">
        <div class="confirm-dialog__icon">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M11 4v7" stroke="#c0392b" stroke-width="2" stroke-linecap="square"/>
            <circle cx="11" cy="16" r="1" fill="#c0392b"/>
            <path d="M3 19L11 3l8 16H3z" stroke="#c0392b" stroke-width="2" stroke-linejoin="round"/>
          </svg>
        </div>
        <p class="confirm-dialog__text">
          Are you sure you want to delete <strong>"Homepage"</strong>?<br />
          This action cannot be undone.
        </p>
      </div>

      <div class="modal__footer">
        <button class="btn btn--ghost" type="button" onClick={handleDeleteModal}>Cancel</button>
        <button class="btn btn--danger" type="button" onClick={onDeletePage}>Ok, Delete</button>
      </div>

    </div>
  </div>
  : null}
        </>
    )
}