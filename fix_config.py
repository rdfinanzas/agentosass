#!/usr/bin/env python3
import re
import glob
import subprocess

# Fix all __tr() calls in config files
config_files = glob.glob('config/__*.php')

for file in config_files:
    print(f"Processing {file}...")
    with open(file, 'r', encoding='utf-8') as f:
        content = f.read()

    # Replace __tr('text') with 'text'
    content = re.sub(r"__tr\('([^']+)'\)", r"'\1'", content)

    # Replace __tr("text") with "text"
    content = re.sub(r'__tr\("([^"]+)"\)', r'"\1"', content)

    with open(file, 'w', encoding='utf-8') as f:
        f.write(content)

    print(f"Fixed {file}")

print("\nDone! Checking syntax...")
for file in config_files:
    result = subprocess.run(['php', '-l', file], capture_output=True, text=True)
    if result.returncode == 0:
        print(f"✓ {file}: OK")
    else:
        print(f"✗ {file}: ERROR")
        print(result.stdout)
