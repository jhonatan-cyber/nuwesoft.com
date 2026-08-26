<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            // ── Published Posts ──
            [
                'title' => 'Plataforma de Gestión Logística con Laravel + Vue 3',
                'slug' => 'plataforma-gestion-logistica-laravel-vue',
                'excerpt' => 'Arquitectura escalable para una plataforma de gestión logística que procesa miles de transacciones por segundo con integridad total.',
                'content' => $this->postContent('logistica'),
                'category' => 'case-study',
                'tags' => ['Laravel', 'Vue 3', 'PostgreSQL', 'Arquitectura', 'WebSockets'],
                'is_published' => true,
                'published_at' => now()->subDays(2),
                'author_name' => 'NUWESOFT',
            ],
            [
                'title' => 'Automatización de Procesos con n8n + IA',
                'slug' => 'automatizacion-procesos-n8n-ia',
                'excerpt' => 'Cómo eliminamos 20 horas semanales de trabajo manual mediante flujos automatizados con n8n e inteligencia artificial.',
                'content' => $this->postContent('automatizacion'),
                'category' => 'technical',
                'tags' => ['n8n', 'IA', 'Automatización', 'Python', 'OpenAI'],
                'is_published' => true,
                'published_at' => now()->subDays(5),
                'author_name' => 'NUWESOFT',
            ],
            [
                'title' => 'Desarrollo de App Móvil Multiplataforma con Flutter',
                'slug' => 'desarrollo-app-movil-flutter',
                'excerpt' => 'Cómo construimos una app de delivery que funciona en iOS y Android con un solo codebase, reduciendo tiempos de desarrollo un 50%.',
                'content' => $this->postContent('flutter'),
                'category' => 'case-study',
                'tags' => ['Flutter', 'Firebase', 'Mobile', 'Startup', 'Cross-platform'],
                'is_published' => true,
                'published_at' => now()->subDays(15),
                'author_name' => 'NUWESOFT',
            ],
            [
                'title' => 'Pipeline CI/CD Completo con GitHub Actions y Docker',
                'slug' => 'pipeline-ci-cd-github-actions',
                'excerpt' => 'Guía práctica para configurar un pipeline de integración continua que ejecuta tests, code style, y despliega automáticamente.',
                'content' => $this->postContent('cicd'),
                'category' => 'technical',
                'tags' => ['CI/CD', 'GitHub Actions', 'Docker', 'DevOps', 'PHPStan'],
                'is_published' => true,
                'published_at' => now()->subDays(20),
                'author_name' => 'NUWESOFT',
            ],
            [
                'title' => 'Implementando IA para Atención al Cliente: Guía Práctica',
                'slug' => 'ia-para-atencion-al-cliente',
                'excerpt' => 'Cómo integrar modelos de lenguaje para automatizar respuestas frecuentes y mejorar la experiencia del cliente.',
                'content' => $this->postContent('ia_clientes'),
                'category' => 'insights',
                'tags' => ['IA', 'OpenAI', 'Automatización', 'Customer Success', 'Python'],
                'is_published' => true,
                'published_at' => now()->subDays(25),
                'author_name' => 'NUWESOFT',
            ],
            [
                'title' => 'Migración a Cloud: De On-Premise a AWS sin Downtime',
                'slug' => 'migracion-cloud-on-premise-aws',
                'excerpt' => 'Estrategia de migración gradual que llevó 15 años de infraestructura on-premise a AWS con cero downtime y mejora del 50% en costos.',
                'content' => $this->postContent('cloud'),
                'category' => 'case-study',
                'tags' => ['AWS', 'Docker', 'Terraform', 'DevOps', 'Kubernetes'],
                'is_published' => true,
                'published_at' => now()->subDays(10),
                'author_name' => 'NUWESOFT',
            ],
            [
                'title' => 'PostgreSQL vs MySQL: Elegiendo la Base de Datos Correcta',
                'slug' => 'postgresql-vs-mysql-eleccion',
                'excerpt' => 'Comparación técnica profunda entre PostgreSQL y MySQL para proyectos Laravel: rendimiento, features y escalabilidad.',
                'content' => $this->postContent('db_comparison'),
                'category' => 'technical',
                'tags' => ['PostgreSQL', 'MySQL', 'Laravel', 'Base de datos', 'Rendimiento'],
                'is_published' => true,
                'published_at' => now()->subDays(3),
                'author_name' => 'NUWESOFT',
            ],
            [
                'title' => 'Arquitectura de Microservicios: ¿Cuándo Really Necesitas Them?',
                'slug' => 'arquitectura-microservicios-cuando',
                'excerpt' => 'Por qué la mayoría de startups no necesita microservicios, y cuándo sí es la decisión correcta para escalar.',
                'content' => $this->postContent('microservices'),
                'category' => 'insights',
                'tags' => ['Arquitectura', 'Microservicios', 'Monolito', 'Escalabilidad', 'Decisiones técnicas'],
                'is_published' => true,
                'published_at' => now()->subDays(7),
                'author_name' => 'NUWESOFT',
            ],

            // ── Unpublished Drafts (for admin dashboard testing) ──
            [
                'title' => 'Guía de Seguridad Web: OWASP Top 10 en Laravel',
                'slug' => 'seguridad-web-owasp-laravel',
                'excerpt' => 'Cómo proteger tu aplicación Laravel contra las 10 vulnerabilidades más comunes según OWASP.',
                'content' => 'BORRADOR — En progreso...',
                'category' => 'technical',
                'tags' => ['Seguridad', 'OWASP', 'Laravel'],
                'is_published' => false,
                'published_at' => null,
                'author_name' => 'NUWESOFT',
            ],
            [
                'title' => 'Real-Time Dashboards con Laravel Reverb y Vue 3',
                'slug' => 'real-time-dashboards-reverb-vue',
                'excerpt' => 'Construyendo dashboards en tiempo real con WebSockets nativos usando Laravel Reverb.',
                'content' => 'BORRADOR — Pendiente de publicación.',
                'category' => 'technical',
                'tags' => ['Laravel', 'Reverb', 'Vue 3', 'WebSockets', 'Real-time'],
                'is_published' => false,
                'published_at' => null,
                'author_name' => 'NUWESOFT',
            ],
        ];

        foreach ($posts as $data) {
            Post::firstOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }
    }

    private function postContent(string $type): string
    {
        return match ($type) {
            'logistica' => "CASO DE ESTUDIO: PLATAFORMA DE GESTIÓN LOGÍSTICA

===============================================

CLIENTE: Empresa líder en logística de Latinoamérica
DURACIÓN: 6 meses
STACK: Laravel 13, Vue 3, PostgreSQL, Redis, Docker

== DESAFÍO ==

La empresa operaba con un sistema legacy que no escalaba. Los procesos manuales generaban cuellos de botella y errores en la conciliación de inventario. Necesitaban una plataforma moderna que pudiera manejar el crecimiento proyectado de 3x en los próximos 18 meses.

== SOLUCIÓN ==

Diseñamos una arquitectura modular con Laravel en el backend y Vue 3 en el frontend. Cada módulo (inventario, envíos, facturación) es un dominio independiente que se comunica eventos entre sí.

Componentes clave:
- Sistema de tracking en tiempo real con WebSockets via Laravel Reverb
- Panel de administración con roles y permisos granulares (Spatie)
- Integración con 3 APIs de transporte (Mercado Envíos, Andreani, OCA)
- Dashboard analítico con métricas clave y gráficos en Chart.js
- Cola de procesamiento asíncrono con Redis y Horizon

== ARQUITECTURA ==

El backend sigue un patrón de Service Layer con repositories para el acceso a datos. Los controllers son delgados y delegan la lógica a servicios inyectados.

Para el frontend, usamos Inertia.js como puente entre Laravel y Vue 3. Esto nos dio lo mejor de ambos mundos: el DX de Laravel con la interactividad de Vue.

== RESULTADOS ==

- 40% reducción en errores de inventario
- 60% más rápido en procesamiento de órdenes
- 99.9% uptime desde el lanzamiento
- Escalabilidad para 10x el volumen actual
- ROI alcanzado en 4 meses",

            'automatizacion' => "CASO DE ESTUDIO: AUTOMATIZACIÓN DE PROCESOS

===============================================

CLIENTE: Fintech en etapa de crecimiento
DURACIÓN: 3 meses
STACK: n8n, Python, OpenAI API, PostgreSQL, AWS

== DESAFÍO ==

El equipo de operaciones dedicaba 20+ horas semanales a tareas repetitivas:
- Conciliación de pagos entre 3 bancos y el sistema interno
- Carga manual de datos en el CRM después de cada llamada
- Seguimiento de clientes con pagos vencidos
- Clasificación de tickets de soporte por prioridad

Estas tareas no generaban valor pero eran críticas para la operación.

== SOLUCIÓN ==

Implementamos una arquitectura de automatización con n8n como orquestador central:

1. FLUJO DE CONCILIACIÓN
   - Webhook recibe notificaciones de transacciones bancarias
   - Python script compara con el sistema interno
   - Match automático con tolerancia de ±$1
   - Discrepancias se escalan a un humano en Slack

2. INTEGRACIÓN CRM
   - afterCall hook actualiza el contacto automáticamente
   - Sincronización bidireccional cada 15 minutos
   - Detección de duplicados con IA

3. CLASIFICACIÓN INTELIGENTE
   - OpenAI analiza el texto del ticket
   - Asigna categoría y prioridad automáticamente
   - Aprende de correcciones humanas

== RESULTADOS ==

- 20h/semana recuperadas para el equipo de operaciones
- 95% de precisión en clasificación automática de tickets
- Reducción del 70% en errores de carga de datos
- ROI positivo desde el mes 1
- Satisfacción del equipo: de 3.2 a 4.7/5 en encuesta interna",

            'flutter' => "CASO DE ESTUDIO: APP DE DELIVERY

===============================================

CLIENTE: Startup de delivery en Buenos Aires
DURACIÓN: 4 meses
STACK: Flutter, Dart, Firebase, Node.js, Stripe

== DESAFÍO ==

La startup necesitaba lanzar rápido en iOS y Android sin duplicar esfuerzos. El presupuesto era limitado ($40K USD) y el time-to-market crítico — tenían un pitch con inversores en 3 meses.

== DECISIÓN TECNológica ==

Evaluamos 3 opciones:
1. Apps nativas (Swift + Kotlin): 8 meses, $80K
2. React Native: 5 meses, $50K
3. Flutter: 4 meses, $40K

Flutter ganó por:
- Performance nativa real (no bridge)
- Hot reload para iteración rápida
- UI consistente entre plataformas
- Soporte de Firebase oficial

== FUNCIONALIDADES ==

- Google Maps SDK para tracking en tiempo real del delivery
- Pagos con Stripe y Mercado Pago (dual provider)
- Notificaciones push con Firebase Cloud Messaging
- Panel de administración web con Laravel
- Sistema de calificaciones y reseñas
- Modo offline para zonas sin cobertura

== RESULTADOS ==

- 50% de reducción en tiempo de desarrollo vs nativo
- 4.7 estrellas en App Store y Google Play
- 10,000 descargas en el primer mes
- Costo de desarrollo 40% menor vs apps nativas
- Tiempo de build: 3 min (vs 12 min promedio nativo combinado)",

            'cicd' => "ARTÍTULO TÉCNICO: CI/CD CON GITHUB ACTIONS

===============================================

== INTRODUCCIÓN ==

Un pipeline CI/CD bien configurado es la columna vertebral de cualquier equipo de desarrollo moderno. En este artículo compartimos cómo configuramos el pipeline de Nuwesoft, cubriendo desde el linting hasta el deploy automático.

== STACK DEL PIPELINE ==

- GitHub Actions como orquestador
- Docker multi-stage builds para producción
- PHPStan nivel 2 para análisis estático
- Laravel Pint para code style
- PHPUnit con PostgreSQL y Redis para tests
- Bun para frontend (install + build)

== FLUJO COMPLETO ==

1. PR ABIERTO
   - PHPUnit corre con PostgreSQL real (services container)
   - Pint verifica code style
   - PHPStan analiza estáticamente el código
   - Bun instala dependencias y builda el frontend
   - Todos los checks deben pasar para merge

2. PR MERGEADO A MAIN
   - Backup de DB antes del deploy
   - git pull en el VPS
   - docker compose up --build
   - php artisan migrate --force
   - Cache rebuild (config, routes, views)
   - Healthcheck con 12 reintentos
   - Rollback automático si falla
   - Notificación a Discord

== MEJORAS RECIENTES ==

- Concurrency control: cancela runs anteriores del mismo PR
- ci-passed job: gate único para branch protection
- Caching de Composer y Bun
- --frozen-lockfile para consistencia

== RESULTADOS ==

- Deploy en 3 minutos vs 30 min manuales
- 0 errores de producción por código sin testear
- Rollback automático si el healthcheck falla
- Equipo duerme tranquilo los viernes",

            'ia_clientes' => "ARTÍCULO: IA PARA ATENCIÓN AL CLIENTE

===============================================

== EL PROBLEMA ==

Los equipos de soporte reciben cientos de preguntas repetitivas diariamente:
- ¿Cuál es el estado de mi pedido?
- ¿Cómo cambio mi contraseña?
- ¿Cuánto cuesta el servicio?
- ¿Tienen disponibilidad?

Las respuestas tardan en llegar (promedio 45 min) y la calidad es inconsistente entre agentes.

== NUESTRA SOLUCIÓN ==

Implementamos un sistema de IA que:

1. RETRIEVAL-AUGMENTED GENERATION (RAG)
   - Indexamos la base de conocimiento en embeddings
   - Cada pregunta se busca por similitud semántica
   - El modelo genera respuestas contextuales

2. APRENDIZAJE CONTINUO
   - Los agentes corrigen respuestas incorrectas
   - El sistema aprende de las correcciones
   - Reporte semanal de precisión

3. ESCALADO INTELIGENTE
   - Confianza > 90%: respuesta automática
   - Confianza 70-90%: sugerencia al agente
   - Confianza < 70%: escala a humano

== TECNOLOGÍA ==

- OpenAI API (GPT-4) para generación
- Python + FastAPI como backend
- pgvector para embeddings en PostgreSQL
- Redis para cache de respuestas frecuentes
- n8n para orquestación de flujos

== RESULTADOS ==

- 70% de preguntas respondidas automáticamente
- Tiempo de respuesta: 3 segundos vs 45 min promedio
- Satisfacción del cliente: +35%
- Costo de soporte: -50%
- Agentes liberados para casos de alto valor",

            'cloud' => "CASO DE ESTUDIO: MIGRACIÓN A CLOUD

===============================================

CLIENTE: Empresa de salud con 15 años de operación
DURACIÓN: 8 meses
STACK: AWS, Terraform, Docker, Kubernetes, GitHub Actions

== DESAFÍO ==

Infraestructura on-premise con 15 años de antigüedad:
- 3 servidores físicos con hardware obsoleto
- Costos operativos de $8,000 USD/mes
- Sin escalabilidad — cada picó requiere upgrade manual
- Vulnerabilidades de seguridad críticas
- Downtime no era opción (servicios de salud)

== ESTRATEGIA DE MIGRACIÓN ==

Fase 1 (Mes 1-2): Containerización
- Dockerfile para cada aplicación
- Docker Compose para desarrollo local
- Testing en staging local

Fase 2 (Mes 3-4): Infraestructura como Código
- Terraform para VPC, subnets, security groups
- ECS Fargate para container orchestration
- RDS PostgreSQL Multi-AZ
- ElastiCache Redis

Fase 3 (Mes 5-6): Migración Gradual
- Estrategia blue/green para migración sin downtime
- Migración de base de datos con DMS
- DNS cutover con Route 53
- Monitoreo 24/7 con CloudWatch

Fase 4 (Mes 7-8): Optimización
- Reserved Instances para costos
- Auto-scaling policies
- CDN con CloudFront
- Backup automatizado con AWS Backup

== RESULTADOS ==

- 50% reducción en costos de infraestructura ($4K vs $8K/mes)
- Cero downtime durante toda la migración
- Deploy 5x más rápido (15 min vs 2 horas)
- Cumplimiento normativo HITRUST alcanzado
- Auto-scaling para picos de demanda sin intervención manual",

            'db_comparison' => "ARTÍTULO TÉCNICO: POSTGRESQL vs MYSQL

===============================================

== INTRODUCCIÓN ==

La elección de base de datos es una de las decisiones más importantes en un proyecto Laravel. En Nuwesoft usamos PostgreSQL como default, pero ¿por qué? Comparamos ambas opciones técnicamente.

== CARACTERÍSTICAS COMPARADAS ==

=== JSON/JSONB ===
MySQL soporta JSON, pero PostgreSQL tiene JSONB (binario) que es:
- Más rápido para consultas
- Soporta indexes en campos JSON
- Operadores de búsqueda nativos

=== Full-Text Search ===
PostgreSQL tiene ts_vector y ts_query con soporte multi-idioma.
MySQL tiene MATCH AGAINST pero es más limitado.

Para búsquedas de blog, PostgreSQL con GIN index es superior.

=== Extensions ===
PostgreSQL tiene un ecosistema de extensions:
- PostGIS para geodatos
- pg_trgm para fuzzy search
- pgcrypto para encriptación
- uuid-ossp para UUIDs

=== Concurrency ===
PostgreSQL maneja MVCC de forma más eficiente.
MySQL con InnoDB también usa MVCC pero con más locks.

== CUÁNDO USAR MySQL ==

- Apps simples con poco concurrent writing
- Hosting compartido (más disponible)
- Equipo con más experiencia en MySQL
- WordPress o apps que lo requieren

== CUÁNDO USAR POSTGRESQL ==

- Apps con JSON complejo
- Full-text search nativo
- Geodatos (PostGIS)
- Concurrencia alta
- Data integrity crítica
- Ecosistema de extensions

== CONCLUSIÓN ==

Para proyectos Laravel en Nuwesoft: PostgreSQL siempre. La flexibilidad de JSONB, el full-text search y las extensions lo hacen superior para la mayoría de casos de uso modernos.",

            'microservices' => "ARTÍCULO DE INSIGHTS: MICROSERVICIOS

===============================================

== EL HYPE ==

Cada semana vemos artículos sobre microservicios. Netflix los usa. Amazon los usa. Tu startup también debería, ¿no?

La respuesta corta: probablemente no.

== CUÁNDO UN MONOLITO ES CORRECTO ==

Un monolito bien diseñado:
- Se deploya en 3 minutos con Docker
- Tiene tests que corren en 30 segundos
- Es entendido por todo el equipo
- Escala horizontalmente con replicación
- Se puede refactorizar gradualmente

== CUÁNDO SÍ NECESITAS MICROSERVICIOS ==

1. EQUIPOS GRANDES (20+ devs)
   - Múltiples equipos trabajando en features diferentes
   - Need para deploy independiente
   - Consecuencias de error aisladas

2. ESCALA EXTREMA
   - Millions de requests por segundo
   - Componentes con perfiles de carga muy diferentes
   - Necesidad de polyglot (diferentes lenguajes por servicio)

3. COMPLIANCE/REGULATORIO
   - Datos que deben estar en jurisdicciones diferentes
   - Separación por requisitos legales

== EL COSTO REAL ==

Microservicios agregan:
- Complejidad de red (latencia, timeouts, retries)
- Observabilidad distribuida (tracing, logging)
- Consistencia distribuida (eventual, no ACID)
- Deploy orchestration (Kubernetes, ECS)
- Equipo ops dedicado

== NUESTRA RECOMENDACIÓN ==

Empieza con un monolito modular:
- Domain-Driven Design dentro del monolito
- Boundaries claros entre dominios
- Events internos como contratos
- Extraer servicios solo cuando sea necesario

Cuando necesites extraer, ya tienes los boundaries definidos.

== CONCLUSIÓN ==

Los microservicios son una herramienta, no una meta. Elige la arquitectura que tu equipo puede operar y que resuelve tus problemas reales, no los problemas de Netflix.",

            default => 'Contenido del artículo...',
        };
    }
}
