function ticketForm(config) {
    return {
        routes: config.routes,
        plate: config.oldPlate || '',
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
                    this.history = await response.json();
                }
            } catch (error) {
                console.error("Error al consultar historial", error);
            }
        }
    }
}
