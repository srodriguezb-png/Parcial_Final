
const API_SEGUIMIENTO = "http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-seguimiento/public";

const CONTENEDOR_SEGUIMIENTO = document.getElementById("contenido-seguimiento");

// LISTAR SEGUIMIENTOS
window.cargarSeguimiento = async function () {
    try {
        const respuesta = await fetch(`${API_SEGUIMIENTO}/seguimientos`);
        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || "Error al consultar seguimientos");
        }

        const seguimientos = resultado.datos || resultado;

        CONTENEDOR_SEGUIMIENTO.innerHTML = `
            <h3>Listado de seguimientos</h3>

            <button onclick="mostrarFormularioSeguimiento()">
                Registrar seguimiento
            </button>

            <br><br>

            <table border="1" cellpadding="8" cellspacing="0" width="100%">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ID incapacidad</th>
                        <th>Fecha</th>
                        <th>Comentario</th>
                        <th>Estado</th>
                        <th>Responsable</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    ${seguimientos.map(s => `
                        <tr>
                            <td>${s.id}</td>
                            <td>${s.incapacidad_id}</td>
                            <td>${s.fecha}</td>
                            <td>${s.comentario}</td>
                            <td>${s.estado}</td>
                            <td>${s.usuario_responsable}</td>
                            <td>
                                <button onclick="editarSeguimiento(${s.id})">
                                    Editar
                                </button>

                                <button onclick="eliminarSeguimiento(${s.id})">
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                    `).join("")}
                </tbody>
            </table>
        `;

    } catch (error) {
        CONTENEDOR_SEGUIMIENTO.innerHTML =
            `<p>Error al cargar seguimientos: ${error.message}</p>`;
    }
};


// MOSTRAR FORMULARIO
window.mostrarFormularioSeguimiento = function (seguimiento = null) {
    const editando = seguimiento !== null;

    CONTENEDOR_SEGUIMIENTO.innerHTML = `
        <h3>${editando ? "Editar seguimiento" : "Registrar seguimiento"}</h3>

        <form id="form-seguimiento">

            <label>ID de la incapacidad:</label>
            <input
                type="number"
                id="incapacidad_id"
                min="1"
                required
                value="${seguimiento ? seguimiento.incapacidad_id : ""}"
            >

            <br><br>

            <label>Fecha:</label>
            <input
                type="date"
                id="fecha"
                required
                value="${seguimiento ? seguimiento.fecha : new Date().toISOString().split("T")[0]}"
            >

            <br><br>

            <label>Comentario:</label>
            <textarea
                id="comentario"
                required
            >${seguimiento ? seguimiento.comentario : ""}</textarea>

            <br><br>

            <label>Estado:</label>
            <select id="estado" required>
                <option value="">Seleccione un estado</option>
                <option value="registrada">Registrada</option>
                <option value="en_revision">En revisión</option>
                <option value="aprobada">Aprobada</option>
                <option value="rechazada">Rechazada</option>
                <option value="finalizada">Finalizada</option>
            </select>

            <br><br>

            <label>Usuario responsable:</label>
            <input
                type="text"
                id="usuario_responsable"
                required
                value="${seguimiento ? seguimiento.usuario_responsable : ""}"
            >

            <br><br>

            <button type="submit">
                ${editando ? "Guardar cambios" : "Registrar"}
            </button>

            <button type="button" onclick="cargarSeguimiento()">
                Cancelar
            </button>

        </form>
    `;

    if (editando) {
        document.getElementById("estado").value = seguimiento.estado;
    }

    document.getElementById("form-seguimiento").addEventListener(
        "submit",
        function (evento) {
            guardarSeguimiento(evento, seguimiento ? seguimiento.id : null);
        }
    );
};


// REGISTRAR O ACTUALIZAR
async function guardarSeguimiento(evento, id = null) {
    evento.preventDefault();

    const datos = {
        incapacidad_id: parseInt(document.getElementById("incapacidad_id").value),
        fecha: document.getElementById("fecha").value,
        comentario: document.getElementById("comentario").value.trim(),
        estado: document.getElementById("estado").value,
        usuario_responsable: document.getElementById("usuario_responsable").value.trim()
    };

    try {
        const respuesta = await fetch(
            id
                ? `${API_SEGUIMIENTO}/seguimientos/${id}`
                : `${API_SEGUIMIENTO}/seguimientos`,
            {
                method: id ? "PUT" : "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(datos)
            }
        );

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || "No se pudo guardar el seguimiento");
        }

        alert(resultado.mensaje || "Seguimiento guardado correctamente");

        window.cargarSeguimiento();

    } catch (error) {
        alert("Error: " + error.message);
    }
}


// EDITAR SEGUIMIENTO
window.editarSeguimiento = async function (id) {
    try {
        const respuesta = await fetch(`${API_SEGUIMIENTO}/seguimientos/${id}`);
        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || "No se pudo consultar el seguimiento");
        }

        const seguimiento = resultado.datos || resultado;

        window.mostrarFormularioSeguimiento(seguimiento);

    } catch (error) {
        alert("Error: " + error.message);
    }
};


// ELIMINAR SEGUIMIENTO
window.eliminarSeguimiento = async function (id) {
    if (!confirm("¿Estás seguro de eliminar este seguimiento?")) {
        return;
    }

    try {
        const respuesta = await fetch(`${API_SEGUIMIENTO}/seguimientos/${id}`, {
            method: "DELETE"
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || "No se pudo eliminar el seguimiento");
        }

        alert(resultado.mensaje || "Seguimiento eliminado correctamente");

        window.cargarSeguimiento();

    } catch (error) {
        alert("Error: " + error.message);
    }
};
