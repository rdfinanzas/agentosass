# Cron Job Configuration

Este archivo contiene instrucciones para configurar el cron job que procesa los webhooks de WhatsApp.

## Configuración del Cron Job

El comando `php artisan whatsapp:webhooks:process` debe ejecutarse cada 1-5 minutos para procesar los webhooks pendientes.

## Windows (Task Scheduler)

### Método 1: Usando schtasks (cmd)
```cmd
schtasks /create /tn "Process WhatsApp Webhooks" /tr "php D:\laragon\www\whatsjet-saas\Source\artisan whatsapp:webhooks:process" /sc minute /mo 1
```

### Método 2: Usando PowerShell
```powershell
$action = New-ScheduledTaskAction -Execute "php" -Argument "D:\laragon\www\whatsjet-saas\Source\artisan whatsapp:webhooks:process"
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 1) -RepetitionDuration ([TimeSpan]::MaxValue)
Register-ScheduledTask -TaskName "Process WhatsApp Webhooks" -Action $action -Trigger $trigger -Description "Process WhatsApp webhooks every minute"
```

### Método 3: Manual (Task Scheduler GUI)
1. Abre Task Scheduler
2. Crear tarea básica → "Process WhatsApp Webhooks"
3. Trigger: "Diariamente" → Repetir cada 1 minuto
4. Action: Iniciar programa
   - Programa: `php`
   - Argumentos: `D:\laragon\www\whatsjet-saas\Source\artisan whatsapp:webhooks:process`
5. Marcar "Ejecutar con los máximos privilegios"

### Ver tarea creada
```cmd
schtasks /query /tn "Process WhatsApp Webhooks" /fo LIST
```

### Eliminar tarea
```cmd
schtasks /delete /tn "Process WhatsApp Webhooks" /f
```

## Linux/Mac (crontab)

### Editar crontab
```bash
crontab -e
```

### Agregar esta línea (procesa cada 1 minuto)
```bash
* * * * * cd /ruta/a/tu/proyecto && php artisan whatsapp:webhooks:process >> storage/logs/webhook-cron.log 2>&1
```

### Opción alternativa (cada 5 minutos)
```bash
*/5 * * * * cd /ruta/a/tu/proyecto && php artisan whatsapp:webhooks:process >> storage/logs/webhook-cron.log 2>&1
```

### Verificar crontab
```bash
crontab -l
```

### Ver logs del cron
```bash
tail -f storage/logs/webhook-cron.log
```

## Docker (Si usas Docker)

### Opción 1: Usando cron dentro del contenedor
```dockerfile
# Agrega a tu Dockerfile
RUN (crontab -l ; echo "* * * * * cd /var/www/html && php artisan whatsapp:webhooks:process >> /var/www/html/storage/logs/webhook-cron.log 2>&1") | crontab -
CMD cron && apache2-foreground
```

### Opción 2: Cronjob en Kubernetes
```yaml
apiVersion: batch/v1beta1
kind: CronJob
metadata:
  name: process-whatsapp-webhooks
spec:
  schedule: "*/1 * * * *"
  jobTemplate:
    spec:
      template:
        spec:
          containers:
          - name: webhook-processor
            image: your-laravel-app
            command:
            - php
            - artisan
            - whatsapp:webhooks:process
          restartPolicy: OnFailure
```

## Supervisor (Recomendado para producción)

### Instalar Supervisor
```bash
# Ubuntu/Debian
sudo apt-get install supervisor

# CentOS/RHEL
sudo yum install supervisor

# Mac
brew install supervisor
```

### Crear configuración
```bash
sudo nano /etc/supervisor/conf.d/whatsapp-webhook-processor.conf
```

### Contenido del archivo
```ini
[program:whatsapp-webhook-processor]
command=php /ruta/a/tu/proyecto/artisan whatsapp:webhooks:process
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/log/supervisor/whatsapp-webhook-processor.log
```

### Cargar configuración
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start whatsapp-webhook-processor:*
```

### Verificar estado
```bash
sudo supervisorctl status whatsapp-webhook-processor:*
```

### Ver logs
```bash
sudo tail -f /var/log/supervisor/whatsapp-webhook-processor.log
```

## Verificación

### 1. Verificar que el comando funciona manualmente
```bash
php artisan whatsapp:webhooks:process
```

Deberías ver output como:
```
Processing 25 pending webhooks...

  ✅ Webhook #1 processed with AI Agent
  ✅ Webhook #2 processed with AI Agent
  ⚠️  Webhook #3: No AI Agent configured, skipping

====================================
Webhooks Processed: 25
  AI Agent: 24
  Legacy Bot: 0
====================================
```

### 2. Verificar en logs de Laravel
```bash
tail -f storage/logs/laravel.log | grep -i webhook
```

### 3. Verificar en base de datos
```bash
php artisan tinker --execute="
echo 'Pending webhooks: ' . \App\Models\WhatsAppWebhook::where('status', 'pending')->count() . PHP_EOL;
echo 'Processed webhooks (last hour): ' . \App\Models\WhatsAppWebhook::where('status', 'processed')->where('updated_at', '>', now()->subHour())->count();
"
```

## Troubleshooting

### Cron no se ejecuta
- Verifica que la ruta a `artisan` sea correcta
- Verifica permisos de ejecución de `artisan`
- Verifica que PHP esté en el PATH

### Errores en logs
- Revisa `storage/logs/webhook-cron.log`
- Revisa `storage/logs/laravel.log`
- Ejecuta manualmente para ver el error en tiempo real

### Webhooks quedan pendientes
- Aumenta la frecuencia del cron
- Aumenta el número de webhooks a procesar: `php artisan whatsapp:webhooks:process 100`
- Verifica que el vendor tenga AI Agent configurado

## Recomendación para Producción

Usa **Supervisor** en lugar de cron para:
- Mejor manejo de procesos
- Auto-restart si falla
- Logs centralizados
- Monitoreo más fácil
