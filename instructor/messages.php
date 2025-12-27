<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

$userId = getCurrentUserId();
$db = getDB();

$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $receiverId = (int)$_POST['receiver_id'];
        $messageText = sanitize($_POST['message']);
        $msgCourseId = (int)($_POST['course_id'] ?? 0);
        
        if (!empty($messageText)) {
            $stmt = $db->prepare("
                INSERT INTO messages (sender_id, receiver_id, course_id, message)
                VALUES (?, ?, ?, ?)
            ");
            if ($stmt->execute([$userId, $receiverId, $msgCourseId ?: null, $messageText])) {
                setFlashMessage('success', 'Message sent successfully');
                redirect(url('instructor/messages.php?student_id=' . $receiverId . '&course_id=' . $msgCourseId));
            }
        } else {
            setFlashMessage('error', 'Message cannot be empty');
        }
    }
}

// Get student details if in conversation
$student = null;
if ($studentId) {
    $stmt = $db->prepare("SELECT user_id, name, email, profile_photo FROM users WHERE user_id = ?");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch();
}

// Get recent conversations for the sidebar
$conversations = $db->prepare("
    SELECT DISTINCT u.user_id, u.name, u.profile_photo, 
           (SELECT message FROM messages 
            WHERE (sender_id = ? AND receiver_id = u.user_id) OR (sender_id = u.user_id AND receiver_id = ?) 
            ORDER BY created_at DESC LIMIT 1) as last_message,
           (SELECT created_at FROM messages 
            WHERE (sender_id = ? AND receiver_id = u.user_id) OR (sender_id = u.user_id AND receiver_id = ?) 
            ORDER BY created_at DESC LIMIT 1) as last_time
    FROM users u
    JOIN messages m ON (u.user_id = m.sender_id OR u.user_id = m.receiver_id)
    WHERE (m.sender_id = ? OR m.receiver_id = ?) AND u.user_id != ?
    ORDER BY last_time DESC
");
$conversations->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId]);
$conversations = $conversations->fetchAll();

// Get actual messages for the active conversation
$messages = [];
if ($studentId) {
    $stmt = $db->prepare("
        SELECT m.*, u.name as sender_name, u.profile_photo as sender_photo
        FROM messages m
        JOIN users u ON m.sender_id = u.user_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$userId, $studentId, $studentId, $userId]);
    $messages = $stmt->fetchAll();
    
    // Mark as read
    $stmt = $db->prepare("UPDATE messages SET is_read = TRUE WHERE receiver_id = ? AND sender_id = ?");
    $stmt->execute([$userId, $studentId]);
}

$pageTitle = 'Instructor Messages';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid my-4">
    <div class="row g-0 shadow-sm rounded-4 overflow-hidden bg-white" style="height: 80vh;">
        <!-- Sidebar: Contacts/Conversations -->
        <div class="col-md-4 col-lg-3 border-end h-100 bg-light">
            <div class="p-3 border-bottom bg-white">
                <h5 class="fw-bold mb-0">Messages</h5>
            </div>
            <div class="overflow-auto h-100 pb-5">
                <?php if (empty($conversations) && !$studentId): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fas fa-comments fs-1 d-block mb-3 opacity-25"></i>
                        <p class="small">No conversations yet.</p>
                    </div>
                <?php endif; ?>

                <?php if ($studentId && !in_array($studentId, array_column($conversations, 'user_id'))): ?>
                    <!-- Temporary entry for new conversation -->
                    <a href="#" class="list-group-item list-group-item-action border-0 p-3 active">
                        <div class="d-flex align-items-center">
                            <div class="reviewer-avatar me-3" style="width: 40px; height: 40px; font-size: 1rem; line-height: 40px;">
                                <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <h6 class="mb-0 fw-bold"><?php echo sanitize($student['name']); ?></h6>
                                <small class="text-white-50 text-truncate d-block">Starting new chat...</small>
                            </div>
                        </div>
                    </a>
                <?php endif; ?>

                <?php foreach ($conversations as $conv): ?>
                    <a href="<?php echo url('instructor/messages.php?student_id=' . $conv['user_id']); ?>" 
                       class="list-group-item list-group-item-action border-0 p-3 <?php echo $studentId == $conv['user_id'] ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <div class="reviewer-avatar me-3" style="width: 40px; height: 40px; font-size: 1rem; line-height: 40px; <?php echo $studentId == $conv['user_id'] ? 'background: #fff; color: var(--bs-primary);' : ''; ?>">
                                <?php if ($conv['profile_photo']): ?>
                                    <img src="<?php echo url($conv['profile_photo']); ?>" class="rounded-circle w-100 h-100" style="object-fit:cover">
                                <?php else: ?>
                                    <?php echo strtoupper(substr($conv['name'], 0, 1)); ?>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <h6 class="mb-0 fw-bold"><?php echo sanitize($conv['name']); ?></h6>
                                <small class="<?php echo $studentId == $conv['user_id'] ? 'text-white-50' : 'text-muted'; ?> text-truncate d-block">
                                    <?php echo sanitize($conv['last_message']); ?>
                                </small>
                            </div>
                            <small class="<?php echo $studentId == $conv['user_id'] ? 'text-white-50' : 'text-muted'; ?> ms-2 small">
                                <?php echo date('H:i', strtotime($conv['last_time'])); ?>
                            </small>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Main Chat Area -->
        <div class="col-md-8 col-lg-9 h-100 d-flex flex-column bg-white">
            <?php if ($studentId && $student): ?>
                <!-- Chat Header -->
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <div class="reviewer-avatar me-3" style="width: 45px; height: 45px; font-size: 1.1rem; line-height: 45px;">
                             <?php if ($student['profile_photo']): ?>
                                <img src="<?php echo url($student['profile_photo']); ?>" class="rounded-circle w-100 h-100" style="object-fit:cover">
                            <?php else: ?>
                                <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold"><?php echo sanitize($student['name']); ?></h6>
                            <small class="text-success"><i class="fas fa-circle me-1 small"></i> Online</small>
                        </div>
                    </div>
                </div>

                <!-- Chat Messages -->
                <div class="flex-grow-1 p-4 overflow-auto bg-light" id="chat-box">
                    <?php if (empty($messages)): ?>
                        <div class="text-center py-5">
                            <p class="text-muted">No messages yet. Send a message to start the conversation.</p>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($messages as $msg): ?>
                        <div class="d-flex mb-4 <?php echo $msg['sender_id'] == $userId ? 'justify-content-end' : ''; ?>">
                            <?php if ($msg['sender_id'] != $userId): ?>
                                <div class="reviewer-avatar me-2" style="width: 32px; height: 32px; font-size: 0.8rem; line-height: 32px;">
                                    <?php echo strtoupper(substr($msg['sender_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="message-bubble p-3 rounded-4 shadow-sm <?php echo $msg['sender_id'] == $userId ? 'bg-primary text-white rounded-tr-0' : 'bg-white rounded-tl-0'; ?>" 
                                 style="max-width: 70%;">
                                <div class="mb-1"><?php echo nl2br(sanitize($msg['message'])); ?></div>
                                <small class="d-block text-end <?php echo $msg['sender_id'] == $userId ? 'opacity-75' : 'text-muted'; ?>" style="font-size: 0.7rem;">
                                    <?php echo date('H:i', strtotime($msg['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Chat Input -->
                <div class="p-3 border-top">
                    <form method="POST" class="d-flex gap-2">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="receiver_id" value="<?php echo $studentId; ?>">
                        <input type="hidden" name="course_id" value="<?php echo $courseId; ?>">
                        <textarea name="message" class="form-control border-0 bg-light rounded-pill px-4" 
                                  placeholder="Type your message..." rows="1" required 
                                  style="resize: none;"></textarea>
                        <button type="submit" name="send_message" class="btn btn-primary rounded-circle shadow-sm" style="width: 45px; height: 45px;">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <!-- No Conversation Selected -->
                <div class="flex-grow-1 d-flex align-items-center justify-content-center text-center p-5">
                    <div>
                        <div class="bg-primary bg-opacity-10 p-5 rounded-circle mb-4 mx-auto" style="width: 150px; height: 150px;">
                            <i class="fas fa-comments text-primary fs-1 lh-1" style="font-size: 4rem;"></i>
                        </div>
                        <h3 class="fw-bold">Your Inbox</h3>
                        <p class="text-muted">Select a student from the sidebar or from your course student list to start messaging.</p>
                        <a href="<?php echo url('instructor/dashboard.php'); ?>" class="btn btn-primary px-4 mt-3">Go to Dashboard</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .message-bubble { position: relative; }
    .rounded-tr-0 { border-top-right-radius: 0 !important; }
    .rounded-tl-0 { border-top-left-radius: 0 !important; }
    #chat-box { scroll-behavior: smooth; }
</style>

<script>
    // Auto scroll to bottom
    const chatBox = document.getElementById('chat-box');
    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
