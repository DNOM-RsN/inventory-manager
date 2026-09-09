import sys

with open(r'c:\DevStack-Pro\www\inventary-manager\resources\views\pages\crm\sales\create.blade.php', 'r', encoding='utf-8') as f:
    lines = f.readlines()

depth = 0
for i, line in enumerate(lines):
    if 'id="form-venta"' in line:
        print(f'Form start: {i+1}, depth: {depth}')
    if 'grid-cols-12' in line:
        print(f'Grid start: {i+1}, depth: {depth}')
    
    depth += line.count('<div')
    depth -= line.count('</div')
    
    if depth == 1 and i > 126:
        print(f'Depth returns to 1 at line: {i+1}')
