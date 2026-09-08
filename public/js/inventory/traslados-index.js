document.addEventListener('alpine:init', () => {
    Alpine.data('transferManager', (config) => ({
        formData: {
            type: 'gps',
            warehouse_id: '',
            identifiers: '',
            box_code: ''
        },
        availableBoxes: {},
        selectedBoxes: [],
        currentBoxInput: '',
        loading: false,

        // Scanner props
        showCamera: false,
        scanSuccess: false,
        lastScannedCode: '',
        html5QrCode: null,

        init() {
            // Cargar las cajas disponibles al iniciar
            this.fetchAvailableBoxes();
        },

        fetchAvailableBoxes() {
            fetch(config.routes.availableBoxes)
                .then(res => res.json())
                .then(data => {
                    this.availableBoxes = data;
                })
                .catch(err => console.error("Error cargando cajas:", err));
        },

        addBoxToList() {
            const box = this.currentBoxInput.trim();
            if (!box) return;

            if (!this.availableBoxes[box]) {
                Swal.fire({ icon: 'error', title: 'Caja no encontrada', text: 'Esta caja no existe o no tiene dispositivos en stock.', confirmButtonColor: '#3b82f6' });
                return;
            }

            if (this.selectedBoxes.includes(box)) {
                Swal.fire({ icon: 'warning', title: 'Caja duplicada', text: 'Ya has agregado esta caja a la lista.', confirmButtonColor: '#3b82f6' });
                return;
            }

            this.selectedBoxes.push(box);
            this.currentBoxInput = '';
        },

        removeBoxFromList(index) {
            this.selectedBoxes.splice(index, 1);
        },

        // ------------------
        // Scanner Methods
        // ------------------
        startScanner() {
            this.showCamera = true;
            this.scanSuccess = false;
            this.lastScannedCode = '';

            // Esperar a que el modal se renderice
            setTimeout(() => {
                this.html5QrCode = new Html5Qrcode("qr-reader");
                const scannerConfig = {
                    fps: 10,
                    qrbox: { width: 250, height: 250 },
                    aspectRatio: 1.0
                };

                this.html5QrCode.start(
                    { facingMode: "environment" },
                    scannerConfig,
                    (decodedText, decodedResult) => {
                        // Evitar duplicados si lo lee muy rápido o seguidos
                        if (this.lastScannedCode !== decodedText) {
                            this.lastScannedCode = decodedText;
                            this.scanSuccess = true;

                            if (window.navigator.vibrate) window.navigator.vibrate(100);

                            if (this.formData.type === 'box') {
                                // Modo Caja: Cerrar el scanner y hacer la busqueda
                                this.currentBoxInput = decodedText;
                                this.showDropdown = true;
                                this.addBoxToList();
                                this.stopScanner();
                            } else {
                                // Añadir al textarea y salto de linea
                                const currentText = this.formData.identifiers.trim();
                                this.formData.identifiers = currentText ? currentText + '\n' + decodedText : decodedText;

                                // Flash the success then continue scanning
                                setTimeout(() => {
                                    this.scanSuccess = false;
                                    this.lastScannedCode = '';

                                    // Scroll to bottom of textarea
                                    const textarea = document.getElementById('identifiers_textarea');
                                    if (textarea) {
                                        textarea.scrollTop = textarea.scrollHeight;
                                    }
                                }, 800);
                            }
                        }
                    },
                    (errorMessage) => {
                        // Ignorar errores de no-read intermedios
                    }
                ).catch((err) => {
                    console.error("No se pudo iniciar la cámara", err);
                    Swal.fire('Error de Cámara', 'Verifica permisos o conexión.', 'error');
                    this.stopScanner();
                });
            }, 300);
        },

        stopScanner() {
            this.showCamera = false;
            if (this.html5QrCode && this.html5QrCode.getState() === 2) { // SCANNING
                this.html5QrCode.stop().then(() => {
                    this.html5QrCode.clear();
                }).catch(err => console.error("Error al detener cámara", err));
            }
        },

        get detectedCount() {
            if (this.formData.type === 'box') {
                // Sumar los dispositivos de todas las cajas seleccionadas
                return this.selectedBoxes.reduce((total, box) => total + (this.availableBoxes[box] || 0), 0);
            }
            if (!this.formData.identifiers.trim()) return 0;
            return this.formData.identifiers.trim().split(/[\r\n,]+/).filter(item => item.trim() !== '').length;
        },

        get filteredBoxes() {
            const term = this.currentBoxInput.toLowerCase().trim();
            if (!term) return this.availableBoxes;

            const filtered = {};
            for (const box in this.availableBoxes) {
                if (box.toLowerCase().includes(term)) {
                    filtered[box] = this.availableBoxes[box];
                }
            }
            return filtered;
        },

        submitTransfer() {
            if (this.formData.type === 'box') {
                if (this.selectedBoxes.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Oops...',
                        text: 'Debes añadir al menos una caja a la lista para transferir.',
                        confirmButtonColor: '#3b82f6',
                        confirmButtonText: 'Entendido'
                    });
                    return;
                }
                // Unir las cajas seleccionadas en un string para el envío
                this.formData.identifiers = this.selectedBoxes.join(',');
            } else if (this.detectedCount === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Oops...',
                    text: 'Debes ingresar al menos un identificador (IMEI o ICCID) para poder transferir.',
                    confirmButtonColor: '#3b82f6',
                    confirmButtonText: 'Entendido'
                });
                return;
            }

            this.loading = true;

            // Execute Axios or Fetch inside to prevent default
            fetch(config.routes.processTransfer, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.formData)
            })
            .then(response => response.json())
            .then(data => {
                this.loading = false;

                if (data.error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error de Procesamiento',
                        text: data.error,
                        confirmButtonColor: '#3b82f6'
                    });
                } else if (data.warning) {
                    // Parcialmente completado
                    Swal.fire({
                        icon: 'warning',
                        title: 'Transferencia Parcial',
                        html: `<b>${data.success}</b><br><br><span class="text-sm text-red-500">${data.warning}</span>`,
                        confirmButtonColor: '#eab308',
                        confirmButtonText: 'Hecho'
                    });
                    // Limpiar
                    this.formData.identifiers = '';
                } else {
                    // Éxito total
                    Swal.fire({
                        icon: 'success',
                        title: '¡Completado!',
                        text: data.success,
                        confirmButtonColor: '#10b981',
                        confirmButtonText: 'Genial'
                    });
                    this.formData.identifiers = '';

                    // Si era caja, actualizar la lista
                    if (this.formData.type === 'box') {
                        this.init();
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.loading = false;
                Swal.fire({
                    icon: 'error',
                    title: 'Error Inesperado',
                    text: 'Ocurrió un error al contactar al servidor. Revisa la consola.',
                    confirmButtonColor: '#3b82f6'
                });
            });
        }
    }));
});
