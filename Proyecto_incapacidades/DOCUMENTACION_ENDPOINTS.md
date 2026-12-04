# DOCUMENTACIÓN DE ENDPOINTS
## Sistema Web de Gestión de Incapacidades Médicas

**Proyecto:** Sistema Web de Gestión de Incapacidades Médicas  
**Tecnologías:** PHP 8, Slim Framework, Eloquent ORM, Composer, MySQL, HTML, CSS y JavaScript.

---

## 1. Introducción

Este documento describe los endpoints REST desarrollados para el Sistema Web de Gestión de Incapacidades Médicas.

El backend está organizado en cuatro microservicios independientes:

- `ms-auth`: autenticación y gestión de sesiones.
- `ms-empleados`: administración de empleados.
- `ms-incapacidades`: gestión de incapacidades médicas.
- `ms-seguimiento`: registro y consulta del seguimiento de las incapacidades.

Los servicios reciben y responden información en formato JSON mediante los métodos HTTP GET, POST, PUT y DELETE.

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

Para las rutas protegidas del microservicio de autenticación se utiliza el encabezado:

```http
Authorization: Bearer TOKEN
```

---

# 4. Microservicio de Autenticación (ms-auth)

**Base URL:**

`http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-auth/public`

Este microservicio permite registrar usuarios, iniciar sesión, consultar el perfil y cerrar sesiones.

### 4.1 Registrar usuario

- **Método:** POST
- **Endpoint:** `/auth/registrar`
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

### 5.1 Listar empleados

- **Método:** GET
- **Endpoint:** `/empleados`
- **Descripción:** Obtiene la lista de todos los empleados registrados.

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
    "fecha_ingreso": "2026-01-15"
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
  "fecha_ingreso": "2026-01-15"
}
```

**Validaciones implementadas:**

- Se exige que estén presentes los campos nombres, apellidos, documento, correo, teléfono, cargo, área y fecha de ingreso.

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

**Datos enviados (JSON):**

```json
{
  "cargo": "Desarrollador Senior",
  "area": "Tecnología"
}
```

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

### 6.1 Listar incapacidades

- **Método:** GET
- **Endpoint:** `/incapacidades`
- **Descripción:** Obtiene todas las incapacidades registradas.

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
- Se consulta el microservicio de empleados para verificar que el empleado exista.
- Se valida que el tipo corresponda a uno de los valores permitidos: `enfermedad_general`, `accidente_laboral`, `licencia_medica` o `incapacidad_temporal`.
- Las fechas deben tener el formato `YYYY-MM-DD`.
- La fecha final no puede ser anterior a la fecha inicial.
- Los días de incapacidad deben ser un entero positivo y coincidir con la diferencia entre las fechas, contando ambos días.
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

### 7.1 Listar todos los seguimientos

- **Método:** GET
- **Endpoint:** `/seguimientos`
- **Descripción:** Obtiene todos los registros de seguimiento.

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
- **Descripción:** Registra un nuevo seguimiento asociado a una incapacidad existente.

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
- Se verifica que la incapacidad exista en el microservicio de incapacidades.
- La fecha debe tener el formato `YYYY-MM-DD` y ser válida.
- El estado debe pertenecer a los valores permitidos: `registrada`, `en_revision`, `aprobada`, `rechazada` o `finalizada`.
- El comentario y el usuario responsable deben ser textos válidos y no pueden estar vacíos.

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
- El cuerpo debe contener JSON válido.
- Debe enviarse al menos un campo permitido para actualizar.
- Si se modifica la incapacidad, su ID debe ser un entero positivo y la incapacidad debe existir.
- Si se modifica la fecha, debe tener el formato `YYYY-MM-DD` y ser válida.
- El estado debe pertenecer a los valores permitidos.
- El comentario y el usuario responsable no pueden estar vacíos.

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
| 401 | No autorizado o token inválido |
| 404 | Recurso no encontrado |
| 409 | Conflicto por datos duplicados |
| 503 | No fue posible comunicarse con otro microservicio |

---

# 9. Consideraciones finales

- Las API utilizan el formato JSON para intercambiar información.
- Cada microservicio cuenta con sus propias rutas, controladores, modelos y conexión a su base de datos.
- Las operaciones CRUD permiten administrar empleados, incapacidades y seguimientos.
- El microservicio de autenticación genera y valida tokens para administrar las sesiones de los usuarios.
- El frontend consume los endpoints mediante solicitudes Fetch de JavaScript.

**Fin de la documentación.**