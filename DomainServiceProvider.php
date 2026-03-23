<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\File;

final class DomainServiceProvider extends ServiceProvider
{
    /**
     * Registra automáticamente los enlaces entre Interfaces de Dominio 
     * y sus implementaciones de Infraestructura.
     */
    public function register(): void
    {
        $srcPath = base_path('src');

        if (!File::exists($srcPath)) {
            return;
        }

        // Iterar sobre todos los archivos del directorio src/
        foreach (File::allFiles($srcPath) as $file) {
            $path = $file->getRealPath();

            // Filtrar solo las interfaces de los repositorios en el Dominio
            if (
                str_contains($path, 'Domain' . DIRECTORY_SEPARATOR . 'Contracts')
                && str_ends_with($path, 'RepositoryInterface.php')
            ) {

                // 1. Extraer el namespace de la Interfaz
                $relativePath = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path);
                $cleanPath = str_replace(['/', '\\', '.php'], ['\\', '\\', ''], $relativePath);
                $interfaceClass = ucfirst($cleanPath); // Ej: Src\IdentityAccess\Role\Domain\Contracts\RoleRepositoryInterface

                // 2. Inferir matemáticamente el namespace de la Implementación
                // Reemplazamos las rutas y prefijos basados en tus Stubs
                $implementationClass = str_replace(
                    ['Domain\\Contracts\\', 'RepositoryInterface'],
                    ['Infrastructure\\Persistence\\Repositories\\Eloquent', 'Repository'],
                    $interfaceClass
                ); // Ej: Src\IdentityAccess\Role\Infrastructure\Persistence\Repositories\EloquentRoleRepository

                // 3. Registrar en el contenedor si ambas clases existen en memoria
                if (interface_exists($interfaceClass) && class_exists($implementationClass)) {
                    $this->app->bind($interfaceClass, $implementationClass);
                }
            }
        }
    }
}
