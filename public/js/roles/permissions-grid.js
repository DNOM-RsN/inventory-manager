document.addEventListener('alpine:init', () => {
    if (window.permissionTableInitialized) return;
    window.permissionTableInitialized = true;

    Alpine.data('permissionTable', (initialPermissions = []) => ({
        selectedPermissions: initialPermissions.map(id => id.toString()),
        allSelected: false,

        init() {
            this.checkAllState();
        },

        toggleAll() {
            if (this.allSelected) {
                const allIds = Array.from(document.querySelectorAll(
                    'input[name="permissions[]"]')).map(el => el.value);
                this.selectedPermissions = this.selectedPermissions.filter(id => !allIds
                    .includes(id));
                this.allSelected = false;
            } else {
                const allIds = Array.from(document.querySelectorAll(
                    'input[name="permissions[]"]')).map(el => el.value);
                const combined = new Set([...this.selectedPermissions, ...allIds]);
                this.selectedPermissions = Array.from(combined);
                this.allSelected = true;
            }
        },

        toggleModule(moduleSlug) {
            const moduleCheckboxes = Array.from(document.querySelectorAll(
                `.module-checkbox-${moduleSlug}`));
            const moduleIds = moduleCheckboxes.map(el => el.value);
            const allModuleSelected = moduleIds.every(id => this.selectedPermissions.includes(
                id));

            if (allModuleSelected) {
                this.selectedPermissions = this.selectedPermissions.filter(id => !moduleIds
                    .includes(id));
            } else {
                const combined = new Set([...this.selectedPermissions, ...moduleIds]);
                this.selectedPermissions = Array.from(combined);
            }
            this.checkAllState();
        },

        togglePermission(id) {
            const sId = id.toString();
            if (this.selectedPermissions.includes(sId)) {
                this.selectedPermissions = this.selectedPermissions.filter(pid => pid !== sId);
            } else {
                this.selectedPermissions.push(sId);
            }
            this.checkAllState();
        },

        isModuleSelected(moduleSlug) {
            const moduleCheckboxes = Array.from(document.querySelectorAll(
                `.module-checkbox-${moduleSlug}`));
            if (moduleCheckboxes.length === 0) return false;
            return moduleCheckboxes.every(el => this.selectedPermissions.includes(el.value));
        },

        checkAllState() {
            const checkboxes = Array.from(document.querySelectorAll(
                'input[name="permissions[]"]'));
            if (checkboxes.length === 0) {
                this.allSelected = false;
                return;
            }
            this.allSelected = checkboxes.every(el => this.selectedPermissions.includes(el
                .value));
        }
    }));
});
