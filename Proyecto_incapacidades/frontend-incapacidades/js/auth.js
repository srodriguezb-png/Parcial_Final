
const API_AUTH = "http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-auth/public";

const formularioLogin = document.getElementById("form-login");
const pantallaLogin = document.getElementById("pantalla-login");
const aplicacion = document.getElementById("aplicacion");
const mensajeLogin = document.getElementById("mensaje-login");
const datosUsuario = document.getElementById("datos-usuario");
const botonLogout = document.getElementById("btn-logout");

let token = null;
let usuarioActual = null;


// PERMITIR QUE LOS DEMÁS MÓDULOS OBTENGAN EL TOKEN
window.obtenerToken = function() {
    return token;
};


// INICIAR SESIÓN
formularioLogin.addEventListener("submit", async function(evento) {

    evento.preventDefault();

    const usuario = document.getElementById("usuario").value.trim();
    const contrasena = document.getElementById("contrasena").value;

    mensajeLogin.textContent = "Verificando datos...";
    mensajeLogin.className = "";

    try {

        const respuesta = await fetch(`${API_AUTH}/auth/login`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                usuario: usuario,
                contrasena: contrasena
            })
        });

        const datos = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(datos.error || "No se pudo iniciar sesión");
        }

        token = datos.token;
        usuarioActual = datos.usuario;

        pantallaLogin.classList.add("oculto");
        aplicacion.classList.remove("oculto");

        datosUsuario.textContent =
            `Bienvenido: ${usuarioActual.nombre} | Rol: ${usuarioActual.rol}`;

        mostrarSeccion("inicio");

        formularioLogin.reset();

    } catch (error) {

        mensajeLogin.textContent = error.message;
        mensajeLogin.className = "mensaje-error";

    }

});


// CAMBIAR ENTRE SECCIONES
function mostrarSeccion(nombre) {

    document.querySelectorAll(".seccion").forEach(seccion => {
        seccion.classList.add("oculto");
    });

    const seleccionada = document.getElementById(`seccion-${nombre}`);

    if (seleccionada) {
        seleccionada.classList.remove("oculto");
    }

    document.querySelectorAll("[data-seccion]").forEach(boton => {

        boton.classList.remove("activo");

        if (boton.dataset.seccion === nombre) {
            boton.classList.add("activo");
        }

    });

    if (nombre === "empleados") {
        window.cargarEmpleados();
    }

    if (nombre === "incapacidades") {
        window.cargarIncapacidades();
    }

    if (nombre === "seguimiento") {
        window.cargarSeguimiento();
    }

}


// CONFIGURAR LOS BOTONES DEL MENÚ
document.querySelectorAll("[data-seccion]").forEach(boton => {

    boton.addEventListener("click", function() {
        mostrarSeccion(boton.dataset.seccion);
    });

});


// CERRAR SESIÓN
botonLogout.addEventListener("click", async function() {

    try {

        const respuesta = await fetch(`${API_AUTH}/auth/logout`, {
            method: "POST",
            headers: {
                "Authorization": `Bearer ${token}`
            }
        });

        if (!respuesta.ok) {
            throw new Error("No se pudo cerrar la sesión en el servidor");
        }

    } catch (error) {

        console.error("Error al cerrar sesión:", error);

    } finally {

        token = null;
        usuarioActual = null;

        aplicacion.classList.add("oculto");
        pantallaLogin.classList.remove("oculto");

        document.querySelectorAll("[data-seccion]").forEach(boton => {
            boton.classList.remove("activo");
        });

        formularioLogin.reset();
        mensajeLogin.textContent = "";

    }

});
