# Plan de Integración: LogicFlow para Flujos de Conversación

## Objetivo
Reemplazar jquery.flowchart por LogicFlow para visualización profesional de flujos de conversación generados por IA.

## Fases del Proyecto

---

## FASE 1: Instalación y Configuración Base (2-3 horas)
**Objetivo:** Tener LogicFlow instalado y funcionando con un ejemplo básico.

### Tareas:
1. **Instalar dependencias NPM**
   - `@logicflow/core` - Core de la librería
   - `@logicflow/extension` - Extensiones útiles (minimap, menu, etc.)

2. **Crear estructura de archivos**
   ```
   resources/
   ├── js/
   │   └── logicflow/
   │       ├── logicflow-config.js      # Configuración base
   │       ├── nodes/
   │       │   ├── BaseNode.js          # Clase base para todos los nodos
   │       │   ├── DetectorNode.js      # Nodo de detección (verde)
   │       │   ├── HerramientaNode.js   # Nodo herramienta (azul)
   │       │   ├── CondicionNode.js     # Nodo condición (rombo amarillo)
   │       │   ├── MensajeNode.js       # Nodo mensaje (gris)
   │       │   ├── AccionNode.js        # Nodo acción (rojo)
   │       │   └── FinalizarNode.js     # Nodo finalizar (negro)
   │       └── plugins/
   │           └── BotFlowPlugin.js     # Plugin para manejar datos de BotReply
   └── views/
       └── bot-reply/
           └── bot-flow/
               └── logicflow-builder.blade.php  # Nueva vista principal
   ```

3. **Crear vista base de prueba**
   - Vista simple con un canvas de LogicFlow
   - Cargar 2-3 nodos de prueba conectados
   - Verificar que se renderiza correctamente

### Criterios de éxito:
- [ ] LogicFlow se carga sin errores en consola
- [ ] Se ven nodos básicos en el canvas
- [ ] Se pueden arrastrar y conectar nodos

---

## FASE 2: Nodos Personalizados para AI Agent (3-4 horas)
**Objetivo:** Crear los 6 tipos de nodos específicos para el flujo de conversación.

### Tareas:
1. **Crear clase BaseNode**
   - Heredar de LogicFlow HTMLNode
   - Definir propiedades comunes: id, tipo, descripción
   - Métodos: getShape(), getText(), getStyle()

2. **Implementar cada tipo de nodo:**

   **DetectorNode** (🟢 Verde)
   - Icono: 👋 o 🔍
   - Forma: Rectángulo redondeado
   - Campos: palabras_clave[], mensaje_bienvenida
   - Puerto de salida único

   **HerramientaNode** (🔵 Azul)
   - Icono: ⚙️ o 🔧
   - Forma: Rectángulo
   - Campos: herramienta (@clientes, @pedidos, @productos), accion, parametros
   - Puerto de salida único

   **CondicionNode** (🟡 Amarillo - Rombo)
   - Icono: ❓ o ⚡
   - Forma: Rombo/diamante
   - Campos: condicion, rama_si, rama_no
   - Puertos: Salida SI (derecha), Salida NO (abajo)

   **MensajeNode** (⚪ Gris)
   - Icono: 💬
   - Forma: Rectángulo con borde punteado
   - Campos: contenido (texto del mensaje)
   - Puerto de salida único

   **AccionNode** (🔴 Rojo)
   - Icono: ⚡ o ✅
   - Forma: Rectángulo con sombra
   - Campos: accion, parametros
   - Puerto de salida único

   **FinalizarNode** (⚫ Negro)
   - Icono: 🏁 o ✋
   - Forma: Círculo o rectángulo con bordes redondeados
   - Campos: despedida, esperar_respuesta
   - Sin puertos de salida

3. **Registrar nodos personalizados**
   - LogicFlow.register(DetectorNode)
   - ...etc para todos los tipos

### Criterios de éxito:
- [ ] Los 6 tipos de nodos se renderizan correctamente
- [ ] Cada nodo tiene su color/icono distintivo
- [ ] Se pueden conectar entre sí
- [ ] Al hacer clic se puede editar propiedades

---

## FASE 3: Adaptar Formato de Datos (2-3 horas)
**Objetivo:** Convertir el formato de DeepSeek al formato de LogicFlow.

### Tareas:
1. **Crear servicio LogicFlowConverterService**
   ```php
   class LogicFlowConverterService {
       // Convierte bloques de IA a formato LogicFlow
       public function convertToLogicFlow(array $blocks): array;
       
       // Convierte formato LogicFlow a BotReply
       public function convertToBotReplies(array $logicFlowData): array;
   }
   ```

2. **Definir formato de mapeo:**
   ```javascript
   // Formato DeepSeek (entrada)
   {
     "tipo": "condicion",
     "descripcion": "¿Cliente existe?",
     "detalles": {
       "condicion": "cliente_encontrado != null",
       "rama_si": "...",
       "rama_no": "..."
     }
   }
   
   // Formato LogicFlow (salida)
   {
     "nodes": [
       {
         "id": "node_1",
         "type": "condicion",
         "x": 300,
         "y": 200,
         "properties": {
           "descripcion": "¿Cliente existe?",
           "condicion": "cliente_encontrado != null"
         }
       }
     ],
     "edges": [
       {
         "sourceNodeId": "node_1",
         "targetNodeId": "node_2",
         "sourceAnchorId": "si",  // o "no" para condiciones
         "targetAnchorId": "input"
       }
     ]
   }
   ```

3. **Algoritmo de posicionamiento automático**
   - Calcular posiciones (x, y) para que el flujo sea legible
   - Usar layout tipo "árbol" o "grafo dirigido"
   - Espaciado horizontal: 250px entre nodos
   - Espaciado vertical: 150px entre niveles

### Criterios de éxito:
- [ ] Un flujo de 10+ bloques se convierte correctamente
- [ ] Las condiciones crean 2 ramas visibles
- [ ] El layout es legible (no superposición)

---

## FASE 4: Integración con BotReply (3-4 horas)
**Objetivo:** Guardar y cargar flujos desde la base de datos.

### Tareas:
1. **Adaptar BotFlowService**
   - Método `saveLogicFlowData()` - Guardar nodes y edges en __data
   - Método `loadLogicFlowData()` - Cargar y reconstruir el canvas

2. **Sincronizar con BotReply existente**
   - Cuando se crea un nodo en LogicFlow → Crear BotReply
   - Cuando se edita un nodo → Actualizar BotReply
   - Cuando se elimina un nodo → Borrar BotReply
   - Mantener relación: node.id ↔ botReply._uid

3. **Manejar templates de mensajes**
   - Para nodos tipo "mensaje": Guardar en reply_text
   - Para nodos tipo "condición": Guardar buttons en __data
   - Soporte para variables dinámicas: {{contact.name}}, {{order.total}}

### Criterios de éxito:
- [ ] Crear flujo en LogicFlow → Se guarda en BD
- [ ] Recargar página → Flujo se restaura idéntico
- [ ] Editar un nodo → Cambios persisten
- [ ] Eliminar nodo → Se borra de BD

---

## FASE 5: Integración con AI Agent (2-3 horas)
**Objetivo:** Conectar el flujo generado por DeepSeek con LogicFlow.

### Tareas:
1. **Modificar AiAgentController**
   - En `generateFlow()`: Usar LogicFlowConverterService
   - Retornar URL a nueva vista `logicflow-builder`

2. **Crear ruta y método**
   ```php
   Route::get('/logicflow-builder/{botFlowUid}', [...])
   ```

3. **Vista de edición desde AI Agent**
   - Banner "Modo: Creación de Agente IA"
   - Botón "Guardar y Volver al Agente"
   - Pasar `botFlowUid` al frontend

4. **Flujo completo de prueba**
   - Usuario describe proceso → DeepSeek genera bloques
   → Se crea BotFlow → Se abre LogicFlow Builder
   → Usuario edita visualmente → Guarda → Vuelve al agente

### Criterios de éxito:
- [ ] Descripción del usuario → Flujo generado → Abre en LogicFlow
- [ ] Editar en LogicFlow → Guarda correctamente
- [ ] Botón "Volver" redirige al proceso de agente

---

## FASE 6: Testing y Ajustes (2-3 horas)
**Objetivo:** Todo funciona estable y sin errores.

### Tareas:
1. **Tests de escenarios**
   - Flujo simple (5 nodos)
   - Flujo complejo con condiciones (15+ nodos)
   - Flujo con ciclos (volver a consultar productos)

2. **Manejo de errores**
   - Si DeepSeek tarda mucho → Timeout amigable
   - Si el JSON es inválido → Mostrar error claro
   - Si falla el guardado → Retry automático

3. **Optimizaciones UI**
   - Loading spinner mientras carga
   - Animaciones suaves al conectar nodos
   - Mini-map para flujos grandes
   - Zoom y pan habilitados

4. **Documentación rápida**
   - Tooltip en cada tipo de nodo
   - Guía de uso en modal de ayuda

### Criterios de éxito:
- [ ] Flujos de prueba funcionan perfecto
- [ ] No hay errores en consola
- [ ] UX es fluida e intuitiva
- [ ] Usuario puede usarlo sin explicación

---

## Estimación Total

| Fase | Tiempo Estimado |
|------|----------------|
| FASE 1 | 2-3 horas |
| FASE 2 | 3-4 horas |
| FASE 3 | 2-3 horas |
| FASE 4 | 3-4 horas |
| FASE 5 | 2-3 horas |
| FASE 6 | 2-3 horas |
| **TOTAL** | **14-20 horas** |

---

## Dependencias entre Fases

```
FASE 1 (Instalación)
    ↓
FASE 2 (Nodos) ─────→ FASE 3 (Converter)
    ↓                      ↓
    └──────────┬───────────┘
               ↓
          FASE 4 (BotReply)
               ↓
          FASE 5 (AI Agent)
               ↓
          FASE 6 (Testing)
```

- FASE 2 depende de FASE 1
- FASE 3 puede hacerse en paralelo con FASE 2
- FASE 4 necesita FASE 2 y 3
- FASE 5 necesita FASE 4
- FASE 6 necesita todo lo anterior

---

## Notas de Implementación

### Colores Oficiales por Tipo
```css
--detector: #28a745;     /* Verde */
--herramienta: #007bff;  /* Azul */
--condicion: #ffc107;    /* Amarillo */
--mensaje: #6c757d;      /* Gris */
--accion: #dc3545;       /* Rojo */
--finalizar: #343a40;    /* Negro */
```

### Estructura de un Nodo LogicFlow
```javascript
{
  id: 'node_1',
  type: 'detector',  // Tipo personalizado
  x: 100,
  y: 100,
  text: 'Detectar mensaje',
  properties: {
    // Datos específicos del tipo
    palabras_clave: ['hola', 'buenas'],
    mensaje_bienvenida: '¡Hola!'
  }
}
```

### Conexiones (Edges)
```javascript
{
  sourceNodeId: 'node_1',
  targetNodeId: 'node_2',
  sourceAnchorId: 'output',  // Para condiciones: 'si' o 'no'
  targetAnchorId: 'input'
}
```
