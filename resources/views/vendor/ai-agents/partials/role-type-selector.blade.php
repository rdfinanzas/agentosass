{{-- Role Type Selector Component - Dinámico desde BD --}}

@php
    // Obtener roles disponibles desde la base de datos
    $roles = $availableRoles ?? \App\Models\SystemAiConfiguration::getAvailableRoles();

    // Si no hay roles en BD, usar fallback
    // if (empty($roles)) {
    //     $roles = [
    //         'sales' => [
    //             'name' => 'Ventas',
    //             'description' => 'Persuasivo, orientado al cierre. Aumenta el ticket promedio.',
    //             'detailed_description' => 'Tu agente de ventas está diseñado para maximizar conversiones y aumentar el ticket promedio. Es amable pero persistente, sabe cuándo hacer upselling y cross-selling de forma natural.',
    //             'icon' => '💰',
    //             'color' => '#10b981',
    //         ],
    //         'support' => [
    //             'name' => 'Soporte',
    //             'description' => 'Empático, resolutivo. Resuelve problemas rápidamente.',
    //             'detailed_description' => 'Tu agente de soporte prioriza la satisfacción del cliente. Es paciente, escucha activamente los problemas y busca soluciones rápidas y efectivas.',
    //             'icon' => '🎧',
    //             'color' => '#8b5cf6',
    //         ],
    //         'accountant' => [
    //             'name' => 'Contabilidad',
    //             'description' => 'Metódico, preciso. Verifica cada dato dos veces.',
    //             'detailed_description' => 'Tu agente de contabilidad es extremadamente cuidadoso con los datos. Verifica cada información dos veces, es formal y no asume nada que no esté explícito.',
    //             'icon' => '📊',
    //             'color' => '#3b82f6',
    //         ],
    //         'purchasing' => [
    //             'name' => 'Compras',
    //             'description' => 'Analítico, negociador. Optimiza costos de proveedores.',
    //             'detailed_description' => 'Tu agente de compras optimiza costos y busca los mejores proveedores. Es estratégico, compara opciones y negocia condiciones favorables.',
    //             'icon' => '🛒',
    //             'color' => '#f59e0b',
    //         ],
    //         'logistics' => [
    //             'name' => 'Logística',
    //             'description' => 'Organizado, tracking-focused. Coordinación de entregas.',
    //             'detailed_description' => 'Tu agente de logística coordina entregas eficientemente. Es detallista con direcciones, horarios y estados de envío.',
    //             'icon' => '📦',
    //             'color' => '#ef4444',
    //         ],
    //         'general' => [
    //             'name' => 'General',
    //             'description' => 'Versátil, profesional. Comportamiento equilibrado.',
    //             'detailed_description' => 'Un asistente equilibrado que puede manejar múltiples tipos de consultas. Es profesional, amable y se adapta según la necesidad del momento.',
    //             'icon' => '🤖',
    //             'color' => '#6b7280',
    //         ],
    //     ];
    // }

    $selectedRole = $existingValue ?? 'sales';
@endphp

<div class="role-type-selector-section mb-4 p-3 rounded">
    <h2 class="text-primary">
        <span class="me-2">🎯</span>
        {{ $title ?? '¿Qué tipo de agente necesitas?' }}
    </h2>
    <p class="text-muted small">
        {{ $description ?? 'Selecciona el rol principal de tu agente. Esto definirá su personalidad y comportamiento.' }}
    </p>
    <hr>

    <div class="role-type-cards" id="role_type_selector">
        @foreach($roles as $roleKey => $role)
            <div class="role-card" data-role="{{ $roleKey }}">
                <input type="radio"
                       name="role_type"
                       value="{{ $roleKey }}"
                       id="role_{{ $roleKey }}"
                       class="role-radio"
                       {{ $selectedRole === $roleKey ? 'checked' : '' }}>
                <label for="role_{{ $roleKey }}" class="role-label">
                    <div class="role-icon">{{ $role['icon'] ?? '🤖' }}</div>
                    <div class="role-name">{{ $role['name'] ?? ucfirst($roleKey) }}</div>
                    <div class="role-desc">{{ $role['description'] ?? '' }}</div>
                </label>
            </div>
        @endforeach
    </div>

    {{-- Panel de descripción dinámica --}}
    <div id="role_description_panel" class="mt-3 p-3 bg-white rounded border">
        <h6 class="mb-2">📋 Personalidad del agente:</h6>
        <div id="selected_role_description">
            @php
                $currentRole = $roles[$selectedRole] ?? $roles['sales'] ?? [];
                $icon = $currentRole['icon'] ?? '💰';
                $name = $currentRole['name'] ?? 'Ventas';
                $desc = $currentRole['detailed_description'] ?? $currentRole['description'] ?? '';
            @endphp
            <p>
                <strong>{{ $icon }} {{ $name }}</strong><br>
                {!! $desc !!}
            </p>
        </div>
    </div>

    {{-- Nota informativa para edición --}}
    @if($showEditNote ?? false)
        <div class="alert alert-info mb-3 mt-3">
            <strong>ℹ️ Nota:</strong> Si cambias el tipo de rol, la personalidad del agente se adaptará
            automáticamente. Las instrucciones personalizadas se mantendrán pero serán re-interpretadas
            según el nuevo rol seleccionado.
        </div>
    @endif
</div>

<style>
.role-type-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
}

.role-card {
    position: relative;
}

.role-radio {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}

.role-label {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 20px 15px;
    border: 2px solid #dee2e6;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
    text-align: center;
    height: 100%;
}

.role-label:hover {
    border-color: #0d6efd;
    background-color: #f8f9fa;
}

.role-radio:checked + .role-label {
    border-color: #0d6efd;
    background-color: #e7f1ff;
    box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.25);
}

.role-icon {
    font-size: 2.5rem;
    margin-bottom: 10px;
}

.role-name {
    font-weight: bold;
    font-size: 1.1rem;
    margin-bottom: 8px;
    color: #333;
}

.role-desc {
    font-size: 0.85rem;
    color: #666;
    line-height: 1.4;
}
</style>

<script>
// Descripciones de cada rol - dinámicas desde PHP
const roleDescriptions = {
    @foreach($roles as $roleKey => $role)
    '{{ $roleKey }}': {
        description: "{{ addslashes($role['detailed_description'] ?? $role['description'] ?? '') }}",
        icon: "{{ $role['icon'] ?? '🤖' }}",
        name: "{{ addslashes($role['name'] ?? ucfirst($roleKey)) }}"
    }@if(!$loop->last),@endif
    @endforeach
};

// Fallbacks recomendados por rol
const recommendedFallbacks = {
    @foreach($roles as $roleKey => $role)
    '{{ $roleKey }}': []@if(!$loop->last),@endif
    @endforeach
};

// Al seleccionar un rol, actualizar descripción y fallbacks
document.querySelectorAll('.role-radio').forEach(radio => {
    radio.addEventListener('change', function() {
        const selectedRole = this.value;
        const roleInfo = roleDescriptions[selectedRole];

        // Actualizar panel de descripción
        const descriptionHtml = roleInfo && roleInfo.description
            ? `<p><strong>${roleInfo.icon} ${roleInfo.name}</strong><br>${roleInfo.description}</p>`
            : '<p>Selecciona un rol para ver la descripción.</p>';

        document.getElementById('selected_role_description').innerHTML = descriptionHtml;

        // Actualizar hidden inputs de fallbacks según el rol seleccionado
        // Reset all to 0 first
        ['quick_schedule', 'quick_order', 'internal_knowledge', 'price_list', 'faq', 'quotes', 'reminders', 'feedback', 'location', 'business_hours', 'payment_methods', 'crm_basic', 'file_sender'].forEach(fallback => {
            const hiddenInput = document.getElementById('fallback_' + fallback);
            if (hiddenInput) {
                hiddenInput.value = 0;
            }
        });

        // Set recommended fallbacks to 1
        const fallbacks = recommendedFallbacks[selectedRole] || [];
        fallbacks.forEach(fallback => {
            const hiddenInput = document.getElementById('fallback_' + fallback);
            if (hiddenInput) {
                hiddenInput.value = 1;
            }
        });
    });
});
</script>
