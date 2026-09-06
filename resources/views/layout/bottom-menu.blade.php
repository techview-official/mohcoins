    <nav class="bottom-nav">
        <div class="nav-content">
            <a href="/" class="nav-item {{ Request::is('/') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-home"></i></div>
                <span>Home</span>
            </a>

            <a href="/tasks" class="nav-item {{ Request::is('tasks*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-tasks"></i></div>
                <span>tasks</span>
            </a>

            <a href="/withdraw" class="nav-item center-item">
                <div class="center-btn"><i class="fas fa-money-bill-transfer"></i>
                </div>
                <span>Withdraw</span>
            </a>

            <a href="/history" class="nav-item {{ Request::is('history*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-history"></i></div>
                <span>History</span>
            </a>
            
            <a href="/setting" class="nav-item {{ Request::is('setting*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-cog"></i></div>
                <span>Setting</span>
            </a>


        </div>
    </nav>
</body>
</html>
