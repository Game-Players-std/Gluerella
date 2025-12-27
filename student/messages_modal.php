
<!-- New Message Modal -->
<div class="modal fade" id="newMessageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Message</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($instructors)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-exclamation-circle text-muted fs-1 mb-3"></i>
                        <p class="mb-0">You are not enrolled in any course to conversate with your instructor.</p>
                        <a href="<?php echo url('courses/browse.php'); ?>" class="btn btn-outline-primary mt-3">Browse Courses</a>
                    </div>
                <?php else: ?>
                    <form action="<?php echo url('student/messages.php'); ?>" method="GET">
                        <div class="mb-3">
                            <label class="form-label">Select Instructor</label>
                            <select name="instructor_id" class="form-select" required>
                                <option value="">Choose an instructor...</option>
                                <?php foreach ($instructors as $inst): ?>
                                    <option value="<?php echo $inst['user_id']; ?>">
                                        <?php echo sanitize($inst['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">Start Conversation</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
