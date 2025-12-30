<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { Room, RoomEvent, LocalTrack, RemoteParticipant } from 'livekit-client'

const props = defineProps({
  courseId: {
    type: [Number, String],
    required: true,
  },
  sessionId: {
    type: [Number, String],
    required: true,
  },
  token: {
    type: String,
    required: true,
  },
  livekitUrl: {
    type: String,
    required: true,
  },
  userName: {
    type: String,
    default: 'Student',
  },
  isHost: {
    type: Boolean,
    default: false,
  },
})

const room = ref(null)
const participants = ref([])
const isConnected = ref(false)
const isMuted = ref(false)
const isMicOn = ref(true)
const error = ref(null)
const activeSpeaker = ref(null)

const connectToRoom = async () => {
  try {
    room.value = new Room({
      adaptiveStream: true,
      dynacast: true,
    })

    room.value.on(RoomEvent.ParticipantConnected, (participant) => {
      participants.value.push(participant)
    })

    room.value.on(RoomEvent.ParticipantDisconnected, (participant) => {
      participants.value = participants.value.filter(p => p.identity !== participant.identity)
    })

    room.value.on(RoomEvent.ActiveSpeakersChanged, (speakers) => {
      if (speakers.length > 0) {
        activeSpeaker.value = speakers[0]
      }
    })

    room.value.on(RoomEvent.TrackSubscribed, () => {
      updateParticipants()
    })

    await room.value.connect(props.livekitUrl, props.token)

    isConnected.value = true

    // Publish local tracks
    await room.value.localParticipant.enableCameraAndMicrophone()

    updateParticipants()

  } catch (err) {
    error.value = err.message
    console.error('Failed to connect:', err)
  }
}

const updateParticipants = () => {
  if (room.value) {
    participants.value = Array.from(room.value.participants.values())
  }
}

const toggleMic = async () => {
  if (room.value && room.value.localParticipant) {
    if (isMicOn.value) {
      await room.value.localParticipant.mutePublishedTrack(LocalTrack.Audio)
      isMuted.value = true
      isMicOn.value = false
    } else {
      await room.value.localParticipant.unmutePublishedTrack(LocalTrack.Audio)
      isMuted.value = false
      isMicOn.value = true
    }
  }
}

const leaveRoom = async () => {
  if (room.value) {
    await room.value.disconnect()
    room.value = null
  }
  router.visit(`/course/${props.courseId}`)
}

onMounted(() => {
  connectToRoom()
})

onUnmounted(() => {
  if (room.value) {
    room.value.disconnect()
  }
})
</script>

<template>
  <div class="the-cipher">
    <!-- Header -->
    <div class="cipher-header">
      <h1>The Cipher</h1>
      <span class="status" :class="{ connected: isConnected }">
        {{ isConnected ? 'Connected' : 'Connecting...' }}
      </span>
    </div>

    <!-- Error Display -->
    <div v-if="error" class="error-banner">
      <p>{{ error }}</p>
      <button @click="connectToRoom">Retry</button>
    </div>

    <!-- Main Stage (Active Speaker) -->
    <div class="main-stage">
      <div class="stage-circle">
        <div v-if="activeSpeaker" class="speaker-content">
          <div class="participant-video">
            <!-- Video would render here -->
            <div class="video-placeholder">
              {{ activeSpeaker.name || activeSpeaker.identity }}
            </div>
          </div>
          <div class="speaker-name">{{ activeSpeaker.name || 'Speaking...' }}</div>
        </div>
        <div v-else class="waiting-stage">
          <div class="pulse-ring"></div>
          <p>Waiting for speaker...</p>
        </div>
      </div>
    </div>

    <!-- The Crowd (Participants) -->
    <div class="the-crowd">
      <div class="participants-grid">
        <div
          v-for="participant in participants"
          :key="participant.identity"
          class="participant-circle"
        >
          <div class="participant-video">
            <div class="video-placeholder small">
              {{ participant.name || participant.identity.slice(0, 2) }}
            </div>
          </div>
          <span class="participant-name">{{ participant.name || 'Student' }}</span>
        </div>
      </div>
    </div>

    <!-- Controls -->
    <div class="cipher-controls">
      <button
        class="control-btn mic-btn"
        :class="{ muted: isMuted }"
        @click="toggleMic"
      >
        <span v-if="isMicOn">🎤</span>
        <span v-else>🔇</span>
        <span class="btn-label">{{ isMuted ? 'Unmute' : 'Mic Check' }}</span>
      </button>

      <button class="control-btn leave-btn" @click="leaveRoom">
        <span>🚪</span>
        <span class="btn-label">Leave The Cipher</span>
      </button>
    </div>
  </div>
</template>

<style scoped>
.the-cipher {
  min-height: 100vh;
  background: #1a1a2e;
  color: #fff;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 1.5rem;
}

.cipher-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 2rem;
}

.cipher-header h1 {
  font-family: 'Merriweather', serif;
  font-size: 2rem;
  margin: 0;
}

.status {
  padding: 0.25rem 0.75rem;
  border-radius: 1rem;
  font-size: 0.75rem;
  background: #e53e3e;
}

.status.connected {
  background: #38a169;
}

.error-banner {
  background: #e53e3e;
  padding: 1rem;
  border-radius: 0.5rem;
  margin-bottom: 1rem;
  display: flex;
  gap: 1rem;
  align-items: center;
}

.error-banner button {
  background: #fff;
  color: #e53e3e;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: 0.25rem;
  cursor: pointer;
}

/* Main Stage */
.main-stage {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  max-width: 800px;
}

.stage-circle {
  width: 400px;
  height: 400px;
  border-radius: 50%;
  border: 3px solid #4a5d54;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
  box-shadow: 0 0 60px rgba(74, 93, 84, 0.3);
}

.speaker-content {
  text-align: center;
}

.participant-video {
  width: 200px;
  height: 200px;
  border-radius: 50%;
  overflow: hidden;
  background: #334155;
  display: flex;
  align-items: center;
  justify-content: center;
}

.video-placeholder {
  font-size: 1.5rem;
  color: #94a3b8;
}

.video-placeholder.small {
  font-size: 1rem;
}

.speaker-name {
  margin-top: 1rem;
  font-size: 1.25rem;
  font-weight: 600;
}

.waiting-stage {
  text-align: center;
}

.pulse-ring {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  border: 2px solid #4a5d54;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% {
    transform: scale(1);
    opacity: 1;
  }
  100% {
    transform: scale(1.5);
    opacity: 0;
  }
}

/* The Crowd */
.the-crowd {
  margin: 2rem 0;
  width: 100%;
  max-width: 900px;
}

.participants-grid {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 1rem;
}

.participant-circle {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  border: 2px solid #334155;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background: #1e293b;
  transition: transform 0.2s;
}

.participant-circle:hover {
  transform: scale(1.05);
  border-color: #4a5d54;
}

.participant-name {
  font-size: 0.7rem;
  margin-top: 0.25rem;
  color: #94a3b8;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 90px;
}

/* Controls */
.cipher-controls {
  display: flex;
  gap: 1.5rem;
  padding: 1.5rem;
  background: rgba(0, 0, 0, 0.3);
  border-radius: 1rem;
  margin-bottom: 2rem;
}

.control-btn {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  padding: 1rem 2rem;
  border: none;
  border-radius: 0.75rem;
  cursor: pointer;
  transition: all 0.2s;
  font-size: 1.5rem;
}

.control-btn .btn-label {
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.mic-btn {
  background: #4a5d54;
  color: #fff;
}

.mic-btn:hover {
  background: #5a7d64;
}

.mic-btn.muted {
  background: #7f1d1d;
}

.mic-btn.muted:hover {
  background: #991b1b;
}

.leave-btn {
  background: #334155;
  color: #fff;
}

.leave-btn:hover {
  background: #475569;
}
</style>
