<?php
require 'db.php';

$result = $conn->query('SELECT id, name FROM servers ORDER BY created_at DESC');
$servers = [];
if ($result) {
  while ($row = $result->fetch_assoc()) {
    $servers[] = $row;
  }
}

$currentUser = $_SESSION['username'] ?? null;
$currentUserId = $_SESSION['user_id'] ?? null;
$currentUserAvatar = $currentUser ? strtoupper(substr($currentUser, 0, 1)) : 'W';
$currentUserStatus = 'online';

$friends = [];
$incomingRequests = [];
$outgoingRequests = [];
$activeDmUserId = null;
$activeDmUsername = null;
$messages = [];

if ($currentUserId) {
  $statusStmt = $conn->prepare('SELECT status FROM user_presence WHERE user_id = ?');
  $statusStmt->bind_param('i', $currentUserId);
  $statusStmt->execute();
  $statusResult = $statusStmt->get_result();
  $statusRow = $statusResult->fetch_assoc();
  $statusStmt->close();

  if ($statusRow && !empty($statusRow['status'])) {
    $currentUserStatus = $statusRow['status'];
  }

  $friendsStmt = $conn->prepare(
    'SELECT fr.id, u.id AS user_id, u.username FROM friend_requests fr
     JOIN users u ON u.id = IF(fr.sender_id = ?, fr.receiver_id, fr.sender_id)
     WHERE fr.status = "accepted" AND (fr.sender_id = ? OR fr.receiver_id = ?)
     ORDER BY u.username ASC'
  );
  $friendsStmt->bind_param('iii', $currentUserId, $currentUserId, $currentUserId);
  $friendsStmt->execute();
  $friendsResult = $friendsStmt->get_result();
  while ($row = $friendsResult->fetch_assoc()) {
    $friends[] = $row;
  }
  $friendsStmt->close();

  $incomingStmt = $conn->prepare(
    'SELECT fr.id, u.username FROM friend_requests fr
     JOIN users u ON u.id = fr.sender_id
     WHERE fr.status = "pending" AND fr.receiver_id = ?
     ORDER BY fr.created_at DESC'
  );
  $incomingStmt->bind_param('i', $currentUserId);
  $incomingStmt->execute();
  $incomingResult = $incomingStmt->get_result();
  while ($row = $incomingResult->fetch_assoc()) {
    $incomingRequests[] = $row;
  }
  $incomingStmt->close();

  $outgoingStmt = $conn->prepare(
    'SELECT fr.id, u.username FROM friend_requests fr
     JOIN users u ON u.id = fr.receiver_id
     WHERE fr.status = "pending" AND fr.sender_id = ?
     ORDER BY fr.created_at DESC'
  );
  $outgoingStmt->bind_param('i', $currentUserId);
  $outgoingStmt->execute();
  $outgoingResult = $outgoingStmt->get_result();
  while ($row = $outgoingResult->fetch_assoc()) {
    $outgoingRequests[] = $row;
  }
  $outgoingStmt->close();

  if (isset($_GET['dm'])) {
    $requestedDmId = (int) $_GET['dm'];
    foreach ($friends as $friend) {
      if ((int) $friend['user_id'] === $requestedDmId) {
        $activeDmUserId = $requestedDmId;
        $activeDmUsername = $friend['username'];
        break;
      }
    }

    if ($activeDmUserId) {
      $messagesStmt = $conn->prepare(
        'SELECT id, sender_id, content, created_at FROM direct_messages
         WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
         ORDER BY created_at ASC, id ASC'
      );
      $messagesStmt->bind_param('iiii', $currentUserId, $activeDmUserId, $activeDmUserId, $currentUserId);
      $messagesStmt->execute();
      $messagesResult = $messagesStmt->get_result();
      while ($row = $messagesResult->fetch_assoc()) {
        $messages[] = $row;
      }
      $messagesStmt->close();
    }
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

      <?php if ($currentUser): ?>
        <div class="channel-body">
          <?php if (!empty($friends)): ?>
            <div class="dm-list">
              <?php foreach ($friends as $friend): ?>
                <a
                  class="dm-entry<?= ($activeDmUserId === (int) $friend['user_id']) ? ' active' : '' ?>"
                  href="index.php?dm=<?= (int) $friend['user_id'] ?>"
                >
                  <span class="dm-avatar"><?= htmlspecialchars(strtoupper(substr($friend['username'], 0, 1))) ?></span>
                  <span class="dm-username"><?= htmlspecialchars($friend['username']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="channel-body-empty">
              <div class="empty-dm-note">No direct messages yet.</div>
            </div>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="signin-panel">
          <h3>Sign In</h3>
          <p>Log in to start chatting and access your direct messages.</p>
          <button class="signin-button">Sign In</button>
        </div>
      <?php endif; ?>

      <?php if ($currentUser): ?>
        <div class="channel-profile-footer">
          <div class="profile-strip">
            <div class="profile-avatar"><?= htmlspecialchars($currentUserAvatar) ?></div>

            <div class="profile-ident">
              <div class="profile-name"><?= htmlspecialchars($currentUser) ?></div>
              <div class="profile-status-wrapper">
                <span id="presenceDot" class="status-dot status-<?= htmlspecialchars($currentUserStatus) ?>"></span>
                <select id="presenceSelect" class="presence-select" aria-label="Set online status">
                  <option value="online" <?= $currentUserStatus === 'online' ? 'selected' : '' ?>>Online</option>
                  <option value="invisible" <?= $currentUserStatus === 'invisible' ? 'selected' : '' ?>>Invisible</option>
                  <option value="dnd" <?= $currentUserStatus === 'dnd' ? 'selected' : '' ?>>Do Not Disturb</option>
                  <option value="offline" <?= $currentUserStatus === 'offline' ? 'selected' : '' ?>>Offline</option>
                </select>
              </div>
            </div>

            <button id="logoutButton" class="profile-settings" type="button" aria-label="Log out">⚙</button>
          </div>
        </div>
      <?php endif; ?>
    </aside>

    <main class="content-panel">
      <?php if ($currentUser && $activeDmUserId): ?>
        <div
          class="chat-shell"
          data-friend-id="<?= (int) $activeDmUserId ?>"
          data-current-user-id="<?= (int) $currentUserId ?>"
          data-last-id="<?= !empty($messages) ? (int) end($messages)['id'] : 0 ?>"
        >
          <div class="chat-header">
            <a class="chat-back-link" href="index.php" aria-label="Back to friends">←</a>
            <div class="chat-avatar"><?= htmlspecialchars(strtoupper(substr($activeDmUsername, 0, 1))) ?></div>
            <div class="chat-username"><?= htmlspecialchars($activeDmUsername) ?></div>
            <div class="chat-actions">
              <button id="audioCallButton" class="icon-button" type="button" title="Start audio call">🎧</button>
              <button id="videoCallButton" class="icon-button" type="button" title="Start video call">📹</button>
            </div>
          </div>
          <div id="messageList" class="chat-messages">
            <?php if (empty($messages)): ?>
              <div class="chat-empty-note">Say hi to <?= htmlspecialchars($activeDmUsername) ?>!</div>
            <?php else: ?>
              <?php foreach ($messages as $message): ?>
                <div
                  class="chat-message<?= ((int) $message['sender_id'] === $currentUserId) ? ' own-message' : '' ?>"
                  data-message-id="<?= (int) $message['id'] ?>"
                >
                  <div class="chat-bubble"><?= nl2br(htmlspecialchars($message['content'])) ?></div>
                  <div class="chat-timestamp" data-created-at="<?= htmlspecialchars(date('c', strtotime($message['created_at']))) ?>"></div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
          <form id="messageForm" class="chat-input-form">
            <input
              id="messageInput"
              name="content"
              type="text"
              placeholder="Message <?= htmlspecialchars($activeDmUsername) ?>"
              autocomplete="off"
              maxlength="2000"
              required
            />
            <button type="submit" class="primary-button">Send</button>
          </form>

          <div id="callOverlay" class="call-overlay hidden">
            <div class="call-card">
              <div class="call-header">
                <div id="callStateText" class="call-state">Connecting...</div>
                <button id="endCallButton" type="button" class="call-end-button">End</button>
              </div>
              <div class="call-videos">
                <video id="remoteVideo" autoplay playsinline></video>
                <video id="localVideo" autoplay muted playsinline></video>
                <audio id="remoteAudio" autoplay></audio>
              </div>
              <div class="call-controls">
                <button id="muteButton" type="button" class="secondary-button">Mute</button>
                <button id="cameraButton" type="button" class="secondary-button">Camera</button>
              </div>
              <div id="callLog" class="call-log" aria-live="polite"></div>
              <div id="incomingCallActions" class="incoming-call-actions hidden">
                <button id="acceptCallButton" type="button" class="primary-button">Accept</button>
                <button id="declineCallButton" type="button" class="secondary-button">Decline</button>
              </div>
            </div>
          </div>
        </div>
      <?php elseif ($currentUser): ?>
        <div class="friends-shell">
          <div class="friends-header">
            <h3>Friends</h3>
            <button id="addFriendButton" class="friend-add-button" type="button">Add Friend</button>
          </div>

          <div class="friends-body">
            <?php if (!empty($incomingRequests)): ?>
              <div class="friends-section">
                <div class="friends-section-title">Pending — Received</div>
                <div class="friend-list">
                  <?php foreach ($incomingRequests as $request): ?>
                    <div class="friend-row">
                      <div class="friend-avatar"><?= htmlspecialchars(strtoupper(substr($request['username'], 0, 1))) ?></div>
                      <div class="friend-name"><?= htmlspecialchars($request['username']) ?></div>
                      <div class="friend-actions">
                        <button type="button" class="friend-accept-button" data-request-id="<?= (int) $request['id'] ?>">Accept</button>
                        <button type="button" class="friend-decline-button" data-request-id="<?= (int) $request['id'] ?>">Decline</button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if (!empty($outgoingRequests)): ?>
              <div class="friends-section">
                <div class="friends-section-title">Pending — Sent</div>
                <div class="friend-list">
                  <?php foreach ($outgoingRequests as $request): ?>
                    <div class="friend-row">
                      <div class="friend-avatar"><?= htmlspecialchars(strtoupper(substr($request['username'], 0, 1))) ?></div>
                      <div class="friend-name"><?= htmlspecialchars($request['username']) ?></div>
                      <div class="friend-actions">
                        <span class="friend-pending-label">Pending</span>
                        <button type="button" class="friend-cancel-button" data-request-id="<?= (int) $request['id'] ?>">Cancel</button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <div class="friends-section">
              <div class="friends-section-title">All Friends — <?= count($friends) ?></div>
              <?php if (!empty($friends)): ?>
                <div class="friend-list">
                  <?php foreach ($friends as $friend): ?>
                    <div class="friend-row">
                      <div class="friend-avatar"><?= htmlspecialchars(strtoupper(substr($friend['username'], 0, 1))) ?></div>
                      <div class="friend-name">
                        <a class="friend-dm-link" href="index.php?dm=<?= (int) $friend['user_id'] ?>"><?= htmlspecialchars($friend['username']) ?></a>
                      </div>
                      <div class="friend-actions">
                        <button type="button" class="friend-remove-button" data-request-id="<?= (int) $friend['id'] ?>">Remove</button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="friends-empty-state">
                  <p>No friends added yet.</p>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="placeholder-card">
          <h3>Welcome to Wavechat</h3>
          <p>A very good Discord-style chat application.</p>
          <?php if (!empty($servers)): ?>
            <p style="margin-top: 12px; color: var(--text-muted);">Saved servers: <?= count($servers) ?></p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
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

  <div id="addFriendModal" class="modal-overlay hidden">
    <div class="modal-card">
      <div class="modal-header">
        <div>
          <h3>Add Friend</h3>
          <p>Enter a username to send a friend request.</p>
        </div>
        <button id="closeFriendModal" class="icon-button" aria-label="Close modal">×</button>
      </div>
      <form id="addFriendForm" class="create-server-form">
        <label for="friendUsernameInput">Username</label>
        <input id="friendUsernameInput" name="username" type="text" placeholder="Enter a username" required maxlength="30" />
        <div id="friendRequestMessage" class="auth-message hidden"></div>
        <div class="modal-actions">
          <button type="button" id="cancelFriendModal" class="secondary-button">Cancel</button>
          <button type="submit" class="primary-button">Send Request</button>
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
          <label for="authEmail" id="emailLabel" class="hidden">Email</label>
          <input id="authEmail" name="email" type="email" placeholder="Enter email" class="hidden" maxlength="255" />
          <label for="authPassword">Password</label>
          <input id="authPassword" name="password" type="password" placeholder="Enter password" required maxlength="64" />
          <label for="authConfirmPassword" id="confirmPasswordLabel" class="hidden">Confirm Password</label>
          <input id="authConfirmPassword" name="confirm_password" type="password" placeholder="Confirm password" class="hidden" maxlength="64" />
          <label for="authVerificationCode" id="verificationCodeLabel" class="hidden">Verification Code</label>
          <input id="authVerificationCode" name="verification_code" type="text" placeholder="Enter 6-digit code" class="hidden" inputmode="numeric" maxlength="6" />
          <div class="modal-actions auth-actions">
            <button type="button" id="backToAuthChoice" class="secondary-button">Back</button>
            <button type="submit" class="primary-button" id="authSubmitButton">Continue</button>
          </div>
        </form>
      </div>

      <div id="authMessage" class="auth-message hidden"></div>
    </div>
  </div>

  <div id="verificationModal" class="modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="verificationModalTitle">
    <div class="modal-card auth-modal">
      <div class="modal-header">
        <div>
          <h3 id="verificationModalTitle">Verify Your Email</h3>
          <p id="verificationModalSubtitle">Enter the 6-digit code sent to your email.</p>
        </div>
        <button id="closeVerificationModal" class="icon-button" aria-label="Close modal">×</button>
      </div>
      <div class="auth-step">
        <form id="verificationForm" class="auth-form">
          <label for="verifyUsername">Username</label>
          <input id="verifyUsername" name="username" type="text" placeholder="Enter username" required maxlength="30" />
          <label for="verifyCode">Verification Code</label>
          <input id="verifyCode" name="verification_code" type="text" placeholder="Enter 6-digit code" inputmode="numeric" maxlength="6" required />
          <div id="verificationMessage" class="auth-message hidden"></div>
          <div class="modal-actions auth-actions">
            <button type="button" id="resendCodeButton" class="secondary-button">Resend Code</button>
            <button type="submit" class="primary-button" id="verifySubmitButton">Verify</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="script.js"></script>
</body>
</html>
