const canvas = document.getElementById("canvas")
const container = document.getElementById("container")
const backgroundImage = document.getElementById("background-image")
const nodeForm = document.getElementById("form-node")
const nodeFormInput = document.getElementById("form-input-name")
const nodeLayer = document.getElementById("node-layer")
const svgLayer = document.getElementById("svg-layer")
const connectForm = document.getElementById("form-connect")
const connectFormInputDistance = document.getElementById("form-input-distance")
const currentModeLabel = document.getElementById("current-mode-label")
const connectModeSvg = document.getElementById("connect-mode-svg")
const connectModeButton = document.getElementById("connect-mode-button")
const deleteModeSvg = document.getElementById("delete-mode-svg")
const deleteModeButton = document.getElementById("delete-mode-button")
const findPathModeSvg = document.getElementById("find-path-mode-svg")
const findPathModeButton = document.getElementById("find-path-mode-button")

let allRoutes = []
let fastestPath = null
let currentCursorCoordinate = {x: 0, y: 0}
let savedNode = JSON.parse(localStorage.getItem("nodes")) || []
let savedConnections = JSON.parse(localStorage.getItem("connections")) || []
let isDragging = false
let isDraggingNode = false
let draggableNode = null
let posX = 0
let posY = 0
let zoom = 1
let connectNodeStart = null
let connectNodeEnd = null
let isFindPathMode = false
let isConnectMode = false
let isDeleteMode = false
let isConnectFormVisible = false
let isRenderFastestPath = false

function closeForm () {
    nodeForm.style.visibility = "hidden"
    nodeFormInput.value = ""

    connectForm.style.visibility = "hidden"
    connectFormInputDistance.value = ""

    isConnectFormVisible = false

    connectNodeStart = null
    connectNodeEnd = null

    const nodeElements = document.querySelectorAll(".node")
    const lineElements = document.querySelectorAll("#svg-layer line")


    nodeElements.forEach((nodeEl) => {
        nodeEl.style.borderColor = "#000"
        nodeEl.style.color = "#000"
    })

    lineElements.forEach((lineEl) => {
        lineEl.setAttribute("stroke", "#000")
    })



    isFindPathMode = false
    isConnectMode = false
    isDeleteMode = false

    disabledButton()
}

function disabledButton() {
        currentModeLabel.textContent = ""
        connectModeButton.style.cursor = "not-allowed";
        connectModeButton.style.color = "gray";
        connectModeButton.disabled = true;
        deleteModeButton.style.color = "gray";
        deleteModeButton.style.cursor = "not-allowed";
        deleteModeButton.disabled = true;
        findPathModeButton.style.color = "gray";
        findPathModeButton.style.cursor = "not-allowed";
        findPathModeButton.disabled = true;
    }

function ableButton() {

        connectModeButton.style.color = "black";
        connectModeButton.style.cursor = "pointer"
        connectModeButton.disabled = false;
        deleteModeButton.style.color = "black";
        deleteModeButton.style.cursor = "pointer";
        deleteModeButton.disabled = false;
        findPathModeButton.style.color = "black";
        findPathModeButton.style.cursor = "pointer";
        findPathModeButton.disabled = false;
    }

function connectNode(node) {
    console.log("Connect")

    if (connectNodeStart) {
        if (connectNodeStart.name == node.name) {
            connectNodeStart = null
            
            const pinEl = document.getElementById(`node-${node.name}`)
            console.log(pinEl)
            pinEl.style.borderColor = "#000"
            pinEl.style.color = "#000"

            disabledButton()
        }

        console.log("Connect Mode:", isConnectMode)

        connectNodeEnd = node   

        if (isConnectMode) {

            const pinEl = document.getElementById(`node-${node.name}`)
            pinEl.style.borderColor = "#0AF"
            pinEl.style.color = "#0AF"
            
            const formCoordX = (connectNodeStart.x + connectNodeEnd.x) / 2
            const formCoordY = (connectNodeStart.y + connectNodeEnd.y) / 2
                    
            connectForm.style.visibility = "visible"
            connectForm.style.left = `${formCoordX}%`
            connectForm.style.top = `${formCoordY}%`

            connectForm.style.transform = "translate(-50%, -50%)"
            isConnectFormVisible = true        
        } else if (isFindPathMode) {
        
            const pinEl = document.getElementById(`node-${node.name}`)
            pinEl.style.borderColor = "#0AF"
            pinEl.style.color = "#0AF"

            const fromValue = connectNodeStart.name
            const toValue = connectNodeEnd.name

            const queue = [{
                currentLocation: fromValue,
                path: [],
                distance: 0,
                visited: [fromValue]
            }]

            while (queue.length !== 0) {
                const {currentLocation, path, distance, visited} = queue.shift()

                if (currentLocation == toValue) {
                    allRoutes.push({path: path, distance: distance})
                    continue
                }

                const neighbor = savedConnections.filter(conn => conn.from.name == currentLocation)

                neighbor.forEach(conn => {
                    if (!visited.includes(conn.to.name)) {
                        queue.push({
                            currentLocation: conn.to.name,
                            path: [...path, conn],
                            distance: Number(distance) + Number(conn.distance),
                            visited: [...visited, conn.to.name]
                        })
                    } 
                })
            }

            if (allRoutes.length > 0) {
                fastestPath = allRoutes.sort((a, b) => a.distance - b.distance)[0]
                console.log(fastestPath)

                renderFastestPath(fastestPath)
            } else {
                closeForm()
                alert("Route not found")
            }

        }

    } else {
        connectNodeStart = node
        const pinEl = document.getElementById(`node-${node.name}`)
        pinEl.style.borderColor = "#0AF"
        pinEl.style.color = "#0AF"

        ableButton()

    }
}

function renderFastestPath(fastestPath) {
    isRenderFastestPath = true
    
    fastestPath.path.forEach((path) => {
        const line1 = document.getElementById(`${path.from.name}-${path.to.name}`)
        const line2 = document.getElementById(`${path.to.name}-${path.from.name}`)
        const nodeElement1 = document.getElementById(`node-${path.from.name}`)
        const nodeElement2 = document.getElementById(`node-${path.to.name}`)

        line1.setAttribute("stroke", "#0AF")
        line2.setAttribute("stroke", "#0AF")
        
        nodeElement1.style.borderColor = "#0AF"
        nodeElement1.style.color = "#0AF"
        nodeElement2.style.borderColor = "#0AF"
        nodeElement2.style.color = "#0AF"
    })
}

function findPathMode() {
    if (connectNodeStart) {
        isFindPathMode = true
        currentModeLabel.textContent = "Choose Target Node"
        findPathModeButton.style.color = "black";
        findPathModeButton.style.cursor = "pointer"
        findPathModeButton.disabled = false


    }

}

function connectMode() {
    if (connectNodeStart) {
        isConnectMode = true
        currentModeLabel.textContent = "Choose Target Node"
        connectModeButton.style.color = "black";
        connectModeButton.style.cursor = "pointer"
        connectModeButton.disabled = false
    }
}

function deleteMode() {
    if (connectNodeStart) {
        
        const currentNodes = savedNode.filter(node => node.name !== connectNodeStart.name)

        let currentConnections = savedConnections.filter(conn => conn.from.name !== connectNodeStart.name)
        let filteredConnections = currentConnections.filter(conn => conn.to.name !== connectNodeStart.name)

        console.log(connectNodeStart)
        console.log(filteredConnections)

        localStorage.setItem("nodes", JSON.stringify(currentNodes))
        localStorage.setItem("connections", JSON.stringify(filteredConnections))

        savedNode = [...currentNodes]
        savedConnections = [...filteredConnections]
        connectNodeStart = null

        disabledButton()

        renderAllNode()
        renderAllConnections()
    }
}

function clearNode() {
    savedNode = []
    savedConnections = []

    localStorage.setItem("nodes", JSON.stringify([]))
    localStorage.setItem("connections", JSON.stringify([]))

    connectNodeStart = null
    connectNodeEnd = null

    renderAllConnections()
    renderAllNode()
    closeForm()
}

function renderNode(node) {
    const nodeEl = document.createElement("div")
    nodeEl.classList.add("node")
    nodeEl.id = `node-${node.name}`
    nodeEl.style.position = "absolute"
    nodeEl.style.left = `${node.x}%`
    nodeEl.style.top = `${node.y}%`
    nodeEl.style.transform = "translate(-50%, -50%)"
    nodeEl.textContent = node.name

    nodeEl.addEventListener("mousedown", (e) => {
        isDraggingNode = true
        draggableNode = nodeEl
    })

    nodeEl.addEventListener("mouseup", (e) => {
        const posX = parseFloat(nodeEl.style.left.split("%")[0])
        const posY = parseFloat(nodeEl.style.top.split("%")[0])
        const nodeName = node.name

        let differenceX = Math.abs(node.x - posX)
        let differenceY = Math.abs(node.y - posY)
        console.log(differenceX, differenceY)

        if (differenceX <= .5 && differenceY <= .5) {
            connectNode(node)
            return
        }

        const currentNodes = savedNode.map((node) => {
            if (nodeName == node.name) {
                node.x = posX
                node.y = posY
            }

            return node
        })

        const currentConnections = savedConnections.map((conn) => {
            if (conn.from.name === nodeName) {
                conn.from.x = posX
                conn.from.y = posY
            } else if (conn.to.name === nodeName){
                conn.to.x = posX
                conn.to.y = posY
            }

            return conn
        })

        localStorage.setItem("nodes", JSON.stringify(currentNodes))
        localStorage.setItem("connections", JSON.stringify(currentConnections))
        savedNode = [...currentNodes]
        savedConnections = [...currentConnections]

        renderAllNode()
        renderAllConnections()
        closeForm()
    })

    nodeLayer.appendChild(nodeEl)


}

function renderAllNode() {
    nodeLayer.innerHTML = ""

    savedNode.forEach(renderNode)
}

function renderAllConnections() {
    svgLayer.innerHTML = ""

    savedConnections.forEach(conn => {
        const node1 = conn.from
        const node2 = conn.to

        console.log(node1, node2)

        if (node1 && node2) {
            const line = document.createElementNS("http://www.w3.org/2000/svg", "line")
            line.id = `${node1.name}-${node2.name}`
            line.setAttribute("x1", `${node1.x}%`)
            line.setAttribute("y1", `${node1.y}%`)
            line.setAttribute("x2", `${node2.x}%`)
            line.setAttribute("y2", `${node2.y}%`)
            line.setAttribute("stroke", "black")
            line.setAttribute("stroke-width", 2)

            svgLayer.appendChild(line)

            const midX = (node1.x + node2.x) / 2 - 2
            const midY = (node1.y + node2.y) / 2 - 2

            const text = document.createElementNS("http://www.w3.org/2000/svg", "text")
            text.setAttribute("x", `${midX}%`)
            text.setAttribute("y", `${midY}%`)
            text.setAttribute("fill", "black")
            text.style.fontSize = "12px"
            text.textContent = conn.distance

            svgLayer.appendChild(text)
        }
    })
    
}

function downloadImage() {
    console.log("Download")
    const ctx = canvas.getContext("2d")

    const backgroundNaturalWidth = backgroundImage.naturalWidth
    const backgroundNaturalHeight = backgroundImage.naturalHeight

    console.log(ctx)
    
    canvas.width = backgroundNaturalWidth
    canvas.height = backgroundNaturalHeight

    ctx.drawImage(backgroundImage, 0, 0, backgroundNaturalWidth, backgroundNaturalHeight)
    
    savedNode.forEach(node => {
        const nodeX = node.x / 100 * backgroundNaturalWidth
        const nodeY = node.y / 100 * backgroundNaturalHeight

        ctx.arc(nodeX, nodeY, 15, 0, Math.PI * 2)
        ctx.fillStyle = "red"
        ctx.stroke()

        const nodeLabel = node.name || ""

        if (nodeLabel) {
            ctx.font = "bold 12px Arial"
        
            ctx.fillText(nodeLabel, nodeX - 5, nodeY + 7)
        }
    })


    console.log(ctx)
    console.log(canvas)

    const link = document.createElement("a")
    link.download = "result.png"
    link.href = ctx.canvas.toDataURL()
    link.click()
}

function syncTransform () {
    container.style.setProperty("--x", `${posX}px`)
    container.style.setProperty("--y", `${posY}px`)
    container.style.setProperty("--zoom", zoom)
}

container.addEventListener("dblclick", (e) => {
    e.stopPropagation()

    if (e.target.className == "node") {
        return
    }

    if (isConnectFormVisible) {
        return
    }

    const rect = container.getBoundingClientRect()

    const clientX = e.clientX - rect.left
    const clientY = e.clientY - rect.top

    currentCursorCoordinate.x =  clientX / rect.width * 100
    currentCursorCoordinate.y = clientY / rect.height * 100

    nodeForm.style.visibility = "visible"
    nodeForm.style.left = `${currentCursorCoordinate.x}%`
    nodeForm.style.top = `${currentCursorCoordinate.y}%`

    nodeForm.style.transform = "translate(-50%, -50%)"
})

nodeForm.addEventListener("submit", (e) => {
    e.preventDefault()

    const name = nodeFormInput.value

    const isNodeExist = savedNode.find(node => node.name === name)

    if (isNodeExist) {
        alert("Nodes already exist")
        return
    }

    const node = {
        id: Date.now(),
        x: currentCursorCoordinate.x,
        y: currentCursorCoordinate.y,
        name: name
    }

    savedNode.push(node)

    localStorage.setItem("nodes", JSON.stringify(savedNode))

    renderNode(node)
    closeForm()
})

connectForm.addEventListener("submit", (e) => {
    e.preventDefault()

    const distanceValue = connectFormInputDistance.value

    const connection = {
        from: connectNodeStart,
        to: connectNodeEnd,
        distance: distanceValue
    }


    const reversedConnection = {
        from: connectNodeEnd,
        to: connectNodeStart,
        distance: distanceValue
    }

    savedConnections.push(connection)
    savedConnections.push(reversedConnection)

    localStorage.setItem("connections", JSON.stringify(savedConnections))
    renderAllConnections()

    closeForm()
})

window.addEventListener("keydown", (e) => {
    if (e.ctrlKey && (e.key === "-" || e.key === "+" || e.key === "=")) {
        e.preventDefault()
        
        let delta = 1

        if (e.key === "-") {
            delta = 0.9
        } else {
            delta = 1.1
        }

        zoom *= delta

        syncTransform()
    }
})

window.addEventListener("wheel", (e) => {
    if (e.ctrlKey) {
        e.preventDefault()

        const delta = e.deltaY > 0 ? 0.9 : 1.1
        zoom *= delta

        syncTransform()
    }

}, {passive: false})

window.addEventListener("mousedown", (e) => {
    if (e.button == 0) {
        isDragging = true
    }
})

window.addEventListener("mouseup", (e) => {
    isDragging = false
})

window.addEventListener("mousemove", (e) => {
    if (!isDragging) return

    if (isDraggingNode) {
        const rect = container.getBoundingClientRect()

        const clientX = e.clientX - rect.left
        const clientY = e.clientY - rect.top

        currentNodeCoordinateX =  clientX / rect.width * 100
        currentNodeCoordinateY = clientY / rect.height * 100
        
        draggableNode.style.left = `${currentNodeCoordinateX}%`
        draggableNode.style.top = `${currentNodeCoordinateY}%`

        return
    }

    posX += e.movementX
    posY += e.movementY

    syncTransform()
})

renderAllNode()
renderAllConnections()
disabledButton()
