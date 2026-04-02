function gpsProgramming(config) {
    /**
     * Componente de Programación de GPS (Masiva)
     * Administra el escaneo, vinculación y envío por lotes de dispositivos GPS con sus respectivas SIM Cards.
     */
    return {
        // --- TRADUCCIONES Y ESTADO ---
        statusTranslations: {
            'stock': 'En Stock',
            'checked': 'Revisado',
            'programmed': 'Programado',
            'damaged': 'Dañado',
            'pending_check': 'Pendiente Revisión',
            'pending_reception': 'Pendiente Recepción',
            'distributed': 'Distribuido',
            'installed': 'Instalado'
        },

        translateStatus(status) {
            if (!status) return 'N/A';
            return this.statusTranslations[status.toLowerCase()] || status;
        },

        // --- MODELOS DE DATOS Y ESTADOS ---
        gpsImei: '',
        simIccid: '',
        gpsData: null,
        simData: null,

        // Sugerencias Dinámicas
        gpsSuggestions: [],
        showGpsDropdown: false,
        simSuggestions: [],
        showSimDropdown: false,

        // Estados de Control
        gpsLocked: false,
        simLocked: false,
        isLinking: false,
        pendingLinks: [], // Array de memoria para enviar múltiples GPS/SIM

        // Estados del Escáner
        html5QrcodeScanner: null,
        showScanner: false,
        isScannerStarting: false,
        scannerTarget: null,

        // --- CICLO DE VIDA ---
        init() {
            this.$nextTick(() => this.$refs.gpsInput.focus());
        },

        // --- SUGERENCIAS Y AUTOCOMPLETADO ---
        async fetchGpsSuggestions() {
            if (this.gpsImei.length < 2) {
                this.gpsSuggestions = [];
                this.showGpsDropdown = false;
                return;
            }

            try {
                const response = await fetch(config.routes.gpsAutocomplete, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        q: this.gpsImei
                    })
                });

                const data = await response.json();
                this.gpsSuggestions = data;
                this.showGpsDropdown = data.length > 0;
            } catch (error) {
                this.gpsSuggestions = [];
                this.showGpsDropdown = false;
            }
        },

        selectGpsSuggestion(value) {
            this.gpsImei = value;
            this.showGpsDropdown = false;
            this.lookupGps();
        },

        async fetchSimSuggestions() {
            if (this.simIccid.length < 2) {
                this.simSuggestions = [];
                this.showSimDropdown = false;
                return;
            }

            try {
                const response = await fetch(config.routes.simAutocomplete, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        q: this.simIccid
                    })
                });

                const data = await response.json();
                this.simSuggestions = data;
                this.showSimDropdown = data.length > 0;
            } catch (error) {
                this.simSuggestions = [];
                this.showSimDropdown = false;
            }
        },

        selectSimSuggestion(value) {
            this.simIccid = value;
            this.showSimDropdown = false;
            this.lookupSim();
        },

        // --- BÚSQUEDA Y VALIDACIÓN ---
        async lookupGps() {
            if (!this.gpsImei) return;

            try {
                const response = await fetch(config.routes.gpsSearch, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        imei: this.gpsImei
                    })
                });

                const data = await response.json();

                if (response.ok && data.status === 'success') {
                    this.gpsData = data.data;
                    this.gpsLocked = true;
                    // Auto focus next input
                    setTimeout(() => this.$refs.simInput.focus(), 100);
                } else {
                    throw new Error(data.message || 'Error al buscar GPS');
                }
            } catch (error) {
                this.gpsData = null;
                this.gpsLocked = false;
                Swal.fire({
                    icon: 'error',
                    title: 'GPS no encontrado',
                    text: error.message,
                    confirmButtonColor: '#3b82f6',
                    customClass: {
                        popup: 'rounded-2xl'
                    }
                });
                this.gpsImei = '';
                this.$nextTick(() => this.$refs.gpsInput.focus());
            }
        },

        async lookupSim() {
            if (!this.simIccid) return;

            try {
                const response = await fetch(config.routes.simSearch, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        iccid: this.simIccid
                    })
                });

                const data = await response.json();

                if (response.ok && data.status === 'success') {
                    this.simData = data.data;
                    this.simLocked = true;
                } else {
                    throw new Error(data.message || 'Error al buscar SIM Card');
                }
            } catch (error) {
                this.simData = null;
                this.simLocked = false;
                Swal.fire({
                    icon: 'warning',
                    title: 'SIM no válida',
                    text: error.message,
                    confirmButtonColor: '#3b82f6',
                    customClass: {
                        popup: 'rounded-2xl'
                    }
                });
                this.simIccid = '';
                this.$nextTick(() => this.$refs.simInput.focus());
            }
        },

        // --- GESTIÓN DE LISTA TEMPORAL (LOTE) ---
        addToList() {
            if (!this.gpsData || !this.simData) return;

            // Verificar si el GPS o la SIM ya se metieron a la lista
            const alreadyInList = this.pendingLinks.some(link => link.gps.id === this.gpsData.id || link.sim.id === this.simData.id);
            if (alreadyInList) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Duplicado en la Lista',
                    text: 'Este GPS o esta Tarjeta SIM ya han sido agregados a la lista de programación masiva de abajo.',
                    confirmButtonColor: '#f59e0b',
                    customClass: { popup: 'rounded-2xl' }
                });
                return;
            }

            // Empujar a la lista visual
            this.pendingLinks.push({
                gps: this.gpsData,
                sim: this.simData
            });

            // Limpiar campos visualmente para el escáner del siguiente dispositivo
            this.resetEverything();
            Swal.fire({
                icon: 'success',
                title: '¡Añadido!',
                text: 'Se sumó a la lista. Continúa escaneando el siguiente.',
                toast: true,
                position: 'bottom-end',
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true
            });
        },

        removeFromList(index) {
            this.pendingLinks.splice(index, 1);
        },

        // --- PERSISTENCIA Y ENVÍO ---
        async submitLinks() {
            if (this.pendingLinks.length === 0) return;

            this.isLinking = true;

            try {
                const requestPayload = {
                    links: this.pendingLinks.map(link => ({
                        gps_id: link.gps.id,
                        sim_id: link.sim.id
                    }))
                };

                const response = await fetch(config.routes.linkSubmit, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(requestPayload)
                });

                const data = await response.json();

                if (response.ok && data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Lote Guardado!',
                        text: data.message || 'Se han programado todos los equipos GPS vinculándolos a su respectiva SIM.',
                        confirmButtonColor: '#10b981',
                        timer: 3000,
                        showConfirmButton: false,
                        customClass: {
                            popup: 'rounded-2xl'
                        }
                    });

                    // Vaciamos y reiniciamos todo el entorno
                    this.pendingLinks = [];
                    this.resetEverything();
                } else {
                    throw new Error(data.message || 'Error grave al enlazar los dispositivos en el servidor');
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error Lógico o de Permisos',
                    text: error.message,
                    confirmButtonColor: '#ef4444',
                    customClass: {
                        popup: 'rounded-2xl'
                    }
                });
            } finally {
                this.isLinking = false;
            }
        },

        // --- UTILIDADES DE REINICIO ---
        resetGps() {
            this.gpsData = null;
            this.gpsLocked = false;
            this.gpsImei = '';
            this.resetSim(); // Reset sim too if gps is changed
            this.$nextTick(() => this.$refs.gpsInput.focus());
        },

        resetSim() {
            this.simData = null;
            this.simLocked = false;
            this.simIccid = '';
            if (this.gpsLocked) {
                this.$nextTick(() => this.$refs.simInput.focus());
            }
        },

        resetEverything() {
            this.resetGps();
        },

        // --- INTEGRACIÓN DE ESCÁNER (Html5Qrcode) ---
        async startScanner(target) {
            this.scannerTarget = target;
            this.showScanner = true;
            this.isScannerStarting = true;

            // Esperar a que Alpine renderice el modal
            await this.$nextTick();

            try {
                if (!this.html5QrcodeScanner) {
                    this.html5QrcodeScanner = new Html5Qrcode("reader");
                }

                this.html5QrcodeScanner.start({
                        facingMode: "environment"
                    }, {
                        fps: 10,
                        qrbox: {
                            width: 250,
                            height: 150
                        }
                    },
                    (decodedText, decodedResult) => {
                        this.onScanSuccess(decodedText);
                    },
                    (errorMessage) => {
                        // Ignorar errores de escaneo borroso
                    }
                ).then(() => {
                    this.isScannerStarting = false;
                }).catch((err) => {
                    this.isScannerStarting = false;
                    console.error("Camera start failed", err);
                    Swal.fire({
                        icon: 'error',
                        title: 'Cámara Inaccesible',
                        text: 'No se pudo acceder a la cámara. Revisa los permisos e inténtalo de nuevo.',
                        confirmButtonColor: '#3b82f6',
                        customClass: {
                            popup: 'rounded-2xl'
                        }
                    });
                    this.stopScanner();
                });
            } catch (e) {
                this.isScannerStarting = false;
                console.error('Html5Qrcode initialization error', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error de Librería',
                    text: 'El escáner no está disponible. Recarga la página o revisa la conexión.',
                    confirmButtonColor: '#3b82f6',
                });
                this.stopScanner();
            }
        },

        stopScanner() {
            if (this.html5QrcodeScanner && this.html5QrcodeScanner.isScanning) {
                this.html5QrcodeScanner.stop().then(() => {
                    this.showScanner = false;
                    this.html5QrcodeScanner.clear();
                }).catch(err => {
                    console.error('Failed to stop scanner.', err);
                    this.showScanner = false;
                });
            } else {
                this.showScanner = false;
            }
        },

        onScanSuccess(decodedText) {
            this.stopScanner();

            if (this.scannerTarget === 'gps') {
                this.gpsImei = decodedText;
                this.lookupGps();
            } else if (this.scannerTarget === 'sim') {
                this.simIccid = decodedText;
                this.lookupSim();
            }
        }
    }
}
