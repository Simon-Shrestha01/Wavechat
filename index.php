<?php
require 'db.php';

$result = $conn->query('SELECT id, name FROM servers ORDER BY created_at DESC');
$servers = [];
if ($result) {
  while ($row = $result->fetch_assoc()) {
    $servers[] = $row;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Wavechat</title>
  <link rel="stylesheet" href="styles.css" />
</head>
<body class="dark-mode">
  <div class="app-shell">
    <aside class="server-panel">
      <div class="server-logo">W</div>
      <div id="serverList" class="server-list">
        <?php foreach ($servers as $server): ?>
          <button class="server-icon" type="button" title="<?= htmlspecialchars($server['name']) ?>">
            <?= htmlspecialchars(substr($server['name'], 0, 1)) ?>
          </button>
        <?php endforeach; ?>
      </div>
      <button id="addServerButton" class="server-icon add-server" aria-label="Add server">+</button>
    </aside>

    <aside class="channel-panel">
      <div class="channel-header">
        <h2>Direct Messages</h2>
        <button id="themeToggle" class="theme-button" aria-label="Toggle dark mode">Light</button>
      </div>

      <div class="signin-panel">
        <h3>Sign In</h3>
        <p>Log in to start chatting and access your direct messages.</p>
        <button class="signin-button">Sign In</button>
      </div>
    </aside>

    <main class="content-panel">
      <div class="placeholder-card">
        <h3>Welcome to Wavechat</h3>
        <p>A very good Discord-style chat application.</p>
        <?php if (!empty($servers)): ?>
          <p style="margin-top: 12px; color: var(--text-muted);">Saved servers: <?= count($servers) ?></p>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <div id="createServerModal" class="modal-overlay hidden">
    <div class="modal-card">
      <div class="modal-header">
        <div>
          <h3>Create Server</h3>
          <p>Enter a name to create a new server.</p>
        </div>
        <button id="closeServerModal" class="icon-button" aria-label="Close modal">×</button>
      </div>
      <form action="process_server.php" method="post" id="createServerForm" class="create-server-form">
        <label for="serverNameInput">Server Name</label>
        <input id="serverNameInput" name="server_name" type="text" placeholder="My Server" required maxlength="20" />
        <div class="modal-actions">
          <button type="button" id="cancelServerModal" class="secondary-button">Cancel</button>
          <button type="submit" class="primary-button">Create Server</button>
        </div>
      </form>
    </div>
  </div>

  <div id="authModal" class="modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="authModalTitle">
    <div class="modal-card auth-modal">
      <div class="modal-header">
        <div>
          <h3 id="authModalTitle">Welcome</h3>
          <p id="authModalSubtitle">Choose how you want to continue.</p>
        </div>
        <button id="closeAuthModal" class="icon-button" aria-label="Close modal">×</button>
      </div>

      <div id="authChoiceStep" class="auth-step">
        <div class="auth-option-grid">
          <button type="button" class="auth-mode-button" data-auth-mode="login">Log In</button>
          <button type="button" class="auth-mode-button" data-auth-mode="signup">Sign Up</button>
        </div>
      </div>

      <div id="authFormStep" class="auth-step hidden">
        <form id="authForm" class="auth-form">
          <input type="hidden" id="authAction" name="auth_action" value="login" />
          <label for="authUsername">Username</label>
          <input id="authUsername" name="username" type="text" placeholder="Enter username" required maxlength="30" />
          <label for="authPassword">Password</label>
          <input id="authPassword" name="password" type="password" placeholder="Enter password" required maxlength="64" />
          <label for="authConfirmPassword" id="confirmPasswordLabel" class="hidden">Confirm Password</label>
          <input id="authConfirmPassword" name="confirm_password" type="password" placeholder="Confirm password" class="hidden" maxlength="64" />
          <div class="modal-actions auth-actions">
            <button type="button" id="backToAuthChoice" class="secondary-button">Back</button>
            <button type="submit" class="primary-button" id="authSubmitButton">Continue</button>
          </div>
        </form>
      </div>

      <div id="authMessage" class="auth-message hidden"></div>
    </div>
  </div>

  <script src="script.js"></script>
</body>
</html>
