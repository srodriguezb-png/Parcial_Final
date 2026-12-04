
(function () {

    // ========================================
    // CONFIGURACIÓN DE LAS API
    // ========================================

    const API_INCAPACIDADES = "http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-incapacidades/public";

    const API_EMPLEADOS_INCAPACIDADES = "http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-empleados/public";

    const contenidoIncapacidades = document.getElementById("contenido-incapacidades");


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
    // 1. CARGAR LISTADO DE INCAPACIDADES
    // ========================================

    window.cargarIncapacidades = async function () {

        contenidoIncapacidades.innerHTML = "<p>Cargando incapacidades...</p>";

        try {

            const respuesta = await fetch(`${API_INCAPACIDADES}/incapacidades`, {
                headers: obtenerEncabezados()
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(resultado.error || "Error al consultar incapacidades");
            }

            const incapacidades = resultado.datos;

            let tabla = `
                <div class="encabezado-modulo">

                    <h3>Listado de incapacidades</h3>

                    <button onclick="mostrarFormularioIncapacidad()">
                        Registrar incapacidad
                    </button>

                </div>

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Empleado</th>
                            <th>Fecha inicio</th>
                            <th>Fecha fin</th>
                            <th>Tipo</th>
                            <th>Días</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
            `;

            if (incapacidades.length === 0) {

                tabla += `
                    <tr>
                        <td colspan="8">
                            No hay incapacidades registradas.
                        </td>
                    </tr>
                `;

            } else {

                incapacidades.forEach(incapacidad => {

                    tabla += `
                        <tr>

                            <td>${incapacidad.id}</td>
                            <td>${incapacidad.empleado_id}</td>
                            <td>${incapacidad.fecha_inicio}</td>
                            <td>${incapacidad.fecha_fin}</td>
                            <td>${incapacidad.tipo}</td>
                            <td>${incapacidad.dias_incapacidad}</td>
                            <td>${incapacidad.estado}</td>

                            <td>

                                <button onclick="editarIncapacidad(${incapacidad.id})">
                                    Editar
                                </button>

                                <button onclick="eliminarIncapacidad(${incapacidad.id})">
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

            contenidoIncapacidades.innerHTML = tabla;

        } catch (error) {

            contenidoIncapacidades.innerHTML = `
                <p class="mensaje-error">${error.message}</p>
            `;

            console.error("Error al cargar incapacidades:", error);

        }

    };


    // ========================================
    // 2. MOSTRAR FORMULARIO DE REGISTRO
    // ========================================

    window.mostrarFormularioIncapacidad = async function () {

        try {

            const respuesta = await fetch(`${API_EMPLEADOS_INCAPACIDADES}/empleados`, {
                headers: obtenerEncabezados()
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(resultado.error || "No se pudieron consultar los empleados");
            }

            const empleados = resultado.datos;

            let opcionesEmpleados = "";

            empleados.forEach(empleado => {

                opcionesEmpleados += `
                    <option value="${empleado.id}">
                        ${empleado.nombres} ${empleado.apellidos} - ${empleado.documento}
                    </option>
                `;

            });

            contenidoIncapacidades.innerHTML = `

                <h3>Registrar nueva incapacidad</h3>

                <form id="form-incapacidad">

                    <label>Empleado</label>

                    <select id="empleado_id" required>
                        <option value="">Seleccione un empleado</option>
                        ${opcionesEmpleados}
                    </select>

                    <label>Fecha de inicio</label>
                    <input type="date" id="fecha_inicio" required>

                    <label>Fecha de finalización</label>
                    <input type="date" id="fecha_fin" required>

                    <label>Tipo de incapacidad</label>

                    <select id="tipo" required>
                        <option value="">Seleccione el tipo</option>
                        <option value="enfermedad_general">Enfermedad general</option>
                        <option value="accidente_laboral">Accidente laboral</option>
                        <option value="licencia_medica">Licencia médica</option>
                        <option value="incapacidad_temporal">Incapacidad temporal</option>
                    </select>

                    <label>Diagnóstico general</label>
                    <input type="text" id="diagnostico_general" required>

                    <label>Entidad médica</label>
                    <input type="text" id="entidad_medica" required>

                    <label>Observaciones</label>
                    <textarea id="observaciones"></textarea>

                    <label>Días de incapacidad</label>
                    <input type="number" id="dias_incapacidad" min="1" required>

                    <label>Estado</label>

                    <select id="estado" required>
                        <option value="registrada">Registrada</option>
                        <option value="en_revision">En revisión</option>
                        <option value="aprobada">Aprobada</option>
                        <option value="rechazada">Rechazada</option>
                        <option value="finalizada">Finalizada</option>
                    </select>

                    <br><br>

                    <button type="submit">
                        Registrar incapacidad
                    </button>

                    <button type="button" onclick="cargarIncapacidades()">
                        Cancelar
                    </button>

                    <p id="mensaje-incapacidad"></p>

                </form>

            `;

            document.getElementById("form-incapacidad")
                .addEventListener("submit", registrarIncapacidad);

        } catch (error) {

            alert(error.message);
            console.error("Error al mostrar formulario:", error);

        }

    };


    // ========================================
    // 3. EDITAR INCAPACIDAD
    // ========================================

    window.editarIncapacidad = async function (id) {

        try {

            // Consultar incapacidad
            const respuestaIncapacidad = await fetch(
                `${API_INCAPACIDADES}/incapacidades/${id}`,
                {
                    headers: obtenerEncabezados()
                }
            );

            const resultadoIncapacidad = await respuestaIncapacidad.json();

            if (!respuestaIncapacidad.ok) {
                throw new Error(resultadoIncapacidad.error || "No se pudo consultar la incapacidad");
            }

            const incapacidad = resultadoIncapacidad.datos;


            // Consultar empleados
            const respuestaEmpleados = await fetch(
                `${API_EMPLEADOS_INCAPACIDADES}/empleados`,
                {
                    headers: obtenerEncabezados()
                }
            );

            const resultadoEmpleados = await respuestaEmpleados.json();

            if (!respuestaEmpleados.ok) {
                throw new Error(resultadoEmpleados.error || "No se pudieron consultar los empleados");
            }

            const empleados = resultadoEmpleados.datos;


            // Construir opciones de empleados
            let opcionesEmpleados = "";

            empleados.forEach(empleado => {

                const seleccionado =
                    Number(empleado.id) === Number(incapacidad.empleado_id)
                    ? "selected"
                    : "";

                opcionesEmpleados += `
                    <option value="${empleado.id}" ${seleccionado}>
                        ${empleado.nombres} ${empleado.apellidos} - ${empleado.documento}
                    </option>
                `;

            });


            // Mostrar formulario de edición
            contenidoIncapacidades.innerHTML = `

                <h3>Editar incapacidad #${incapacidad.id}</h3>

                <form id="form-editar-incapacidad">

                    <label>Empleado</label>

                    <select id="empleado_id" required>
                        ${opcionesEmpleados}
                    </select>

                    <label>Fecha de inicio</label>
                    <input type="date" id="fecha_inicio"
                        value="${incapacidad.fecha_inicio}" required>

                    <label>Fecha de finalización</label>
                    <input type="date" id="fecha_fin"
                        value="${incapacidad.fecha_fin}" required>

                    <label>Tipo de incapacidad</label>

                    <select id="tipo" required>

                        <option value="enfermedad_general"
                            ${incapacidad.tipo === "enfermedad_general" ? "selected" : ""}>
                            Enfermedad general
                        </option>

                        <option value="accidente_laboral"
                            ${incapacidad.tipo === "accidente_laboral" ? "selected" : ""}>
                            Accidente laboral
                        </option>

                        <option value="licencia_medica"
                            ${incapacidad.tipo === "licencia_medica" ? "selected" : ""}>
                            Licencia médica
                        </option>

                        <option value="incapacidad_temporal"
                            ${incapacidad.tipo === "incapacidad_temporal" ? "selected" : ""}>
                            Incapacidad temporal
                        </option>

                    </select>

                    <label>Diagnóstico general</label>
                    <input type="text" id="diagnostico_general"
                        value="${incapacidad.diagnostico_general || ""}" required>

                    <label>Entidad médica</label>
                    <input type="text" id="entidad_medica"
                        value="${incapacidad.entidad_medica || ""}" required>

                    <label>Observaciones</label>
                    <textarea id="observaciones">${incapacidad.observaciones || ""}</textarea>

                    <label>Días de incapacidad</label>
                    <input type="number" id="dias_incapacidad"
                        value="${incapacidad.dias_incapacidad}" min="1" required>

                    <label>Estado</label>

                    <select id="estado" required>

                        <option value="registrada"
                            ${incapacidad.estado === "registrada" ? "selected" : ""}>
                            Registrada
                        </option>

                        <option value="en_revision"
                            ${incapacidad.estado === "en_revision" ? "selected" : ""}>
                            En revisión
                        </option>

                        <option value="aprobada"
                            ${incapacidad.estado === "aprobada" ? "selected" : ""}>
                            Aprobada
                        </option>

                        <option value="rechazada"
                            ${incapacidad.estado === "rechazada" ? "selected" : ""}>
                            Rechazada
                        </option>

                        <option value="finalizada"
                            ${incapacidad.estado === "finalizada" ? "selected" : ""}>
                            Finalizada
                        </option>

                    </select>

                    <br><br>

                    <button type="submit">
                        Guardar cambios
                    </button>

                    <button type="button" onclick="cargarIncapacidades()">
                        Cancelar
                    </button>

                    <p id="mensaje-incapacidad"></p>

                </form>

            `;


            // Capturar envío del formulario
            document.getElementById("form-editar-incapacidad")
                .addEventListener("submit", async function (evento) {

                    evento.preventDefault();

                    const mensaje = document.getElementById("mensaje-incapacidad");

                    const fechaInicio = document.getElementById("fecha_inicio").value;
                    const fechaFin = document.getElementById("fecha_fin").value;

                    const inicio = new Date(`${fechaInicio}T00:00:00`);
                    const fin = new Date(`${fechaFin}T00:00:00`);

                    const dias = Math.round(
                        (fin - inicio) / (1000 * 60 * 60 * 24)
                    ) + 1;


                    // Validar fechas
                    if (dias <= 0) {

                        mensaje.textContent = "La fecha final no puede ser anterior a la inicial.";
                        return;

                    }


                    // Construir datos actualizados
                    const datosActualizados = {

                        empleado_id: Number(document.getElementById("empleado_id").value),

                        fecha_inicio: fechaInicio,

                        fecha_fin: fechaFin,

                        tipo: document.getElementById("tipo").value,

                        diagnostico_general: document.getElementById("diagnostico_general").value.trim(),

                        entidad_medica: document.getElementById("entidad_medica").value.trim(),

                        observaciones: document.getElementById("observaciones").value.trim(),

                        dias_incapacidad: dias,

                        estado: document.getElementById("estado").value

                    };


                    // Enviar actualización al backend
                    mensaje.textContent = "Guardando cambios...";

                    try {

                        const respuesta = await fetch(
                            `${API_INCAPACIDADES}/incapacidades/${id}`,
                            {
                                method: "PUT",

                                headers: obtenerEncabezados(true),

                                body: JSON.stringify(datosActualizados)
                            }
                        );

                        const resultado = await respuesta.json();

                        if (!respuesta.ok) {
                            throw new Error(resultado.error || "No se pudo actualizar la incapacidad");
                        }

                        alert("Incapacidad actualizada correctamente");

                        window.cargarIncapacidades();

                    } catch (error) {

                        mensaje.textContent = error.message;
                        mensaje.className = "mensaje-error";

                        console.error("Error al actualizar incapacidad:", error);

                    }

                });

        } catch (error) {

            alert(error.message);
            console.error("Error al editar incapacidad:", error);

        }

    };


    // ========================================
    // 4. REGISTRAR INCAPACIDAD
    // ========================================

    async function registrarIncapacidad(evento) {

        evento.preventDefault();

        const mensaje = document.getElementById("mensaje-incapacidad");

        const fechaInicio = document.getElementById("fecha_inicio").value;
        const fechaFin = document.getElementById("fecha_fin").value;

        // Calcular días incluyendo fecha inicial y final
        const inicio = new Date(`${fechaInicio}T00:00:00`);
        const fin = new Date(`${fechaFin}T00:00:00`);

        const dias = Math.round(
            (fin - inicio) / (1000 * 60 * 60 * 24)
        ) + 1;


        // Validar fechas
        if (dias <= 0) {

            mensaje.textContent = "La fecha final no puede ser anterior a la inicial.";
            return;

        }


        // Construir objeto de incapacidad
        const incapacidad = {

            empleado_id: Number(document.getElementById("empleado_id").value),

            fecha_inicio: fechaInicio,

            fecha_fin: fechaFin,

            tipo: document.getElementById("tipo").value,

            diagnostico_general: document.getElementById("diagnostico_general").value.trim(),

            entidad_medica: document.getElementById("entidad_medica").value.trim(),

            observaciones: document.getElementById("observaciones").value.trim(),

            dias_incapacidad: dias,

            estado: document.getElementById("estado").value

        };


        // Enviar información al backend
        mensaje.textContent = "Registrando incapacidad...";

        try {

            const respuesta = await fetch(`${API_INCAPACIDADES}/incapacidades`, {

                method: "POST",

                headers: obtenerEncabezados(true),

                body: JSON.stringify(incapacidad)

            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(resultado.error || "No se pudo registrar la incapacidad");
            }

            alert("Incapacidad registrada correctamente");

            window.cargarIncapacidades();

        } catch (error) {

            mensaje.textContent = error.message;
            mensaje.className = "mensaje-error";

            console.error("Error al registrar incapacidad:", error);

        }

    }


    // ========================================
    // 5. ELIMINAR INCAPACIDAD
    // ========================================

    window.eliminarIncapacidad = async function (id) {

        const confirmar = confirm(
            `¿Está seguro de eliminar la incapacidad número ${id}?`
        );

        if (!confirmar) {
            return;
        }

        try {

            const respuesta = await fetch(
                `${API_INCAPACIDADES}/incapacidades/${id}`,
                {
                    method: "DELETE",
                    headers: obtenerEncabezados()
                }
            );

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(
                    resultado.error || "No se pudo eliminar la incapacidad"
                );
            }

            alert("Incapacidad eliminada correctamente");

            window.cargarIncapacidades();

        } catch (error) {

            alert(error.message);

            console.error("Error al eliminar incapacidad:", error);

        }

    };

})();
