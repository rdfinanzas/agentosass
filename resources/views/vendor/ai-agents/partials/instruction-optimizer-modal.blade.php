{{-- Instruction Optimizer Modal Component --}}

{{-- Modal de optimización (oculto por defecto) --}}
<div id="optimization_modal" class="modal fade" tabindex="-1" aria-labelledby="optimizationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="optimizationModalLabel">
                    <span class="me-2">✨</span>
                    Optimizar Instrucciones con IA
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                {{-- Loading state --}}
                <div id="optimization_loading" class="text-center py-4" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <p class="mt-2 text-muted">Optimizando instrucciones...</p>
                </div>

                {{-- Contenido del modal --}}
                <div id="optimization_content" style="display: none;">
                    {{-- Comparación Antes/Después --}}
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted">Antes (Tus palabras):</h6>
                            <div id="before_text" class="p-3 bg-light rounded border" style="max-height: 300px; overflow-y: auto;"></div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-success">Después (Optimizado por IA):</h6>
                            <pre id="after_text" class="p-3 bg-success bg-opacity-10 rounded border" style="max-height: 300px; overflow-y: auto; font-size: 0.9rem;"></pre>
                        </div>
                    </div>

                    {{-- Sugerencias de la IA --}}
                    <div class="mt-3">
                        <h6 class="text-primary">
                            <span class="me-2">💡</span>
                            Sugerencias de la IA:
                        </h6>
                        <ul id="ai_suggestions" class="list-group"></ul>
                    </div>

                    {{-- Metadata --}}
                    <div class="mt-3">
                        <div class="alert alert-info mb-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="mb-0">
                                    <strong>Confianza:</strong>
                                    <span id="optimization_confidence">-</span>
                                </small>
                                <small class="mb-0">
                                    <strong>Modelo:</strong>
                                    <span id="optimization_model">-</span>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Error state --}}
                <div id="optimization_error" class="alert alert-danger" style="display: none;">
                    <h6 class="alert-heading">Error</h6>
                    <p id="optimization_error_message" class="mb-0"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Cancelar
                </button>
                <button type="button" id="retry_optimization" class="btn btn-warning" style="display: none;">
                    🔄 Re-optimizar
                </button>
                <button type="button" id="accept_optimization" class="btn btn-success" style="display: none;">
                    ✅ Aceptar y Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Función para abrir el modal de optimización
function openOptimizationModal(agentId) {
    const rawText = document.querySelector('[name="custom_instructions_raw"]')?.value;

    if (!rawText || rawText.trim().length < 10) {
        alert('Escribe al menos 10 caracteres de instrucciones antes de optimizar.');
        return;
    }

    // Mostrar loading, ocultar contenido y error
    document.getElementById('optimization_loading').style.display = 'block';
    document.getElementById('optimization_content').style.display = 'none';
    document.getElementById('optimization_error').style.display = 'none';
    document.getElementById('accept_optimization').style.display = 'none';
    document.getElementById('retry_optimization').style.display = 'none';

    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('optimization_modal'));
    modal.show();

    // Llamar a la API de optimización
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    fetch(`/vendor/ai-agents/${agentId}/optimize-instructions`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({ custom_instructions_raw: rawText })
    })
    .then(response => response.json())
    .then(result => {
        // Ocultar loading
        document.getElementById('optimization_loading').style.display = 'none';

        if (result.success) {
            // Mostrar resultado
            document.getElementById('before_text').textContent = rawText;
            document.getElementById('after_text').textContent = result.data.optimized_instructions;

            // Mostrar sugerencias
            const suggestionsList = document.getElementById('ai_suggestions');
            if (result.data.suggestions && result.data.suggestions.length > 0) {
                suggestionsList.innerHTML = result.data.suggestions
                    .map(s => `<li class="list-group-item">${s}</li>`)
                    .join('');
            } else {
                suggestionsList.innerHTML = '<li class="list-group-item text-muted">No hay sugerencias específicas.</li>';
            }

            // Mostrar metadata
            const confidence = Math.round((result.data.confidence_score || 0) * 100);
            document.getElementById('optimization_confidence').textContent = confidence + '%';
            document.getElementById('optimization_model').textContent = result.data.optimization_metadata?.model || 'N/A';

            // Mostrar contenido y botones
            document.getElementById('optimization_content').style.display = 'block';
            document.getElementById('accept_optimization').style.display = 'inline-block';
        } else {
            // Mostrar error
            document.getElementById('optimization_error_message').textContent = result.message || 'Error al optimizar';
            document.getElementById('optimization_error').style.display = 'block';
            document.getElementById('retry_optimization').style.display = 'inline-block';
        }
    })
    .catch(error => {
        // Ocultar loading
        document.getElementById('optimization_loading').style.display = 'none';

        // Mostrar error
        document.getElementById('optimization_error_message').textContent = 'Error al optimizar: ' + error.message;
        document.getElementById('optimization_error').style.display = 'block';
        document.getElementById('retry_optimization').style.display = 'inline-block';

        console.error('Error optimizing instructions:', error);
    });
}

// Botón para aceptar la optimización
document.getElementById('accept_optimization')?.addEventListener('click', function() {
    const optimizedText = document.getElementById('after_text').textContent;

    // Actualizar campo oculto con el texto optimizado
    let optimizedField = document.querySelector('[name="custom_instructions_optimized"]');
    if (!optimizedField) {
        // Si no existe, crearlo
        optimizedField = document.createElement('input');
        optimizedField.type = 'hidden';
        optimizedField.name = 'custom_instructions_optimized';
        document.querySelector('form').appendChild(optimizedField);
    }
    optimizedField.value = optimizedText;

    // Cerrar modal
    bootstrap.Modal.getInstance(document.getElementById('optimization_modal')).hide();

    // Mostrar mensaje de éxito
    alert('✅ Instrucciones optimizadas guardadas. Recuerda hacer clic en "Guardar" para aplicar los cambios.');
});

// Botón para re-optimizar
document.getElementById('retry_optimization')?.addEventListener('click', function() {
    const agentId = this.getAttribute('data-agent-id');
    if (agentId) {
        openOptimizationModal(agentId);
    }
});

// Función para cuando se incluya este componente, inicializar
document.addEventListener('DOMContentLoaded', function() {
    // Si hay un botón de optimización en el documento, agregar event listener
    const optimizeBtn = document.getElementById('optimize_instructions_btn');
    if (optimizeBtn) {
        optimizeBtn.addEventListener('click', function() {
            const agentId = this.getAttribute('data-agent-id');
            if (agentId) {
                openOptimizationModal(agentId);
            }
        });
    }
});
</script>
