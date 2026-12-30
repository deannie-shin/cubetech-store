</main>
<footer class="site-footer"><p>Demo admin area: simulated login, not suitable for production.</p></footer>
<script src="<?= asset('assets/js/menu.js', '../') ?>"></script>
<script src="../assets/js/tables.js?v=<?= filemtime(__DIR__ . '/../../assets/js/tables.js') ?>"></script>
<script>
// Show the chosen photo before saving.
document.getElementById('photo')?.addEventListener('change', event => {
    const input = event.target;
    const file = input.files[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
        alert('Choose a JPG, PNG or WEBP photo up to 5 MB.');
        input.value = '';
        document.getElementById('file-name').textContent = 'No new file chosen';
        return;
    }
    document.getElementById('preview').src = URL.createObjectURL(file);
    document.getElementById('file-name').textContent = 'Selected: ' + file.name;
});

// Ask before deleting.
document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!confirm(form.dataset.confirm)) event.preventDefault();
    });
});
</script>
</body>
</html>
