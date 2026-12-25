        </main>
    </div>
</div>

<!-- Mobile Bottom Navigation -->
<nav class="mobile-bottom-nav">
    <a href="index.php" class="mobile-nav-item <?= $currentPage === 'index.php' ? 'active' : '' ?>">
        <span class="ico">📊</span><span>Home</span>
    </a>
    <a href="pos.php" class="mobile-nav-item <?= $currentPage === 'pos.php' ? 'active' : '' ?>">
        <span class="ico">🧾</span><span>POS</span>
    </a>
    <a href="expenses.php" class="mobile-nav-item <?= $currentPage === 'expenses.php' ? 'active' : '' ?>">
        <span class="ico">💸</span><span>Kharcha</span>
    </a>
    <a href="suppliers.php" class="mobile-nav-item <?= $currentPage === 'suppliers.php' ? 'active' : '' ?>">
        <span class="ico">🚚</span><span>Supplier</span>
    </a>
    <a href="reports.php" class="mobile-nav-item <?= $currentPage === 'reports.php' ? 'active' : '' ?>">
        <span class="ico">📈</span><span>Reports</span>
    </a>
</nav>

<script>
function toggleSidebar(open) {
    document.getElementById('sidebar').classList.toggle('open', open);
    document.getElementById('sidebarBackdrop').classList.toggle('open', open);
}
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(() => {});
}
</script>
</body>
</html>
