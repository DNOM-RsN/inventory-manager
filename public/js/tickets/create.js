function ticketForm(config) {
    return {
        routes: config.routes,
        plate: config.oldPlate || '',
        imei: '',
        vehicle_model: '',
        client_name: '',
        assetType: config.oldAssetType || '',
        history: { count: 0 },

        init() {
            if (this.plate) {
                this.checkPlate();
            }
        },

        async checkPlate() {
            if (!this.plate || this.plate.trim().length < 4) {
                this.history = { count: 0 };
                return;
            }

            try {
                const response = await fetch(`${this.routes.checkPlate}?plate=${encodeURIComponent(this.plate.trim())}`);
                if (response.ok) {
                    const data = await response.json();
                    this.history = data;
                    
                    // Auto-populate if fields are empty
                    if (data.imei && !this.imei) this.imei = data.imei;
                    if (data.vehicle_model && !this.vehicle_model) this.vehicle_model = data.vehicle_model;
                    if (data.client_name && !this.client_name) this.client_name = data.client_name;
                }
            } catch (error) {
                console.error("Error al consultar historial", error);
            }
        }
    }
}
