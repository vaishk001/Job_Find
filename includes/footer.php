</main>
    
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>CareerHub</h3>
                    <p>Connecting talent with opportunities worldwide. Our mission is to help you build the career you deserve, wherever you want to be.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h3>For Job Seekers</h3>
                    <ul class="footer-links">
                        <li><a href="/jobs.php">Browse Jobs</a></li>
                        <li><a href="/companies.php">Browse Companies</a></li>
                        <li><a href="/resources.php">Career Resources</a></li>
                        <li><a href="/resume-builder.php">Resume Builder</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>For Employers</h3>
                    <ul class="footer-links">
                        <li><a href="/employers/post-job.php">Post a Job</a></li>
                        <li><a href="/employers/pricing.php">Pricing</a></li>
                        <li><a href="/employers/resources.php">Recruiting Resources</a></li>
                        <li><a href="/employers/contact.php">Contact Sales</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="/help.php">Help Center</a></li>
                        <li><a href="/contact.php">Contact Us</a></li>
                        <li><a href="/privacy.php">Privacy Policy</a></li>
                        <li><a href="/terms.php">Terms of Service</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> CareerHub. All rights reserved. Connecting talent across borders.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="/assets/js/main.js"></script>
    
    <!-- Page-specific JS -->
    <?php if (isset($page_js)): ?>
    <script src="/assets/js/<?php echo $page_js; ?>"></script>
    <?php endif; ?>
    
    <!-- Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=GA_MEASUREMENT_ID"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'GA_MEASUREMENT_ID');
    </script>
</body>
</html>