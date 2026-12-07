        </main>

        <footer class="border-t border-white/10 bg-slate-950 mt-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-300">Cherith Express</span>
                    <span>&bull;</span>
                    <span>Rebledo's Corporation &bull; Toril, Babak, IGACOS</span>
                </div>
                <div class="text-slate-500">
                    Purified Water Refill &amp; COD Logistics System
                </div>
            </div>
        </footer>
    </div>
</div>

<script>
    function toggleMobileSidebar(forceState) {
        const sidebar = document.getElementById('leftSidebar');
        const backdrop = document.getElementById('mobileSidebarBackdrop');
        if (!sidebar || !backdrop) return;

        const isOpen = !sidebar.classList.contains('-translate-x-full');
        const nextOpen = typeof forceState === 'boolean' ? forceState : !isOpen;

        if (nextOpen) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    }

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>
</body>
</html>
