# Sistema de Inteligencia Artificial

## Objetivo

Automatizar generación de contenido académico utilizando IA.

## Funciones

### Transcripción de videos

Utilizar Whisper API para:

* extraer audio
* generar transcripción
* detectar temas

### Resumen automático

GPT generará:

* descripción lesson
* resumen académico
* sugerencias de títulos

### Clasificación

La IA detectará:

* materia
* tema
* dificultad
* palabras clave

---

## Flujo

Upload
↓
Queue
↓
Whisper
↓
GPT Summary
↓
Template Generator
↓
LearnDash Publish

---

## Reglas

La IA:

* NO decide estructura académica principal
* SOLO complementa información
* SIEMPRE requiere validación humana

---

## Metadata generada

* duración video
* resumen
* tags
* keywords
* tema
* dificultad
