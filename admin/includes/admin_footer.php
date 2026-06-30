  </div><!-- /.content -->
</div><!-- /.main -->

<script>
document.addEventListener('submit', function(e) {
    if (e.target.tagName === 'FORM' && !e.target.hasAttribute('data-no-loading')) {
        const btn = e.target.querySelector('button[type="submit"]');
        if (btn) {
            // Check if it's a delete button to avoid confusing text
            if (btn.classList.contains('btn-danger')) {
                btn.innerHTML = 'Processing...';
            } else {
                btn.innerHTML = 'Saving <span style="display:inline-block; animation:spin 1s linear infinite;">↻</span>';
            }
            btn.style.opacity = '0.7';
            btn.style.pointerEvents = 'none';
            // Disable after a tiny delay so the form still submits the button's value if needed
            setTimeout(() => { btn.disabled = true; }, 10);
        }
    }
});
</script>
<style>
@keyframes spin { 100% { transform: rotate(360deg); } }
</style>

</body>
</html>
