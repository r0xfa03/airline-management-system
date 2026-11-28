<aside class="sidebar">

    <div class="sidebar-brand">

        <div class="logo-icon">
            <i class="bi bi-airplane"></i>
        </div>

        <div>
            <div class="logo-text">
                AIRVAULT
            </div>

            <span class="logo-subtitle">
                AIRLINE SYSTEM
            </span>
        </div>

    </div>


    <div class="sidebar-menu">

        <div class="menu-title">
            Main
        </div>

        <a href="<?php echo $basePath; ?>admin/dashboard.php"
           class="sidebar-link active">

            <i class="bi bi-grid-1x2-fill"></i>

            Dashboard

        </a>


        <div class="menu-title">
            Operations
        </div>

        <a href="<?php echo $basePath; ?>aircraft/index.php"
           class="sidebar-link">

            <i class="bi bi-airplane-engines"></i>

            Aircraft

        </a>


        <a href="<?php echo $basePath; ?>flights/index.php"
           class="sidebar-link">

            <i class="bi bi-calendar3"></i>

            Flights

        </a>


        <div class="menu-title">
            Maintenance
        </div>

        <a href="<?php echo $basePath; ?>maintenance/index.php"
           class="sidebar-link">

            <i class="bi bi-tools"></i>

            Maintenance

        </a>


        <div class="menu-title">
            Administration
        </div>

        <a href="<?php echo $basePath; ?>admin/users.php"
           class="sidebar-link">

            <i class="bi bi-people"></i>

            Users

        </a>


        <a href="<?php echo $basePath; ?>logout.php"
           class="sidebar-link">

            <i class="bi bi-box-arrow-right"></i>

            Logout

        </a>

    </div>

</aside>