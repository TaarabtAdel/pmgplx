@echo off
chcp 65001 > nul
title Chạy Server và Mở Trình Duyệt

echo [1/3] Đang cập nhật code từ Git (git pull)...
git pull

echo [2/3] Đang khởi chạy PHP Server tại 192.168.1.5:8080...
start "" php -S 192.168.1.5:8080 -t public

echo [3/3] Chờ 3 giây và mở trình duyệt...
timeout /t 3 /nobreak > nul
start http://192.168.1.5:8080

echo Hoàn tất! PHP Server đang chạy.