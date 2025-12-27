    </main>
    
    <!-- Footer -->
    <footer class="bg-dark text-light mt-5 py-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="fas fa-graduation-cap me-2"></i><?php echo getSetting('site_name', APP_NAME); ?></h5>
                    <p class="text-muted"><?php echo getSetting('site_description', 'Empowering learners worldwide with quality education from expert instructors.'); ?></p>
                    <div class="social-links mt-3">
                        <a href="<?php echo getSetting('social_facebook', '#'); ?>" class="text-light me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="<?php echo getSetting('social_twitter', '#'); ?>" class="text-light me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="<?php echo getSetting('social_linkedin', '#'); ?>" class="text-light me-3"><i class="fab fa-linkedin fa-lg"></i></a>
                        <a href="<?php echo getSetting('social_instagram', '#'); ?>" class="text-light me-3"><i class="fab fa-instagram fa-lg"></i></a>
                    </div>
                </div>
                
                <div class="col-md-2 mb-4">
                    <h6 class="fw-bold mb-3">Platform</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo url('courses/browse.php'); ?>" class="text-muted text-decoration-none">Browse Courses</a></li>
                        <li><a href="<?php echo url('about.php'); ?>" class="text-muted text-decoration-none">About Us</a></li>
                        <li><a href="<?php echo url('contact.php'); ?>" class="text-muted text-decoration-none">Contact</a></li>
                        <li><a href="<?php echo url('blog.php'); ?>" class="text-muted text-decoration-none">Blog</a></li>
                    </ul>
                </div>
                
                <div class="col-md-2 mb-4">
                    <h6 class="fw-bold mb-3">Community</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo url('become-instructor.php'); ?>" class="text-muted text-decoration-none">Teach on Platform</a></li>
                        <li><a href="<?php echo url('help.php'); ?>" class="text-muted text-decoration-none">Help Center</a></li>
                        <li><a href="<?php echo url('faq.php'); ?>" class="text-muted text-decoration-none">FAQ</a></li>
                        <li><a href="<?php echo url('support.php'); ?>" class="text-muted text-decoration-none">Support</a></li>
                    </ul>
                </div>
                
                <div class="col-md-2 mb-4">
                    <h6 class="fw-bold mb-3">Legal</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo url('terms.php'); ?>" class="text-muted text-decoration-none">Terms of Service</a></li>
                        <li><a href="<?php echo url('privacy.php'); ?>" class="text-muted text-decoration-none">Privacy Policy</a></li>
                        <li><a href="<?php echo url('cookies.php'); ?>" class="text-muted text-decoration-none">Cookie Policy</a></li>
                    </ul>
                </div>
                
                <div class="col-md-2 mb-4">
                    <h6 class="fw-bold mb-3">Language</h6>
                    <select class="form-select form-select-sm bg-dark text-light border-secondary">
                        <option>English</option>
                        <option>Español</option>
                        <option>Français</option>
                        <option>Deutsch</option>
                    </select>
                </div>
            </div>
            
            <hr class="border-secondary my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <img src="<?php echo url('assets/images/payment-methods.png'); ?>" alt="Payment Methods" class="img-fluid" style="max-height: 30px;" onerror="this.style.display='none'">
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="<?php echo url('assets/js/main.js'); ?>"></script>
    
    <?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
