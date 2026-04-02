<?php

namespace App\Observers;

use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    public function created(Model $model)
    {
        $this->log($model, 'create');
    }

    public function updated(Model $model)
    {
        // Solo registrar si hay cambios relevantes
        // Si no hay cambios, no registrar
        if ($model->wasChanged()) {
            $this->log($model, 'update');
        }
    }

    public function deleted(Model $model)
    {
        $this->log($model, 'delete');
    }

    protected function log(Model $model, string $action)
    {
        // Clase base del modelo
        $className = class_basename($model);
        $module = $this->getModuleName($className);

        // Atributos ocultos
        $hiddenAttributes = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'avatar'];

        // Descripcion
        $description = '';
        if ($action === 'create') {
            $description = "Nuevo registro en {$module}";
        } elseif ($action === 'update') {
            $description = "Actualización en {$module}";

            // Caso especial para actualizaciones de usuarios
            if ($className === 'User') {
                if (auth()->id() === $model->id) {
                    $description = 'Actualización de perfil propio';
                } else {
                    $description = "Actualización de usuario: {$model->name}";
                }
            }
        } elseif ($action === 'delete') {
            $description = "Eliminación en {$module}";
        }

        $properties = null;
        if ($action === 'update') {
            $old = collect($model->getOriginal())->except($hiddenAttributes)->toArray();
            $new = collect($model->getChanges())->except($hiddenAttributes)->toArray();

            // Solo registrar si hay cambios relevantes
            if (empty($new)) {
                return;
            }

            $properties = [
                'old' => $old,
                'attributes' => $new,
            ];
        } elseif ($action === 'create') {
            $properties = [
                'attributes' => collect($model->getAttributes())->except($hiddenAttributes)->toArray(),
            ];
        }

        ActivityLogger::log(
            $action,
            $module,
            $description,
            $model,
            $properties
        );
    }

    protected function getModuleName($className)
    {
        return match ($className) {
            'User' => 'Usuarios',
            'SimCard' => 'Inventario SIM',
            'GpsDevice' => 'Inventario GPS',
            'Material' => 'Inventario Materiales',
            'Ticket' => 'Soporte / Tickets',
            'Distribution' => 'Distribuciones',
            'DistributionDrop' => 'Entregas (Drops)',
            'DistributionReturn' => 'Devoluciones',
            'Role' => 'Roles',
            'Permission' => 'Permisos',
            'AppSetting' => 'Configuración',
            'GpsBatch' => 'Lotes GPS',
            'SimCardBatch' => 'Lotes SIM',
            'Warehouse' => 'Almacenes',
            'Client' => 'Clientes',
            'ClientContract' => 'Contratos',
            'ContractType' => 'Tipos de Contrato',
            'DistributionPoint' => 'Ubicaciones / Distribuidoras',
            'MaterialBatch' => 'Lotes Material',
            'Sale' => 'Ventas',
            'TicketMessage' => 'Mensajes de Ticket',
            default => $className
        };
    }
}
