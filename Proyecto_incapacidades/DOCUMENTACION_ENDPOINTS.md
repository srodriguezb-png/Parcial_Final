# DOCUMENTACIÓN DE ENDPOINTS
## Sistema Web de Gestión de Incapacidades Médicas

**Proyecto:** Sistema Web de Gestión de Incapacidades Médicas  
**Tecnologías:** PHP 8, Slim Framework 4, Eloquent ORM, Composer, MySQL, HTML, CSS y JavaScript.

---

## 1. Introducción

Este documento describe los endpoints REST desarrollados para el Sistema Web de Gestión de Incapacidades Médicas.

El backend está organizado en cuatro microservicios:

- `ms-auth`: autenticación y gestión de sesiones.
- `ms-empleados`: administración de empleados.
- `ms-incapacidades`: gestión de incapacidades médicas.
- `ms-seguimiento`: registro y consulta del seguimiento de las incapacidades.

Los servicios reciben y responden información en formato JSON mediante los métodos HTTP GET, POST, PUT y DELETE.

El sistema utiliza autenticación mediante tokens para proteger las operaciones de los microservicios. El usuario debe iniciar sesión para obtener un token que será enviado en las solicitudes a los endpoints protegidos.

## 2. Tecnologías utilizadas

| Tecnología | Descripción |
|---|---|
| PHP 8 | Lenguaje de programación del backend |
| Slim Framework 4 | Framework para construir las API REST |
| Eloquent ORM | Administración y consultas a la base de datos |
| Composer | Administración de dependencias |
| MySQL | Sistema de gestión de bases de datos |
| HTML5 | Estructura del frontend |
| CSS3 | Diseño e interfaz gráfica |
| JavaScript | Lógica del frontend y consumo de las API mediante Fetch |

## 3. Formato general de las solicitudes

Las solicitudes que envían información al backend utilizan el formato JSON.

**Encabezado para solicitudes con cuerpo JSON:**

```http
Content-Type: application/json
```

**Encabezado de autenticación para las rutas protegidas:**

```http
Authorization: Bearer TOKEN
```

El token se obtiene al iniciar sesión mediante el endpoint `/auth/login`.

### 3.1 Funcionamiento de la autenticación

El sistema implementa autenticación mediante tokens almacenados en la base de datos del microservicio `ms-auth`.

El funcionamiento es el siguiente:

1. El usuario envía sus credenciales al endpoint de inicio de sesión.
2. El sistema verifica las credenciales y genera un token.
3. El token queda almacenado en la base de datos y la sesión se activa.
4. El frontend conserva el token durante la sesión.
5. Las solicitudes a las rutas protegidas incluyen el token en el encabezado `Authorization`.
6. El middleware comprueba que el token exista, que la sesión esté activa y que el usuario tenga estado activo.
7. Si la autenticación es válida, se permite continuar con la solicitud. De lo contrario, se devuelve una respuesta HTTP 401.

Al cerrar sesión, el token se elimina de la base de datos y la sesión queda inactiva.

Los microservicios de empleados, incapacidades y seguimiento utilizan un middleware de autenticación propio que consulta la base de datos de autenticación mediante una conexión configurada para ese propósito.

---

# 4. Microservicio de Autenticación (ms-auth)

**Base URL:**

`http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-auth/public`

Este microservicio permite registrar usuarios, iniciar sesión, consultar el perfil y cerrar sesiones.

### 4.1 Registrar usuario

- **Método:** POST
- **Endpoint:** `/auth/registrar`
- **Autenticación:** No requiere token.
- **Descripción:** Registra un nuevo usuario en el sistema.

**Datos enviados (JSON):**

```json
{
  "nombre": "Usuario Prueba",
  "correo": "prueba@correo.com",
  "usuario": "usuario_prueba",
  "contrasena": "Prueba2026"
}
```

**Validaciones implementadas:**

- Los campos nombre, correo, usuario y contraseña son obligatorios.
- El correo debe tener un formato válido.
- La contraseña debe tener mínimo ocho caracteres.
- No se permite registrar un correo o nombre de usuario que ya exista.

**Respuesta exitosa (201):**

```json
{
  "mensaje": "Usuario registrado correctamente",
  "datos": {}
}
```

### 4.2 Iniciar sesión

- **Método:** POST
- **Endpoint:** `/auth/login`
- **Autenticación:** No requiere token.
- **Descripción:** Verifica las credenciales del usuario y genera un token de autenticación.

**Datos enviados (JSON):**

```json
{
  "usuario": "usuario_prueba",
  "contrasena": "Prueba2026"
}
```

**Validaciones implementadas:**

- Se requieren el usuario y la contraseña.
- Se verifica que el usuario exista.
- Se comprueba que la cuenta esté activa.
- Se verifica la contraseña.
- Se genera un token de autenticación y se activa la sesión.

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Inicio de sesión exitoso",
  "token": "TOKEN_GENERADO",
  "usuario": {}
}
```

### 4.3 Consultar perfil

- **Método:** GET
- **Endpoint:** `/auth/perfil`
- **Autenticación:** Requiere token.
- **Descripción:** Consulta la información del usuario autenticado.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Acceso autorizado",
  "usuario": {
    "id": 1,
    "nombre": "Usuario Prueba",
    "correo": "prueba@correo.com",
    "usuario": "usuario_prueba",
    "rol": "empleado"
  }
}
```

### 4.4 Cerrar sesión

- **Método:** POST
- **Endpoint:** `/auth/logout`
- **Autenticación:** Requiere token.
- **Descripción:** Cierra la sesión del usuario autenticado e invalida su token.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Sesión cerrada correctamente"
}
```

---

# 5. Microservicio de Empleados (ms-empleados)

**Base URL:**

`http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-empleados/public`

Este microservicio permite administrar la información de los empleados mediante operaciones CRUD.

**Autenticación:** Todos los endpoints requieren un token Bearer válido.

### 5.1 Listar empleados

- **Método:** GET
- **Endpoint:** `/empleados`
- **Descripción:** Obtiene la lista de todos los empleados registrados.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Lista de empleados",
  "datos": []
}
```

### 5.2 Consultar empleado por ID

- **Método:** GET
- **Endpoint:** `/empleados/{id}`
- **Descripción:** Consulta un empleado utilizando su identificador.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "datos": {
    "id": 1,
    "nombres": "Carlos",
    "apellidos": "Ramirez",
    "documento": "1000123456",
    "correo": "carlos@correo.com",
    "telefono": "3001234567",
    "cargo": "Desarrollador",
    "area": "Sistemas",
    "fecha_ingreso": "2026-01-15",
    "estado": "activo"
  }
}
```

**Error (404):**

```json
{
  "error": "Empleado no encontrado"
}
```

### 5.3 Registrar empleado

- **Método:** POST
- **Endpoint:** `/empleados`
- **Descripción:** Registra un nuevo empleado.

**Encabezados requeridos:**

```http
Authorization: Bearer TOKEN
Content-Type: application/json
```

**Datos enviados (JSON):**

```json
{
  "nombres": "Carlos",
  "apellidos": "Ramirez",
  "documento": "1000123456",
  "correo": "carlos@correo.com",
  "telefono": "3001234567",
  "cargo": "Desarrollador",
  "area": "Sistemas",
  "fecha_ingreso": "2026-01-15",
  "estado": "activo"
}
```

**Validaciones implementadas:**

- Los campos nombres, apellidos, documento, correo, teléfono, cargo, área, fecha de ingreso y estado son obligatorios.
- Los datos deben tener valores válidos.
- El correo debe tener un formato válido.
- El estado debe ser `activo` o `inactivo`.
- No se permite registrar documentos o correos que ya estén asociados a otro empleado.
- Los datos duplicados generan una respuesta HTTP 409.

**Respuesta exitosa (201):**

```json
{
  "mensaje": "Empleado registrado correctamente",
  "datos": {}
}
```

### 5.4 Actualizar empleado

- **Método:** PUT
- **Endpoint:** `/empleados/{id}`
- **Descripción:** Actualiza la información de un empleado existente.

**Encabezados requeridos:**

```http
Authorization: Bearer TOKEN
Content-Type: application/json
```

**Datos enviados (JSON):**

```json
{
  "cargo": "Desarrollador Senior",
  "area": "Tecnología"
}
```

**Validaciones implementadas:**

- El empleado debe existir.
- Se aceptan únicamente los campos permitidos para actualización.
- Los valores enviados deben ser válidos y no pueden estar vacíos.
- Si se modifica el correo, debe tener un formato válido.
- Si se modifica el estado, debe ser `activo` o `inactivo`.
- No se permiten documentos o correos duplicados en otros empleados.

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Empleado actualizado correctamente",
  "datos": {}
}
```

**Error (404):**

```json
{
  "error": "Empleado no encontrado"
}
```

### 5.5 Eliminar empleado

- **Método:** DELETE
- **Endpoint:** `/empleados/{id}`
- **Descripción:** Elimina un empleado mediante su identificador.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Empleado eliminado correctamente"
}
```

**Error (404):**

```json
{
  "error": "Empleado no encontrado"
}
```

---

# 6. Microservicio de Incapacidades (ms-incapacidades)

**Base URL:**

`http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-incapacidades/public`

Este microservicio permite registrar, consultar, actualizar y eliminar incapacidades médicas.

**Autenticación:** Todos los endpoints requieren un token Bearer válido.

### 6.1 Listar incapacidades

- **Método:** GET
- **Endpoint:** `/incapacidades`
- **Descripción:** Obtiene todas las incapacidades registradas.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Lista de incapacidades",
  "datos": []
}
```

### 6.2 Consultar incapacidad por ID

- **Método:** GET
- **Endpoint:** `/incapacidades/{id}`
- **Descripción:** Consulta una incapacidad mediante su identificador.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "datos": {
    "id": 1,
    "empleado_id": 1,
    "fecha_inicio": "2026-12-01",
    "fecha_fin": "2026-12-05",
    "tipo": "enfermedad_general",
    "diagnostico_general": "Enfermedad general",
    "entidad_medica": "Entidad médica",
    "dias_incapacidad": 5,
    "estado": "registrada"
  }
}
```

**Error (404):**

```json
{
  "error": "Incapacidad no encontrada"
}
```

### 6.3 Registrar incapacidad

- **Método:** POST
- **Endpoint:** `/incapacidades`
- **Descripción:** Registra una nueva incapacidad médica asociada a un empleado.

**Encabezados requeridos:**

```http
Authorization: Bearer TOKEN
Content-Type: application/json
```

**Datos enviados (JSON):**

```json
{
  "empleado_id": 1,
  "fecha_inicio": "2026-12-01",
  "fecha_fin": "2026-12-05",
  "tipo": "enfermedad_general",
  "diagnostico_general": "Enfermedad general",
  "entidad_medica": "Entidad médica",
  "dias_incapacidad": 5,
  "estado": "registrada"
}
```

**Validaciones implementadas:**

- Se requieren empleado, fechas, tipo, diagnóstico general, entidad médica y días de incapacidad.
- El ID del empleado debe ser un entero positivo.
- No se realiza una solicitud HTTP al microservicio de empleados para comprobar la existencia del empleado.
- El tipo debe corresponder a uno de los valores permitidos: `enfermedad_general`, `accidente_laboral`, `licencia_medica` o `incapacidad_temporal`.
- Las fechas deben tener el formato `YYYY-MM-DD` y representar fechas válidas.
- La fecha final no puede ser anterior a la fecha inicial.
- El frontend calcula automáticamente los días de incapacidad incluyendo las fechas inicial y final.
- El backend comprueba que los días enviados sean un entero positivo y coincidan con el periodo calculado.
- Si se envía el estado, debe pertenecer a los valores permitidos: `registrada`, `en_revision`, `aprobada`, `rechazada` o `finalizada`.

**Respuesta exitosa (201):**

```json
{
  "mensaje": "Incapacidad registrada correctamente",
  "datos": {}
}
```

### 6.4 Actualizar incapacidad

- **Método:** PUT
- **Endpoint:** `/incapacidades/{id}`
- **Descripción:** Actualiza los campos permitidos de una incapacidad existente.

**Encabezados requeridos:**

```http
Authorization: Bearer TOKEN
Content-Type: application/json
```

**Datos enviados (JSON):**

```json
{
  "observaciones": "Documentación actualizada",
  "estado": "en_revision"
}
```

**Campos permitidos:**

- `empleado_id`
- `fecha_inicio`
- `fecha_fin`
- `tipo`
- `diagnostico_general`
- `entidad_medica`
- `observaciones`
- `dias_incapacidad`
- `estado`

**Validaciones implementadas:**

- La incapacidad debe existir.
- El cuerpo debe contener JSON válido.
- Se debe enviar al menos un campo permitido para actualizar.
- Se filtran los campos que no están autorizados para actualización.
- Se validan los valores de los campos enviados.
- Cuando se modifican las fechas o los días, se comprueba que el periodo completo sea válido y que los días coincidan con las fechas.
- Los cambios se validan junto con los datos actuales de la incapacidad.

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Incapacidad actualizada correctamente",
  "datos": {}
}
```

**Error (404):**

```json
{
  "error": "Incapacidad no encontrada"
}
```

### 6.5 Eliminar incapacidad

- **Método:** DELETE
- **Endpoint:** `/incapacidades/{id}`
- **Descripción:** Elimina una incapacidad mediante su identificador.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Incapacidad eliminada correctamente"
}
```

**Error (404):**

```json
{
  "error": "Incapacidad no encontrada"
}
```

---

# 7. Microservicio de Seguimiento (ms-seguimiento)

**Base URL:**

`http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-seguimiento/public`

Este microservicio permite registrar y consultar el historial de seguimiento de las incapacidades médicas, incluyendo fechas, comentarios, estados y usuarios responsables.

**Autenticación:** Todos los endpoints requieren un token Bearer válido.

### 7.1 Listar todos los seguimientos

- **Método:** GET
- **Endpoint:** `/seguimientos`
- **Descripción:** Obtiene todos los registros de seguimiento.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Lista de seguimientos",
  "datos": []
}
```

### 7.2 Consultar seguimiento por ID

- **Método:** GET
- **Endpoint:** `/seguimientos/{id}`
- **Descripción:** Busca un seguimiento mediante su identificador.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "datos": {
    "id": 1,
    "incapacidad_id": 1,
    "fecha": "2026-12-03",
    "comentario": "Incapacidad en revisión",
    "estado": "en_revision",
    "usuario_responsable": "Administrador"
  }
}
```

**Error (404):**

```json
{
  "error": "Seguimiento no encontrado"
}
```

### 7.3 Registrar seguimiento

- **Método:** POST
- **Endpoint:** `/seguimientos`
- **Descripción:** Registra un nuevo seguimiento asociado a una incapacidad.

**Encabezados requeridos:**

```http
Authorization: Bearer TOKEN
Content-Type: application/json
```

**Datos enviados (JSON):**

```json
{
  "incapacidad_id": 1,
  "fecha": "2026-12-03",
  "comentario": "Se revisaron los documentos de la incapacidad",
  "estado": "en_revision",
  "usuario_responsable": "Administrador"
}
```

**Validaciones implementadas:**

- Todos los campos son obligatorios.
- El ID de la incapacidad debe ser un entero positivo.
- No se realiza una solicitud HTTP al microservicio de incapacidades para comprobar la existencia de la incapacidad.
- La fecha debe tener el formato `YYYY-MM-DD` y ser válida.
- El estado debe pertenecer a los valores permitidos: `registrada`, `en_revision`, `aprobada`, `rechazada` o `finalizada`.
- El comentario y el usuario responsable deben ser textos válidos y no pueden estar vacíos.
- Se eliminan espacios innecesarios al inicio y al final del comentario y del usuario responsable.

**Respuesta exitosa (201):**

```json
{
  "mensaje": "Seguimiento registrado correctamente",
  "datos": {}
}
```

### 7.4 Actualizar seguimiento

- **Método:** PUT
- **Endpoint:** `/seguimientos/{id}`
- **Descripción:** Actualiza uno o varios campos de un seguimiento existente.

**Encabezados requeridos:**

```http
Authorization: Bearer TOKEN
Content-Type: application/json
```

**Datos enviados (JSON):**

```json
{
  "comentario": "Documentación revisada correctamente",
  "estado": "aprobada"
}
```

**Campos permitidos:**

- `incapacidad_id`
- `fecha`
- `comentario`
- `estado`
- `usuario_responsable`

**Validaciones implementadas:**

- El seguimiento debe existir.
- El cuerpo debe contener JSON válido y no estar vacío.
- Debe enviarse al menos un campo permitido para actualizar.
- Se ignoran los campos que no están autorizados para modificación.
- Si se modifica la incapacidad, su ID debe ser un entero positivo.
- Si se modifica la fecha, debe tener el formato `YYYY-MM-DD` y ser válida.
- Si se modifica el estado, debe pertenecer a los valores permitidos.
- El comentario y el usuario responsable no pueden estar vacíos.
- Se eliminan espacios innecesarios al inicio y al final de los textos.

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Seguimiento actualizado correctamente",
  "datos": {}
}
```

**Error (404):**

```json
{
  "error": "Seguimiento no encontrado"
}
```

### 7.5 Eliminar seguimiento

- **Método:** DELETE
- **Endpoint:** `/seguimientos/{id}`
- **Descripción:** Elimina un registro de seguimiento mediante su identificador.

**Encabezado requerido:**

```http
Authorization: Bearer TOKEN
```

**Respuesta exitosa (200):**

```json
{
  "mensaje": "Seguimiento eliminado correctamente"
}
```

**Error (404):**

```json
{
  "error": "Seguimiento no encontrado"
}
```

---

# 8. Códigos de respuesta HTTP

Los siguientes códigos se utilizan en las operaciones de los microservicios, según el resultado de cada solicitud.

| Código HTTP | Descripción |
|---|---|
| 200 | Operación realizada correctamente |
| 201 | Registro creado correctamente |
| 400 | Datos enviados incorrectos o incompletos |
| 401 | No autorizado, token no proporcionado, inválido o sesión inactiva |
| 404 | Recurso no encontrado |
| 409 | Conflicto por datos duplicados en el microservicio de empleados |
| 500 | Error interno durante la ejecución de una operación |

### 8.1 Ejemplos de respuestas de autenticación

**Token no proporcionado (401):**

```json
{
  "error": "Token no proporcionado"
}
```

**Token inválido o sesión inactiva (401):**

```json
{
  "error": "Token inválido o sesión inactiva"
}
```

**Error interno (500):**

```json
{
  "error": "Error interno al consultar seguimientos"
}
```

---

# 9. Consideraciones finales

- Las API utilizan el formato JSON para intercambiar información.
- Cada microservicio cuenta con sus propias rutas, controladores, modelos y conexión a su base de datos.
- Las operaciones CRUD permiten administrar empleados, incapacidades y seguimientos.
- El microservicio de autenticación genera y valida tokens para administrar las sesiones de los usuarios.
- Los microservicios protegidos utilizan middleware para verificar la autenticación antes de ejecutar sus operaciones.
- La validación del token se realiza mediante una conexión a la base de datos de autenticación.
- No se implementa comunicación HTTP entre los microservicios ni un API Gateway.
- El frontend consume los endpoints mediante solicitudes Fetch de JavaScript e incluye el token de autenticación en las solicitudes protegidas.

**Fin de la documentación.**