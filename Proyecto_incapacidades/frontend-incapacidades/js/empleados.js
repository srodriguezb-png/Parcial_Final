
const API_EMPLEADOS = "http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-empleados/public";

const contenidoEmpleados = document.getElementById("contenido-empleados");


// ========================================
// OBTENER ENCABEZADOS DE AUTENTICACIÓN
// ========================================

function obtenerEncabezados(incluirJSON = false) {

    const tokenActual = window.obtenerToken();

    if (!tokenActual) {
        throw new Error("No hay una sesión activa. Inicia sesión nuevamente.");
    }

    const encabezados = {
        "Authorization": `Bearer ${tokenActual}`
    };

    if (incluirJSON) {
        encabezados["Content-Type"] = "application/json";
    }

    return encabezados;
}


// ========================================
// 1. CARGAR LISTADO DE EMPLEADOS
// ========================================

window.cargarEmpleados = async function() {

    contenidoEmpleados.innerHTML = "<p>Cargando empleados...</p>";

    try {

        const respuesta = await fetch(`${API_EMPLEADOS}/empleados`, {
            headers: obtenerEncabezados()
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || "Error al consultar empleados");
        }

        const empleados = resultado.datos;

        let tabla = `
            <div class="encabezado-modulo">
                <h3>Listado de empleados</h3>

                <button onclick="mostrarFormularioEmpleado()">
                    Registrar empleado
                </button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombres</th>
                        <th>Apellidos</th>
                        <th>Documento</th>
                        <th>Correo</th>
                        <th>Cargo</th>
                        <th>Área</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
        `;

        if (empleados.length === 0) {

            tabla += `
                <tr>
                    <td colspan="9">No hay empleados registrados.</td>
                </tr>
            `;

        } else {

            empleados.forEach(empleado => {

                tabla += `
                    <tr>
                        <td>${empleado.id}</td>
                        <td>${empleado.nombres}</td>
                        <td>${empleado.apellidos}</td>
                        <td>${empleado.documento}</td>
                        <td>${empleado.correo}</td>
                        <td>${empleado.cargo}</td>
                        <td>${empleado.area}</td>
                        <td>${empleado.estado}</td>
                        <td>
                            <button onclick="editarEmpleado(${empleado.id})">
                                Editar
                            </button>

                            <button onclick="eliminarEmpleado(${empleado.id})">
                                Eliminar
                            </button>
                        </td>
                    </tr>
                `;

            });

        }

        tabla += `
                </tbody>
            </table>
        `;

        contenidoEmpleados.innerHTML = tabla;

    } catch (error) {

        contenidoEmpleados.innerHTML = `
            <p class="mensaje-error">${error.message}</p>
        `;

        console.error("Error al cargar empleados:", error);

    }

};


// ========================================
// 2. MOSTRAR FORMULARIO
// ========================================

function crearFormularioEmpleado(empleado = {}, modoEdicion = false) {

    contenidoEmpleados.innerHTML = `

        <h3>${modoEdicion ? "Editar empleado" : "Registrar nuevo empleado"}</h3>

        <form id="form-empleado">

            <label for="nombres">Nombres</label>
            <input type="text" id="nombres" value="${empleado.nombres || ""}" required>

            <label for="apellidos">Apellidos</label>
            <input type="text" id="apellidos" value="${empleado.apellidos || ""}" required>

            <label for="documento">Documento</label>
            <input type="text" id="documento" value="${empleado.documento || ""}" required>

            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" value="${empleado.correo || ""}" required>

            <label for="telefono">Teléfono</label>
            <input type="text" id="telefono" value="${empleado.telefono || ""}" required>

            <label for="cargo">Cargo</label>
            <input type="text" id="cargo" value="${empleado.cargo || ""}" required>

            <label for="area">Área</label>
            <input type="text" id="area" value="${empleado.area || ""}" required>

            <label for="fecha_ingreso">Fecha de ingreso</label>
            <input type="date" id="fecha_ingreso" value="${empleado.fecha_ingreso || ""}" required>

            <label for="estado">Estado</label>
            <select id="estado" required>
                <option value="activo" ${empleado.estado === "activo" || !empleado.estado ? "selected" : ""}>Activo</option>
                <option value="inactivo" ${empleado.estado === "inactivo" ? "selected" : ""}>Inactivo</option>
            </select>

            <br><br>

            <button type="submit">
                ${modoEdicion ? "Guardar cambios" : "Registrar empleado"}
            </button>

            <button type="button" onclick="cargarEmpleados()">
                Cancelar
            </button>

            <p id="mensaje-empleado"></p>

        </form>
    `;

    const formulario = document.getElementById("form-empleado");

    formulario.addEventListener("submit", function(evento) {

        if (modoEdicion) {
            actualizarEmpleado(evento, empleado.id);
        } else {
            registrarEmpleado(evento);
        }

    });

}


// ========================================
// 3. MOSTRAR FORMULARIO DE REGISTRO
// ========================================

window.mostrarFormularioEmpleado = function() {

    crearFormularioEmpleado();

};


// ========================================
// 4. REGISTRAR EMPLEADO
// ========================================

async function registrarEmpleado(evento) {

    evento.preventDefault();

    const mensaje = document.getElementById("mensaje-empleado");
    const empleado = obtenerDatosFormulario();

    mensaje.textContent = "Registrando empleado...";

    try {

        const respuesta = await fetch(`${API_EMPLEADOS}/empleados`, {

            method: "POST",

            headers: obtenerEncabezados(true),

            body: JSON.stringify(empleado)

        });

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || "No se pudo registrar el empleado");
        }

        alert("Empleado registrado correctamente");

        cargarEmpleados();

    } catch (error) {

        mensaje.textContent = error.message;
        mensaje.className = "mensaje-error";

        console.error(error);

    }

}


// ========================================
// 5. CONSULTAR EMPLEADO PARA EDITAR
// ========================================

window.editarEmpleado = async function(id) {

    try {

        const respuesta = await fetch(`${API_EMPLEADOS}/empleados/${id}`, {
            headers: obtenerEncabezados()
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || "No se encontró el empleado");
        }

        const empleado = resultado.datos;

        crearFormularioEmpleado(empleado, true);

    } catch (error) {

        alert(error.message);

        console.error("Error al consultar empleado:", error);

    }

};


// ========================================
// 6. ACTUALIZAR EMPLEADO
// ========================================

async function actualizarEmpleado(evento, id) {

    evento.preventDefault();

    const mensaje = document.getElementById("mensaje-empleado");
    const empleado = obtenerDatosFormulario();

    mensaje.textContent = "Actualizando empleado...";

    try {

        const respuesta = await fetch(`${API_EMPLEADOS}/empleados/${id}`, {

            method: "PUT",

            headers: obtenerEncabezados(true),

            body: JSON.stringify(empleado)

        });

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || "No se pudo actualizar el empleado");
        }

        alert("Empleado actualizado correctamente");

        cargarEmpleados();

    } catch (error) {

        mensaje.textContent = error.message;
        mensaje.className = "mensaje-error";

        console.error("Error al actualizar empleado:", error);

    }

}


// ========================================
// 7. OBTENER DATOS DEL FORMULARIO
// ========================================

function obtenerDatosFormulario() {

    return {

        nombres: document.getElementById("nombres").value.trim(),

        apellidos: document.getElementById("apellidos").value.trim(),

        documento: document.getElementById("documento").value.trim(),

        correo: document.getElementById("correo").value.trim(),

        telefono: document.getElementById("telefono").value.trim(),

        cargo: document.getElementById("cargo").value.trim(),

        area: document.getElementById("area").value.trim(),

        fecha_ingreso: document.getElementById("fecha_ingreso").value,

        estado: document.getElementById("estado").value

    };

}


// ========================================
// 8. ELIMINAR EMPLEADO
// ========================================

window.eliminarEmpleado = async function(id) {

    const confirmar = confirm(
        "¿Estás seguro de que deseas eliminar este empleado?"
    );

    if (!confirmar) {
        return;
    }

    try {

        const respuesta = await fetch(`${API_EMPLEADOS}/empleados/${id}`, {

            method: "DELETE",

            headers: obtenerEncabezados()

        });

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || "No se pudo eliminar el empleado");
        }

        alert("Empleado eliminado correctamente");

        cargarEmpleados();

    } catch (error) {

        alert(error.message);

        console.error("Error al eliminar empleado:", error);

    }

};
