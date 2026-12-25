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
function linkMethodToAccount(methodId, accountId) {
    const mEl = document.getElementById(methodId);
    const aEl = document.getElementById(accountId);
    if (!mEl || !aEl) return;
    const sync = () => {
        const pm = mEl.value;
        let best = -1;
        for (let i = 0; i < aEl.options.length; i++) {
            const opt = aEl.options[i];
            if (opt.dataset.type === pm) {
                if (opt.dataset.default === '1') { best = i; break; }
                if (best === -1) best = i;
            }
        }
        if (best !== -1) aEl.selectedIndex = best;
    };
    mEl.addEventListener('change', sync);
    sync();
}
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(() => {});
}
</script>
</body>
</html>
