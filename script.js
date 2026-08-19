document.addEventListener('DOMContentLoaded', () => {
  try {
    const themeToggle = document.getElementById('themeToggle');
const addServerButton = document.getElementById('addServerButton');
const serverListEl = document.getElementById('serverList');
const body = document.body;
const presenceDot = document.getElementById('presenceDot');
const presenceSelect = document.getElementById('presenceSelect');
const statusPill = document.querySelector('.status-pill');
const logoutButton = document.getElementById('logoutButton');
const addFriendButton = document.getElementById('addFriendButton');
const addFriendModal = document.getElementById('addFriendModal');
const addFriendForm = document.getElementById('addFriendForm');
const friendUsernameInput = document.getElementById('friendUsernameInput');
const closeFriendModal = document.getElementById('closeFriendModal');
const cancelFriendModal = document.getElementById('cancelFriendModal');
const friendRequestMessage = document.getElementById('friendRequestMessage');

const createServerButton = (server) => {
  const button = document.createElement('button');
  button.className = 'server-icon';
  button.type = 'button';
  button.textContent = server.icon;
  button.title = server.name;
  button.addEventListener('click', () => {
    alert(`Server placeholder: ${server.name}`);
  });
  return button;
};

const renderServers = () => {
  if (!serverListEl) return;
  serverListEl.innerHTML = '';
  const servers = Array.from(document.querySelectorAll('#serverList .server-icon'));
  servers.forEach((server) => {
    serverListEl.appendChild(server);
  });
};

const setTheme = (mode) => {
  body.classList.toggle('light-mode', mode === 'light');
  body.classList.toggle('dark-mode', mode === 'dark');
  themeToggle.textContent = mode === 'dark' ? 'Light' : 'Dark';
  localStorage.setItem('wavechat-theme', mode);
};

const currentTheme = localStorage.getItem('wavechat-theme') || 'dark';
setTheme(currentTheme);

const updatePresenceUi = (status) => {
  if (!presenceDot || !presenceSelect || !statusPill) return;

  presenceDot.className = `status-dot status-${status}`;
  presenceSelect.value = status;
  statusPill.dataset.status = status;
};

const sendPresence = async (status) => {
  if (!presenceDot || !presenceSelect || !statusPill) return;
  try {
    await fetch('presence.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
      },
      body: new URLSearchParams({ status })
    });
    updatePresenceUi(status);
  } catch (error) {
    console.error('Presence update failed', error);
  }
};

const markOffline = async () => {
  await sendPresence('offline');
};

presenceSelect?.addEventListener('change', async (event) => {
  const status = event.target.value;
  await sendPresence(status);
});

window.addEventListener('beforeunload', () => {
  navigator.sendBeacon('presence.php', new URLSearchParams({ status: 'offline' }));
});

logoutButton?.addEventListener('click', () => {
  // Plain navigation, not fetch: this guarantees the browser sends the
  // session cookie with the request and follows logout.php's server-side
  // redirect back to a freshly rendered, logged-out index.php.
  window.location.href = 'logout.php';
});

const clearFriendMessage = () => {
  if (!friendRequestMessage) return;
  friendRequestMessage.textContent = '';
  friendRequestMessage.classList.add('hidden');
  friendRequestMessage.classList.remove('success', 'error');
};

const showFriendMessage = (message, type = 'success') => {
  if (!friendRequestMessage) return;
  friendRequestMessage.textContent = message;
  friendRequestMessage.classList.remove('hidden');
  friendRequestMessage.classList.toggle('success', type === 'success');
  friendRequestMessage.classList.toggle('error', type === 'error');
};

const openFriendModal = () => {
  addFriendModal.classList.remove('hidden');
  friendUsernameInput.value = '';
  clearFriendMessage();
  friendUsernameInput.focus();
};

const closeFriendModalHandler = () => {
  addFriendModal.classList.add('hidden');
};

addFriendButton?.addEventListener('click', openFriendModal);
closeFriendModal?.addEventListener('click', closeFriendModalHandler);
cancelFriendModal?.addEventListener('click', closeFriendModalHandler);

addFriendModal?.addEventListener('click', (event) => {
  if (event.target === addFriendModal) {
    closeFriendModalHandler();
  }
});

addFriendForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const username = friendUsernameInput.value.trim();
  if (!username) return;

  try {
    const response = await fetch('process_friend.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
      body: new URLSearchParams({ action: 'add', username })
    });

    const result = await response.json().catch(() => ({ success: false, message: 'Unable to process request.' }));

    if (result.success) {
      showFriendMessage(result.message, 'success');
      window.setTimeout(() => {
        closeFriendModalHandler();
        window.location.reload();
      }, 900);
    } else {
      showFriendMessage(result.message, 'error');
    }
  } catch (error) {
    showFriendMessage('Unable to contact the server right now.', 'error');
  }
});

const handleFriendAction = async (action, requestId) => {
  try {
    await fetch('process_friend.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
      body: new URLSearchParams({ action, request_id: requestId })
    });
  } catch (error) {
    console.error('Friend action failed', error);
  } finally {
    window.location.reload();
  }
};

document.querySelectorAll('.friend-accept-button').forEach((button) => {
  button.addEventListener('click', () => handleFriendAction('accept', button.dataset.requestId));
});

document.querySelectorAll('.friend-decline-button').forEach((button) => {
  button.addEventListener('click', () => handleFriendAction('decline', button.dataset.requestId));
});

document.querySelectorAll('.friend-cancel-button').forEach((button) => {
  button.addEventListener('click', () => handleFriendAction('cancel', button.dataset.requestId));
});

document.querySelectorAll('.friend-remove-button').forEach((button) => {
  button.addEventListener('click', () => handleFriendAction('remove', button.dataset.requestId));
});

const chatShell = document.querySelector('.chat-shell');
const messageList = document.getElementById('messageList');
const messageForm = document.getElementById('messageForm');
const messageInput = document.getElementById('messageInput');

const scrollMessagesToBottom = () => {
  if (messageList) {
    messageList.scrollTop = messageList.scrollHeight;
  }
};

const formatLocalTime = (isoString) => {
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '';
  return date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
};

const appendMessage = (message, isOwn) => {
  if (!messageList) return;

  messageList.querySelector('.chat-empty-note')?.remove();

  const wrapper = document.createElement('div');
  wrapper.className = `chat-message${isOwn ? ' own-message' : ''}`;
  wrapper.dataset.messageId = message.id;

  const bubble = document.createElement('div');
  bubble.className = 'chat-bubble';
  bubble.textContent = message.content;

  const timestamp = document.createElement('div');
  timestamp.className = 'chat-timestamp';
  timestamp.textContent = formatLocalTime(message.created_at);

  wrapper.appendChild(bubble);
  wrapper.appendChild(timestamp);
  messageList.appendChild(wrapper);
  scrollMessagesToBottom();
};

if (chatShell && messageList) {
  // Server-rendered messages carry a UTC timestamp in data-created-at;
  // fill in the visible text using the browser's own timezone.
  messageList.querySelectorAll('.chat-timestamp[data-created-at]').forEach((el) => {
    el.textContent = formatLocalTime(el.dataset.createdAt);
  });

  scrollMessagesToBottom();

  const friendId = chatShell.dataset.friendId;
  const currentUserId = Number(chatShell.dataset.currentUserId);
  let lastMessageId = Number(chatShell.dataset.lastId || 0);
  let isPolling = false;

  messageForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const content = messageInput.value.trim();
    if (!content) return;

    messageInput.value = '';
    messageInput.focus();

    try {
      const response = await fetch('process_message.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
        body: new URLSearchParams({ to: friendId, content })
      });
      const result = await response.json().catch(() => ({ success: false }));

      if (result.success) {
        appendMessage(result.message, true);
        lastMessageId = result.message.id;
      } else {
        console.error('Message failed to send', result.message);
      }
    } catch (error) {
      console.error('Message failed to send', error);
    }
  });

  const pollMessages = async () => {
    if (isPolling) return;
    isPolling = true;

    try {
      const response = await fetch(`messages_fetch.php?with=${encodeURIComponent(friendId)}&since_id=${lastMessageId}`);
      const result = await response.json().catch(() => ({ success: false }));

      if (result.success && result.messages.length > 0) {
        result.messages.forEach((message) => {
          appendMessage(message, message.sender_id === currentUserId);
          lastMessageId = message.id;
        });
      }
    } catch (error) {
      console.error('Polling for new messages failed', error);
    } finally {
      isPolling = false;
    }
  };

  window.setInterval(pollMessages, 3000);

  const audioCallButton = document.getElementById('audioCallButton');
  const videoCallButton = document.getElementById('videoCallButton');
  const callOverlay = document.getElementById('callOverlay');
  const callStateText = document.getElementById('callStateText');
  const endCallButton = document.getElementById('endCallButton');
  const muteButton = document.getElementById('muteButton');
  const cameraButton = document.getElementById('cameraButton');
  const incomingCallActions = document.getElementById('incomingCallActions');
  const acceptCallButton = document.getElementById('acceptCallButton');
  const declineCallButton = document.getElementById('declineCallButton');
  const localVideo = document.getElementById('localVideo');
  const remoteVideo = document.getElementById('remoteVideo');
  const remoteAudio = document.getElementById('remoteAudio');
  const callLog = document.getElementById('callLog');

  const logCall = (message) => {
    if (!callLog) return;
    const entry = document.createElement('div');
    entry.textContent = message;
    callLog.prepend(entry);
    while (callLog.children.length > 4) {
      callLog.removeChild(callLog.lastChild);
    }
  };

  const clearCallLog = () => {
    if (!callLog) return;
    callLog.innerHTML = '';
  };

  const callState = {
    active: false,
    callId: null,
    pc: null,
    localStream: null,
    remoteStream: null,
    isCaller: false,
    mediaType: 'audio',
    pendingOffer: null,
    pendingCandidates: [],
    seenCallerCandidates: new Set(),
    seenCalleeCandidates: new Set(),
    pollTimer: null,
    incomingTimer: null
  };

  const showCallOverlay = (show) => {
    if (!callOverlay) return;
    callOverlay.classList.toggle('hidden', !show);
  };

  const setCallText = (text) => {
    if (!callStateText) return;
    callStateText.textContent = text;
  };

  const stopStream = (stream) => {
    if (!stream) return;
    stream.getTracks().forEach((track) => track.stop());
  };

  const cleanupCall = () => {
    if (callState.pollTimer) {
      clearInterval(callState.pollTimer);
      callState.pollTimer = null;
    }

    if (callState.pc) {
      callState.pc.close();
      callState.pc = null;
    }

    stopStream(callState.localStream);
    stopStream(callState.remoteStream);
    callState.localStream = null;
    callState.remoteStream = null;
    callState.callId = null;
    callState.isCaller = false;
    callState.pendingOffer = null;
    callState.pendingCandidates = [];
    callState.mediaType = 'audio';
    callState.seenCallerCandidates.clear();
    callState.seenCalleeCandidates.clear();
    if (localVideo) localVideo.srcObject = null;
    if (remoteVideo) remoteVideo.srcObject = null;
    if (remoteAudio) {
      remoteAudio.srcObject = null;
      remoteAudio.muted = false;
      remoteAudio.volume = 1;
    }
    if (localVideo) localVideo.style.display = 'none';
    if (remoteVideo) remoteVideo.style.display = 'none';
    if (incomingCallActions) incomingCallActions.classList.add('hidden');
    showCallOverlay(false);
    callState.active = false;
  };

  const updateCallVideoLayout = () => {
    const visible = callState.mediaType === 'video';
    if (localVideo) {
      localVideo.style.display = visible ? 'block' : 'none';
    }
    if (remoteVideo) {
      remoteVideo.style.display = visible ? 'block' : 'none';
    }
  };

  const normalizeSdp = (sdpText) => {
    if (typeof sdpText !== 'string') return sdpText;
    let normalized = sdpText.replace(/\r\n/g, '\n').replace(/\r/g, '\n');
    normalized = normalized.split('\n').map((line) => line.trimEnd()).join('\r\n');
    if (!normalized.endsWith('\r\n')) {
      normalized += '\r\n';
    }
    return normalized;
  };

  const encodeSdp = (sdpText) => {
    if (typeof sdpText !== 'string') return sdpText;
    return window.btoa(sdpText);
  };

  const decodeSdp = (encoded) => {
    if (typeof encoded !== 'string') return encoded;
    try {
      return normalizeSdp(window.atob(encoded));
    } catch (err) {
      return normalizeSdp(encoded);
    }
  };

  const sendCallEvent = async (params, useGet = false) => {
    let url = 'process_call.php';
    if (useGet) {
      url += `?${new URLSearchParams(params)}`;
    } else if (params.call_id) {
      const query = new URLSearchParams({ call_id: params.call_id });
      url += `?${query}`;
    }

    const options = useGet
      ? { method: 'GET' }
      : {
          method: 'POST',
          headers: { 'Content-Type': 'application/json;charset=UTF-8' },
          body: JSON.stringify(params)
        };

    const response = await fetch(url, options);
    const result = await response.json().catch(() => ({ success: false, message: 'Unable to contact call server.' }));
    if (!result.success) {
      console.warn('Call server response:', result);
      logCall(`Server: ${result.message || 'Unknown error'}`);
    } else {
      logCall(`Server: ${params.action}${params.call_id ? ` #${params.call_id}` : ''} success`);
    }
    return result;
  };

  const sendCandidate = async (candidate) => {
    if (!callState.callId || !candidate) return;
    await sendCallEvent({ action: 'candidate', call_id: callState.callId, candidate });
  };

  const createPeerConnection = () => {
    const pc = new RTCPeerConnection({
      iceServers: [{ urls: 'stun:stun.l.google.com:19302' }]
    });

    pc.ontrack = (event) => {
      let incomingStream = null;
      if (event.streams && event.streams[0]) {
        incomingStream = event.streams[0];
      } else if (event.track) {
        incomingStream = new MediaStream([event.track]);
      }
      if (!incomingStream) return;

      callState.remoteStream = incomingStream;
      if (remoteVideo) {
        remoteVideo.srcObject = callState.remoteStream;
        remoteVideo.play().catch(() => {});
      }
      if (remoteAudio) {
        remoteAudio.srcObject = callState.remoteStream;
        remoteAudio.play().catch(() => {});
      }
    };

    pc.onicecandidate = (event) => {
      if (!event.candidate) return;
      const candText = JSON.stringify(event.candidate);
      if (callState.callId) {
        sendCandidate(candText);
      } else {
        callState.pendingCandidates.push(candText);
      }
    };

    return pc;
  };

  const addCandidates = async (candidates, seenSet) => {
    if (!callState.pc || !Array.isArray(candidates)) return;
    for (const candidateValue of candidates) {
      if (!candidateValue || seenSet.has(candidateValue)) continue;
      seenSet.add(candidateValue);
      try {
        await callState.pc.addIceCandidate(JSON.parse(candidateValue));
      } catch (err) {
        console.error('Failed to add remote candidate', err);
      }
    }
  };

  const pollCallStatus = async () => {
    if (!callState.callId || !callState.active) return;
    try {
      const result = await sendCallEvent({ action: 'poll', call_id: callState.callId }, true);
      if (!result.success) return;

      if (result.status === 'ended') {
        setCallText('Call ended');
        cleanupCall();
        return;
      }

      if (result.status === 'rejected') {
        setCallText('Call rejected');
        cleanupCall();
        return;
      }

      if (callState.isCaller) {
        await addCandidates(result.callee_candidates, callState.seenCalleeCandidates);
      } else {
        await addCandidates(result.caller_candidates, callState.seenCallerCandidates);
      }

      if (callState.isCaller && result.answer && callState.pc && !callState.pc.currentRemoteDescription) {
        await callState.pc.setRemoteDescription({ type: 'answer', sdp: decodeSdp(result.answer) });
        setCallText('Connected');
      }
    } catch (err) {
      console.error('Polling call status failed', err);
    }
  };

  const startPolling = () => {
    if (callState.pollTimer) return;
    callState.pollTimer = window.setInterval(pollCallStatus, 1500);
  };

  const startCall = async (mediaType) => {
    if (callState.active || !friendId) return;
    callState.mediaType = mediaType;
    callState.isCaller = true;
    clearCallLog();
    showCallOverlay(true);
    setCallText('Starting call...');
    incomingCallActions?.classList.add('hidden');
    updateCallVideoLayout();

    try {
      const localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: mediaType === 'video' });
      callState.localStream = localStream;
      if (localVideo) localVideo.srcObject = localStream;

      callState.pc = createPeerConnection();
      localStream.getTracks().forEach((track) => callState.pc.addTrack(track, localStream));

      const offer = await callState.pc.createOffer();
      await callState.pc.setLocalDescription(offer);
      logCall('Created SDP offer.');

      const result = await sendCallEvent({ action: 'start', callee: friendId, media_type: mediaType, offer: encodeSdp(offer.sdp) });
      if (!result.success) {
        setCallText(result.message || 'Unable to start call');
        cleanupCall();
        return;
      }

      callState.callId = result.call_id;
      callState.active = true;
      setCallText('Ringing...');
      startPolling();

      for (const candidateText of callState.pendingCandidates) {
        await sendCandidate(candidateText);
      }
      callState.pendingCandidates = [];
    } catch (err) {
      console.error('Could not start call', err);
      logCall(`Error: ${err.message || err}`);
      setCallText('Unable to access microphone/camera');
      cleanupCall();
    }
  };

  const answerCall = async () => {
    if (!callState.pendingOffer || !callState.callId) return;
    clearCallLog();
    showCallOverlay(true);
    setCallText('Connecting...');
    incomingCallActions?.classList.add('hidden');
    updateCallVideoLayout();

    try {
      const localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: callState.mediaType === 'video' });
      callState.localStream = localStream;
      if (localVideo) localVideo.srcObject = localStream;

      callState.pc = createPeerConnection();
      localStream.getTracks().forEach((track) => callState.pc.addTrack(track, localStream));
      await callState.pc.setRemoteDescription({ type: 'offer', sdp: decodeSdp(callState.pendingOffer) });
      logCall('Received offer from caller.');

      const answer = await callState.pc.createAnswer();
      await callState.pc.setLocalDescription(answer);
      logCall('Created SDP answer.');

      const result = await sendCallEvent({ action: 'answer', call_id: callState.callId, answer: encodeSdp(answer.sdp) });
      if (!result.success) {
        setCallText(result.message || 'Unable to answer call');
        cleanupCall();
        return;
      }

      callState.pendingOffer = null;
      callState.active = true;
      setCallText('Connected');
      startPolling();

      for (const candidateText of callState.pendingCandidates) {
        await sendCandidate(candidateText);
      }
      callState.pendingCandidates = [];
    } catch (err) {
      console.error('Could not answer call', err);
      logCall(`Error: ${err.message || err}`);
      setCallText('Unable to access microphone/camera');
      cleanupCall();
    }
  };

  const declineCall = async () => {
    if (callState.callId) {
      await sendCallEvent({ action: 'decline', call_id: callState.callId });
    }
    cleanupCall();
  };

  const endCall = async () => {
    if (callState.callId) {
      await sendCallEvent({ action: 'end', call_id: callState.callId });
    }
    cleanupCall();
  };

  const pollIncomingCall = async () => {
    if (callState.active || callState.pendingOffer) return;
    try {
      let result = await sendCallEvent({ action: 'poll_incoming', with: friendId }, true);
      if (!result.success) {
        logCall('Incoming poll failed.');
        return;
      }

      if (!result.incoming && friendId) {
        logCall('No incoming call for current DM, checking any incoming call.');
        result = await sendCallEvent({ action: 'poll_incoming' }, true);
      }

      if (!result.success) {
        logCall('Incoming poll fallback failed.');
        return;
      }

      if (!result.incoming) {
        logCall('Incoming call: none');
        return;
      }

      logCall(`Incoming call from #${result.caller_id}`);
      callState.callId = result.call_id;
      callState.mediaType = result.media_type;
      callState.pendingOffer = result.offer;
      callState.isCaller = false;
      showCallOverlay(true);
      updateCallVideoLayout();
      setCallText('Incoming call…');
      incomingCallActions?.classList.remove('hidden');
      callState.active = false;
    } catch (err) {
      console.error('Incoming call poll failed', err);
      logCall(`Incoming poll error: ${err.message || err}`);
    }
  };

  audioCallButton?.addEventListener('click', () => startCall('audio'));
  videoCallButton?.addEventListener('click', () => startCall('video'));
  endCallButton?.addEventListener('click', endCall);
  acceptCallButton?.addEventListener('click', answerCall);
  declineCallButton?.addEventListener('click', declineCall);

  if (!callState.incomingTimer) {
    callState.incomingTimer = window.setInterval(pollIncomingCall, 2500);
  }
}

if (presenceSelect && statusPill) {
  const currentStatus = statusPill.dataset.status || presenceSelect.value || 'online';
  updatePresenceUi(currentStatus);
}

themeToggle.addEventListener('click', () => {
  const nextTheme = body.classList.contains('dark-mode') ? 'light' : 'dark';
  setTheme(nextTheme);
});

const createServerModal = document.getElementById('createServerModal');
const createServerForm = document.getElementById('createServerForm');
const serverNameInput = document.getElementById('serverNameInput');
const closeServerModal = document.getElementById('closeServerModal');
const cancelServerModal = document.getElementById('cancelServerModal');

const openModal = () => {
  createServerModal.classList.remove('hidden');
  serverNameInput.value = '';
  serverNameInput.focus();
};

const closeModal = () => {
  createServerModal.classList.add('hidden');
};

addServerButton?.addEventListener('click', () => {
  openModal();
});

closeServerModal?.addEventListener('click', closeModal);
cancelServerModal?.addEventListener('click', closeModal);

createServerForm?.addEventListener('submit', (event) => {
  event.preventDefault();
  const serverName = serverNameInput.value.trim();
  if (!serverName) return;
  addServer(serverName);
  closeModal();
});

createServerModal?.addEventListener('click', (event) => {
  if (event.target === createServerModal) {
    closeModal();
  }
});

const signInButton = document.querySelector('.signin-button');
const authModal = document.getElementById('authModal');
const authChoiceStep = document.getElementById('authChoiceStep');
const authFormStep = document.getElementById('authFormStep');
const authForm = document.getElementById('authForm');
const authActionInput = document.getElementById('authAction');
const authUsernameInput = document.getElementById('authUsername');
const authEmailInput = document.getElementById('authEmail');
const authPasswordInput = document.getElementById('authPassword');
const authConfirmPasswordInput = document.getElementById('authConfirmPassword');
const authVerificationCodeInput = document.getElementById('authVerificationCode');
const confirmPasswordLabel = document.getElementById('confirmPasswordLabel');
const emailLabel = document.getElementById('emailLabel');
const verificationCodeLabel = document.getElementById('verificationCodeLabel');
const authMessage = document.getElementById('authMessage');
const authModalTitle = document.getElementById('authModalTitle');
const authModalSubtitle = document.getElementById('authModalSubtitle');
const authSubmitButton = document.getElementById('authSubmitButton');
const closeAuthModal = document.getElementById('closeAuthModal');
const backToAuthChoice = document.getElementById('backToAuthChoice');
const authModeButtons = document.querySelectorAll('.auth-mode-button');
let currentAuthMode = 'login';
let pendingVerification = false;

const clearAuthMessage = () => {
  authMessage.textContent = '';
  authMessage.classList.add('hidden');
  authMessage.classList.remove('success', 'error');
};

const showAuthMessage = (message, type = 'success') => {
  authMessage.textContent = message;
  authMessage.classList.remove('hidden');
  authMessage.classList.toggle('success', type === 'success');
  authMessage.classList.toggle('error', type === 'error');
};

const updateAuthFields = () => {
  const isSignup = currentAuthMode === 'signup';
  const shouldShowVerification = isSignup && pendingVerification;

  const shouldShowEmail = isSignup || shouldShowVerification;
  if (emailLabel) emailLabel.classList.toggle('hidden', !shouldShowEmail);
  if (authEmailInput) {
    authEmailInput.classList.toggle('hidden', !shouldShowEmail);
    authEmailInput.required = (isSignup && !pendingVerification) || shouldShowVerification;
  }

  if (confirmPasswordLabel) confirmPasswordLabel.classList.toggle('hidden', !isSignup);
  if (authConfirmPasswordInput) {
    authConfirmPasswordInput.classList.toggle('hidden', !isSignup);
    authConfirmPasswordInput.required = isSignup && !pendingVerification;
  }

  if (verificationCodeLabel) verificationCodeLabel.classList.toggle('hidden', !shouldShowVerification);
  if (authVerificationCodeInput) {
    authVerificationCodeInput.classList.toggle('hidden', !shouldShowVerification);
    authVerificationCodeInput.required = shouldShowVerification;
  }

  if (pendingVerification) {
    authSubmitButton.textContent = 'Verify Account';
    authModalTitle.textContent = 'Verify Email';
    authModalSubtitle.textContent = 'Enter the code sent to your email to activate your account.';
  } else if (isSignup) {
    authSubmitButton.textContent = 'Create Account';
    authModalTitle.textContent = 'Sign Up';
    authModalSubtitle.textContent = 'Create a new account to start chatting.';
  } else {
    authSubmitButton.textContent = 'Log In';
    authModalTitle.textContent = 'Log In';
    authModalSubtitle.textContent = 'Enter your username and password.';
  }
};

// Verification modal elements
const verificationModal = document.getElementById('verificationModal');
const closeVerificationModal = document.getElementById('closeVerificationModal');
const verificationForm = document.getElementById('verificationForm');
const verifyUsernameInput = document.getElementById('verifyUsername');
const verifyCodeInput = document.getElementById('verifyCode');
const verificationMessage = document.getElementById('verificationMessage');
const resendCodeButton = document.getElementById('resendCodeButton');

const openVerificationModal = (username = '') => {
  verificationModal.classList.remove('hidden');
  verifyUsernameInput.value = username;
  verifyCodeInput.value = '';
  verificationMessage.classList.add('hidden');
  verifyCodeInput.focus();
};

const closeVerificationModalHandler = () => {
  verificationModal.classList.add('hidden');
};

closeVerificationModal?.addEventListener('click', closeVerificationModalHandler);
verificationModal?.addEventListener('click', (event) => {
  if (event.target === verificationModal) closeVerificationModalHandler();
});

const showVerificationMessage = (msg, type = 'success') => {
  if (!verificationMessage) return;
  verificationMessage.textContent = msg;
  verificationMessage.classList.remove('hidden');
  verificationMessage.classList.toggle('success', type === 'success');
  verificationMessage.classList.toggle('error', type === 'error');
};

resendCodeButton?.addEventListener('click', async () => {
  const username = verifyUsernameInput.value.trim();
  const email = authEmailInput?.value?.trim() || '';
  if (!username || !email) {
    showVerificationMessage('Please enter the username in the verification form and ensure email was provided during signup.', 'error');
    return;
  }

  const form = new FormData();
  form.append('auth_action', 'resend');
  form.append('username', username);
  form.append('email', email);

  try {
    const resp = await fetch('process_auth.php', { method: 'POST', body: form });
    const data = await resp.json().catch(() => ({ success: false, message: 'Unable to process request.' }));
    if (data.success) {
      showVerificationMessage(data.message, 'success');
    } else {
      showVerificationMessage(data.message, 'error');
    }
  } catch (err) {
    showVerificationMessage('Unable to contact server right now.', 'error');
  }
});

verificationForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const username = verifyUsernameInput.value.trim();
  const verificationCode = verifyCodeInput.value.trim();
  if (!username || !verificationCode) {
    showVerificationMessage('Please enter username and verification code.', 'error');
    return;
  }

  const form = new FormData();
  form.append('auth_action', 'verify');
  form.append('username', username);
  form.append('verification_code', verificationCode);

  try {
    const resp = await fetch('process_auth.php', { method: 'POST', body: form });
    const data = await resp.json().catch(() => ({ success: false, message: 'Unable to process request.' }));
    if (data.success) {
      showVerificationMessage(data.message, 'success');
      window.setTimeout(() => {
        closeVerificationModalHandler();
        window.location.reload();
      }, 900);
    } else {
      showVerificationMessage(data.message, 'error');
    }
  } catch (err) {
    showVerificationMessage('Unable to contact server right now.', 'error');
  }
});

const openAuthModal = () => {
  currentAuthMode = 'login';
  pendingVerification = false;
  authModal.classList.remove('hidden');
  authChoiceStep.classList.remove('hidden');
  authFormStep.classList.add('hidden');
  authForm.reset();
  authModalTitle.textContent = 'Welcome';
  authModalSubtitle.textContent = 'Choose how you want to continue.';
  authActionInput.value = 'login';
  authSubmitButton.textContent = 'Continue';
  clearAuthMessage();
};

const closeAuthModalHandler = () => {
  authModal.classList.add('hidden');
  clearAuthMessage();
};

const showAuthForm = (mode) => {
  currentAuthMode = mode;
  pendingVerification = false;
  authActionInput.value = mode;
  authChoiceStep.classList.add('hidden');
  authFormStep.classList.remove('hidden');
  authForm.reset();
  clearAuthMessage();
  updateAuthFields();
};

signInButton?.addEventListener('click', openAuthModal);
closeAuthModal?.addEventListener('click', closeAuthModalHandler);
backToAuthChoice?.addEventListener('click', () => {
  pendingVerification = false;
  authChoiceStep.classList.remove('hidden');
  authFormStep.classList.add('hidden');
  authModalTitle.textContent = 'Welcome';
  authModalSubtitle.textContent = 'Choose how you want to continue.';
  authSubmitButton.textContent = 'Continue';
  clearAuthMessage();
});

authModeButtons.forEach((button) => {
  button.addEventListener('click', () => showAuthForm(button.dataset.authMode));
});

authModal?.addEventListener('click', (event) => {
  if (event.target === authModal) {
    closeAuthModalHandler();
  }
});

authForm?.addEventListener('submit', async (event) => {
  event.preventDefault();

  const username = authUsernameInput.value.trim();
  const password = authPasswordInput.value.trim();
  const email = authEmailInput.value.trim();
  const verificationCode = authVerificationCodeInput.value.trim();

  if (!username || !password) {
    showAuthMessage('Please enter a username and password.', 'error');
    return;
  }

  if (currentAuthMode === 'signup') {
    if (!pendingVerification) {
      if (!email) {
        showAuthMessage('Please enter an email address.', 'error');
        return;
      }

      const confirmPassword = authConfirmPasswordInput.value.trim();
      if (password !== confirmPassword) {
        showAuthMessage('Passwords do not match.', 'error');
        return;
      }

      authActionInput.value = 'signup';
    } else {
      if (!verificationCode) {
        showAuthMessage('Please enter the verification code.', 'error');
        return;
      }

      authActionInput.value = 'verify';
    }
  } else {
    authActionInput.value = 'login';
  }

  const formData = new FormData(authForm);
  try {
    const response = await fetch('process_auth.php', {
      method: 'POST',
      body: formData
    });

    const result = await response.json().catch(() => ({ success: false, message: 'Unable to process request.' }));
    if (result.success) {
      if (result.requires_verification) {
        // Close signup modal and open the dedicated verification modal
        closeAuthModalHandler();
        openVerificationModal(authUsernameInput.value.trim());
        showAuthMessage(result.message, 'success');
        return;
      }

      showAuthMessage(result.message, 'success');
      window.setTimeout(() => {
        closeAuthModalHandler();
        window.location.reload();
      }, 900);
    } else {
      showAuthMessage(result.message, 'error');
    }
  } catch (error) {
    // Log any unexpected runtime error so button registration failures are visible in console
    console.error('Script error:', error);
  }
});
  } catch (outerError) {
    console.error('Script initialization error:', outerError);
  }
});
