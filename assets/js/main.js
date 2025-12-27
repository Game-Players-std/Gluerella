/**
 * Main JavaScript for Global Learning Platform
 */

// AJAX Helper
async function fetchAPI(url, options = {}) {
    try {
        const response = await fetch(url, {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// Quiz Submission
async function submitQuiz(quizId, formData) {
    const submitBtn = document.getElementById('submit-quiz-btn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
    }

    try {
        const response = await fetch(BASE_URL + '/student/quiz-submit.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(formData)
        });

        const result = await response.json();

        if (result.success) {
            showQuizResults(result);
        } else {
            alert('Error submitting quiz: ' + result.message);
        }
    } catch (error) {
        alert('Error submitting quiz. Please try again.');
        console.error(error);
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Submit Quiz';
        }
    }
}

// Show Quiz Results
function showQuizResults(result) {
    const resultsHTML = `
        <div class="quiz-results alert ${result.passed ? 'alert-success' : 'alert-warning'}">
            <h4><i class="fas ${result.passed ? 'fa-check-circle' : 'fa-exclamation-triangle'} me-2"></i>
                ${result.passed ? 'Congratulations!' : 'Keep Trying!'}
            </h4>
            <p class="mb-2">Your Score: <strong>${result.score}%</strong></p>
            <p class="mb-2">Points: ${result.points_earned} / ${result.total_points}</p>
            <p class="mb-0">${result.passed ? 'You passed the quiz!' : 'You need ' + result.passing_score + '% to pass.'}</p>
            ${!result.passed && result.attempts_left ? `<p class="mt-2 mb-0">Attempts remaining: ${result.attempts_left}</p>` : ''}
        </div>
    `;

    const quizContainer = document.querySelector('.quiz-container');
    if (quizContainer) {
        quizContainer.innerHTML = resultsHTML;

        if (result.passed) {
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        }
    }
}

// Mark Lesson Complete
async function markLessonComplete(lessonId, courseId) {
    const completeBtn = document.getElementById('mark-complete-btn');
    if (completeBtn) {
        completeBtn.disabled = true;
        completeBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
    }

    try {
        const formData = new FormData();
        formData.append('lesson_id', lessonId);
        formData.append('course_id', courseId);

        const response = await fetch(BASE_URL + '/student/mark-complete.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.statusText);
        }

        const result = await response.json();

        if (result.success) {
            // Update UI
            if (completeBtn) {
                completeBtn.innerHTML = '<i class="fas fa-check me-2"></i>Completed';
                completeBtn.classList.remove('btn-primary');
                completeBtn.classList.add('btn-success');
                // keep disabled
            }

            // Update progress bar
            if (result.progress) {
                updateProgressBar(result.progress);
            }

            // Check for certificate
            if (result.certificate_code) {
                if (confirm('Congratulations! You have completed the course and earned a certificate! Would you like to view it now?')) {
                    window.location.href = BASE_URL + '/certificates/download.php?code=' + result.certificate_code;
                } else {
                    window.location.reload();
                }
            } else if (result.completed) {
                window.location.reload();
            }
        } else {
            alert('Failed to mark lesson as complete: ' + (result.message || 'Unknown error'));
            if (completeBtn) {
                completeBtn.disabled = false;
                completeBtn.innerHTML = '<i class="fas fa-check me-2"></i>Mark as Complete';
            }
        }
    } catch (error) {
        console.error('Error marking lesson complete:', error);
        alert('An error occurred. Please try again. (' + error.message + ')');
        if (completeBtn) {
            completeBtn.disabled = false;
            completeBtn.innerHTML = '<i class="fas fa-check me-2"></i>Mark as Complete';
        }
    }
}

// Update Progress Bar
function updateProgressBar(progress) {
    const progressBar = document.querySelector('.progress-bar-custom');
    if (progressBar) {
        progressBar.style.width = progress + '%';
        progressBar.setAttribute('aria-valuenow', progress);

        const progressText = document.querySelector('.progress-text');
        if (progressText) {
            progressText.textContent = Math.round(progress) + '% Complete';
        }
    }
}

// Dynamic Quiz Question Addition (Instructor)
let questionCount = 0;

function addQuizQuestion() {
    questionCount++;
    const questionsContainer = document.getElementById('quiz-questions');

    const questionHTML = `
        <div class="card mb-3 question-block" id="question-${questionCount}">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">Question ${questionCount}</h6>
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeQuestion(${questionCount})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Question Text</label>
                    <textarea class="form-control" name="questions[${questionCount}][text]" rows="2" required></textarea>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Question Type</label>
                    <select class="form-select" name="questions[${questionCount}][type]" onchange="updateAnswerFields(${questionCount}, this.value)">
                        <option value="multiple_choice">Multiple Choice</option>
                        <option value="true_false">True/False</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Points</label>
                    <input type="number" class="form-control" name="questions[${questionCount}][points]" value="1" min="1">
                </div>
                
                <div id="answers-${questionCount}">
                    <label class="form-label">Answer Options</label>
                    <div class="answer-option mb-2">
                        <div class="input-group">
                            <div class="input-group-text">
                                <input type="radio" name="questions[${questionCount}][correct]" value="0" required>
                            </div>
                            <input type="text" class="form-control" name="questions[${questionCount}][answers][]" placeholder="Answer option" required>
                        </div>
                    </div>
                    <div class="answer-option mb-2">
                        <div class="input-group">
                            <div class="input-group-text">
                                <input type="radio" name="questions[${questionCount}][correct]" value="1">
                            </div>
                            <input type="text" class="form-control" name="questions[${questionCount}][answers][]" placeholder="Answer option" required>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addAnswerOption(${questionCount})">
                        <i class="fas fa-plus me-1"></i>Add Option
                    </button>
                </div>
            </div>
        </div>
    `;

    questionsContainer.insertAdjacentHTML('beforeend', questionHTML);
}

function removeQuestion(questionId) {
    const questionBlock = document.getElementById(`question-${questionId}`);
    if (questionBlock) {
        questionBlock.remove();
    }
}

function addAnswerOption(questionId) {
    const answersContainer = document.getElementById(`answers-${questionId}`);
    const optionCount = answersContainer.querySelectorAll('.answer-option').length;

    const optionHTML = `
        <div class="answer-option mb-2">
            <div class="input-group">
                <div class="input-group-text">
                    <input type="radio" name="questions[${questionId}][correct]" value="${optionCount}">
                </div>
                <input type="text" class="form-control" name="questions[${questionId}][answers][]" placeholder="Answer option" required>
                <button type="button" class="btn btn-outline-danger" onclick="this.closest('.answer-option').remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    `;

    const addButton = answersContainer.querySelector('button');
    addButton.insertAdjacentHTML('beforebegin', optionHTML);
}

// Search with debounce
let searchTimeout;
function searchCourses(query) {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        window.location.href = BASE_URL + `/courses/browse.php?q=${encodeURIComponent(query)}`;
    }, 500);
}

// Star Rating Display
function displayStars(rating, maxStars = 5) {
    let stars = '';
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;

    for (let i = 0; i < fullStars; i++) {
        stars += '<i class="fas fa-star"></i>';
    }

    if (hasHalfStar) {
        stars += '<i class="fas fa-star-half-alt"></i>';
    }

    const emptyStars = maxStars - fullStars - (hasHalfStar ? 1 : 0);
    for (let i = 0; i < emptyStars; i++) {
        stars += '<i class="far fa-star"></i>';
    }

    return stars;
}

// Video Progress Tracking
let videoProgressInterval;

function trackVideoProgress(videoElement, lessonId, courseId) {
    videoElement.addEventListener('play', () => {
        videoProgressInterval = setInterval(() => {
            const watchTime = Math.floor(videoElement.currentTime);
            saveVideoProgress(lessonId, courseId, watchTime);
        }, 10000); // Save every 10 seconds
    });

    videoElement.addEventListener('pause', () => {
        clearInterval(videoProgressInterval);
    });

    videoElement.addEventListener('ended', () => {
        clearInterval(videoProgressInterval);
        markLessonComplete(lessonId, courseId);
    });
}

async function saveVideoProgress(lessonId, courseId, watchTime) {
    try {
        const formData = new FormData();
        formData.append('lesson_id', lessonId);
        formData.append('course_id', courseId);
        formData.append('watch_time', watchTime);

        await fetch(BASE_URL + '/student/save-progress.php', {
            method: 'POST',
            body: formData
        });
    } catch (error) {
        console.error('Error saving progress:', error);
    }
}

// Form Validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;

    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('is-invalid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
        }
    });

    return isValid;
}

// Initialize tooltips and popovers (Bootstrap)
document.addEventListener('DOMContentLoaded', () => {
    // Initialize Bootstrap tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));

    // Initialize Bootstrap popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(el => new bootstrap.Popover(el));

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

// Smooth scroll to anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href !== '#' && href !== '#!') {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
    });
});

// Password Visibility Toggle
function togglePassword(inputId, icon) {
    const input = document.getElementById(inputId);
    if (!input) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
