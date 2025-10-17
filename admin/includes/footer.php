        </main>
        
        <footer class="page-footer">
            <div class="container">
                <div class="footer-content">
                    <div class="footer-copyright">
                        &copy; <?php echo date('Y'); ?> Expert Educational Consultancy. All rights reserved.
                    </div>
                    <div class="footer-links">
                        <a href="#">Help</a>
                        <a href="#">Documentation</a>
                        <a href="#">Support</a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
    
    <!-- Toast Notifications -->
    <div id="toast-container" class="toast-container"></div>
    
    <!-- Scripts -->
    <script src="../assets/js/admin.js"></script>
    
    <!-- Initialize TinyMCE -->
    <script>
        tinymce.init({
            selector: '.wysiwyg-editor',
            plugins: 'advlist autolink lists link image charmap print preview anchor',
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help',
            menubar: false,
            statusbar: false,
            height: 300,
            content_style: 'body { font-family: "Inter", sans-serif; font-size: 14px; }',
            branding: false
        });
        
        // Toggle sidebar
        document.getElementById('sidebar-toggle').addEventListener('click', function() {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebar-collapsed', document.body.classList.contains('sidebar-collapsed'));
        });
        
        // Check for saved sidebar state
        if (localStorage.getItem('sidebar-collapsed') === 'true') {
            document.body.classList.add('sidebar-collapsed');
        }
        
        // Initialize dropdowns
        document.querySelectorAll('.dropdown').forEach(dropdown => {
            const toggle = dropdown.querySelector('.btn');
            const menu = dropdown.querySelector('.dropdown-menu');
            
            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                document.querySelectorAll('.dropdown-menu.show').forEach(m => {
                    if (m !== menu) m.classList.remove('show');
                });
                menu.classList.toggle('show');
            });
        });
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                menu.classList.remove('show');
            });
        });
        
        // Show toast messages
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <div class="toast-icon">
                    ${type === 'success' ? '<i class="fas fa-check-circle"></i>' : ''}
                    ${type === 'error' ? '<i class="fas fa-exclamation-circle"></i>' : ''}
                    ${type === 'warning' ? '<i class="fas fa-exclamation-triangle"></i>' : ''}
                    ${type === 'info' ? '<i class="fas fa-info-circle"></i>' : ''}
                </div>
                <div class="toast-message">${message}</div>
                <button class="toast-close">&times;</button>
            `;
            
            const container = document.getElementById('toast-container');
            container.appendChild(toast);
            
            // Auto remove toast after 5 seconds
            setTimeout(() => {
                toast.classList.add('hide');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
            
            // Close button
            toast.querySelector('.toast-close').addEventListener('click', () => {
                toast.classList.add('hide');
                setTimeout(() => toast.remove(), 300);
            });
        }
        
        // Show any flash messages
        <?php if (isset($_SESSION['flash_message'])): ?>
            showToast('<?php echo addslashes($_SESSION['flash_message']['text']); ?>', '<?php echo $_SESSION['flash_message']['type'] ?? 'success'; ?>');
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>
    </script>
</body>
</html>
