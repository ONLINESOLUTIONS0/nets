@echo off
title NetMon Pro - Device Monitoring Scheduler
echo ========================================================
echo Starting NetMon Pro Background Scheduler...
echo This will automatically check device statuses every 2 mins
echo Keep this window open!
echo ========================================================
php artisan schedule:work
