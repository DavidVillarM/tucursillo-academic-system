# Arquitectura del Sistema

## Arquitectura General

Docente Upload Panel
↓
Upload Processor
↓
AI Processing Layer
↓
Template Generator
↓
LearnDash Publisher
↓
Published Lesson

---

## Módulos Principales

### Admin Panel

Interfaz para docentes y administradores.

### Upload System

Gestión de archivos:

* videos
* PDFs
* DOCX
* PPTX

### AI Processing

Procesamiento automático:

* transcripción
* resumen
* clasificación
* descripción

### LearnDash Integration

Creación automática de:

* cursos
* secciones
* lessons
* topics

### Template Engine

Generación automática del contenido visual de lessons.

### Background Jobs

Procesamiento pesado:

* videos
* IA
* transcripciones

---

## Estructura del Plugin

/plugin
/admin
/api
/services
/templates
/uploads
/background-jobs
/assets
/includes

---

## Principios

* Arquitectura modular
* Código desacoplado
* OOP PHP
* REST-first
* Seguridad WordPress
* Escalable
