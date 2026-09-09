import re
import os

ctrl_file = 'app/Http/Controllers/TechnicianPortalController.php'
with open(ctrl_file, 'r', encoding='utf-8') as f:
    ctrl = f.read()

def replace_else(match):
    # match.group(0) is the entire if-else block
    # We want to remove the else { $data['...'] = $request->input('...'); }
    # Or just comment it out
    return match.group(1) + " "

# Match the else block for all photo fields
new_ctrl = re.sub(r'(\}\s*)else\s*\{\s*\$data\[\'[a-z_]+\'\]\s*=\s*\$request->input\(\'[a-z_]+\'\);\s*\}', replace_else, ctrl)

with open(ctrl_file, 'w', encoding='utf-8') as f:
    f.write(new_ctrl)
print("Controller else blocks removed")
