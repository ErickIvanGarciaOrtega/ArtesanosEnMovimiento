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
        ]);

        // Excluimos tokens y los campos de las imágenes
        $datos = $request->except(['_token', '_method', 'site_logo', 'home_banner_image', 'home_promo_image']);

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
}