@echo off
title Stop Web Demo - Lapor Lingkungan
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0demo-stop.ps1"
