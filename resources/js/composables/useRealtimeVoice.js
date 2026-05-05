import { ref } from 'vue';

/**
 * Composable for OpenAI Realtime API voice connection
 * Supports WebRTC (preferred) with WebSocket fallback
 */
export function useRealtimeVoice() {
    // Connection state
    const isConnected = ref(false);
    const isConnecting = ref(false);
    const connectionType = ref(null); // 'webrtc' or 'websocket'
    const connectionError = ref(null);

    // Audio state
    const isSpeaking = ref(false);
    const isListening = ref(false);
    const isTutorSpeaking = ref(false);

    // Connection objects
    let peerConnection = null;
    let dataChannel = null;
    let websocket = null;
    let audioContext = null;
    let mediaStream = null;
    let audioSource = null;
    let audioProcessor = null;

    // Callbacks
    let onTranscriptionCallback = null;
    let onAudioCallback = null;
    let onErrorCallback = null;
    let onStatusChangeCallback = null;

    // VAD (Voice Activity Detection) state
    let vadEnabled = true;
    let silenceThreshold = -50; // dB
    let silenceDuration = 500; // ms
    let lastSoundTime = Date.now();

    /**
     * Connect to OpenAI Realtime API
     * Tries WebRTC first, falls back to WebSocket
     */
    const connect = async (ephemeralToken, systemInstructions) => {
        if (isConnecting.value || isConnected.value) {
            console.warn('Already connecting or connected');
            return;
        }

        isConnecting.value = true;
        connectionError.value = null;

        try {
            // Try WebRTC first
            const webrtcSuccess = await tryWebRTC(ephemeralToken, systemInstructions);

            if (webrtcSuccess) {
                connectionType.value = 'webrtc';
                isConnected.value = true;
                notifyStatusChange('connected', 'Connected via WebRTC');
            } else {
                // Fallback to WebSocket
                await tryWebSocket(ephemeralToken, systemInstructions);
                connectionType.value = 'websocket';
                isConnected.value = true;
                notifyStatusChange('connected', 'Connected via WebSocket');
            }

            // Start listening for audio
            await startAudioCapture();

        } catch (error) {
            console.error('Connection failed:', error);
            connectionError.value = error.message;
            notifyError(error);
            throw error;
        } finally {
            isConnecting.value = false;
        }
    };

    /**
     * Try to establish WebRTC connection
     */
    const tryWebRTC = async (token, instructions) => {
        try {
            // Create RTCPeerConnection
            peerConnection = new RTCPeerConnection({
                iceServers: [{ urls: 'stun:stun.l.google.com:19302' }]
            });

            // Create data channel for text/control messages
            dataChannel = peerConnection.createDataChannel('oai-events');

            dataChannel.onopen = () => {
                console.log('Data channel opened');
                // Send initial configuration
                sendDataChannelMessage({
                    type: 'session.update',
                    session: {
                        instructions: instructions,
                        voice: 'alloy',
                        input_audio_format: 'pcm16',
                        output_audio_format: 'pcm16',
                        turn_detection: {
                            type: 'server_vad',
                            threshold: 0.5,
                            prefix_padding_ms: 300,
                            silence_duration_ms: 500
                        }
                    }
                });
            };

            dataChannel.onmessage = handleDataChannelMessage;
            dataChannel.onerror = (error) => {
                console.error('Data channel error:', error);
            };

            // Handle incoming audio tracks
            peerConnection.ontrack = (event) => {
                console.log('Received remote track:', event.track.kind);
                if (event.track.kind === 'audio') {
                    playRemoteAudio(event.streams[0]);
                }
            };

            // Add local audio track
            const stream = await navigator.mediaDevices.getUserMedia({
                audio: {
                    echoCancellation: true,
                    noiseSuppression: true,
                    autoGainControl: true,
                    sampleRate: 24000,
                }
            });

            stream.getTracks().forEach(track => {
                peerConnection.addTrack(track, stream);
            });

            mediaStream = stream;

            // Create and set local offer
            const offer = await peerConnection.createOffer();
            await peerConnection.setLocalDescription(offer);

            // Send offer to OpenAI
            // Note: In real implementation, you'd need to exchange SDP via a signaling server
            // For now, this is a placeholder for the WebRTC setup

            // TODO: Implement actual SDP exchange with OpenAI Realtime API
            // This would require an endpoint that can communicate with OpenAI

            return true;
        } catch (error) {
            console.error('WebRTC setup failed:', error);
            if (peerConnection) {
                peerConnection.close();
                peerConnection = null;
            }
            return false;
        }
    };

    /**
     * Fallback to WebSocket connection
     */
    const tryWebSocket = async (token, instructions) => {
        return new Promise((resolve, reject) => {
            try {
                // Connect to OpenAI Realtime API via WebSocket
                websocket = new WebSocket(
                    'wss://api.openai.com/v1/realtime?model=gpt-4o-realtime-preview-2024-12-17',
                    ['realtime', `openai-insecure-api-key.${token}`]
                );

                websocket.onopen = () => {
                    console.log('WebSocket connected');

                    // Configure session
                    websocket.send(JSON.stringify({
                        type: 'session.update',
                        session: {
                            instructions: instructions,
                            voice: 'alloy',
                            input_audio_format: 'pcm16',
                            output_audio_format: 'pcm16',
                            turn_detection: {
                                type: 'server_vad',
                                threshold: 0.5,
                                prefix_padding_ms: 300,
                                silence_duration_ms: 500
                            }
                        }
                    }));

                    resolve();
                };

                websocket.onmessage = (event) => {
                    const message = JSON.parse(event.data);
                    handleRealtimeMessage(message);
                };

                websocket.onerror = (error) => {
                    console.error('WebSocket error:', error);
                    reject(error);
                };

                websocket.onclose = () => {
                    console.log('WebSocket closed');
                    isConnected.value = false;
                    notifyStatusChange('disconnected', 'Connection closed');
                };

            } catch (error) {
                reject(error);
            }
        });
    };

    /**
     * Start capturing audio from microphone
     */
    const startAudioCapture = async () => {
        try {
            audioContext = new (window.AudioContext || window.webkitAudioContext)({
                sampleRate: 24000
            });

            if (!mediaStream) {
                mediaStream = await navigator.mediaDevices.getUserMedia({
                    audio: {
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true,
                        sampleRate: 24000,
                    }
                });
            }

            audioSource = audioContext.createMediaStreamSource(mediaStream);

            // Use ScriptProcessorNode for better compatibility
            const bufferSize = 4096;
            audioProcessor = audioContext.createScriptProcessor(bufferSize, 1, 1);

            audioProcessor.onaudioprocess = (event) => {
                const inputData = event.inputBuffer.getChannelData(0);

                // Simple VAD check
                if (vadEnabled && !checkVoiceActivity(inputData)) {
                    return;
                }

                // Convert float32 to int16 PCM
                const pcmData = floatTo16BitPCM(inputData);
                sendAudioData(pcmData);
            };

            audioSource.connect(audioProcessor);
            audioProcessor.connect(audioContext.destination);

            isListening.value = true;

        } catch (error) {
            console.error('Failed to start audio capture:', error);
            throw error;
        }
    };

    /**
     * Send audio data to the server
     */
    const sendAudioData = (audioData) => {
        if (!isConnected.value || !isSpeaking.value) return;

        const base64Audio = arrayBufferToBase64(audioData);

        const message = {
            type: 'input_audio_buffer.append',
            audio: base64Audio
        };

        if (connectionType.value === 'webrtc' && dataChannel?.readyState === 'open') {
            sendDataChannelMessage(message);
        } else if (connectionType.value === 'websocket' && websocket?.readyState === WebSocket.OPEN) {
            websocket.send(JSON.stringify(message));
        }
    };

    /**
     * Commit audio buffer (end of speech)
     */
    const commitAudioBuffer = () => {
        const message = { type: 'input_audio_buffer.commit' };

        if (connectionType.value === 'webrtc' && dataChannel?.readyState === 'open') {
            sendDataChannelMessage(message);
        } else if (connectionType.value === 'websocket' && websocket?.readyState === WebSocket.OPEN) {
            websocket.send(JSON.stringify(message));
        }
    };

    /**
     * Handle incoming messages from the Realtime API
     */
    const handleRealtimeMessage = (message) => {
        console.log('Received message:', message.type);

        switch (message.type) {
            case 'session.created':
            case 'session.updated':
                console.log('Session updated:', message.session);
                break;

            case 'conversation.item.created':
                handleConversationItem(message.item);
                break;

            case 'response.audio.delta':
                handleAudioDelta(message.delta);
                break;

            case 'response.audio.done':
                isTutorSpeaking.value = false;
                notifyStatusChange('listening', 'Listening...');
                break;

            case 'response.text.delta':
                handleTextDelta(message.delta);
                break;

            case 'response.function_call':
                handleFunctionCall(message);
                break;

            case 'input_audio_buffer.speech_started':
                isSpeaking.value = true;
                notifyStatusChange('speaking', 'You are speaking...');
                break;

            case 'input_audio_buffer.speech_stopped':
                isSpeaking.value = false;
                commitAudioBuffer();
                notifyStatusChange('processing', 'Processing...');
                break;

            case 'error':
                console.error('Realtime API error:', message.error);
                notifyError(new Error(message.error.message));
                break;
        }
    };

    /**
     * Handle data channel messages (WebRTC)
     */
    const handleDataChannelMessage = (event) => {
        const message = JSON.parse(event.data);
        handleRealtimeMessage(message);
    };

    /**
     * Handle conversation item
     */
    const handleConversationItem = (item) => {
        if (item.type === 'message' && item.role === 'assistant') {
            const text = item.content?.find(c => c.type === 'text')?.text || '';
            if (onTranscriptionCallback && text) {
                onTranscriptionCallback({
                    speaker: 'tutor',
                    text: text,
                    timestamp: Date.now()
                });
            }
        }
    };

    /**
     * Handle audio delta (streaming audio from tutor)
     */
    const handleAudioDelta = (delta) => {
        if (!isTutorSpeaking.value) {
            isTutorSpeaking.value = true;
            notifyStatusChange('tutor_speaking', 'Tutor is speaking...');
        }

        // Decode and play audio
        if (onAudioCallback) {
            const audioData = base64ToArrayBuffer(delta);
            onAudioCallback(audioData);
        }
    };

    /**
     * Handle text delta (streaming transcription)
     */
    const handleTextDelta = (delta) => {
        // Handle partial transcription updates if needed
        console.log('Text delta:', delta);
    };

    /**
     * Handle function call (tool invocation)
     */
    const handleFunctionCall = (message) => {
        console.log('Function call:', message.name, message.arguments);
        // Implement function call handling (mode changes, etc.)
    };

    /**
     * Play remote audio stream
     */
    const playRemoteAudio = (stream) => {
        const audio = new Audio();
        audio.srcObject = stream;
        audio.play();
    };

    /**
     * Check voice activity (simple energy-based VAD)
     */
    const checkVoiceActivity = (audioData) => {
        // Calculate RMS (Root Mean Square) energy
        let sum = 0;
        for (let i = 0; i < audioData.length; i++) {
            sum += audioData[i] * audioData[i];
        }
        const rms = Math.sqrt(sum / audioData.length);
        const db = 20 * Math.log10(rms);

        if (db > silenceThreshold) {
            lastSoundTime = Date.now();
            return true;
        }

        // Check if silence duration exceeded
        return Date.now() - lastSoundTime < silenceDuration;
    };

    /**
     * Disconnect and clean up
     */
    const disconnect = () => {
        // Stop audio capture
        if (audioProcessor) {
            audioProcessor.disconnect();
        }
        if (audioSource) {
            audioSource.disconnect();
        }
        if (audioContext) {
            audioContext.close();
        }
        if (mediaStream) {
            mediaStream.getTracks().forEach(track => track.stop());
        }

        // Close connections
        if (peerConnection) {
            peerConnection.close();
        }
        if (websocket) {
            websocket.close();
        }

        // Reset state
        isConnected.value = false;
        isListening.value = false;
        isSpeaking.value = false;
        isTutorSpeaking.value = false;
        connectionType.value = null;

        peerConnection = null;
        dataChannel = null;
        websocket = null;
        audioContext = null;
        mediaStream = null;
        audioSource = null;
        audioProcessor = null;
    };

    /**
     * Send message via data channel
     */
    const sendDataChannelMessage = (message) => {
        if (dataChannel?.readyState === 'open') {
            dataChannel.send(JSON.stringify(message));
        }
    };

    /**
     * Send text message
     */
    const sendTextMessage = (text) => {
        const message = {
            type: 'conversation.item.create',
            item: {
                type: 'message',
                role: 'user',
                content: [
                    {
                        type: 'input_text',
                        text: text
                    }
                ]
            }
        };

        if (connectionType.value === 'webrtc' && dataChannel?.readyState === 'open') {
            sendDataChannelMessage(message);
        } else if (connectionType.value === 'websocket' && websocket?.readyState === WebSocket.OPEN) {
            websocket.send(JSON.stringify(message));
        }

        // Trigger response
        const responseMessage = { type: 'response.create' };

        if (connectionType.value === 'webrtc') {
            sendDataChannelMessage(responseMessage);
        } else if (connectionType.value === 'websocket') {
            websocket.send(JSON.stringify(responseMessage));
        }
    };

    /**
     * Interrupt (barge-in)
     */
    const interrupt = () => {
        const message = { type: 'response.cancel' };

        if (connectionType.value === 'webrtc' && dataChannel?.readyState === 'open') {
            sendDataChannelMessage(message);
        } else if (connectionType.value === 'websocket' && websocket?.readyState === WebSocket.OPEN) {
            websocket.send(JSON.stringify(message));
        }

        isTutorSpeaking.value = false;
    };

    /**
     * Update session configuration
     */
    const updateSession = (config) => {
        const message = {
            type: 'session.update',
            session: config
        };

        if (connectionType.value === 'webrtc' && dataChannel?.readyState === 'open') {
            sendDataChannelMessage(message);
        } else if (connectionType.value === 'websocket' && websocket?.readyState === WebSocket.OPEN) {
            websocket.send(JSON.stringify(message));
        }
    };

    // Event handlers
    const onTranscription = (callback) => {
        onTranscriptionCallback = callback;
    };

    const onAudio = (callback) => {
        onAudioCallback = callback;
    };

    const onError = (callback) => {
        onErrorCallback = callback;
    };

    const onStatusChange = (callback) => {
        onStatusChangeCallback = callback;
    };

    // Notification helpers
    const notifyError = (error) => {
        if (onErrorCallback) {
            onErrorCallback(error);
        }
    };

    const notifyStatusChange = (status, message) => {
        if (onStatusChangeCallback) {
            onStatusChangeCallback(status, message);
        }
    };

    // Utility functions
    const floatTo16BitPCM = (float32Array) => {
        const int16Array = new Int16Array(float32Array.length);
        for (let i = 0; i < float32Array.length; i++) {
            const s = Math.max(-1, Math.min(1, float32Array[i]));
            int16Array[i] = s < 0 ? s * 0x8000 : s * 0x7FFF;
        }
        return int16Array.buffer;
    };

    const arrayBufferToBase64 = (buffer) => {
        const bytes = new Uint8Array(buffer);
        let binary = '';
        for (let i = 0; i < bytes.byteLength; i++) {
            binary += String.fromCharCode(bytes[i]);
        }
        return btoa(binary);
    };

    const base64ToArrayBuffer = (base64) => {
        const binaryString = atob(base64);
        const bytes = new Uint8Array(binaryString.length);
        for (let i = 0; i < binaryString.length; i++) {
            bytes[i] = binaryString.charCodeAt(i);
        }
        return bytes.buffer;
    };

    return {
        // State
        isConnected,
        isConnecting,
        connectionType,
        connectionError,
        isSpeaking,
        isListening,
        isTutorSpeaking,

        // Methods
        connect,
        disconnect,
        sendTextMessage,
        interrupt,
        updateSession,

        // Event handlers
        onTranscription,
        onAudio,
        onError,
        onStatusChange,
    };
}
