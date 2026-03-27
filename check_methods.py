import re

with open(r'D:\laragon\www\Agento_saas\Source\routes\web.php', 'r') as f:
    content = f.read()

# Find all AiAgentController method references
matches = re.findall(r'AiAgentController::class,\s*"([^"]+)"', content)
unique_methods = sorted(set(matches))
print('Metodos de AiAgentController referenciados en web.php:')
for m in unique_methods:
    print(f'  - {m}')
