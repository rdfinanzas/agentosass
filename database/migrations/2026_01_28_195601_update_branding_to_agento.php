<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\Configuration;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update Brand Name
        Configuration::updateOrCreate(
            ['name' => 'name'],
            ['value' => 'Agento', 'data_type' => 1]
        );

        // Real content from 'termino y condiciones.md'
        $termsContent = <<<EOT
<h1>TÉRMINOS Y CONDICIONES DE USO - AGENTO</h1>
<p><strong>Última actualización:</strong> 28 de Enero de 2026</p>

<h2>1. INTRODUCCIÓN Y DATOS DEL PROVEEDOR</h2>
<p>Bienvenido a Agento. Este contrato describe los términos y condiciones generales (los "Términos") aplicables al uso de los servicios ofrecidos por <strong>HECTOR FABIAN RUIZ DIAZ</strong> (en adelante, "el Proveedor" o "Agento"), <strong>CUIT 23-30362296-9</strong>, con domicilio legal en <strong>Felix de Azara 1635, Posadas, Provincia de Misiones, República Argentina (CP 3300)</strong>.</p>
<p>Cualquier persona (en adelante, "el Cliente" o "Usuario") que desee acceder y/o usar el sitio o los servicios podrá hacerlo sujetándose a estos Términos, junto con todas las demás políticas y principios que rigen Agento y que son incorporados al presente por referencia.</p>
<p><strong>CUALQUIER PERSONA QUE NO ACEPTE ESTOS TÉRMINOS Y CONDICIONES, LOS CUALES TIENEN UN CARÁCTER OBLIGATORIO Y VINCULANTE, DEBERÁ ABSTENERSE DE UTILIZAR EL SITIO Y/O LOS SERVICIOS.</strong></p>

<h2>2. DESCRIPCIÓN DEL SERVICIO</h2>
<p>Agento es una plataforma de software como servicio (SaaS) que utiliza Inteligencia Artificial (IA) para automatizar comunicaciones y procesos operativos empresariales. El servicio actúa como un Proveedor Tecnológico (Tech Provider) que facilita la integración entre la infraestructura del Cliente y la WhatsApp Business Cloud API de Meta Platforms, Inc.</p>
<p>El servicio no se limita a la mensajería, sino que incluye herramientas para la ejecución de tareas comerciales, tales como:</p>
<ul>
    <li>Creación y gestión de "Agentes de IA" con roles específicos.</li>
    <li>Automatización de consultas de stock y precios en tiempo real (integración con bases de datos).</li>
    <li>Gestión automatizada de turnos, reservas y citas.</li>
    <li>Ejecución de flujos de trabajo (workflows) basados en la interacción del usuario.</li>
</ul>

<h2>3. RELACIÓN CON META Y WHATSAPP</h2>
<p><strong>3.1. Independencia:</strong> El Cliente reconoce que Agento utiliza la API oficial proporcionada por Meta Platforms, Inc. ("Meta"), pero que Agento es una entidad legal totalmente independiente. Agento no está afiliado, patrocinado, respaldado ni asociado oficialmente con Meta o WhatsApp LLC.</p>
<p><strong>3.2. Cumplimiento Normativo:</strong> El uso del servicio está condicionado al estricto cumplimiento por parte del Cliente de la Política de Mensajería de WhatsApp Business y la Política de Comercio de WhatsApp.</p>
<p><strong>3.3. Exención de Responsabilidad por Bloqueos:</strong> El Proveedor no será responsable si Meta decide suspender, limitar o eliminar la cuenta de WhatsApp del Cliente debido a infracciones a sus políticas (ej: envío de SPAM, mensajes no solicitados o contenido prohibido).</p>

<h2>4. REGISTRO Y CONEXIÓN (EMBEDDED SIGNUP)</h2>
<p><strong>4.1.</strong> Para utilizar el servicio, el Cliente deberá vincular su propia cuenta de WhatsApp Business utilizando el flujo de registro oficial ("Embedded Signup") proporcionado en la plataforma.</p>
<p><strong>4.2.</strong> El Cliente declara ser el titular legítimo del número de teléfono proporcionado.</p>
<p><strong>4.3. Coexistencia:</strong> El servicio soporta la funcionalidad de "Coexistencia" (uso simultáneo de la App de WhatsApp Business y la API). El Cliente comprende que la intervención manual en un chat desde su dispositivo móvil puede pausar temporalmente las respuestas automáticas de la IA para evitar conflictos en la conversación.</p>

<h2>5. PAGOS Y FACTURACIÓN</h2>
<p><strong>5.1. Suscripción al Software:</strong> El Cliente abonará a Hector Ruiz Diaz el precio mensual o anual estipulado en el sitio web por el uso de la plataforma y los créditos de IA.</p>
<p><strong>5.2. Costos de Mensajería de Meta:</strong> El Cliente reconoce que Meta puede cobrar tarifas independientes por las conversaciones iniciadas a través de la API de WhatsApp. En su rol de Tech Provider, Agento facilita la conexión, pero el pago de dichas tarifas a Meta es responsabilidad exclusiva del Cliente, quien deberá mantener un método de pago válido en su propia configuración de Meta Business Manager.</p>

<h2>6. USO DE INTELIGENCIA ARTIFICIAL Y LIMITACIÓN DE RESPONSABILIDAD</h2>
<p>El servicio utiliza modelos avanzados de lenguaje (LLMs) para generar respuestas y ejecutar procesos. El Cliente acepta que esta tecnología es probabilística y puede generar información inexacta ("alucinaciones"). El Cliente asume la responsabilidad total por el uso de la información generada y las acciones ejecutadas por el Agente.</p>
<p>Se establecen las siguientes limitaciones específicas por industria:</p>

<h3>6.1. Sector Salud (Farmacias, Clínicas, Sanatorios):</h3>
<p>Agento es una herramienta administrativa y de gestión. <strong>NO</strong> es un dispositivo médico ni un farmacéutico licenciado. El Cliente es el único responsable de verificar cualquier información sensible sobre dosis, medicamentos, interacciones o diagnósticos que el Agente de IA pueda comunicar. Agento no brinda asesoramiento sanitario.</p>

<h3>6.2. Sector Comercio Minorista y Retail (Mini Mercados, Tiendas):</h3>
<p>La IA procesa información de precios y stock basándose en los datos proporcionados por el sistema del Cliente o APIs externas. Agento no se responsabiliza por errores de precios, ofertas inexistentes o discrepancias en el stock comunicadas por el Agente. Toda transacción comercial iniciada por el bot se considera una "intención de compra" sujeta a validación final y confirmación humana por parte del comercio antes de la facturación.</p>

<h3>6.3. Sector Gastronómico y Alimenticio:</h3>
<p>En caso de utilizar Agento para tomar pedidos de comida, el Cliente es el único responsable de la exactitud de los menús e ingredientes cargados. Agento no garantiza la precisión en información sobre alérgenos, contaminación cruzada o dietas especiales. El Cliente debe instruir a sus consumidores a verificar restricciones dietéticas con personal humano.</p>

<h3>6.4. Servicios Profesionales (Legales, Contables, Inmobiliarios):</h3>
<p>El Agente de IA actúa como asistente administrativo. Bajo ninguna circunstancia las respuestas de la IA deben interpretarse como asesoramiento legal, financiero, fiscal o inmobiliario vinculante. Agento no reemplaza la opinión de un profesional matriculado.</p>

<h3>6.5. Gestión de Turnos y Reservas:</h3>
<p>El Proveedor no será responsable por sobreventa de turnos (overbooking), citas perdidas o fallos en la sincronización de horarios derivados de una mala interpretación de la IA o fallos en la API de calendario del Cliente.</p>

<h3>6.6. Supervisión Humana:</h3>
<p>Es obligación del Cliente supervisar periódicamente las conversaciones automatizadas e intervenir manualmente cuando sea necesario para corregir al Agente.</p>

<h2>7. PROPIEDAD INTELECTUAL</h2>
<p>El software, código fuente, algoritmos, diseño gráfico, bases de datos y la marca "Agento" son propiedad exclusiva de Hector Ruiz Diaz. El Cliente recibe una licencia limitada, no exclusiva, intransferible y revocable para utilizar el servicio durante la vigencia de su suscripción.</p>

<h2>8. PRIVACIDAD DE DATOS</h2>
<p>El tratamiento de los datos personales se rige por nuestra Política de Privacidad. El Cliente garantiza que posee el consentimiento de sus usuarios finales para procesar sus números de teléfono y datos de conversación a través de la API de WhatsApp y los proveedores de IA utilizados por Agento.</p>

<h2>9. DISPONIBILIDAD DEL SERVICIO</h2>
<p>El Proveedor se esfuerza por mantener el servicio operativo 24/7. Sin embargo, Agento no garantiza la disponibilidad ininterrumpida, dado que el servicio depende de infraestructuras de terceros (Meta, OpenAI/DeepSeek, Hosting). Agento no será responsable por lucro cesante o pérdidas comerciales derivadas de interrupciones del servicio.</p>

<h2>10. MODIFICACIONES</h2>
<p>El Proveedor podrá modificar los Términos y Condiciones en cualquier momento haciendo públicos en el Sitio los términos modificados.</p>

<h2>11. LEY APLICABLE Y JURISDICCIÓN</h2>
<p>Este acuerdo estará regido en todos sus puntos por las leyes vigentes en la República Argentina. Cualquier controversia derivada del presente acuerdo, su existencia, validez, interpretación, alcance o cumplimiento, será sometida a los Tribunales Ordinarios de la ciudad de Posadas, Provincia de Misiones, renunciando a cualquier otro fuero o jurisdicción.</p>

<hr>
<p><strong>Información de Contacto:</strong><br>
Si tiene preguntas sobre estos Términos, por favor contáctenos en:<br>
Email: [EMAIL DE SOPORTE]<br>
Dirección: Felix de Azara 1635, Posadas, Misiones.</p>
EOT;

        Configuration::updateOrCreate(
            ['name' => 'user_terms'],
            ['value' => $termsContent, 'data_type' => 1]
        );

        Configuration::updateOrCreate(
            ['name' => 'vendor_terms'],
            ['value' => $termsContent, 'data_type' => 1]
        );

        // Updated Privacy Policy with consistent details
        $privacyPolicy = <<<EOT
<h1>Política de Privacidad de Agento</h1>
<p><strong>Última actualización:</strong> 28 de Enero de 2026</p>

<p>En Agento, accesible desde nuestro sitio web, una de nuestras principales prioridades es la privacidad de nuestros visitantes. Este documento de Política de Privacidad contiene tipos de información que es recopilada y registrada por <strong>Agento</strong> (provisto por <strong>HECTOR FABIAN RUIZ DIAZ</strong>) y cómo la utilizamos.</p>

<h2>1. Información que Recopilamos</h2>
<p>Recopilamos información que usted nos proporciona directamente, como cuando crea una cuenta, se suscribe a nuestros servicios o se comunica con nosotros para obtener soporte. Esto puede incluir nombre, dirección de correo electrónico, número de teléfono y credenciales de API de WhatsApp.</p>

<h2>2. Cómo Usamos su Información</h2>
<p>Utilizamos la información recopilada para operar, mantener y proporcionar las características y funcionalidades de Agento, incluyendo el procesamiento de mensajes de WhatsApp conforme a sus instrucciones y la configuración de Agentes de IA.</p>

<h2>3. Compartir Información</h2>
<p>No vendemos, comercializamos ni transferimos de ningún otro modo a terceros su información de identificación personal sin su consentimiento, excepto a terceros de confianza que nos asisten en la operación de nuestro sitio web (como proveedores de hosting y LLMs), siempre que dichas partes acuerden mantener esta información confidencial.</p>

<h2>4. Seguridad de los Datos</h2>
<p>Implementamos una variedad de medidas de seguridad para mantener la seguridad de su información personal. Sus datos de WhatsApp Business API se manejan siguiendo estrictamente las normativas de Meta.</p>

<h2>5. Contacto</h2>
<p>Si tiene preguntas adicionales o requiere más información sobre nuestra Política de Privacidad, no dude en contactarnos en la dirección legal: Felix de Azara 1635, Posadas, Provincia de Misiones, República Argentina.</p>
EOT;

        Configuration::updateOrCreate(
            ['name' => 'privacy_policy'],
            ['value' => $privacyPolicy, 'data_type' => 1]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Optional: Revert to defaults if needed
    }
};
