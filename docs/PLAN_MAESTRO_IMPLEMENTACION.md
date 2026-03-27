# PLAN MAESTRO - Implementación WhatsJet SaaS

## Estado Actual del Proyecto: 90% Completo

### Lo que YA existe:
- ✅ Sistema WhatsApp completo (webhooks, chat, messages, templates)
- ✅ Sistema de Agentes IA avanzado (AiAgent, AiAgentTool, function calling)
- ✅ Base de datos estructurada (Laravel 12)
- ✅ Multi-tenant con vendors
- ✅ Prism, OpenAI, DeepSeek, Anthropic integration

### Lo que FALTA implementar (10%):
1. **Meta API Integration** (Instagram + Messenger)
2. **Google Sheets Integration** (fuente de datos para herramientas)
3. **Chat Unificado Multi-canal**
4. **Unificación de Contactos** (mismo cliente en varios canales)
5. **Importación/Exportación de Agentes IA** (JSON)
6. **Sistema de Canales** (ai_agent_channels)

---

## PLAN DE IMPLEMENTACIÓN POR FASES

### FASE 1: Meta API Integration (Instagram + Messenger)
**Agente asignado:** Agent-Meta
**Tiempo estimado:** 3-4 días
**Dependencias:** Ninguna

### FASE 2: Google Sheets Integration
**Agente asignado:** Agent-Sheets
**Tiempo estimado:** 2-3 días
**Dependencias:** Ninguna

### FASE 3: Chat Unificado + Contactos Unificados
**Agente asignado:** Agent-Unified
**Tiempo estimado:** 4-5 días
**Dependencias:** FASE 1

### FASE 4: Importación/Exportación de Agentes
**Agente asignado:** Agent-Import
**Tiempo estimado:** 2-3 días
**Dependencias:** Ninguna

---

## ARCHIVOS DE PLANIFICACIÓN CREADOS

Los siguientes archivos contienen el diseño completo de cada funcionalidad:

1. `ticklish-sniffing-thacker.md` - Plan original (bot types JSON)
2. `plan-agentes-v2.md` - Plan V2 completo (import/export, multi-canal, Sheets, Meta)
3. `plan-google-sheets-integracion.md` - Google Sheets como fuente de datos
4. `plan-chats-unificados.md` - Chat unificado + unificación de contactos

---

## PROMPTS ESPECÍFICOS PARA AGENTES

A continuación, los prompts completos para asignar a cada agente.

