const themeToggle = document.getElementById('themeToggle');
const addServerButton = document.getElementById('addServerButton');
const serverListEl = document.getElementById('serverList');
const body = document.body;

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
const authPasswordInput = document.getElementById('authPassword');
const authConfirmPasswordInput = document.getElementById('authConfirmPassword');
const confirmPasswordLabel = document.getElementById('confirmPasswordLabel');
const authMessage = document.getElementById('authMessage');
const authModalTitle = document.getElementById('authModalTitle');
const authModalSubtitle = document.getElementById('authModalSubtitle');
const authSubmitButton = document.getElementById('authSubmitButton');
const closeAuthModal = document.getElementById('closeAuthModal');
const backToAuthChoice = document.getElementById('backToAuthChoice');
const authModeButtons = document.querySelectorAll('.auth-mode-button');
let currentAuthMode = 'login';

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

const openAuthModal = () => {
  currentAuthMode = 'login';
  authModal.classList.remove('hidden');
  authChoiceStep.classList.remove('hidden');
  authFormStep.classList.add('hidden');
  authForm.reset();
  authModalTitle.textContent = 'Welcome';
  authModalSubtitle.textContent = 'Choose how you want to continue.';
  authActionInput.value = 'login';
  authSubmitButton.textContent = 'Continue';
  confirmPasswordLabel.classList.add('hidden');
  authConfirmPasswordInput.classList.add('hidden');
  clearAuthMessage();
};

const closeAuthModalHandler = () => {
  authModal.classList.add('hidden');
  clearAuthMessage();
};

const showAuthForm = (mode) => {
  currentAuthMode = mode;
  authActionInput.value = mode;
  authChoiceStep.classList.add('hidden');
  authFormStep.classList.remove('hidden');
  authModalTitle.textContent = mode === 'login' ? 'Log In' : 'Sign Up';
  authModalSubtitle.textContent = mode === 'login'
    ? 'Enter your username and password.'
    : 'Create a new account to start chatting.';
  authSubmitButton.textContent = mode === 'login' ? 'Log In' : 'Create Account';
  confirmPasswordLabel.classList.toggle('hidden', mode !== 'signup');
  authConfirmPasswordInput.classList.toggle('hidden', mode !== 'signup');
  authForm.reset();
  clearAuthMessage();
};

signInButton?.addEventListener('click', openAuthModal);
closeAuthModal?.addEventListener('click', closeAuthModalHandler);
backToAuthChoice?.addEventListener('click', () => {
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

  if (!username || !password) {
    showAuthMessage('Please enter a username and password.', 'error');
    return;
  }

  if (currentAuthMode === 'signup') {
    const confirmPassword = authConfirmPasswordInput.value.trim();
    if (password !== confirmPassword) {
      showAuthMessage('Passwords do not match.', 'error');
      return;
    }
  }

  const formData = new FormData(authForm);
  try {
    const response = await fetch('process_auth.php', {
      method: 'POST',
      body: formData
    });

    const result = await response.json().catch(() => ({ success: false, message: 'Unable to process request.' }));
    if (result.success) {
      showAuthMessage(result.message, 'success');
      window.setTimeout(closeAuthModalHandler, 900);
    } else {
      showAuthMessage(result.message, 'error');
    }
  } catch (error) {
    showAuthMessage('Unable to contact the server right now.', 'error');
  }
});
