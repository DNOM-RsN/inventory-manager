function distributionCreate(config) {
    return {
        routes: config.routes, // { searchDistribution, searchImei, availableBoxes, byBox, store }
        type: '',
        drops: [],
        sourceId: config.preselectedSource || '',
        isDirect: false,
        showCamera: false,
        activeDropIndex: null,
        html5QrcodeScanner: null,
        scanQuery: '',
        scanMessage: '',
        scanMode: 'barcode',
        init() {
            this.addDrop();
        },

        addDrop() {
            this.drops.push({
                point_id: '',
                notes: '',
                target_qty: 1,
                items: []
            });
        },

        removeDrop(index) {
            this.drops.splice(index, 1);
        },

        get activeDropName() {
            if (this.activeDropIndex === null) return '';
            return 'Punto #' + (this.activeDropIndex + 1);
        },

        addManualItem(dropIndex, type = 'gps') {
            this.drops[dropIndex].items.push({
                type: type,
                id: '',
                quantity: 1
            });
        },

        initTomSelect(el, item) {
            const self = this;
            const ts = new TomSelect(el, {
                valueField: 'value',
                labelField: 'text',
                searchField: 'text',
                load: function(query, callback) {
                    if(!query.length) return callback();
                    fetch(`${self.routes.searchDistribution}?q=${encodeURIComponent(query)}&source_id=${self.sourceId}`)
                        .then(response => response.json())
                        .then(json => {
                            callback(json);
                        }).catch(()=>{
                            callback();
                        });
                },
                onChange: function(value) {
                    if (!value) return;
                    
                    // Count how many times this ID appears in all drops
                    let count = 0;
                    self.drops.forEach(drop => {
                        drop.items.forEach(i => {
                            if (i.type === 'gps' && i.id == value) {
                                count++;
                            }
                        });
                    });

                    // If count > 1, it means it's a duplicate (one is the current selection)
                    if (count > 1) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'GPS Duplicado',
                            text: 'Este equipo ya ha sido agregado a la distribución (individualmente o en una caja).',
                            confirmButtonText: 'Entendido',
                            customClass: {
                                confirmButton: 'bg-brand-600 rounded-lg px-4 py-2 text-white font-bold'
                            }
                        });
                        this.setValue('', true); // Clear the selection
                        item.id = ''; // Sync with Alpine model
                    } else {
                        item.id = value; // Update Alpine model
                    }
                }
            });

            // If item was added programmatically (like from a box scan)
            // Make sure TomSelect knows about its pre-existing value and text
            if (item.id && item.imei) {
                ts.addOption({ value: item.id, text: item.imei });
                ts.setValue(item.id, true);
            }
        },

        startScanner(dropIndex) {
            this.activeDropIndex = dropIndex;
            this.showCamera = true;
            this.$nextTick(() => {
                this.initCamera();
            });
        },

        stopScanner() {
            if (this.html5QrcodeScanner) {
                this.html5QrcodeScanner.stop().then(() => {
                    this.html5QrcodeScanner.clear();
                    this.html5QrcodeScanner = null;
                }).catch(err => console.error(err));
            }
            this.showCamera = false;
            this.activeDropIndex = null;
        },

        setScanMode(mode) {
            this.scanMode = mode;
            if (this.html5QrcodeScanner) {
                this.html5QrcodeScanner.stop().then(() => {
                    this.initCamera();
                });
            }
        },

        initCamera() {
            const formats = [
                Html5QrcodeSupportedFormats.QR_CODE,
                Html5QrcodeSupportedFormats.CODE_128,
                Html5QrcodeSupportedFormats.EAN_13,
            ];

            this.html5QrcodeScanner = new Html5Qrcode("reader");
            const config = {
                fps: 10,
                qrbox: this.scanMode === 'qr' ? {
                    width: 250,
                    height: 250
                } : {
                    width: 300,
                    height: 150
                },
                formatsToSupport: formats,
                useBarCodeDetectorIfSupported: true
            };

            this.html5QrcodeScanner.start({
                    facingMode: "environment"
                }, config,
                (decodedText) => {
                    this.scanQuery = decodedText;
                    this.handleScan(decodedText);
                },
                (errorMessage) => {}
            );
        },

        handleScan(code) {
            this.scanMessage = '';
            const currentDrop = this.drops[this.activeDropIndex];

            // 1. Check if Box (Boxno:...)
            const boxMatch = code.match(/Boxno:([A-Z0-9]+)/i);
            const boxNo = boxMatch ? boxMatch[1] : null;

            if (boxNo) {
                this.fetchBoxAndAdd(this.activeDropIndex, boxNo);
                return;
            }

            // 2. Individual IMEI (15 digits)
            const imeiMatch = code.match(/\d{15}/);
            if (imeiMatch) {
                const imei = imeiMatch[0];
                fetch(`${this.routes.searchImei}?imei=${imei}&source_id=${this.sourceId}`)
                    .then(res => {
                        if(!res.ok) throw new Error('Error de red');
                        return res.json();
                    })
                    .then(gps => {
                        if (gps && gps.id) {
                            if (this.itemExists(gps.id)) {
                                this.scanMessage = 'Error: GPS ya agregado.';
                            } else {
                                this.drops[this.activeDropIndex].items.push({
                                    type: 'gps',
                                    id: gps.id,
                                    imei: gps.imei,
                                    quantity: 1
                                });
                                this.scanMessage = 'GPS agregado: ' + imei;
                            }
                        } else {
                            this.scanMessage = 'Error: GPS no encontrado en inventario.';
                        }
                    })
                    .catch(err => {
                        console.error("Error al buscar IMEI", err);
                        this.scanMessage = 'Error de conexión al buscar el IMEI.';
                    });
            }
        },

        itemExists(id) {
            return this.drops.some(drop => drop.items.some(item => item.type === 'gps' && item.id == id));
        },

        getDropGpsCount(index) {
            return this.drops[index].items.filter(i => i.type === 'gps').length;
        },

        addBox(dropIndex) {
            fetch(`${this.routes.availableBoxes}?source_id=${this.sourceId}`)
                .then(res => {
                    if(!res.ok) throw new Error('Error al obtener cajas');
                    return res.json();
                })
                .then(boxes => {
                    const availableBoxes = Object.keys(boxes);
                    if (availableBoxes.length === 0) {
                        Swal.fire('Atención', 'No hay cajas con dispositivos disponibles en stock.', 'warning');
                        return;
                    }

                    Swal.fire({
                        title: 'Seleccionar Caja',
                        input: 'select',
                        inputOptions: availableBoxes.reduce((acc, curr) => ({
                            ...acc,
                            [curr]: curr + ` (${boxes[curr]} disp.)`
                        }), {}),
                        inputPlaceholder: 'Seleccione una caja',
                        showCancelButton: true,
                        confirmButtonText: 'Agregar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed && result.value) {
                            this.addFromBox(dropIndex, result.value);
                        }
                    });
                });
        },

        addFromBox(dropIndex, boxNo) {
            this.fetchBoxAndAdd(dropIndex, boxNo);
        },

        fetchBoxAndAdd(dropIndex, boxNo) {
            fetch(`${this.routes.byBox}?box=${boxNo}&source_id=${this.sourceId}`)
                .then(res => {
                    if(!res.ok) throw new Error('Network error');
                    return res.json();
                })
                .then(gpsInBox => {
                    let added = 0;
                    gpsInBox.forEach(gps => {
                        if (!this.itemExists(gps.id)) {
                            this.drops[dropIndex].items.push({
                                type: 'gps',
                                id: gps.id,
                                imei: gps.imei,
                                quantity: 1,
                                box_no: boxNo
                            });
                            added++;
                        }
                    });

                    const isScanning = this.showCamera && this.activeDropIndex === dropIndex;

                    if (added > 0) {
                        const msg = `Caja ${boxNo}: ${added} GPS agregados.`;
                        if (isScanning) this.scanMessage = msg;
                        else window.showToast ? window.showToast('success', msg) : Swal.fire('Éxito', msg, 'success');
                    } else {
                        const msg = `Caja ${boxNo} ya está escaneada o vacía.`;
                        if (isScanning) this.scanMessage = msg;
                        else Swal.fire('Atención', msg, 'warning');
                    }
                })
                .catch(error => {
                    console.error('Fetch box error:', error);
                    const isScanning = this.showCamera && this.activeDropIndex === dropIndex;
                    const msg = 'Error de red al consultar la caja.';
                    if (isScanning) this.scanMessage = msg;
                    else Swal.fire('Error', msg, 'error');
                });
        },

        onSourceChange() {
            if (this.drops.some(d => d.items.length > 0)) {
                Swal.fire({
                    title: '¿Cambiar origen?',
                    text: 'Al cambiar el origen se limpiarán los artículos ya agregados para evitar inconsistencias de inventario.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, limpiar y cambiar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.drops.forEach(d => d.items = []);
                    } else {
                        // Revert sourceId if possible (need to store old value)
                        // For now we just warn
                    }
                });
            }
        },

        submitForm(e) {
            if (this.isDirect) {
                Swal.fire({
                    title: '¿Confirmar Entrega Directa?',
                    text: 'Esta acción procesará la entrega inmediata de todos los equipos. No se requerirá confirmación técnica.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, Procesar Entrega',
                    cancelButtonText: 'Revisar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        e.target.submit();
                    }
                });
            } else {
                e.target.submit();
            }
        }
    }
}
