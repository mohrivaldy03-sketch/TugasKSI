@echo off
title Web Demo - Lapor Lingkungan
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0demo-start.ps1"
