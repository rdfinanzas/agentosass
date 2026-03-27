import re

# Read web.php to get all referenced methods
with open(r'D:\laragon\www\Agento_saas\Source\routes\web.php', 'r') as f:
    routes_content = f.read()

routes_methods = set(re.findall(r'AiAgentController::class,\s*"([^"]+)"', routes_content))

# Read controller to get existing methods
with open(r'D:\laragon\www\Agento_saas\Source\app\Http\Controllers\Vendor\AiAgentController.php', 'r') as f:
    controller_content = f.read()

controller_methods = set(re.findall(r'(public|private|protected)\s+function\s+([a-zA-Z_]+)', controller_content))
controller_method_names = set(m[1] for m in controller_methods)

print("=== METODOS EN RUTAS PERO NO EN CONTROLADOR ===")
missing_in_controller = routes_methods - controller_method_names
for m in sorted(missing_in_controller):
    print(f"  - {m}")

print(f"\nTotal metodos en rutas: {len(routes_methods)}")
print(f"Total metodos en controlador: {len(controller_method_names)}")
print(f"Faltan: {len(missing_in_controller)}")
