#!/usr/bin/env python3
import re
import glob

# Fix all broken placeholder lines
config_files = glob.glob('config/__*.php')

for file in config_files:
    print(f"Processing {file}...")
    with open(file, 'r', encoding='utf-8') as f:
        content = f.read()

    # Fix broken placeholder lines like 'placeholder' => text), to 'placeholder' => 'text',
    content = re.sub(r"'placeholder' => ([^',]+)\),", r"'placeholder' => \1,", content)

    with open(file, 'w', encoding='utf-8') as f:
        f.write(content)

    print(f"Fixed {file}")

print("\nDone!")
