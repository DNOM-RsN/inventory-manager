import re
import os

blade_file = 'resources/views/pages/portal-tecnico/installation/create.blade.php'
with open(blade_file, 'r', encoding='utf-8') as f:
    content = f.read()

def replace_camera(match):
    name = match.group(1)
    tag = match.group(0)
    if 'existing-url=' in tag:
        return tag
    url_attr = f' existing-url="{{{{ isset($pendingInstallation) && $pendingInstallation->{name} ? asset($pendingInstallation->{name}) : \'\' }}}}" '
    return tag.replace('/>', url_attr + '/>')

new_content = re.sub(r'<x-forms\.camera-upload\s+name="([^"]+)"[^>]*/>', replace_camera, content)

with open(blade_file, 'w', encoding='utf-8') as f:
    f.write(new_content)
print("Blade updated")

ctrl_file = 'app/Http/Controllers/TechnicianPortalController.php'
with open(ctrl_file, 'r', encoding='utf-8') as f:
    ctrl = f.read()

def replace_val(match):
    name = match.group(1)
    # The original is usually 'required|image|max:10240'
    # We want to replace it with a conditional
    # Wait, the validation rule is like: 'document_vehicle_front' => 'required|image|max:10240',
    # We can replace the string literal 'required|image|max:10240' with $installation->{name} ? 'nullable|image|max:10240' : 'required|image|max:10240'
    return f"'{name}' => $installation->{name} ? 'nullable|image|max:10240' : 'required|image|max:10240'"

# Find blocks of validation inside fase methods where $installation is present
new_ctrl = re.sub(r"'([a-z_]+_photo|[a-z_]+_front|[a-z_]+_rear|[a-z_]+_right|[a-z_]+_left|[a-z_]+_cabin|[a-z_]+_tachometer|document_imeigps|document_iccid)'\s*=>\s*'required\|image\|max:10240'", replace_val, ctrl)

with open(ctrl_file, 'w', encoding='utf-8') as f:
    f.write(new_ctrl)
print("Controller updated")
