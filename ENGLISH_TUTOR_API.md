# English Tutor API Documentation

## Overview

The English Tutor system provides real-time voice conversation practice with AI-powered feedback, corrections, and analytics. It uses OpenAI's Realtime API for low-latency voice interactions.

## Architecture

### Components

1. **Backend (Laravel)**
   - Ephemeral token generation (secure API key management)
   - Session management with cost controls
   - Data persistence (sessions, turns, feedback, analytics)
   - Progress tracking and CEFR estimation

2. **Frontend (Vue 3)**
   - Real-time voice interface
   - WebRTC (preferred) with WebSocket fallback
   - Audio capture with VAD
   - Interactive conversation timeline
   - Multiple didactic modes

3. **External Service**
   - OpenAI Realtime API (gpt-4o-realtime-preview-2024-12-17)

## API Endpoints

### Authentication

All endpoints require authentication via Laravel Sanctum session cookies.

### 1. Generate Session Token

**Endpoint:** `POST /english-tutor/token`

**Description:** Generates an ephemeral token for connecting to OpenAI Realtime API. Creates a new session record.

**Request Body:**
```json
{
  "mode": "free_conversation|role_play|drills|flashcards",
  "difficulty_level": "A1|A2|B1|B2|C1|C2",
  "voice": "alloy|echo|shimmer"
}
```

**Response (Success - 200):**
```json
{
  "token": "eph_...",
  "session_id": "tutor_...",
  "expires_at": "2025-01-06T12:35:00Z",
  "mode": "free_conversation",
  "system_instructions": "You are an English tutor..."
}
```

**Response (Error - 429):**
```json
{
  "error": "You already have an active session. Please end it before starting a new one."
}
```

**Security:**
- Maximum 1 active session per user
- Token TTL: 5 minutes
- API key never exposed to client
- User and domain validation

---

### 2. End Session

**Endpoint:** `POST /english-tutor/{sessionId}/end`

**Description:** Ends an active session and generates progress summary.

**Request Body:**
```json
{
  "end_reason": "user_ended|completed|limit_exceeded|error",
  "duration_seconds": 1234,
  "total_tokens_used": 5000
}
```

**Response (Success - 200):**
```json
{
  "success": true,
  "session": {
    "id": 1,
    "session_id": "tutor_...",
    "cefr_estimated": "B2",
    "average_fluency": 78.5,
    "progress_summary": "Session completed with 12 errors...",
    "recommendations": [
      "Focus on grammar structures",
      "Practice pronunciation drills"
    ]
  }
}
```

---

### 3. Save Turn

**Endpoint:** `POST /english-tutor/{sessionId}/turn`

**Description:** Saves a conversation turn (user or tutor message).

**Request Body:**
```json
{
  "turn_number": 1,
  "speaker": "user|tutor",
  "original_text": "I goes to the store yesterday",
  "corrected_text": "I went to the store yesterday",
  "translation": "Fui a la tienda ayer",
  "fluency_score": 75.5,
  "audio_url": "https://...",
  "was_interrupted": false,
  "duration_ms": 2500,
  "response_time_ms": 850
}
```

**Response (Success - 200):**
```json
{
  "success": true,
  "turn": {
    "id": 123,
    "turn_number": 1,
    "speaker": "user",
    ...
  }
}
```

---

### 4. Save Feedback

**Endpoint:** `POST /english-tutor/{sessionId}/turn/{turnId}/feedback`

**Description:** Saves error feedback for a user turn.

**Request Body:**
```json
{
  "error_type": "grammar|vocabulary|pronunciation|fluency",
  "position_start": 2,
  "position_end": 6,
  "error_text": "goes",
  "correction": "went",
  "suggestion": "Use past tense for actions in the past",
  "explanation": "'Go' is irregular; past tense is 'went'",
  "examples": [
    "I went to school yesterday",
    "She went shopping last week"
  ],
  "phonetic_hint": "/wɛnt/",
  "minimal_pairs": ["went", "want"],
  "severity": 0.8
}
```

**Response (Success - 200):**
```json
{
  "success": true,
  "feedback": {
    "id": 456,
    "error_type": "grammar",
    ...
  }
}
```

---

### 5. Save Analytic

**Endpoint:** `POST /english-tutor/{sessionId}/analytic`

**Description:** Saves analytics metrics for the session.

**Request Body:**
```json
{
  "metric_type": "wer|cer|self_correction_rate|latency_e2e|network_quality",
  "value": 125.5,
  "unit": "ms|percentage|score",
  "metadata": {
    "network_conditions": "good",
    "packet_loss": 0.01
  }
}
```

**Response (Success - 200):**
```json
{
  "success": true,
  "analytic": {
    "id": 789,
    "metric_type": "latency_e2e",
    "value": 125.5,
    "unit": "ms"
  }
}
```

---

### 6. Get Session

**Endpoint:** `GET /english-tutor/{sessionId}`

**Description:** Retrieves full session data including turns, feedback, and analytics.

**Response (Success - 200):**
```json
{
  "id": 1,
  "session_id": "tutor_...",
  "mode": "free_conversation",
  "difficulty_level": "B1",
  "cefr_estimated": "B2",
  "average_fluency": 78.5,
  "total_turns": 24,
  "turns": [
    {
      "id": 123,
      "turn_number": 1,
      "speaker": "user",
      "original_text": "...",
      "feedback": [...]
    }
  ],
  "analytics": [...]
}
```

---

### 7. Update Mode

**Endpoint:** `PUT /english-tutor/{sessionId}/mode`

**Description:** Updates session mode without disconnecting (hot swap).

**Request Body:**
```json
{
  "mode": "role_play",
  "difficulty_level": "B2"
}
```

**Response (Success - 200):**
```json
{
  "success": true,
  "system_instructions": "You are in a role-play scenario..."
}
```

---

## Data Contracts

### Database Schema

#### tutor_sessions
```sql
- id: bigint (PK)
- session_id: string (unique)
- user_id: bigint (FK)
- mode: enum (free_conversation, role_play, drills, flashcards)
- language: string (default: 'en')
- difficulty_level: enum (A1-C2, default: B1)
- tutor_voice: string
- started_at: timestamp
- ended_at: timestamp (nullable)
- duration_seconds: integer
- end_reason: string (nullable)
- cefr_estimated: string (nullable)
- cefr_justification: text (nullable)
- average_fluency: decimal(5,2) (nullable)
- total_turns: integer
- interruptions_count: integer
- average_response_time_ms: decimal(8,2) (nullable)
- average_jitter_ms: decimal(8,2) (nullable)
- vad_frames: integer
- total_tokens_used: integer
- session_config: json (nullable)
- progress_summary: text (nullable)
- recommendations: json (nullable)
- created_at, updated_at, deleted_at: timestamps
```

#### tutor_turns
```sql
- id: bigint (PK)
- tutor_session_id: bigint (FK)
- turn_number: integer
- speaker: enum (user, tutor)
- started_at: timestamp
- ended_at: timestamp (nullable)
- duration_ms: integer (nullable)
- original_text: text (nullable)
- corrected_text: text (nullable)
- translation: text (nullable)
- fluency_score: decimal(5,2) (nullable, 0-100)
- response_time_ms: decimal(8,2) (nullable)
- audio_metadata: json (nullable)
- was_interrupted: boolean
- audio_url: string (nullable)
- created_at, updated_at: timestamps
```

#### tutor_feedback
```sql
- id: bigint (PK)
- tutor_turn_id: bigint (FK)
- error_type: enum (grammar, vocabulary, pronunciation, fluency)
- position_start: integer (nullable)
- position_end: integer (nullable)
- error_text: text (nullable)
- correction: text (nullable)
- suggestion: text (nullable)
- explanation: text (nullable)
- examples: json (nullable)
- phonetic_hint: text (nullable)
- minimal_pairs: json (nullable)
- severity: decimal(3,2) (nullable, 0-1 scale)
- created_at, updated_at: timestamps
```

#### tutor_analytics
```sql
- id: bigint (PK)
- tutor_session_id: bigint (FK)
- metric_type: string (wer, cer, self_correction_rate, latency_e2e, network_quality, etc.)
- value: decimal(10,4)
- unit: string (nullable, ms/percentage/score)
- metadata: json (nullable)
- measured_at: timestamp
- created_at, updated_at: timestamps
```

---

## Realtime API Integration

### Connection Flow

1. **Client requests token** → Backend generates ephemeral token
2. **Client connects** → WebRTC (preferred) or WebSocket fallback
3. **Session configuration** → Send system instructions, voice, turn detection
4. **Audio streaming** → Bidirectional audio (PCM16, 24kHz)
5. **Event handling** → Transcriptions, audio deltas, function calls
6. **Disconnection** → Clean up resources, save final state

### WebRTC Connection

```javascript
// Preferred method (lower latency)
const peerConnection = new RTCPeerConnection();
const dataChannel = peerConnection.createDataChannel('oai-events');

// Add local audio track
const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
stream.getTracks().forEach(track => peerConnection.addTrack(track, stream));

// Handle incoming audio
peerConnection.ontrack = (event) => {
  playAudio(event.streams[0]);
};
```

### WebSocket Fallback

```javascript
// Fallback when WebRTC unavailable
const ws = new WebSocket(
  'wss://api.openai.com/v1/realtime?model=gpt-4o-realtime-preview-2024-12-17',
  ['realtime', `openai-insecure-api-key.${ephemeralToken}`]
);

ws.onmessage = (event) => {
  const message = JSON.parse(event.data);
  handleRealtimeEvent(message);
};
```

### Event Types

**Client → Server:**
- `session.update` - Update configuration
- `input_audio_buffer.append` - Send audio chunk
- `input_audio_buffer.commit` - End of speech
- `response.cancel` - Interrupt (barge-in)
- `conversation.item.create` - Send text message

**Server → Client:**
- `session.created` / `session.updated` - Configuration confirmed
- `input_audio_buffer.speech_started` - VAD detected speech
- `input_audio_buffer.speech_stopped` - VAD detected silence
- `conversation.item.created` - New message
- `response.audio.delta` - Streaming audio chunk
- `response.audio.done` - Audio stream complete
- `response.text.delta` - Streaming transcription
- `response.function_call` - Tool invocation
- `error` - Error occurred

---

## Didactic Modes

### 1. Free Conversation
- Natural topic-driven conversation
- Gentle corrections with context
- Vocabulary expansion
- Follow-up questions

**System Instructions:**
```
Engage in natural conversation. Follow the user's topic.
Gently correct errors and expand vocabulary.
```

### 2. Role Play
- Scenario-based practice (hotel, interview, restaurant, airport, etc.)
- Stay in character
- Guide realistic dialogue
- Provide situational vocabulary

**System Instructions:**
```
You are in a role-play scenario (e.g., hotel check-in, job interview).
Stay in character and guide the conversation appropriately.
```

### 3. Pronunciation Drills
- Say phrase → User repeats → Provide feedback
- Phonetic hints
- Minimal pairs practice
- IPA notation

**System Instructions:**
```
Focus on pronunciation drills. Say a phrase, have the user repeat it,
then provide specific phonetic feedback and corrections.
```

### 4. Flashcards (Spaced Repetition)
- Present vocabulary one at a time
- Translation + usage example
- 10 cards per block
- Track correct/incorrect for spaced repetition

**System Instructions:**
```
Present vocabulary flashcards one at a time. Say the word/phrase,
ask the user to repeat, provide translation and usage example.
Track spaced repetition (10 cards per block).
```

---

## Function/Tool Calling

The tutor can invoke actions during conversation:

### Available Functions

```javascript
{
  name: "change_mode",
  description: "Switch to a different learning mode",
  parameters: {
    mode: "free_conversation|role_play|drills|flashcards",
    reason: "string"
  }
}

{
  name: "set_difficulty",
  description: "Adjust difficulty level",
  parameters: {
    level: "A1|A2|B1|B2|C1|C2",
    reason: "string"
  }
}

{
  name: "insert_flashcard",
  description: "Add a flashcard from conversation",
  parameters: {
    word: "string",
    translation: "string",
    example: "string"
  }
}

{
  name: "mark_doubt",
  description: "Flag a concept for review",
  parameters: {
    concept: "string",
    notes: "string"
  }
}

{
  name: "request_summary",
  description: "Generate session summary",
  parameters: {
    include_recommendations: "boolean"
  }
}
```

---

## Metrics & Analytics

### Real-time Metrics

1. **Latency (E2E):** Audio capture → Response playback
2. **Network Quality:** Packet loss, jitter, RTT
3. **VAD Accuracy:** False positives/negatives
4. **Turn Count:** Total conversation turns
5. **Interruptions:** Barge-in count

### Post-Session Metrics

1. **WER (Word Error Rate):** Expected vs. actual text (for drills)
2. **CER (Character Error Rate):** Character-level accuracy
3. **Self-correction Rate:** User fixes own errors
4. **Fluency Score:** 0-100 per turn, average per session
5. **CEFR Level:** Estimated proficiency (A1-C2)

### CEFR Estimation Algorithm

```javascript
errorRate = totalErrors / totalTurns;

if (avgFluency >= 90 && errorRate < 0.1) return 'C2';
if (avgFluency >= 85 && errorRate < 0.15) return 'C1';
if (avgFluency >= 75 && errorRate < 0.25) return 'B2';
if (avgFluency >= 65 && errorRate < 0.35) return 'B1';
if (avgFluency >= 50 && errorRate < 0.5) return 'A2';
return 'A1';
```

---

## Cost Controls

### Limits (Configurable)

- **Max Duration:** 3600 seconds (1 hour)
- **Max Tokens:** 50,000 per session
- **Active Sessions:** 1 per user
- **Token TTL:** 300 seconds (5 minutes)

### Monitoring

Sessions automatically end when limits exceeded:
```json
{
  "end_reason": "limit_exceeded",
  "detail": "Maximum duration reached"
}
```

---

## Security

### Best Practices

1. **API Key Protection:** Never expose to client, use ephemeral tokens
2. **Token Scoping:** Short TTL, user + domain validation
3. **Session Limits:** 1 active session per user
4. **Data Sanitization:** Sanitize logs, allow user data deletion
5. **CORS:** Restrict to authorized domains
6. **Rate Limiting:** Prevent abuse

### Privacy

- Transcripts stored encrypted
- Audio files optional (not stored by default)
- User can request full data deletion
- GDPR compliant

---

## Testing

### Automated Tests

1. **Latency Test:** Measure E2E under 3 network conditions
   - Good: <500ms
   - Medium: 500-1000ms
   - Poor: >1000ms

2. **Reconnection Test:** Verify resilience
   - Disconnect during turn
   - Verify state preserved
   - Resume without data loss

3. **Mode Switching Test:** Hot swap without disconnect
   - Change mode mid-session
   - Verify instructions updated
   - No connection drop

### Manual Testing Checklist

- [ ] Token generation successful
- [ ] WebRTC connection established
- [ ] WebSocket fallback works
- [ ] Audio capture + playback
- [ ] VAD detects speech/silence
- [ ] Transcriptions appear in timeline
- [ ] Corrections displayed
- [ ] Mode switching works
- [ ] Pause/resume functional
- [ ] Push-to-talk responsive
- [ ] Barge-in interrupts tutor
- [ ] Session ends cleanly
- [ ] Progress summary generated

---

## Extensibility

### Future Enhancements

1. **SIP/Phone Integration:** Call-in for practice
2. **Multimodal:** Image inputs for scene description
3. **Screen Sharing:** Presentation practice
4. **Group Sessions:** Multi-user conversations
5. **Gamification:** Points, badges, leaderboards
6. **Custom Voices:** Clone user's ideal tutor voice
7. **Offline Mode:** Local TTS/STT fallback

### Architecture Considerations

- Framework-agnostic APIs
- Pluggable audio providers
- Abstract connection layer (WebRTC/WebSocket/SIP)
- Event-driven design for easy extensions

---

## Support & Troubleshooting

### Common Issues

**Microphone Not Working:**
- Check browser permissions
- Verify HTTPS (required for getUserMedia)
- Test in different browser

**High Latency:**
- Check network quality
- Try WebSocket fallback
- Reduce audio quality

**Connection Drops:**
- Verify token not expired
- Check firewall/proxy settings
- Enable resilient reconnection

### Debug Mode

Enable verbose logging:
```javascript
localStorage.setItem('debug_tutor', 'true');
```

### Logs Location

- Client: Browser console
- Server: `storage/logs/laravel.log`
- Analytics: `tutor_analytics` table

---

## License

Proprietary - Equilibria Project
