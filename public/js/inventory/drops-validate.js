function registerDelivery(config) {
    return {
        confirmedGps: config.confirmedGps || {},
        materialQtys: config.materialQtys || {},
        returns: [],

        markAllGps(val) {
            Object.keys(this.confirmedGps).forEach(k => this.confirmedGps[k] = val);
        },

        adjQty(id, delta, max) {
            let current = this.materialQtys[id] || 0;
            let newVal = current + delta;
            if (newVal >= 0 && newVal <= max) {
                this.materialQtys[id] = newVal;
            }
        },

        addReturn() {
            this.returns.push({
                item_id: ''
            });
        },

        removeReturn(index) {
            this.returns.splice(index, 1);
        },

        submitForm() {
            Swal.fire({
                title: '¿Confirmar Entrega?',
                text: "Se registrarán los equipos y materiales marcados. No podrás revertir este paso sin autorización.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, Registrar',
                cancelButtonText: 'Revisar de nuevo',
                backdrop: true,
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('deliveryForm').submit();
                }
            });
        }
    }
}
