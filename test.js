function installationWizard() {
    return {
        step: parseInt(localStorage.getItem('install_wizard_step')) || 1,
        documentId: localStorage.getItem('install_wizard_doc_id') || null,
        isLoading: false,
        successMessage: false,
        successTitle: '',
        successText: '',
        isNewClient: false,
        clientType: 'personal',
        clients: @json($clients ?? []),
        get filteredClients() {
            return (this.clients || []).filter(c => c.client_type === this.clientType);
        },
        sensors: [],
        goBack() {
            if(this.step > 1) {
                this.step--;
                window.scrollTo(0, 0);
            }
        },
        init() {
            this.$watch('step', val => {
                if(val) localStorage.setItem('install_wizard_step', val);
            });
            this.$watch('documentId', val => {
                if(val) localStorage.setItem('install_wizard_doc_id', val);
            });
        },
        addSensor() { this.sensors.push({ type: '' }); },
        showSuccessToast(msg) { this.successTitle = 'Â¡Paso Completado!'; this.successText = 'La informaciÃ³n y fotos se guardaron exitosamente.'; this.successMessage = true; setTimeout(() => { this.successMessage = false; }, 3000); window.scrollTo({ top: 0, behavior: 'smooth' }); },
        async submitStep1(event) {
            this.isLoading = true;
            try {
                let formData = new FormData(event.target);
                if (this.documentId) {
                    formData.append('document_id', this.documentId);
                }
                const res = await fetch('{{ route('tecnico-portal.installation.step1') }}', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(res.ok && data.success) {
                    this.documentId = data.document_id;
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else {
                    console.error(data);
                    let errMsg = 'Error en los datos guardados';
                    if (data.message) errMsg = data.message;
                    if (data.errors) errMsg += '\n' + Object.values(data.errors).flat().join('\n');
                    typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error de ValidaciÃ³n', text: errMsg}) : alert(errMsg);
                }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep2(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-2/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep3(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-3/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep4(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-4/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep5(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-5/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep6(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-6/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep7(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-7/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep8(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-8/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep9(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-9/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep10(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-10/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep11(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-11/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    if (data.requires_monitoring_auth) {
                        typeof Swal !== 'undefined' ? Swal.fire({
                            icon: 'warning',
                            title: 'Requiere AutorizaciÃ³n',
                            text: 'El IMEI estÃ¡ en inventario pero no le estÃ¡ asignado o no tiene SIM asociada. Se requiere que Monitoreo autorice su uso para continuar.',
                            confirmButtonText: 'Entendido'
                        }).then(() => { this.step++; });
                    } else {
                        this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                    }
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep12(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-12/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep13(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-13/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep14(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-14/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep15(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-15/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    this.showSuccessToast('Guardado con Ã©xito'); this.step++;
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
        async submitStep16(event) {
            this.isLoading = true;
            try {
                const res = await fetch(`/portal-tecnico/installation/step-16/${this.documentId}`, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if(data.success) {
                    localStorage.removeItem('install_wizard_step');
                    localStorage.removeItem('install_wizard_doc_id');
                    if(typeof Swal !== 'undefined') { Swal.fire({icon: 'success', title: 'Â¡Acta Finalizada!', text: 'El acta de instalaciÃ³n se ha guardado correctamente.', confirmButtonColor: '#3085d6', confirmButtonText: 'Continuar'}).then(() => { window.location.href = data.redirect; }); } else { window.location.href = data.redirect; }
                } else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }
            } catch(e) { console.error(e); }
            finally { this.isLoading = false; }
        },
    };
}
</script>
@endsection
