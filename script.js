const themeToggle = document.getElementById('themeToggle');
const addServerButton = document.getElementById('addServerButton');
const serverListEl = document.getElementById('serverList');
const body = document.body;

const servers = [];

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
  serverListEl.innerHTML = '';
  servers.forEach((server) => {
    serverListEl.appendChild(createServerButton(server));
  });
};

const addServer = (name) => {
  const icon = name.trim().charAt(0).toUpperCase() || 'S';
  servers.push({ name, icon });
  renderServers();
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
signInButton?.addEventListener('click', () => {
  console.log('Sign in flow placeholder');
});
