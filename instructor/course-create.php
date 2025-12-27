<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

if (!isInstructorApproved()) {
    setFlashMessage('warning', 'You must be verified before you can create courses.');
    redirect(url('instructor/verify-instructor.php'));
}

$pageTitle = 'Create New Course';
$userId = getCurrentUserId();
$db = getDB();

// Get categories for selection
$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// AJAX Curriculum Handlers
if (isset($_GET['ajax']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Invalid security token']);
        exit;
    }

    $action = $_POST['action'] ?? '';
    $courseId = (int)$_POST['course_id'];

    // Verify ownership
    $stmt = $db->prepare("SELECT instructor_id FROM courses WHERE course_id = ?");
    $stmt->execute([$courseId]);
    if ($stmt->fetchColumn() != $userId) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }

    if ($action === 'add_section') {
        $title = sanitize($_POST['title']);
        $stmt = $db->prepare("INSERT INTO sections (course_id, title, position) VALUES (?, ?, (SELECT COALESCE(MAX(position), 0) + 1 FROM sections s WHERE course_id = ?))");
        if ($stmt->execute([$courseId, $title, $courseId])) {
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        }
    } elseif ($action === 'delete_section') {
        $sectionId = (int)$_POST['section_id'];
        $stmt = $db->prepare("DELETE FROM sections WHERE section_id = ? AND course_id = ?");
        if ($stmt->execute([$sectionId, $courseId])) {
            echo json_encode(['success' => true]);
        }
    } elseif ($action === 'add_lesson') {
        $sectionId = (int)$_POST['section_id'];
        $title = sanitize($_POST['title']);
        $type = sanitize($_POST['type'] ?? 'video');
        $stmt = $db->prepare("INSERT INTO lessons (course_id, section_id, title, content_type, position) VALUES (?, ?, ?, ?, (SELECT COALESCE(MAX(position), 0) + 1 FROM lessons l WHERE section_id = ?))");
        if ($stmt->execute([$courseId, $sectionId, $title, $type, $sectionId])) {
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        }
    } elseif ($action === 'update_lesson') {
        $lessonId = (int)$_POST['lesson_id'];
        $title = sanitize($_POST['title']);
        $videoUrl = sanitize($_POST['video_url'] ?? '');
        $duration = (int)($_POST['duration'] ?? 0);
        $stmt = $db->prepare("UPDATE lessons SET title = ?, video_url = ?, video_duration = ? WHERE lesson_id = ? AND course_id = ?");
        if ($stmt->execute([$title, $videoUrl, $duration, $lessonId, $courseId])) {
            echo json_encode(['success' => true]);
        }
    } elseif ($action === 'delete_lesson') {
        $lessonId = (int)$_POST['lesson_id'];
        $stmt = $db->prepare("DELETE FROM lessons WHERE lesson_id = ? AND course_id = ?");
        if ($stmt->execute([$lessonId, $courseId])) {
            echo json_encode(['success' => true]);
        }
    } elseif ($action === 'get_curriculum') {
        $sections = $db->prepare("SELECT * FROM sections WHERE course_id = ? ORDER BY position ASC");
        $sections->execute([$courseId]);
        $data = $sections->fetchAll(PDO::FETCH_ASSOC);
        foreach ($data as &$section) {
            $lessons = $db->prepare("SELECT * FROM lessons WHERE section_id = ? ORDER BY position ASC");
            $lessons->execute([$section['section_id']]);
            $section['lessons'] = $lessons->fetchAll(PDO::FETCH_ASSOC);
        }
        echo json_encode(['success' => true, 'data' => $data]);
    }
    exit;
}

// Handle step transitions and form submission
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$courseId = isset($_SESSION['creating_course_id']) ? $_SESSION['creating_course_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        if ($step === 1) {
            $title = sanitize($_POST['title']);
            $shortDesc = sanitize($_POST['short_description']);
            $categoryId = (int)$_POST['category_id'];
            $level = sanitize($_POST['level']);
            $slug = generateSlug($title);
            
            $stmt = $db->prepare("INSERT INTO courses (instructor_id, category_id, title, slug, short_description, description, level, status) VALUES (?, ?, ?, ?, ?, '', ?, 'draft')");
            if ($stmt->execute([$userId, $categoryId, $title, $slug, $shortDesc, $level])) {
                $courseId = $db->lastInsertId();
                $_SESSION['creating_course_id'] = $courseId;
                header("Location: ?step=2&id=" . $courseId);
                exit;
            }
        } elseif ($step === 3) {
            $price = (float)$_POST['price'];
            $language = sanitize($_POST['language']);
            $thumbnail = sanitize($_POST['thumbnail']);
            
            $stmt = $db->prepare("UPDATE courses SET price = ?, language = ?, thumbnail = ? WHERE course_id = ? AND instructor_id = ?");
            if ($stmt->execute([$price, $language, $thumbnail, $courseId, $userId])) {
                header("Location: ?step=4&id=" . $courseId);
                exit;
            }
        } elseif ($step === 4 && isset($_POST['submit_for_review'])) {
            $stmt = $db->prepare("UPDATE courses SET status = 'pending_review' WHERE course_id = ? AND instructor_id = ?");
            if ($stmt->execute([$courseId, $userId])) {
                unset($_SESSION['creating_course_id']);
                setFlashMessage('success', 'Course submitted for review! You will be notified once it is approved.');
                header("Location: " . url('instructor/dashboard.php'));
                exit;
            }
        }
    }
}

if ($step < 1) $step = 1;
if ($step > 4) $step = 4;

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="fw-bold m-0">Create New Course</h1>
                <a href="<?php echo url('instructor/dashboard.php'); ?>" class="btn btn-outline-secondary">Cancel & Exit</a>
            </div>

            <!-- Wizard Progress -->
            <div class="wizard-progress mb-5">
                <div class="steps d-flex justify-content-between">
                    <div class="step <?php echo $step >= 1 ? 'active' : ''; ?>">
                        <div class="step-icon">1</div>
                        <div class="step-text">Basic Info</div>
                    </div>
                    <div class="step <?php echo $step >= 2 ? 'active' : ''; ?>">
                        <div class="step-icon">2</div>
                        <div class="step-text">Curriculum</div>
                    </div>
                    <div class="step <?php echo $step >= 3 ? 'active' : ''; ?>">
                        <div class="step-icon">3</div>
                        <div class="step-text">Settings</div>
                    </div>
                    <div class="step <?php echo $step >= 4 ? 'active' : ''; ?>">
                        <div class="step-icon">4</div>
                        <div class="step-text">Publish</div>
                    </div>
                </div>
                <div class="progress mt-2" style="height: 4px;">
                    <div class="progress-bar" style="width: <?php echo (($step - 1) / 3) * 100; ?>%"></div>
                </div>
            </div>

            <div class="card border-0 shadow-sm p-4">
                <?php if ($step === 1): ?>
                <!-- Step 1: Basic Info -->
                <form id="step1-form" method="POST" action="?step=1">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <h3 class="fw-bold mb-4">Course Basic Information</h3>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Course Title</label>
                        <input type="text" class="form-control form-control-lg" name="title" placeholder="e.g. Complete Web Development Bootcamp" required>
                        <div class="form-text">Keep it catchy and descriptive. Max 100 characters.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Short Description</label>
                        <textarea class="form-control" name="short_description" rows="2" placeholder="Describe your course in one or two sentences." required></textarea>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Category</label>
                            <select class="form-select" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['category_id']; ?>"><?php echo sanitize($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Level</label>
                            <select class="form-select" name="level">
                                <option value="beginner">Beginner</option>
                                <option value="intermediate">Intermediate</option>
                                <option value="advanced">Advanced</option>
                                <option value="all">All Levels</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary px-5 py-2">Continue to Curriculum &raquo;</button>
                    </div>
                </form>

                <?php elseif ($step === 2): ?>
                <!-- Step 2: Curriculum Builder (Functional) -->
                <div id="curriculum-builder">
                    <h3 class="fw-bold mb-4">Curriculum Builder</h3>
                    <p class="text-muted mb-4">Add sections and lessons to your course. All changes are saved automatically.</p>
                    
                    <div id="curriculum-list" class="mb-4">
                        <!-- Rendered by JS -->
                    </div>

                    <div class="mb-4">
                        <div class="input-group">
                            <input type="text" id="new-section-title" class="form-control" placeholder="New Section Title (e.g. Getting Started)">
                            <button class="btn btn-outline-primary" onclick="addSection()">
                                <i class="fas fa-folder-plus me-2"></i>Add New Section
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-5">
                        <a href="?step=1&id=<?php echo $courseId; ?>" class="btn btn-link text-decoration-none text-muted">&laquo; Go Back</a>
                        <a href="?step=3&id=<?php echo $courseId; ?>" class="btn btn-primary px-5 py-2">Continue to Settings &raquo;</a>
                    </div>
                </div>

                <!-- Lesson Modal -->
                <div class="modal fade" id="lessonModal" tabindex="-1">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header">
                                <h5 class="modal-title fw-bold" id="lessonModalLabel">Edit Lesson</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <input type="hidden" id="modal-lesson-id">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Lesson Title</label>
                                    <input type="text" id="modal-lesson-title" class="form-control">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Video Lesson</label>
                                    <div class="upload-area border rounded p-4 text-center bg-light mb-2">
                                        <div id="upload-status">
                                            <i class="fas fa-cloud-upload-alt fs-1 text-muted mb-2"></i>
                                            <p class="mb-0">Drag and drop or click to upload video</p>
                                        </div>
                                        <div id="upload-progress" class="progress mt-3 d-none" style="height: 10px;">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                                        </div>
                                        <input type="file" id="video-input" class="d-none" accept="video/mp4,video/webm">
                                        <button class="btn btn-sm btn-primary mt-3" onclick="document.getElementById('video-input').click()">Select Video File</button>
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-link"></i></span>
                                        <input type="text" id="modal-video-url" class="form-control" placeholder="Or paste video URL">
                                    </div>
                                    <div class="form-text mt-2">Recommended resolution: 1080p. Max size: 500MB.</div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Duration (seconds)</label>
                                        <input type="number" id="modal-duration" class="form-control" placeholder="e.g. 300">
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer border-0">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary px-4" onclick="saveLesson()">Save Changes</button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php elseif ($step === 3): ?>
                <!-- Step 3: Settings (Pricing & Thumbnail) -->
                <form id="step3-form" method="POST" action="?step=3">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <h3 class="fw-bold mb-4">Pricing & Media</h3>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Course Price (USD)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" class="form-control" name="price" placeholder="0.00 (Free)">
                            </div>
                            <div class="form-text">Set to 0 if the course is free.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Language</label>
                            <input type="text" class="form-control" name="language" value="English">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Course Thumbnail</label>
                        <div class="upload-area border rounded p-4 text-center bg-light mb-3">
                            <div id="thumb-status">
                                <i class="fas fa-image fs-1 text-muted mb-2"></i>
                                <p class="mb-0">Upload a high-quality course image</p>
                            </div>
                            <div id="thumb-progress" class="progress mt-3 d-none" style="height: 10px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: 0%"></div>
                            </div>
                            <input type="file" id="thumb-input" class="d-none" accept="image/jpeg,image/png">
                            <button type="button" class="btn btn-sm btn-outline-primary mt-3" onclick="document.getElementById('thumb-input').click()">Select Image</button>
                        </div>
                        <input type="hidden" name="thumbnail" id="thumbnail-url">
                        <div class="form-text">Supported: JPG, PNG. Max 5MB. Recommended: 800x450px.</div>
                    </div>

                    <div class="d-flex justify-content-between mt-5">
                        <a href="?step=2&id=<?php echo $courseId; ?>" class="btn btn-link text-decoration-none text-muted">&laquo; Go Back</a>
                        <button type="submit" class="btn btn-primary px-5 py-2">Review & Publish &raquo;</button>
                    </div>
                </form>

                <?php elseif ($step === 4): ?>
                <!-- Step 4: Final Review -->
                <div class="text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-paper-plane text-primary" style="font-size: 5rem;"></i>
                    </div>
                    <h2 class="fw-bold">Ready to Publish?</h2>
                    <p class="text-muted px-lg-5 mb-5">Your course is almost ready! Once you submit, it will be sent to our moderation team for a quick review before becoming visible to thousands of students.</p>
                    
                    <div class="alert alert-info py-3 px-4 mb-5 mx-auto" style="max-width: 600px;">
                        <div class="d-flex align-items-center text-start">
                            <i class="fas fa-info-circle fs-3 me-3"></i>
                            <div>
                                <strong>Platform Commission:</strong> We take a 20% fee from each sale to maintain the platform and bring you more students.
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-3">
                        <a href="?step=3&id=<?php echo $courseId; ?>" class="btn btn-outline-secondary px-4">Wait, go back</a>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="submit_for_review" value="1">
                            <button type="submit" class="btn btn-primary btn-lg px-5 shadow">Submit for Review</button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.wizard-progress .step { text-align: center; flex: 1; position: relative; z-index: 1; }
.wizard-progress .step-icon { width: 35px; height: 35px; background: #e9ecef; border-radius: 50%; line-height: 35px; margin: 0 auto 10px; font-weight: bold; color: #6c757d; transition: all 0.3s; }
.wizard-progress .step-text { font-size: 0.85rem; color: #6c757d; font-weight: 500; }
.wizard-progress .step.active .step-icon { background: var(--bs-primary); color: white; box-shadow: 0 0 0 5px rgba(13, 110, 253, 0.15); }
.wizard-progress .step.active .step-text { color: var(--bs-primary); font-weight: bold; }
.border-dashed { border-style: dashed !important; border-width: 2px !important; }
</style>

<script>
const courseId = <?php echo $courseId; ?>;
const csrfToken = '<?php echo generateCSRFToken(); ?>';
let currentCurriculum = [];

// Step 2 functions
if (document.getElementById('curriculum-builder')) {
    loadCurriculum();

    // Video Upload Logic
    const videoInput = document.getElementById('video-input');
    videoInput.addEventListener('change', function(e) {
        if (e.target.files.length > 0) {
            uploadFile(e.target.files[0], 'video', (res) => {
                document.getElementById('modal-video-url').value = res.url;
                // Auto-detect duration if possible or set a placeholder
                document.getElementById('modal-duration').value = 300; 
            }, 'upload-progress', 'upload-status');
        }
    });
}

// Step 3 functions
if (document.getElementById('thumb-input')) {
    const thumbInput = document.getElementById('thumb-input');
    thumbInput.addEventListener('change', function(e) {
        if (e.target.files.length > 0) {
            uploadFile(e.target.files[0], 'course', (res) => {
                document.getElementById('thumbnail-url').value = res.url;
                document.getElementById('thumb-status').innerHTML = `<img src="${res.url}" class="img-fluid rounded shadow-sm" style="max-height: 150px;">`;
            }, 'thumb-progress', 'thumb-status');
        }
    });
}

function uploadFile(file, type, callback, progressId, statusId) {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('type', type);
    formData.append('csrf_token', csrfToken);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', '<?php echo url('instructor/ajax-upload.php'); ?>', true);

    const progress = document.getElementById(progressId);
    const progressBar = progress.querySelector('.progress-bar');
    const status = document.getElementById(statusId);

    progress.classList.remove('d-none');
    
    xhr.upload.onprogress = function(e) {
        if (e.lengthComputable) {
            const percent = (e.loaded / e.total) * 100;
            progressBar.style.width = percent + '%';
        }
    };

    xhr.onload = function() {
        if (xhr.status === 200) {
            const res = JSON.parse(xhr.responseText);
            if (res.success) {
                callback(res);
                progress.classList.add('d-none');
            } else {
                alert('Upload error: ' + res.error);
                progress.classList.add('d-none');
            }
        } else {
            alert('Upload failed with status ' + xhr.status);
            progress.classList.add('d-none');
        }
    };

    xhr.send(formData);
}

function loadCurriculum() {
    fetch('?step=2&ajax=1&id=' + courseId, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=get_curriculum&course_id=${courseId}&csrf_token=${csrfToken}`
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            currentCurriculum = res.data;
            renderCurriculum();
        }
    });
}

function renderCurriculum() {
    const list = document.getElementById('curriculum-list');
    list.innerHTML = '';

    currentCurriculum.forEach(section => {
        const sectionEl = document.createElement('div');
        sectionEl.className = 'section-item card mb-3 bg-light border-0';
        sectionEl.innerHTML = `
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">${sanitize(section.title)}</h5>
                    <div>
                        <button class="btn btn-sm btn-outline-primary" onclick="addLesson(${section.section_id})"><i class="fas fa-plus me-1"></i>Add Lesson</button>
                        <button class="btn btn-sm btn-link text-danger" onclick="deleteSection(${section.section_id})"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
                <div class="lessons-list mt-3" id="lessons-for-section-${section.section_id}">
                    ${section.lessons.map(lesson => `
                        <div class="lesson-item bg-white p-2 rounded border mb-2 d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-play-circle text-primary me-2"></i>${sanitize(lesson.title)}</span>
                            <div>
                                <button class="btn btn-sm btn-link" onclick="editLesson(${lesson.lesson_id})"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-sm btn-link text-danger" onclick="deleteLesson(${lesson.lesson_id})"><i class="fas fa-times"></i></button>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;
        list.appendChild(sectionEl);
    });
}

function addSection() {
    const titleInp = document.getElementById('new-section-title');
    const title = titleInp.value.trim();
    if (!title) return;

    fetch('?step=2&ajax=1&id=' + courseId, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=add_section&course_id=${courseId}&csrf_token=${csrfToken}&title=${encodeURIComponent(title)}`
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            titleInp.value = '';
            loadCurriculum();
        }
    });
}

function deleteSection(id) {
    if (!confirm('Are you sure? This will delete all lessons in this section.')) return;
    fetch('?step=2&ajax=1&id=' + courseId, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete_section&course_id=${courseId}&csrf_token=${csrfToken}&section_id=${id}`
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) loadCurriculum();
    });
}

function addLesson(sectionId) {
    const title = prompt('Enter lesson title:');
    if (!title) return;

    fetch('?step=2&ajax=1&id=' + courseId, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=add_lesson&course_id=${courseId}&csrf_token=${csrfToken}&section_id=${sectionId}&title=${encodeURIComponent(title)}`
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) loadCurriculum();
    });
}

function editLesson(id) {
    let lesson = null;
    currentCurriculum.forEach(s => {
        const found = s.lessons.find(l => l.lesson_id == id);
        if (found) lesson = found;
    });

    if (lesson) {
        document.getElementById('modal-lesson-id').value = lesson.lesson_id;
        document.getElementById('modal-lesson-title').value = lesson.title;
        document.getElementById('modal-video-url').value = lesson.video_url || '';
        document.getElementById('modal-duration').value = lesson.video_duration || 300;
        
        const modal = new bootstrap.Modal(document.getElementById('lessonModal'));
        modal.show();
    }
}

function saveLesson() {
    const id = document.getElementById('modal-lesson-id').value;
    const title = document.getElementById('modal-lesson-title').value;
    const url = document.getElementById('modal-video-url').value;
    const dur = document.getElementById('modal-duration').value;

    fetch('?step=2&ajax=1&id=' + courseId, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=update_lesson&course_id=${courseId}&csrf_token=${csrfToken}&lesson_id=${id}&title=${encodeURIComponent(title)}&video_url=${encodeURIComponent(url)}&duration=${dur}`
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            bootstrap.Modal.getInstance(document.getElementById('lessonModal')).hide();
            loadCurriculum();
        }
    });
}

function deleteLesson(id) {
    if (!confirm('Delete this lesson?')) return;
    fetch('?step=2&ajax=1&id=' + courseId, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete_lesson&course_id=${courseId}&csrf_token=${csrfToken}&lesson_id=${id}`
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) loadCurriculum();
    });
}

function sanitize(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
