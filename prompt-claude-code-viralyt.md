# Prompt para Claude Code — Sistema de Búsqueda de Nichos Rentables en YouTube (estilo Viralyt)

## Contexto del proyecto

Tengo un sistema de software existente construido con **Laravel + Vue.js** que ya tiene integrada la **API de OpenAI** y la **YouTube Data API v3**. Necesito que construyas un módulo completo de búsqueda y análisis de nichos rentables de YouTube, similar a lo que hace la plataforma Viralyt (https://viralyt.ai/). Este módulo me ayudará a encontrar videos virales, canales rentables e ideas de contenido para canales faceless de YouTube Shorts.

---

## Objetivo del módulo

Crear una herramienta de investigación de nichos de YouTube que permita:

1. Buscar videos de YouTube por keywords con filtros avanzados
2. Analizar el rendimiento de cada video con métricas calculadas (velocidad, outlier score, ranking)
3. Ver estadísticas avanzadas de cada video y su canal
4. Generar sugerencias de keywords/nichos usando IA (OpenAI)
5. Guardar paneles de búsqueda con filtros para reutilizar

---

## Arquitectura técnica requerida

### Backend (Laravel)

#### 1. Modelos y migraciones

Crea las siguientes tablas/modelos:

**`niche_searches`** — Paneles de búsqueda guardados
```
- id
- user_id (FK)
- name (string) — nombre del panel, ej: "Naturaleza en Inglés"
- keywords (JSON array) — array de keywords, ej: ["bird watching", "calming nature", "epic landscape"]
- filters (JSON) — filtros aplicados guardados
- created_at
- updated_at
```

**`youtube_videos`** — Cache de videos encontrados
```
- id
- youtube_video_id (string, unique) — ID del video de YouTube
- title (string)
- channel_id (string)
- channel_title (string)
- channel_subscribers (integer, nullable)
- published_at (datetime)
- duration_seconds (integer)
- view_count (bigInteger)
- like_count (integer, nullable)
- comment_count (integer, nullable)
- thumbnail_url (string)
- language (string, nullable)
- tags (JSON, nullable)
- fetched_at (datetime) — última vez que se actualizaron los datos
- created_at
- updated_at
```

**`youtube_channels`** — Cache de datos de canales
```
- id
- youtube_channel_id (string, unique)
- title (string)
- subscriber_count (bigInteger)
- video_count (integer)
- total_view_count (bigInteger)
- average_views (bigInteger, nullable) — promedio de vistas de los últimos 30 videos
- thumbnail_url (string, nullable)
- country (string, nullable)
- fetched_at (datetime)
- created_at
- updated_at
```

**`video_snapshots`** — Historial de estadísticas para tracking de velocidad
```
- id
- youtube_video_id (string, FK)
- view_count (bigInteger)
- like_count (integer, nullable)
- comment_count (integer, nullable)
- snapshot_at (datetime)
- created_at
```

**`saved_videos`** — Videos guardados/favoritos por el usuario
```
- id
- user_id (FK)
- youtube_video_id (string)
- niche_search_id (FK, nullable)
- notes (text, nullable)
- created_at
```

#### 2. Servicios (Service Classes)

**`App\Services\YouTubeSearchService`**

Este servicio maneja toda la comunicación con la YouTube Data API v3.

Métodos requeridos:

```php
/**
 * Buscar videos por keywords con filtros
 * Usa: youtube.search.list + youtube.videos.list (para stats)
 * 
 * @param array $keywords — array de keywords a buscar
 * @param array $filters — filtros aplicables:
 *   - min_views (int) — vistas mínimas
 *   - max_views (int) — vistas máximas
 *   - min_channel_size (int) — suscriptores mínimos del canal
 *   - max_channel_size (int) — suscriptores máximos del canal  
 *   - video_type (string) — 'all', 'shorts', 'normal', 'medium', 'long'
 *     - shorts: duration < 180 seconds
 *     - normal: cualquier duración
 *     - medium: 4-20 minutos
 *     - long: > 20 minutos
 *   - language (string) — 'all', 'en', 'es', 'de', 'fr', 'pt', etc
 *   - published_after (date) — fecha mínima de publicación
 *   - published_before (date) — fecha máxima de publicación
 *   - order (string) — 'viewCount', 'date', 'relevance'
 * @param int $maxResults — máximo de resultados (default 50)
 * @return Collection de youtube_videos con métricas calculadas
 */
public function searchVideos(array $keywords, array $filters = [], int $maxResults = 50): Collection

/**
 * Obtener estadísticas detalladas de un video
 * Usa: youtube.videos.list (part: snippet, statistics, contentDetails)
 * 
 * @param string $videoId
 * @return array con todos los datos del video
 */
public function getVideoDetails(string $videoId): array

/**
 * Obtener datos de un canal + sus últimos 30 videos para calcular promedios
 * Usa: youtube.channels.list + youtube.search.list + youtube.videos.list
 *
 * @param string $channelId
 * @return array con datos del canal y métricas calculadas
 */
public function getChannelAnalytics(string $channelId): array

/**
 * Obtener los últimos N videos de un canal con sus estadísticas
 * Para calcular el promedio de vistas y hacer el ranking comparativo
 *
 * @param string $channelId
 * @param int $limit — default 30
 * @return Collection de videos con stats
 */
public function getChannelVideos(string $channelId, int $limit = 30): Collection
```

**`App\Services\VideoAnalyticsService`**

Este servicio calcula las métricas avanzadas. NO llama a APIs, solo recibe datos y calcula.

```php
/**
 * Calcular velocidad de crecimiento de un video
 * Formula: view_count / horas_desde_publicación
 *
 * @param int $viewCount
 * @param Carbon $publishedAt
 * @return float — vistas por hora
 */
public function calculateVelocity(int $viewCount, Carbon $publishedAt): float

/**
 * Calcular outlier score
 * Formula: view_count del video / promedio de vistas de los últimos 30 videos del canal
 * Un outlier alto (>10x) significa que el video superó enormemente el promedio del canal
 * Esto indica un tema/formato que resonó con la audiencia
 *
 * @param int $videoViewCount
 * @param float $channelAverageViews
 * @return float — multiplicador (ej: 1149.8)
 */
public function calculateOutlierScore(int $videoViewCount, float $channelAverageViews): float

/**
 * Calcular ranking del video dentro de su canal
 * Compara el video contra los últimos N videos del mismo canal
 * Retorna posición y total (ej: #1/10)
 *
 * @param int $videoViewCount
 * @param Collection $channelVideos — colección de videos del canal con view_count
 * @return array ['position' => 1, 'total' => 10]
 */
public function calculateRanking(int $videoViewCount, Collection $channelVideos): array

/**
 * Calcular todas las métricas de un video de golpe
 * Retorna un array con velocity, outlier, ranking
 *
 * @param array $videoData
 * @param array $channelData (incluye average_views y videos recientes)
 * @return array ['velocity' => 3382, 'outlier' => 1149.8, 'ranking' => ['position' => 1, 'total' => 10]]
 */
public function calculateAllMetrics(array $videoData, array $channelData): array
```

**`App\Services\NicheAIService`**

Este servicio usa la API de OpenAI (que ya está integrada) para generar sugerencias de nichos.

```php
/**
 * Generar keywords relevantes para un nicho específico
 * El usuario describe lo que busca en lenguaje natural
 * ej: "Dame palabras clave en inglés para encontrar ideas faceless de salud"
 * 
 * System prompt sugerido:
 * "Eres un experto en YouTube SEO y nichos rentables. El usuario te pedirá 
 * sugerencias de keywords para encontrar videos virales en YouTube sobre un 
 * tema específico. Genera entre 8-12 keywords en el idioma que el usuario 
 * especifique. Las keywords deben ser específicas, orientadas a búsqueda de 
 * YouTube, y enfocadas en encontrar contenido que pueda ser creado como 
 * canal faceless (sin mostrar cara). Responde SOLO con un JSON array de 
 * strings, sin markdown ni explicaciones. Ejemplo: ["keyword1", "keyword2"]"
 *
 * @param string $userPrompt — descripción del usuario de lo que busca
 * @return array — array de keywords sugeridas
 */
public function generateKeywords(string $userPrompt): array

/**
 * Analizar un conjunto de videos virales y sugerir por qué funcionaron
 * Recibe datos de los top videos encontrados y genera insights
 *
 * @param Collection $topVideos — los 10 videos con mayor outlier score
 * @return string — análisis en texto de por qué estos videos funcionaron
 */
public function analyzeViralPatterns(Collection $topVideos): string
```

#### 3. Controladores (API endpoints)

**`App\Http\Controllers\Api\NicheSearchController`**

```
POST   /api/niche-search/keywords     — Generar keywords con IA
POST   /api/niche-search/search       — Buscar videos con keywords + filtros
GET    /api/niche-search/video/{id}    — Estadísticas avanzadas de un video
GET    /api/niche-search/channel/{id}  — Analytics de un canal
POST   /api/niche-search/panels        — Guardar un panel de búsqueda
GET    /api/niche-search/panels        — Listar paneles guardados
DELETE /api/niche-search/panels/{id}   — Eliminar panel
POST   /api/niche-search/save-video    — Guardar video como favorito
GET    /api/niche-search/saved-videos  — Listar videos guardados
POST   /api/niche-search/analyze       — Analizar patrones virales con IA
```

#### 4. Cache strategy

- Los datos de videos se cachean en la tabla `youtube_videos` con un TTL de 24 horas (verificar `fetched_at`)
- Los datos de canales se cachean en `youtube_channels` con TTL de 48 horas
- Si un video/canal fue consultado hace menos del TTL, usar datos de la base de datos en vez de llamar la API
- Esto es CRÍTICO para no agotar la cuota de la YouTube API (10,000 unidades/día por defecto)

#### 5. Rate limiting de YouTube API

La YouTube Data API tiene una cuota de 10,000 unidades/día. Los costos por operación son:
- search.list = 100 unidades
- videos.list = 1 unidad por video
- channels.list = 1 unidad por canal

Implementa un tracker de cuota diaria:
```php
// Usar cache de Laravel para trackear uso diario
Cache::increment('youtube_api_quota_' . now()->format('Y-m-d'), $unitCost);
$remainingQuota = 10000 - Cache::get('youtube_api_quota_' . now()->format('Y-m-d'), 0);
```

Si la cuota restante es menor a 500 unidades, bloquear nuevas búsquedas y mostrar mensaje al usuario.

---

### Frontend (Vue.js)

#### Vista principal: Panel de Búsqueda de Nichos

La interfaz debe tener 3 secciones principales:

**Sección 1 — Barra de búsqueda con IA (parte superior)**
- Input de texto grande donde el usuario escribe en lenguaje natural lo que busca
  - Placeholder: "Describe qué tipo de contenido buscas... ej: 'Palabras clave en inglés para encontrar ideas faceless de historias emotivas'"
- Botón "Generar Keywords"
- Al generar, las keywords aparecen como tags/chips editables debajo del input
- El usuario puede agregar/eliminar keywords manualmente
- Botón "Buscar" que ejecuta la búsqueda con las keywords

**Sección 2 — Panel de filtros (modal o sidebar)**

Filtros disponibles (basado en la interfaz de Viralyt):

- **Visitas mínimas:** Slider de rango con inputs numéricos (min: 0, max: 5,000,000)
- **Tamaño del canal:** Slider de rango con inputs numéricos (min: 0, max: 10,000,000 suscriptores)
- **Tipo de video:** Botones toggle: Todos | Normales | Shorts | Medianos (4-20m) | Largos (>20m)
- **Idioma:** Botones toggle: Todos | Inglés | Español | Alemán | Francés | Portugués
- **Fecha de publicación:** Selector de rango de fechas
- **Ordenar por:** Dropdown: Vistas | Velocidad | Outlier Score | Fecha

Incluir botones: "Aplicar Filtros", "Cancelar", "Resetear Todo"

**Sección 3 — Grid de resultados (parte principal)**

Grid de cards de video (4 columnas en desktop, 2 en tablet, 1 en móvil). Cada card muestra:

- Thumbnail del video con duración sobreimpuesta (ej: "0:39")
- Título del video (truncado a 2 líneas)
- Nombre del canal + número de suscriptores (ej: "Life Mom & Baby · 167K subs")
- Ícono de ojo + vistas totales (ej: "👁 19.9M") + tiempo desde publicación (ej: "8 months ago")
- Velocidad con ícono de tendencia (ej: "↗ 3.4K/h")
- Outlier score con ícono de fuego (ej: "🔥 1000.0x")
- Botón "Ver Estadísticas Avanzadas"

**Modal de Estadísticas Avanzadas (al hacer clic en un video)**

Muestra:
- Título completo del video
- Nombre del canal
- Player/thumbnail del video
- 4 métricas destacadas en cards grandes:
  - **Visualizaciones:** Total del video (ej: 19.9M)
  - **Velocidad:** Vistas por hora desde subida (ej: 3,382/h)
  - **Outlier:** Multiplicador vs promedio del canal (ej: 1,149.8x) — resaltado en naranja si es >10x
  - **Ranking de vistas:** Posición vs videos anteriores del canal (ej: #1/10)
- Sección "Ranking: Comparativa con los N videos anteriores"
  - Toggle: Orden Cronológico (más reciente arriba) ↔ Más antiguo abajo
  - Lista de los últimos videos del canal con:
    - Posición (#1, #2, etc.)
    - Título del video
    - Fecha de publicación
    - Vistas totales
    - Indicador "Este Video" resaltado en azul para el video actual

**Funcionalidades adicionales de la interfaz:**
- Botón "Guardar Panel" — guarda keywords + filtros actuales para reutilizar
- Sidebar o dropdown con paneles guardados para cargarlos rápidamente
- Botón "Bloquear" en cada video para ocultarlo de los resultados (guardar en localStorage)
- Formateo inteligente de números: 1,000 = 1K, 1,000,000 = 1M, 1,000,000,000 = 1B

---

## Formato de números y helpers

Crea un helper/composable de Vue para formatear números:
```javascript
// 1234 → "1.2K"
// 1234567 → "1.2M"  
// 59700000 → "59.7M"
// 3382.5 → "3.4K/h" (para velocidad)
// 1149.8 → "1149.8x" (para outlier)
```

---

## Flujo de uso completo (user flow)

1. El usuario abre el módulo de búsqueda de nichos
2. Escribe: "Dame keywords en inglés sobre historias emotivas y misterios sin resolver"
3. La IA genera: ["unsolved mysteries", "emotional stories", "heartwarming tales", "mystery documentary", "true stories", "hidden history", "lost and found stories", "incredible discoveries"]
4. Las keywords aparecen como tags editables
5. El usuario abre los filtros: Shorts, Inglés, Vistas mínimas 100K
6. Hace clic en "Buscar"
7. Aparece el grid con los videos encontrados, ordenados por outlier score
8. Hace clic en "Ver Estadísticas Avanzadas" de un video interesante
9. Ve que el video tiene un outlier de 500x con 15M de vistas en un canal de 5K subs
10. Esto le indica que ese TEMA específico tiene demanda viral
11. Guarda el panel como "Historias Emotivas EN" para volver a consultarlo

---

## Notas importantes de implementación

1. **Búsqueda por múltiples keywords:** La YouTube API search.list acepta un solo query string. Para buscar múltiples keywords, haz una llamada por keyword y luego mergea/deduplica los resultados por video ID. Limita a máximo 3 llamadas de search por búsqueda para cuidar la cuota.

2. **Filtro de Shorts:** La YouTube API no tiene un filtro directo de "Shorts". Debes buscar los videos, obtener su `contentDetails.duration` con videos.list, y filtrar en el backend: si duration < 180 segundos Y el aspect ratio es vertical, es un Short. Como simplificación, usa solo la duración < 180s.

3. **Filtro de idioma:** Usa el parámetro `relevanceLanguage` en search.list. No es 100% preciso pero es lo mejor disponible.

4. **Batch de videos.list:** La API permite pedir estadísticas de hasta 50 videos en una sola llamada pasando múltiples IDs separados por coma. SIEMPRE usa batch para ahorrar cuota: `videos.list?id=VIDEO1,VIDEO2,...,VIDEO50`

5. **Outlier score es la métrica más valiosa.** Un video con outlier alto (>50x) en un canal pequeño (<100K subs) indica un tema con demanda que NO requiere una audiencia grande para funcionar. Esto es oro para canales nuevos.

6. **Manejo de errores:** Si la YouTube API retorna error 403 (quota exceeded), guardar el estado y mostrar al usuario cuándo se resetea la cuota (medianoche hora del Pacífico).

7. **Paginación:** Implementa scroll infinito o paginación en el grid de resultados. Carga los primeros 20 resultados y el resto bajo demanda.

---

## Stack técnico confirmado

- **Backend:** Laravel (ya existente)
- **Frontend:** Vue.js (ya existente)
- **APIs externas:** YouTube Data API v3 (ya integrada), OpenAI API (ya integrada)
- **Base de datos:** MySQL/PostgreSQL (la que ya use el proyecto)
- **Cache:** Laravel Cache (Redis si está disponible, file si no)

No instales dependencias nuevas a menos que sea estrictamente necesario. Usa lo que ya existe en el proyecto.
