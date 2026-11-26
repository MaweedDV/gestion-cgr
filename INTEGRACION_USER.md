# Integración del modelo User

El paquete se distribuye como código incremental, por lo que NO sobrescribe el `app/Models/User.php` del proyecto instalado. En el modelo existente, agregue los campos de CGR a `$fillable` si no están:

```php
protected $fillable = ['name','email','password','rol','unidad','activo'];
```

Compruebe que el modelo incluye `Illuminate\Foundation\Auth\User as Authenticatable`, y que `password` usa cast `hashed` si su proyecto lo implementa. Los controladores de esta etapa hacen hashing con `Hash::make` antes de guardar.

Para que los usuarios desactivados queden bloqueados también en **rutas fuera de este módulo**, aplique `VerificarUsuarioActivo` a todas las rutas privadas o agregue la comprobación en el proceso de autenticación. El middleware incluido controla las rutas de CGR.
