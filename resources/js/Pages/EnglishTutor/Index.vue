<template>
    <AppLayout title="English Tutor">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                English Tutor - Voice Conversation
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">

                    <!-- Session Configuration (when not active) -->
                    <div v-if="!isSessionActive" class="space-y-6">
                        <h3 class="text-lg font-medium">Start a New Session</h3>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Mode</label>
                                <select v-model="sessionConfig.mode" class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="free_conversation">Free Conversation</option>
                                    <option value="role_play">Role Play</option>
                                    <option value="drills">Pronunciation Drills</option>
                                    <option value="flashcards">Flashcards</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Difficulty Level</label>
                                <select v-model="sessionConfig.difficulty" class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="A1">A1 - Beginner</option>
                                    <option value="A2">A2 - Elementary</option>
                                    <option value="B1">B1 - Intermediate</option>
                                    <option value="B2">B2 - Upper Intermediate</option>
                                    <option value="C1">C1 - Advanced</option>
                                    <option value="C2">C2 - Proficiency</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tutor Voice</label>
                                <select v-model="sessionConfig.voice" class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option v-for="voice in availableVoices" :key="voice.name" :value="voice.name">
                                        {{ voice.label }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            <button
                                @click="startSession"
                                :disabled="isConnecting"
                                class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:bg-gray-400"
                            >
                                {{ isConnecting ? 'Starting...' : 'Start Session' }}
                            </button>

                            <button
                                @click="cleanupOldSessions"
                                :disabled="cleaningOldSessions"
                                class="px-4 py-2 bg-amber-100 text-amber-700 border border-amber-300 rounded-lg hover:bg-amber-200 disabled:bg-gray-100 disabled:text-gray-400 disabled:border-gray-300 text-sm flex items-center gap-2"
                                title="If you can't start a session, clean up old sessions first"
                            >
                                <span v-if="cleaningOldSessions" class="animate-spin">...</span>
                                <span v-else>Clean</span>
                                <span>{{ cleaningOldSessions ? 'Cleaning...' : 'Clean Up Old Sessions' }}</span>
                            </button>
                        </div>

                        <p class="text-sm text-gray-500 mt-2">
                            Tip: If you can't start a session, clean up old sessions first
                        </p>
                    </div>

                    <!-- Active Session -->
                    <div v-else class="space-y-6">
                        <!-- Status Bar -->
                        <div class="flex items-center justify-between bg-gray-100 p-4 rounded-lg">
                            <div class="flex items-center space-x-4">
                                <div class="flex items-center space-x-2">
                                    <div :class="statusIndicatorClass" class="w-3 h-3 rounded-full"></div>
                                    <span class="text-sm font-medium">{{ currentStatus }}</span>
                                </div>
                                <div class="text-sm text-gray-600">
                                    Mode: <span class="font-medium">{{ formatMode(currentMode) }}</span>
                                </div>
                                <div class="text-sm text-gray-600">
                                    Level: <span class="font-medium">{{ sessionConfig.difficulty }}</span>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <button
                                    @click="isPaused ? resumeSession() : pauseSession()"
                                    class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600"
                                >
                                    {{ isPaused ? 'Resume' : 'Pause' }}
                                </button>
                                <button
                                    @click="endSession"
                                    class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700"
                                >
                                    End Session
                                </button>
                            </div>
                        </div>

                        <!-- Conversation Timeline -->
                        <div class="border rounded-lg p-4 bg-gray-50 max-h-96 overflow-y-auto" ref="timeline">
                            <div v-if="turns.length === 0" class="text-center text-gray-500 py-8">
                                Start speaking to begin the conversation...
                            </div>
                            <div v-for="turn in turns" :key="turn.id" class="mb-4">
                                <div :class="[
                                    'flex',
                                    turn.speaker === 'user' ? 'justify-end' : 'justify-start'
                                ]">
                                    <div :class="[
                                        'max-w-xs md:max-w-md rounded-lg p-3 shadow',
                                        turn.speaker === 'user' ? 'bg-blue-600 text-white' : 'bg-white'
                                    ]">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="text-xs font-semibold">
                                                {{ turn.speaker === 'user' ? 'You' : 'Tutor' }}
                                            </span>
                                            <span class="text-xs opacity-75">
                                                {{ formatTime(turn.timestamp) }}
                                            </span>
                                        </div>
                                        <p class="text-sm">{{ turn.text }}</p>

                                        <!-- Corrections for user turns -->
                                        <div v-if="turn.speaker === 'user' && turn.corrections && turn.corrections.length > 0" class="mt-2 space-y-1">
                                            <div v-for="(correction, idx) in turn.corrections" :key="idx" class="text-xs bg-yellow-100 text-yellow-900 p-2 rounded">
                                                <span class="font-semibold">{{ correction.type }}:</span>
                                                <br>"{{ correction.error }}" → "{{ correction.correction }}"
                                                <br><span class="italic">{{ correction.explanation }}</span>
                                            </div>
                                        </div>

                                        <!-- Fluency Score -->
                                        <div v-if="turn.speaker === 'user' && turn.fluencyScore !== null" class="mt-2 text-xs">
                                            <span class="opacity-75">Fluency:</span>
                                            <span class="font-semibold ml-1">{{ turn.fluencyScore }}/100</span>
                                        </div>

                                        <!-- Play audio button for tutor -->
                                        <button
                                            v-if="turn.speaker === 'tutor'"
                                            @click="replayTutorMessage(turn.text)"
                                            class="mt-2 text-xs underline hover:opacity-75"
                                        >
                                            Listen again
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Live status indicator -->
                            <div v-if="isTutorSpeaking || isListening" class="text-center text-sm text-gray-500 italic animate-pulse">
                                {{ isTutorSpeaking ? 'Tutor is speaking...' : 'Listening...' }}
                            </div>

                            <!-- Interim transcript -->
                            <div v-if="interimTranscript && !isTutorSpeaking" class="text-center text-sm text-blue-500 italic">
                                {{ interimTranscript }}
                            </div>
                        </div>

                        <!-- Text Input Mode -->
                        <div class="bg-white border-2 border-blue-200 rounded-lg p-4">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="text-sm font-medium text-gray-700">Type your message:</span>
                            </div>
                            <div class="flex gap-2">
                                <input
                                    v-model="typedMessage"
                                    @keyup.enter="sendTypedMessage"
                                    type="text"
                                    placeholder="Type your message in English and press Enter..."
                                    class="flex-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    :disabled="isTutorSpeaking"
                                />
                                <button
                                    @click="finishSpeaking"
                                    :disabled="!finalTranscript.trim() || isTutorSpeaking"
                                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 disabled:bg-gray-400 disabled:cursor-not-allowed flex items-center gap-2"
                                    title="Finish speaking and get response"
                                >
                                    <span>✋</span>
                                    <span>Done</span>
                                </button>
                                <button
                                    @click="sendTypedMessage"
                                    :disabled="!typedMessage.trim() || isTutorSpeaking"
                                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed"
                                >
                                    Send
                                </button>
                            </div>
                            <p class="text-xs text-gray-500 mt-2">
                                💡 Speak naturally, then click "✋ Done" when finished OR type your message and click "Send"
                            </p>
                        </div>

                        <!-- Analytics (bottom bar) -->
                        <div class="grid grid-cols-4 gap-4 text-center text-sm">
                            <div class="bg-white p-3 rounded shadow">
                                <div class="text-gray-600">Total Turns</div>
                                <div class="text-2xl font-bold">{{ turns.length }}</div>
                            </div>
                            <div class="bg-white p-3 rounded shadow">
                                <div class="text-gray-600">Avg Fluency</div>
                                <div class="text-2xl font-bold">{{ averageFluency }}</div>
                            </div>
                            <div class="bg-white p-3 rounded shadow">
                                <div class="text-gray-600">Errors</div>
                                <div class="text-2xl font-bold">{{ totalErrors }}</div>
                            </div>
                            <div class="bg-white p-3 rounded shadow">
                                <div class="text-gray-600">Duration</div>
                                <div class="text-2xl font-bold">{{ sessionDuration }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Sessions -->
                    <div v-if="!isSessionActive && recentSessions.length > 0" class="mt-8">
                        <h3 class="text-lg font-medium mb-4">Recent Sessions</h3>
                        <div class="space-y-2">
                            <div
                                v-for="session in recentSessions"
                                :key="session.id"
                                class="flex items-center justify-between bg-gray-50 p-4 rounded-lg hover:bg-gray-100"
                            >
                                <div>
                                    <div class="font-medium">{{ formatMode(session.mode) }} - {{ session.difficulty_level }}</div>
                                    <div class="text-sm text-gray-600">{{ formatDate(session.started_at) }}</div>
                                </div>
                                <div class="text-right text-sm">
                                    <div>CEFR: <span class="font-medium">{{ session.cefr_estimated || 'N/A' }}</span></div>
                                    <div>Duration: {{ formatDuration(session.duration_seconds) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import axios from 'axios';

const props = defineProps({
    recentSessions: Array,
});

// Session state
const isSessionActive = ref(false);
const isConnecting = ref(false);
const isPaused = ref(false);
const isWaitingForResponse = ref(false);
const cleaningOldSessions = ref(false);
const isTutorSpeaking = ref(false);
const isListening = ref(false);

// Text input
const typedMessage = ref('');

// Configuration
const sessionConfig = ref({
    mode: 'free_conversation',
    difficulty: 'B1',
    voice: 'alloy'
});

// Connection state
const sessionId = ref(null);
const currentStatus = ref('Ready');
const currentMode = ref('free_conversation');

// Conversation data
const turns = ref([]);
const turnCounter = ref(0);
const sessionStartTime = ref(null);

// Speech recognition state
const interimTranscript = ref('');
const finalTranscript = ref('');
let recognition = null;
let silenceTimer = null;

// Timeline ref
const timeline = ref(null);

// Available OpenAI voices
const availableVoices = [
    { name: 'alloy', label: 'Alloy (Neutral)' },
    { name: 'echo', label: 'Echo (Male)' },
    { name: 'shimmer', label: 'Shimmer (Female)' }
];

// Setup Speech Recognition
const initSpeechRecognition = () => {
    if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
        console.error('Speech recognition not supported');
        alert('Speech recognition is not supported in your browser. Please use Chrome, Edge, or Safari.');
        return false;
    }

    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    recognition = new SpeechRecognition();

    recognition.continuous = true;
    recognition.interimResults = true;
    recognition.lang = 'en-US';

    recognition.onstart = () => {
        console.log('Speech recognition started');
        isListening.value = true;
        currentStatus.value = 'Listening...';
    };

    recognition.onresult = (event) => {
        let interim = '';
        let final = '';

        for (let i = event.resultIndex; i < event.results.length; i++) {
            const transcript = event.results[i][0].transcript;

            if (event.results[i].isFinal) {
                final += transcript;
            } else {
                interim += transcript;
            }
        }

        interimTranscript.value = interim;

        if (final) {
            finalTranscript.value += final;

            // Auto-send is now disabled - user must click "Done" button
            // Clear any existing silence timer
            if (silenceTimer) {
                clearTimeout(silenceTimer);
            }

            // Commented out: auto-send after silence
            // User must now manually click "Done" button to finish turn
            /*
            silenceTimer = setTimeout(() => {
                if (finalTranscript.value.trim() && !isPaused.value) {
                    handleUserSpeech(finalTranscript.value.trim());
                    finalTranscript.value = '';
                    interimTranscript.value = '';
                }
            }, 1500); // Wait 1.5 seconds of silence before processing
            */
        }
    };

    recognition.onerror = (event) => {
        console.error('Speech recognition error:', event.error);

        if (event.error === 'no-speech') {
            // Restart recognition
            if (isSessionActive.value && !isPaused.value) {
                setTimeout(() => {
                    if (recognition && isSessionActive.value) {
                        recognition.start();
                    }
                }, 100);
            }
        } else {
            currentStatus.value = `Error: ${event.error}`;
        }
    };

    recognition.onend = () => {
        console.log('Speech recognition ended');
        isListening.value = false;

        // Restart if session is still active and not paused
        if (isSessionActive.value && !isPaused.value) {
            setTimeout(() => {
                if (recognition && isSessionActive.value && !isPaused.value) {
                    try {
                        recognition.start();
                    } catch (e) {
                        console.log('Recognition restart prevented:', e);
                    }
                }
            }, 100);
        }
    };

    return true;
};

// Computed
const statusIndicatorClass = computed(() => {
    if (isTutorSpeaking.value) return 'bg-purple-500 animate-pulse';
    if (isListening.value && finalTranscript.value) return 'bg-blue-500 animate-pulse';
    if (isListening.value) return 'bg-green-500 animate-pulse';
    if (isWaitingForResponse.value) return 'bg-yellow-500 animate-pulse';
    return 'bg-gray-500';
});

const averageFluency = computed(() => {
    const userTurns = turns.value.filter(t => t.speaker === 'user' && t.fluencyScore !== null);
    if (userTurns.length === 0) return '--';
    const avg = userTurns.reduce((sum, t) => sum + t.fluencyScore, 0) / userTurns.length;
    return avg.toFixed(1);
});

const totalErrors = computed(() => {
    return turns.value.reduce((sum, turn) => {
        return sum + (turn.corrections?.length || 0);
    }, 0);
});

const sessionDuration = computed(() => {
    if (!sessionStartTime.value) return '0:00';
    const seconds = Math.floor((Date.now() - sessionStartTime.value) / 1000);
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${mins}:${secs.toString().padStart(2, '0')}`;
});

// Methods
const startSession = async () => {
    isConnecting.value = true;
    currentStatus.value = 'Starting...';

    try {
        // Initialize speech recognition
        if (!recognition) {
            const initialized = initSpeechRecognition();
            if (!initialized) {
                throw new Error('Speech recognition initialization failed');
            }
        }

        // Create backend session
        const response = await axios.post(route('english-tutor.token'), {
            mode: sessionConfig.value.mode,
            difficulty_level: sessionConfig.value.difficulty,
            voice: sessionConfig.value.voice
        });

        sessionId.value = response.data.session_id;
        currentMode.value = response.data.mode;

        // Start speech recognition
        recognition.start();

        isSessionActive.value = true;
        sessionStartTime.value = Date.now();
        currentStatus.value = 'Listening - Ready to speak';

    } catch (error) {
        console.error('Failed to start session:', error);
        alert('Failed to start session: ' + (error.response?.data?.error || error.message));
        currentStatus.value = 'Error';
    } finally {
        isConnecting.value = false;
    }
};

const handleUserSpeech = async (transcript) => {
    if (isPaused.value || !sessionId.value || isTutorSpeaking.value) return;

    console.log('Processing user speech:', transcript);
    currentStatus.value = 'Processing...';
    isWaitingForResponse.value = true;

    // Add user turn
    turnCounter.value++;
    const userTurn = {
        id: `user-${turnCounter.value}`,
        speaker: 'user',
        text: transcript,
        timestamp: Date.now(),
        fluencyScore: null,
        corrections: []
    };

    turns.value.push(userTurn);
    scrollToBottom();

    try {
        // Send to backend and get tutor response
        const response = await axios.post(route('english-tutor.saveTurn', sessionId.value), {
            turn_number: turnCounter.value,
            speaker: 'user',
            original_text: transcript,
            duration_ms: 2000,
            response_time_ms: 500
        });

        // Get tutor response from backend
        const tutorResponse = await axios.post(route('english-tutor.turn', sessionId.value), {
            user_message: transcript
        });

        // Update user turn with feedback
        if (tutorResponse.data.corrections) {
            userTurn.corrections = tutorResponse.data.corrections;
        }
        if (tutorResponse.data.fluency_score !== undefined) {
            userTurn.fluencyScore = tutorResponse.data.fluency_score;
        }

        // Add tutor turn
        const tutorMessage = tutorResponse.data.tutor_response;
        await addTutorTurn(tutorMessage);

        // Play tutor audio
        await playTutorAudio(tutorMessage);

    } catch (error) {
        console.error('Failed to process turn:', error);
        currentStatus.value = 'Error processing speech';
    } finally {
        isWaitingForResponse.value = false;
        if (!isTutorSpeaking.value) {
            currentStatus.value = 'Listening...';
        }
    }
};

const addTutorTurn = async (message) => {
    turnCounter.value++;
    const tutorTurn = {
        id: `tutor-${turnCounter.value}`,
        speaker: 'tutor',
        text: message,
        timestamp: Date.now()
    };

    turns.value.push(tutorTurn);
    scrollToBottom();

    // Save tutor turn
    await saveTurn(tutorTurn);
};

const saveTurn = async (turn) => {
    try {
        await axios.post(route('english-tutor.saveTurn', sessionId.value), {
            turn_number: turnCounter.value,
            speaker: turn.speaker,
            original_text: turn.text,
            fluency_score: turn.fluencyScore,
            duration_ms: 2000,
            response_time_ms: 500
        });
    } catch (error) {
        console.error('Failed to save turn:', error);
    }
};

const playTutorAudio = async (text) => {
    isTutorSpeaking.value = true;
    currentStatus.value = 'Tutor is speaking...';

    try {
        // Stop speech recognition while tutor is speaking
        if (recognition && isListening.value) {
            recognition.stop();
        }

        // Call backend to generate TTS audio
        const response = await axios.post('/english-tutor/tts', {
            text: text,
            voice: sessionConfig.value.voice
        }, {
            responseType: 'blob'
        });

        // Play the audio
        const audioUrl = URL.createObjectURL(response.data);
        const audio = new Audio(audioUrl);

        audio.onended = () => {
            isTutorSpeaking.value = false;
            currentStatus.value = 'Listening...';
            URL.revokeObjectURL(audioUrl);

            // Restart speech recognition
            if (isSessionActive.value && !isPaused.value && recognition) {
                setTimeout(() => {
                    try {
                        recognition.start();
                    } catch (e) {
                        console.log('Recognition restart prevented:', e);
                    }
                }, 100);
            }
        };

        audio.onerror = (error) => {
            console.error('Audio playback error:', error);
            isTutorSpeaking.value = false;
            currentStatus.value = 'Listening...';
            URL.revokeObjectURL(audioUrl);

            // Restart speech recognition
            if (isSessionActive.value && !isPaused.value && recognition) {
                setTimeout(() => {
                    try {
                        recognition.start();
                    } catch (e) {
                        console.log('Recognition restart prevented:', e);
                    }
                }, 100);
            }
        };

        await audio.play();
    } catch (error) {
        console.error('TTS error:', error);
        isTutorSpeaking.value = false;
        currentStatus.value = 'TTS Error - Listening...';

        // Restart speech recognition even on error
        if (isSessionActive.value && !isPaused.value && recognition) {
            setTimeout(() => {
                try {
                    recognition.start();
                } catch (e) {
                    console.log('Recognition restart prevented:', e);
                }
            }, 100);
        }
    }
};

const replayTutorMessage = async (text) => {
    await playTutorAudio(text);
};

const pauseSession = () => {
    isPaused.value = true;
    if (recognition) {
        recognition.stop();
    }
    currentStatus.value = 'Paused';
};

const resumeSession = () => {
    isPaused.value = false;
    if (recognition) {
        recognition.start();
    }
    currentStatus.value = 'Listening...';
};

const endSession = async () => {
    if (!confirm('Are you sure you want to end this session?')) return;

    const duration = Math.floor((Date.now() - sessionStartTime.value) / 1000);

    // Stop speech recognition
    if (recognition) {
        recognition.stop();
        recognition = null;
    }

    // Clear timers
    if (silenceTimer) {
        clearTimeout(silenceTimer);
    }

    // Update UI immediately
    isSessionActive.value = false;
    currentStatus.value = 'Ending...';

    try {
        if (sessionId.value) {
            await axios.post(route('english-tutor.end', sessionId.value), {
                duration_seconds: duration,
                end_reason: 'user_ended'
            });
        }

        // Reset state
        turns.value = [];
        sessionId.value = null;
        turnCounter.value = 0;
        currentStatus.value = 'Ready';
        interimTranscript.value = '';
        finalTranscript.value = '';

        // Reload page to show updated recent sessions
        router.reload();
    } catch (error) {
        console.error('Failed to end session:', error);
        alert('Session ended locally but failed to save to server: ' + error.message);

        // Still reset the UI
        turns.value = [];
        sessionId.value = null;
        turnCounter.value = 0;
        currentStatus.value = 'Ready';
        interimTranscript.value = '';
        finalTranscript.value = '';
    }
};

const cleanupOldSessions = async () => {
    cleaningOldSessions.value = true;

    try {
        const response = await axios.post(route('english-tutor.cleanup-sessions'));

        // Show success message
        alert(`Success! Cleaned up ${response.data.cleaned_count || 0} old sessions.`);

        // Optionally reload to show updated recent sessions
        router.reload();
    } catch (error) {
        console.error('Failed to cleanup old sessions:', error);

        // Show error message
        const errorMessage = error.response?.data?.error || error.response?.data?.message || error.message;
        alert('Failed to cleanup old sessions: ' + errorMessage);
    } finally {
        cleaningOldSessions.value = false;
    }
};

// Text input functions
const sendTypedMessage = async () => {
    const message = typedMessage.value.trim();
    if (!message || isWaitingForResponse.value || !sessionId.value || isTutorSpeaking.value) return;

    // Clear input
    typedMessage.value = '';

    // Process as typed message
    await handleUserSpeech(message);
};

// Finish speaking - manually end turn
const finishSpeaking = async () => {
    const message = finalTranscript.value.trim();
    if (!message || isWaitingForResponse.value || !sessionId.value || isTutorSpeaking.value) return;

    // Stop speech recognition temporarily
    if (recognition) {
        recognition.stop();
    }

    // Clear transcripts
    finalTranscript.value = '';
    interimTranscript.value = '';

    // Process the accumulated speech
    await handleUserSpeech(message);
};

// Formatting helpers
const formatMode = (mode) => {
    const modes = {
        'free_conversation': 'Free Conversation',
        'role_play': 'Role Play',
        'drills': 'Pronunciation Drills',
        'flashcards': 'Flashcards'
    };
    return modes[mode] || mode;
};

const formatTime = (timestamp) => {
    const date = new Date(timestamp);
    return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
};

const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const formatDuration = (seconds) => {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${mins}:${secs.toString().padStart(2, '0')}`;
};

// Auto-scroll timeline
const scrollToBottom = () => {
    nextTick(() => {
        if (timeline.value) {
            timeline.value.scrollTop = timeline.value.scrollHeight;
        }
    });
};

// Cleanup on unmount
onUnmounted(() => {
    if (recognition) {
        recognition.stop();
        recognition = null;
    }
    if (silenceTimer) {
        clearTimeout(silenceTimer);
    }
});
</script>
