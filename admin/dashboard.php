<?php

$pageTitle = "Dashboard";

$basePath = "../";

require "../config/db.php";

require "../includes/auth.php";
require_login();

?>

<?php require "../includes/header.php"; ?>

<?php require "../includes/sidebar.php"; ?>


<div class="main-wrapper">

    <nav class="top-navbar">

        <div>

            <h1 class="page-title">
                Dashboard
            </h1>

            <div class="page-subtitle">
                Airline Operations Overview
            </div>

        </div>


        <div class="user-area">

            <div class="user-avatar">
                RH
            </div>

            <div>

                <div class="user-name">
                    Rahaf Al-Hanafi
                </div>

                <span class="user-role">
                    Administrator
                </span>

            </div>

        </div>

    </nav>


    <main class="content">


        <!-- Welcome -->

        <div class="welcome-card">

            <h2>
                Good Morning, Rahaf ✈️
            </h2>

            <p>
                Welcome back to your airline operations dashboard.
                Here is today's system overview.
            </p>

        </div>


        <!-- Statistics -->

        <div class="row g-4 mb-4">


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-airplane"></i>

                    </div>

                    <div class="stat-title">
                        Total Aircraft
                    </div>

                    <div class="stat-number">
                        6
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-calendar-event"></i>

                    </div>

                    <div class="stat-title">
                        Total Flights
                    </div>

                    <div class="stat-number">
                        6
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-tools"></i>

                    </div>

                    <div class="stat-title">
                        Maintenance Issues
                    </div>

                    <div class="stat-number">
                        5
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-people"></i>

                    </div>

                    <div class="stat-title">
                        System Users
                    </div>

                    <div class="stat-number">
                        3
                    </div>

                </div>

            </div>


        </div>


        <!-- Upcoming Flights -->

        <div class="section-card">

            <div class="section-header">

                <h2 class="section-title">
                    Upcoming Flights
                </h2>

                <a href="../flights/index.php"
                   class="btn btn-gold btn-sm">

                    View All

                </a>

            </div>


            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>

                            <th>
                                Flight
                            </th>

                            <th>
                                Aircraft
                            </th>

                            <th>
                                From
                            </th>

                            <th>
                                To
                            </th>

                            <th>
                                Departure
                            </th>

                            <th>
                                Status
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <tr>

                            <td>
                                <strong>AV101</strong>
                            </td>

                            <td>
                                JY-AVA
                            </td>

                            <td>
                                AMM
                            </td>

                            <td>
                                DXB
                            </td>

                            <td>
                                08:30
                            </td>

                            <td>

                                <span class="status-badge status-active">
                                    Scheduled
                                </span>

                            </td>

                        </tr>


                        <tr>

                            <td>
                                <strong>AV205</strong>
                            </td>

                            <td>
                                JY-AVB
                            </td>

                            <td>
                                AMM
                            </td>

                            <td>
                                CAI
                            </td>

                            <td>
                                11:15
                            </td>

                            <td>

                                <span class="status-badge status-warning">
                                    Delayed
                                </span>

                            </td>

                        </tr>


                        <tr>

                            <td>
                                <strong>AV310</strong>
                            </td>

                            <td>
                                JY-AVD
                            </td>

                            <td>
                                AMM
                            </td>

                            <td>
                                IST
                            </td>

                            <td>
                                14:20
                            </td>

                            <td>

                                <span class="status-badge status-active">
                                    Scheduled
                                </span>

                            </td>

                        </tr>


                    </tbody>

                </table>

            </div>

        </div>


    </main>


    <?php require "../includes/footer.php"; ?>

</div>