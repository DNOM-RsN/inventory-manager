"""
Fix 1: Pre-fill non-photo form fields with existing data from $pendingInstallation
Fix 2: Replace generic error handlers with detailed error handlers in all submitStepX functions
"""
import re

# ============================================================
# FIX 2: Update all submitStep2-16 to show real error messages
# ============================================================
blade_file = 'resources/views/pages/portal-tecnico/installation/create.blade.php'
with open(blade_file, 'r', encoding='utf-8') as f:
    content = f.read()

# Replace the generic else error handler in submitStep2-16 with a detailed version
old_else = "} else { typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error', text: 'Error al guardar los datos.'}) : alert('Error en los datos guardados'); }"
new_else = """} else {
                    let errMsg = data.message || 'Error al guardar los datos.';
                    if (data.errors) errMsg = Object.values(data.errors).flat().join('\\n');
                    typeof Swal !== 'undefined' ? Swal.fire({icon: 'error', title: 'Error de Validación', text: errMsg}) : alert(errMsg);
                }"""

content = content.replace(old_else, new_else)

# ============================================================
# FIX 1: Pre-fill select document_status_tachometer
# ============================================================
old_status = '''<select name="document_status_tachometer" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" required>
                    <option value="functional">Funcional</option>
                    <option value="notfunctional">No Funcional</option>
                </select>'''
new_status = '''<select name="document_status_tachometer" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" required>
                    <option value="functional" {{ isset($pendingInstallation) && $pendingInstallation->document_status_tachometer === 'functional' ? 'selected' : '' }}>Funcional</option>
                    <option value="notfunctional" {{ isset($pendingInstallation) && $pendingInstallation->document_status_tachometer === 'notfunctional' ? 'selected' : '' }}>No Funcional</option>
                </select>'''
content = content.replace(old_status, new_status)

# ============================================================
# FIX 1: Pre-fill select document_cut_type
# ============================================================
old_cut = '''<select name="document_cut_type" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" required>
                    <option value="start">Arranque</option>
                    <option value="ignition">Ignición</option>
                    <option value="pedal">Pedal</option>
                    <option value="push_button">Botón de encendido</option>
                    <option value="bomba">Bomba</option>'''
new_cut = '''<select name="document_cut_type" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" required>
                    <option value="start" {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'start' ? 'selected' : '' }}>Arranque</option>
                    <option value="ignition" {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'ignition' ? 'selected' : '' }}>Ignición</option>
                    <option value="pedal" {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'pedal' ? 'selected' : '' }}>Pedal</option>
                    <option value="push_button" {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'push_button' ? 'selected' : '' }}>Botón de encendido</option>
                    <option value="bomba" {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'bomba' ? 'selected' : '' }}>Bomba</option>'''
content = content.replace(old_cut, new_cut)

# ============================================================
# FIX 1: Pre-fill document_cut_location text input
# ============================================================
old_loc = 'name="document_cut_location" placeholder="Ubicación detallada"'
new_loc = 'name="document_cut_location" placeholder="Ubicación detallada" value="{{ isset($pendingInstallation) ? $pendingInstallation->document_cut_location : \'\' }}"'
content = content.replace(old_loc, new_loc)

# ============================================================
# FIX 1: Pre-fill document_observation_general textarea
# ============================================================
old_obs = "><textarea name=\"document_observation_general\""
new_obs = "><textarea name=\"document_observation_general\""
# Need to find and add the existing text content
old_obs_tag = '><textarea name="document_observation_general" placeholder="Observaciones Generales" rows="4"'
new_obs_tag = '>{{ isset($pendingInstallation) ? $pendingInstallation->document_observation_general : \'\' }}'
# This is a textarea, need to insert between tags
content = content.replace(
    '><textarea name="document_observation_general" placeholder="Observaciones Generales"',
    '><textarea name="document_observation_general" placeholder="Observaciones Generales"'
)
# The textarea content is between <textarea ...> and </textarea>
# Let's find and replace differently:
content = re.sub(
    r'(<textarea name="document_observation_general"[^>]*>)(</textarea>)',
    r'\1{{ isset($pendingInstallation) ? $pendingInstallation->document_observation_general : \'\' }}\2',
    content
)

with open(blade_file, 'w', encoding='utf-8') as f:
    f.write(content)

print("Done!")
