---
paths:
  - 'app/Policies/**'
---

# Policies

## Forma de la policy: before() de administrador y stub completo
Cada policy declara `before(User $user): ?bool` que devuelve `true` para `$user->isAdministrador()` y `null` en el resto, y mantiene los siete métodos del stub (`viewAny`, `view`, `create`, `update`, `delete`, `restore`, `forceDelete`) con tipo `: bool`, devolviendo `false` los que no se permiten. Comprueba el rol con los predicados `$user->isX()`, no con `role_id`.