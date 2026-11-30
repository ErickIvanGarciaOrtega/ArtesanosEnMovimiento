<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Emprendedor;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    /**
     * Muestra el Dashboard principal con los contadores de resumen.
     */
    public function dashboard()
    {
        $totalEmprendedores = Emprendedor::count();
        $totalMarcas = Marca::count();
        $totalProductos = Producto::count();
        $totalUsuarios = User::count();

        return view('admin.dashboard', compact(
            'totalEmprendedores',
            'totalMarcas',
            'totalProductos',
            'totalUsuarios'
        ));
    }

    /**
     * Muestra el listado paginado de usuarios y sus perfiles de emprendedor.
     */
    public function usuariosIndex()
    {
        $usuarios = User::with('emprendedor')->latest()->paginate(15);

        return view('admin.usuarios.index', compact('usuarios'));
    }

    /**
     * Muestra el formulario para registrar un nuevo usuario/emprendedor.
     */
    public function usuariosCreate()
    {
        return view('admin.usuarios.create');
    }

    /**
     * Guarda un nuevo usuario en la base de datos y crea su registro de emprendedor si corresponde.
     */
    public function usuariosStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', 'max:1024', Password::defaults()],
            'role' => 'required|in:admin,emprendedor',
            'status' => 'required|in:activo,inactivo',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'status' => $request->status,
        ]);

        // Si el usuario es de rol emprendedor, creamos automáticamente su registro en la tabla emprendedores
        if ($request->role === 'emprendedor') {
            Emprendedor::create([
                'user_id' => $user->id,
                'status' => 'activo',
            ]);
        }

        return redirect()->route('admin.usuarios.index')->with('status', 'Usuario registrado exitosamente.');
    }

    /**
     * Muestra el formulario para editar un usuario existente.
     */
    public function usuariosEdit($id)
    {
        $usuario = User::with('emprendedor')->findOrFail($id);

        return view('admin.usuarios.edit', compact('usuario'));
    }

    /**
     * Actualiza la información del usuario en la base de datos.
     */
    public function usuariosUpdate(Request $request, $id)
    {
        $usuario = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$id,
            'role' => 'required|in:admin,emprendedor',
            'status' => 'required|in:activo,inactivo',
            'password' => ['nullable', 'string', 'max:1024', Password::defaults()],
        ]);

        // Validación 1: Impedir desactivar tu propia cuenta activa
        if (auth()->id() == $usuario->id && $request->status === 'inactivo') {
            return redirect()->back()->with('status', 'No puedes desactivar tu propia cuenta de administrador.');
        }

        // Validación 2: Garantizar que siempre exista al menos un administrador activo
        // F04 FIX: Se modificó la condición para bloquear tanto el cambio de estado (inactivo)
        // como el cambio de rol (de admin a emprendedor) si es el último admin.
        if ($usuario->role === 'admin' && ($request->status === 'inactivo' || $request->role !== 'admin')) {
            $adminActivos = User::where('role', 'admin')
                ->where('status', 'activo')
                ->where('id', '!=', $usuario->id)
                ->count();

            if ($adminActivos === 0) {
                return redirect()->back()->with('status', 'No puedes desactivar ni cambiar el rol del único administrador activo del sistema.');
            }
        }

        $usuario->name = $request->name;
        $usuario->email = $request->email;
        $usuario->role = $request->role;
        $usuario->status = $request->status;

        if ($request->filled('password')) {
            $usuario->password = Hash::make($request->password);
        }

        $usuario->save();

        // Si cambió el rol a emprendedor y aún no tiene registro asociado, se lo creamos
        if ($request->role === 'emprendedor' && ! $usuario->emprendedor) {
            Emprendedor::create([
                'user_id' => $usuario->id,
                'status' => 'activo',
            ]);
        }

        return redirect()->route('admin.usuarios.index')->with('status', 'Usuario actualizado correctamente.');
    }

    /**
     * Elimina un usuario de la base de datos.
     */
    public function usuariosDestroy($id)
    {
        $usuario = User::findOrFail($id);

        if (auth()->id() == $usuario->id) {
            return redirect()->back()->with('status', 'No puedes eliminar tu propia cuenta de administrador.');
        }

        if ($usuario->role === 'admin') {
            $adminActivos = User::where('role', 'admin')->where('status', 'activo')->where('id', '!=', $usuario->id)->count();
            if ($adminActivos === 0) {
                return redirect()->back()->with('status', 'No puedes eliminar al único administrador activo del sistema.');
            }
        }

        // F09 FIX: Antes de borrar al usuario, buscamos sus productos y borramos los archivos físicos de sus fotos.
        if ($usuario->emprendedor) {
            $productos = Producto::with('imagenes')->where('emprendedor_id', $usuario->emprendedor->id)->get();
            foreach ($productos as $producto) {
                foreach ($producto->imagenes as $imagen) {
                    Storage::disk('public')->delete($imagen->ruta);
                }
            }
            // También borramos la foto de perfil del emprendedor si la tiene
            if ($usuario->emprendedor->imagen) {
                Storage::disk('public')->delete($usuario->emprendedor->imagen);
            }
        }

        $usuario->delete();

        return redirect()->route('admin.usuarios.index')->with('status', 'Usuario eliminado correctamente.');
    }

    // Listar categorías
    public function categoriasIndex()
    {
        $categorias = Categoria::withCount('productos')->paginate(15);

        return view('admin.categorias.index', compact('categorias'));
    }

    // Formulario para crear categoría
    public function categoriasCreate()
    {
        return view('admin.categorias.create');
    }

    // Guardar categoría
    public function categoriasStore(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias,nombre',
        ]);

        $slug = Str::slug($request->nombre);

        // F05 FIX: Verificamos que el slug generado no exista ya en la base de datos
        if (Categoria::where('slug', $slug)->exists()) {
            return back()->withErrors(['nombre' => 'Este nombre genera un identificador que ya está en uso por otra categoría.'])->withInput();
        }

        Categoria::create([
            'nombre' => $request->nombre,
            'slug' => $slug,
        ]);

        return redirect()->route('admin.categorias.index')->with('status', 'Categoría creada con éxito.');
    }

    // Formulario para editar categoría
    public function categoriasEdit($id)
    {
        $categoria = Categoria::findOrFail($id);

        return view('admin.categorias.edit', compact('categoria'));
    }

    // Actualizar categoría
    public function categoriasUpdate(Request $request, $id)
    {
        $categoria = Categoria::findOrFail($id);

        $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias,nombre,'.$categoria->id,
        ]);

        $slug = Str::slug($request->nombre);

        // F05 FIX: Verificamos colisión de slug, excluyendo la categoría actual
        if (Categoria::where('slug', $slug)->where('id', '!=', $categoria->id)->exists()) {
            return back()->withErrors(['nombre' => 'Este nombre genera un identificador que ya está en uso por otra categoría.'])->withInput();
        }

        $categoria->update([
            'nombre' => $request->nombre,
            'slug' => $slug,
        ]);

        return redirect()->route('admin.categorias.index')->with('status', 'Categoría actualizada con éxito.');
    }

    // Eliminar categoría
    public function categoriasDestroy($id)
    {
        $categoria = Categoria::findOrFail($id);

        // Opcional: Desvincular productos si es necesario o impedir eliminación si tiene productos asignados
        if ($categoria->productos()->count() > 0) {
            return redirect()->back()->with('status', 'No se puede eliminar la categoría porque tiene productos asociados.');
        }

        $categoria->delete();

        return redirect()->route('admin.categorias.index')->with('status', 'Categoría eliminada con éxito.');
    }

    // ==========================================
    // GESTIÓN DE CONTENIDOS (CMS)
    // ==========================================
    public function configuracionesIndex()
    {
        // Traemos todas las configuraciones y las convertimos en un formato clave => valor (pluck)
        // para que sea más fácil mostrarlas en la vista.
        $config = Configuracion::pluck('valor', 'clave')->toArray();

        return view('admin.configuraciones', compact('config'));
    }

    public function configuracionesUpdate(Request $request)
    {
        // S03 FIX: Validación estricta para asegurar que solo se suban imágenes reales
        $request->validate([
            'site_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'home_banner_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'home_promo_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'contacto_mapa_url' => 'nullable|string|max:2500',
        ]);

        $mapaProcesado = $this->procesarGoogleMaps(
            $request->input('contacto_mapa_url'),
            $request->input('contacto_dir_texto')
        );

        if ($mapaProcesado === false) {
            return back()
                ->withErrors(['contacto_mapa_url' => 'Ingresa un enlace válido de Google Maps, el código <iframe> de "Insertar un mapa" o coordenadas exactas (ej. 21.989715, -99.018596).'])
                ->withInput();
        }

        // Excluimos tokens, imágenes y el campo crudo del mapa
        $datos = $request->except(['_token', '_method', 'site_logo', 'home_banner_image', 'home_promo_image', 'contacto_mapa_url']);

        $datos['contacto_mapa_url'] = $mapaProcesado['raw'];
        $datos['contacto_mapa_embed'] = $mapaProcesado['embed'];
        $datos['contacto_mapa_enlace'] = $mapaProcesado['enlace'];

        // Procesar logotipo del colectivo (opcional)
        if ($request->hasFile('site_logo')) {
            $datos['site_logo'] = $request->file('site_logo')->store('cms', 'public');
        }

        // Procesar imagen del Hero Banner (Fondo oscurecido)
        if ($request->hasFile('home_banner_image')) {
            $datos['home_banner_image'] = $request->file('home_banner_image')->store('cms', 'public');
        }

        // Procesar imagen del Banner Promocional (Emprendedores)
        if ($request->hasFile('home_promo_image')) {
            $datos['home_promo_image'] = $request->file('home_promo_image')->store('cms', 'public');
        }

        // Guardar todos los datos (textos e imágenes)
        foreach ($datos as $clave => $valor) {
            Configuracion::updateOrCreate(
                ['clave' => $clave],
                ['valor' => $valor]
            );
        }

        return redirect()->route('admin.configuraciones.index')->with('success', 'Contenidos actualizados correctamente.');
    }

    /**
     * Valida y convierte un código <iframe>, coordenadas exactas o enlace de Google Maps
     * en URLs seguras y precisas para incrustación y apertura externa.
     *
     * @return array{raw: ?string, embed: ?string, enlace: ?string}|false
     */
    private function procesarGoogleMaps(?string $entrada, ?string $direccion): array|false
    {
        $entrada = trim((string) $entrada);
        $direccion = trim((string) $direccion);

        // Si el campo viene vacío, se devuelve null para conservar el mapa exacto predeterminado
        if ($entrada === '') {
            return [
                'raw' => null,
                'embed' => null,
                'enlace' => null,
            ];
        }

        // Opción 1: Coordenadas exactas pegadas directamente (ej. "21.989715, -99.018596")
        if (preg_match('/^(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)$/', $entrada, $coords)) {
            $lat = (float) $coords[1];
            $lng = (float) $coords[2];

            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                return false;
            }

            return [
                'raw' => "{$coords[1]}, {$coords[2]}",
                'embed' => "https://maps.google.com/maps?q={$coords[1]},{$coords[2]}&t=&z=17&ie=UTF8&iwloc=&output=embed",
                'enlace' => "https://www.google.com/maps/search/?api=1&query={$coords[1]},{$coords[2]}",
            ];
        }

        // Opción 2: Si pegaron la etiqueta <iframe> completa de Google Maps, extraer únicamente el src
        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $entrada, $matches)) {
            $entrada = html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8');
        }

        if (str_starts_with($entrada, 'http://')) {
            $entrada = 'https://' . substr($entrada, 7);
        }

        $partes = parse_url($entrada);
        $scheme = strtolower($partes['scheme'] ?? '');
        $host = strtolower($partes['host'] ?? '');
        $path = $partes['path'] ?? '';

        $hostsPermitidos = [
            'www.google.com',
            'google.com',
            'maps.google.com',
            'www.google.com.mx',
            'google.com.mx',
            'maps.app.goo.gl',
            'goo.gl',
        ];

        if ($scheme !== 'https' || ! in_array($host, $hostsPermitidos, true)) {
            return false;
        }

        if ($host === 'goo.gl' && ! str_starts_with($path, '/maps')) {
            return false;
        }

        // Caso A: URL de inserción directa (/maps/embed?pb=...)
        if (str_starts_with($path, '/maps/embed')) {
            $enlaceExterno = $direccion !== ''
                ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($direccion)
                : null;

            // Extraer coordenadas exactas (!2dLNG!3dLAT) dentro del parámetro pb= para el botón "Abrir en Maps"
            if (preg_match('/!2d(-?\d+\.\d+)!3d(-?\d+\.\d+)/', $entrada, $pbCoords)) {
                $enlaceExterno = "https://www.google.com/maps/search/?api=1&query={$pbCoords[2]},{$pbCoords[1]}";
            }

            return [
                'raw' => $entrada,
                'embed' => $entrada,
                'enlace' => $enlaceExterno,
            ];
        }

        $urlParaAnalizar = $entrada;

        // Caso B: Si es enlace corto (maps.app.goo.gl), resolver redirección para extraer coordenadas exactas
        if ($host === 'maps.app.goo.gl' || $host === 'goo.gl') {
            try {
                $respuesta = Http::timeout(4)
                    ->withOptions(['allow_redirects' => false])
                    ->head($entrada);

                $destino = $respuesta->header('Location');
                if ($destino && str_starts_with($destino, 'https://')) {
                    $urlParaAnalizar = $destino;
                }
            } catch (\Throwable $e) {
                // Si el servidor no tiene salida externa, continúa con el respaldo inferior
            }
        }

        // Prioridad 1 en URLs de Google Maps: coordenadas exactas del pin (!3dLAT!4dLNG)
        if (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $urlParaAnalizar, $pinCoords)) {
            return [
                'raw' => $entrada,
                'embed' => "https://maps.google.com/maps?q={$pinCoords[1]},{$pinCoords[2]}&t=&z=17&ie=UTF8&iwloc=&output=embed",
                'enlace' => $entrada,
            ];
        }

        // Prioridad 2: coordenadas de vista (@lat,lng)
        if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $urlParaAnalizar, $viewCoords)) {
            return [
                'raw' => $entrada,
                'embed' => "https://maps.google.com/maps?q={$viewCoords[1]},{$viewCoords[2]}&t=&z=17&ie=UTF8&iwloc=&output=embed",
                'enlace' => $entrada,
            ];
        }

        // Prioridad 3: nombre de lugar en ruta (/maps/place/Nombre)
        if (preg_match('#/maps/place/([^/]+)#', parse_url($urlParaAnalizar, PHP_URL_PATH) ?? '', $lugar)) {
            $busqueda = urldecode(str_replace('+', ' ', $lugar[1]));

            return [
                'raw' => $entrada,
                'embed' => 'https://maps.google.com/maps?q=' . urlencode($busqueda) . '&t=&z=17&ie=UTF8&iwloc=&output=embed',
                'enlace' => $entrada,
            ];
        }

        // Respaldo final usando dirección escrita si el enlace corto no pudo resolverse
        $embedRespaldo = $direccion !== ''
            ? 'https://maps.google.com/maps?q=' . urlencode($direccion) . '&t=&z=17&ie=UTF8&iwloc=&output=embed'
            : null;

        return [
            'raw' => $entrada,
            'embed' => $embedRespaldo,
            'enlace' => $entrada,
        ];
    }
}