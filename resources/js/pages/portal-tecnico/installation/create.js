const registerInstallationWizard = () => {
    Alpine.data('installationWizard', (config) => {
        if (config.isNew) {
            localStorage.removeItem('install_wizard_step');
            localStorage.removeItem('install_wizard_doc_id');
        }

        return {
            step: parseInt(localStorage.getItem('install_wizard_step')) || config.step,
            documentId: localStorage.getItem('install_wizard_doc_id') || config.documentId,
            isLoading: false,
            successMessage: false,
            successTitle: '',
            successText: '',
            clientType: config.clientType,
            clients: [],
            isNewClient: false,
            workType: config.workType,
            selectedClientId: config.selectedClientId,
            clientUnits: [],
            selectedUnitPlate: config.selectedUnitPlate,
            imeiStatus: null,
            isAwaitingAuth: false,
            authPollingInterval: null,
            sensors: [],
            csrfToken: config.csrfToken,
            step1Route: config.step1Route,
            
            goBack() {
                if (this.step === 9 && this.workType === 'sensores') {
                    this.step = 1;
                    window.scrollTo(0, 0);
                } else if (this.step === 11 && this.workType === 'sensores') {
                    this.step = 9;
                    window.scrollTo(0, 0);
                } else if(this.step > 1) {
                    this.step--;
                    window.scrollTo(0, 0);
                }
            },
            init() {
                this.fetchClients();
                this.$watch('clientType', val => {
                    this.fetchClients();
                });
                this.$watch('step', val => {
                    if(val) localStorage.setItem('install_wizard_step', val);
                });
                this.$watch('documentId', val => {
                    if(val) localStorage.setItem('install_wizard_doc_id', val);
                });
            },
            async fetchClients() {
                try {
                    const res = await fetch(`/portal-tecnico/installation/clients-by-type?type=${this.clientType}`);
                    if (res.ok) {
                        this.clients = await res.json();
                    }
                } catch(e) { console.error(e); }
            },
            handleWorkTypeChange() {
                if (this.workType === 'sensores') {
                    this.isNewClient = false;
                    if (this.selectedClientId) {
                        this.fetchClientUnits();
                    }
                }
            },
            async fetchClientUnits() {
                if (this.workType !== 'sensores' || !this.selectedClientId) return;
                try {
                    const res = await fetch(`/portal-tecnico/installation/client-units?client_id=${this.selectedClientId}`);
                    if (res.ok) {
                        this.clientUnits = await res.json();
                    }
                } catch(e) { console.error(e); }
            },
            selectUnit(event) {
                const plate = event.target.value;
                const unit = this.clientUnits.find(u => u.document_plate === plate);
                if (unit) {
                    document.querySelector('input[name="document_plate"]').value = unit.document_plate || '';
                    document.querySelector('input[name="document_type"]').value = unit.document_type || '';
                    document.querySelector('input[name="document_brand"]').value = unit.document_brand || '';
                    document.querySelector('input[name="document_model"]').value = unit.document_model || '';
                    document.querySelector('input[name="document_year"]').value = unit.document_year || '';
                }
            },
            async checkImei(event) {
                let imei = event.target.value;
                if(!imei) { this.imeiStatus = null; return; }
                try {
                    const res = await fetch('/portal-tecnico/installation/check-imei', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                        body: JSON.stringify({ imei })
                    });
                    if (res.ok) {
                        this.imeiStatus = await res.json();
                    }
                } catch (e) { console.error(e); }
            },
            startAuthPolling() {
                this.authPollingInterval = setInterval(async () => {
                    if (!this.isAwaitingAuth) return;
                    try {
                        const res = await fetch(`/portal-tecnico/installation/check-monitoring-auth/${this.documentId}`);
                        const statusData = await res.json();
                        
                        if (!statusData.requires_auth || statusData.authorized) {
                            clearInterval(this.authPollingInterval);
                            this.isAwaitingAuth = false;
                            this.showSuccessToast('Autorización concedida');
                            this.step = this.workType === 'sensores' ? 9 : this.step + 1;
                        } else if (statusData.status === 'cancelled') {
                            clearInterval(this.authPollingInterval);
                            this.isAwaitingAuth = false;
                            typeof Swal !== 'undefined' ? Swal.fire('Rechazado', 'Monitoreo ha rechazado la instalación.', 'error') : alert('Instalación rechazada');
                        }
                    } catch(e) { console.error(e); }
                }, 5000);
            },
            addSensor() { this.sensors.push({ type: '' }); },
            showSuccessToast(msg) { this.successTitle = '¡Paso Completado!'; this.successText = 'La información y fotos se guardaron exitosamente.'; this.successMessage = true; setTimeout(() => { this.successMessage = false; }, 3000); window.scrollTo({ top: 0, behavior: 'smooth' }); },
            async submitStep(event, stepNumber) {
                this.isLoading = true;
                try {
                    let formData = new FormData(event.target);
                    let endpoint = '';
                    
                    if (stepNumber === 1) {
                        if (this.documentId) formData.append('document_id', this.documentId);
                        endpoint = this.step1Route;
                    } else {
                        endpoint = `/portal-tecnico/installation/step-${stepNumber}/${this.documentId}`;
                    }

                    const res = await fetch(endpoint, {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-CSRF-TOKEN': this.csrfToken, 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    
                    if((stepNumber === 1 ? res.ok && data.success : data.success)) {
                        if (stepNumber === 1) {
                            this.documentId = data.document_id;
                            if (data.requires_auth) {
                                this.isAwaitingAuth = true;
                                this.startAuthPolling();
                                return;
                            }
                            this.showSuccessToast('Guardado con éxito');
                            this.step = this.workType === 'sensores' ? 9 : 2;
                        } else if (stepNumber === 11) {
                            localStorage.removeItem('install_wizard_step');
                            localStorage.removeItem('install_wizard_doc_id');
                            if(typeof Swal !== 'undefined') { 
                                Swal.fire({icon: 'success', title: '¡Acta Finalizada!', text: 'El acta de instalación se ha guardado correctamente.', confirmButtonColor: '#3085d6', confirmButtonText: 'Continuar'}).then(() => { window.location.href = data.redirect; }); 
                            } else { 
                                window.location.href = data.redirect; 
                            }
                        } else if (stepNumber === 9) {
                            this.showSuccessToast('Guardado con éxito');
                            this.step = this.workType === 'sensores' ? 11 : 10;
                        } else {
                            this.showSuccessToast('Guardado con éxito');
                            this.step++;
                        }
                    } else {
                        if (stepNumber === 1) {
                            console.error(data);
                            let errMsg = 'Error en los datos guardados';
                            if (data.message) errMsg = data.message;
                            if (data.errors) errMsg += '\n' + Object.values(data.errors).flat().join('\n');
                            typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error de Validación', text: errMsg}) : alert(errMsg);
                        } else {
                            typeof Swal !== 'undefined' ? Swal.fire({icon: 'warning', title: '¡Ups!', text: 'Al parecer sucedió algo, por favor intenta de nuevo.'}) : alert('Ups, por favor intenta de nuevo.');
                        }
                    }
                } catch(e) { console.error(e); }
                finally { this.isLoading = false; }
            },
        };
    });
};

if (window.Alpine) {
    registerInstallationWizard();
} else {
    document.addEventListener('alpine:init', registerInstallationWizard);
}
