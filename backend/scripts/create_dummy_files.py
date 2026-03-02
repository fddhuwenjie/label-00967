import re
import os

script_dir = os.path.dirname(os.path.abspath(__file__))
base_dir = os.path.dirname(script_dir)
sql_file = os.path.join(base_dir, 'database', 'init.sql')

with open(sql_file, 'r') as f:
    content = f.read()

# Extract file paths from INSERT statements
# pattern matches: '/uploads/...'
matches = re.findall(r"'/uploads/[^']+'", content)

for path in matches:
    # Remove quotes
    rel_path = path.strip("'")
    # Construct full path
    full_path = os.path.join(base_dir, rel_path.lstrip('/'))
    
    # Create directory if not exists
    os.makedirs(os.path.dirname(full_path), exist_ok=True)
    
    # Create file if not exists
    if not os.path.exists(full_path):
        with open(full_path, 'w') as f:
            f.write(f"Dummy content for {os.path.basename(full_path)}")
        print(f"Created: {rel_path}")
    else:
        print(f"Exists: {rel_path}")
