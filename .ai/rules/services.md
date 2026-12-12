---
paths:
  - 'app/Services/**'
---

# Services

## Los servicios son clases de métodos estáticos
Los servicios son clases de métodos `public static` que se invocan como `NombreService::metodo()`. No se registran en el contenedor ni se inyectan por constructor.