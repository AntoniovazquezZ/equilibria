import { ref, onUnmounted } from 'vue';

/**
 * Composable for Web Speech API (Speech Recognition + Speech Synthesis)
 * Works in Chrome, Edge, Safari
 */
export function useSpeechAPI() {
    // State
    const isListening = ref(false);
    const isSpeaking = ref(false);
    const isSupported = ref(false);
    const currentTranscript = ref('');
    const interimTranscript = ref('');

    // Recognition
    let recognition = null;
    let synthesis = window.speechSynthesis;

    // Callbacks
    let onTranscriptCallback = null;
    let onErrorCallback = null;
    let onEndCallback = null;

    /**
     * Initialize Speech Recognition
     */
    const initialize = (language = 'en-US') => {
        // Check browser support
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

        if (!SpeechRecognition) {
            isSupported.value = false;
            console.error('Speech Recognition not supported in this browser');
            return false;
        }

        if (!synthesis) {
            isSupported.value = false;
            console.error('Speech Synthesis not supported in this browser');
            return false;
        }

        isSupported.value = true;

        // Create recognition instance
        recognition = new SpeechRecognition();
        recognition.continuous = true; // Keep listening
        recognition.interimResults = true; // Show partial results
        recognition.lang = language;
        recognition.maxAlternatives = 1;

        // Event handlers
        recognition.onstart = () => {
            console.log('🎤 Speech recognition started');
            isListening.value = true;
            currentTranscript.value = '';
            interimTranscript.value = '';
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

            if (final) {
                currentTranscript.value = final;
                interimTranscript.value = '';

                if (onTranscriptCallback) {
                    onTranscriptCallback(final, true); // isFinal = true
                }
            } else {
                interimTranscript.value = interim;

                if (onTranscriptCallback) {
                    onTranscriptCallback(interim, false); // isFinal = false
                }
            }
        };

        recognition.onerror = (event) => {
            console.error('Speech recognition error:', event.error);

            if (onErrorCallback) {
                onErrorCallback(event.error);
            }

            // Auto-restart on some errors
            if (event.error === 'no-speech' || event.error === 'audio-capture') {
                setTimeout(() => {
                    if (isListening.value) {
                        startListening();
                    }
                }, 1000);
            }
        };

        recognition.onend = () => {
            console.log('🎤 Speech recognition ended');
            isListening.value = false;

            if (onEndCallback) {
                onEndCallback();
            }

            // Auto-restart if we're still supposed to be listening
            // This handles the browser's automatic stop after silence
            if (isListening.value) {
                setTimeout(() => {
                    startListening();
                }, 100);
            }
        };

        return true;
    };

    /**
     * Start listening for speech
     */
    const startListening = () => {
        if (!recognition) {
            console.error('Speech recognition not initialized');
            return;
        }

        try {
            recognition.start();
        } catch (error) {
            // Already started, ignore
            if (error.name === 'InvalidStateError') {
                console.log('Recognition already started');
            } else {
                console.error('Error starting recognition:', error);
            }
        }
    };

    /**
     * Stop listening
     */
    const stopListening = () => {
        if (!recognition) return;

        isListening.value = false;
        recognition.stop();
    };

    /**
     * Speak text using Speech Synthesis
     */
    const speak = (text, options = {}) => {
        return new Promise((resolve, reject) => {
            if (!synthesis) {
                reject(new Error('Speech synthesis not supported'));
                return;
            }

            // Cancel any ongoing speech
            synthesis.cancel();

            const utterance = new SpeechSynthesisUtterance(text);

            // Configure voice
            utterance.lang = options.lang || 'en-US';
            utterance.pitch = options.pitch || 1;
            utterance.rate = options.rate || 1;
            utterance.volume = options.volume || 1;

            // Select voice if specified
            if (options.voiceName) {
                const voices = synthesis.getVoices();
                const voice = voices.find(v => v.name === options.voiceName);
                if (voice) {
                    utterance.voice = voice;
                }
            }

            utterance.onstart = () => {
                console.log('🔊 Speaking:', text.substring(0, 50) + '...');
                isSpeaking.value = true;
            };

            utterance.onend = () => {
                console.log('🔊 Finished speaking');
                isSpeaking.value = false;
                resolve();
            };

            utterance.onerror = (event) => {
                console.error('Speech synthesis error:', event);
                isSpeaking.value = false;
                reject(event);
            };

            synthesis.speak(utterance);
        });
    };

    /**
     * Stop speaking
     */
    const stopSpeaking = () => {
        if (synthesis) {
            synthesis.cancel();
            isSpeaking.value = false;
        }
    };

    /**
     * Get available voices
     */
    const getVoices = () => {
        if (!synthesis) return [];
        return synthesis.getVoices();
    };

    /**
     * Get English voices
     */
    const getEnglishVoices = () => {
        return getVoices().filter(voice => voice.lang.startsWith('en'));
    };

    /**
     * Event handlers
     */
    const onTranscript = (callback) => {
        onTranscriptCallback = callback;
    };

    const onError = (callback) => {
        onErrorCallback = callback;
    };

    const onEnd = (callback) => {
        onEndCallback = callback;
    };

    /**
     * Cleanup
     */
    const cleanup = () => {
        stopListening();
        stopSpeaking();
    };

    // Cleanup on component unmount
    onUnmounted(() => {
        cleanup();
    });

    return {
        // State
        isListening,
        isSpeaking,
        isSupported,
        currentTranscript,
        interimTranscript,

        // Methods
        initialize,
        startListening,
        stopListening,
        speak,
        stopSpeaking,
        getVoices,
        getEnglishVoices,
        cleanup,

        // Event handlers
        onTranscript,
        onError,
        onEnd,
    };
}
