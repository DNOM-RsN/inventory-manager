<?php

namespace App;

/**
 * Estados del embudo de ventas y CRM.
 * Representa el ciclo de vida completo del cliente.
 */
enum CrmStatus: string
{
    case Prospecto = 'prospecto';
    case PromesaPago = 'promesa_pago';
    case PagoPendiente = 'pago_pendiente';
    case ComprobanteRecibido = 'comprobante_recibido';
    case ProcesoCreacion = 'proceso_creacion';
    case Entregado = 'entregado';
    case SeguimientoPostventa = 'seguimiento_postventa';
    case NoInteresado = 'no_interesado';

    /**
     * Etiqueta legible para mostrar en la interfaz.
     */
    public function label(): string
    {
        return match ($this) {
            self::Prospecto => 'Prospecto',
            self::PromesaPago => 'Promesa de Pago',
            self::PagoPendiente => 'Pago Pendiente',
            self::ComprobanteRecibido => 'Comprobante Recibido',
            self::ProcesoCreacion => 'Proceso Creación',
            self::Entregado => 'Entregado / Activo',
            self::SeguimientoPostventa => 'Post-Venta',
            self::NoInteresado => 'No Interesado',
        };
    }

    /**
     * Color de badge para el tablero Kanban.
     */
    public function color(): string
    {
        return match ($this) {
            self::Prospecto => 'secondary',
            self::PromesaPago => 'warning',
            self::PagoPendiente => 'danger',
            self::ComprobanteRecibido => 'info',
            self::ProcesoCreacion => 'primary',
            self::Entregado => 'success',
            self::SeguimientoPostventa => 'light',
            self::NoInteresado => 'dark',
        };
    }
}
