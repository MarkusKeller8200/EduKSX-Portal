@echo off
rem EduKSX-Portal sichern und zurueckspielen. Startet portal-sichern.sh mit Git Bash.
setlocal EnableDelayedExpansion
set "GITBASH=%ProgramFiles%\Git\bin\bash.exe"
if not exist "%GITBASH%" set "GITBASH=%LocalAppData%\Programs\Git\bin\bash.exe"
if not exist "%GITBASH%" echo Git fuer Windows fehlt: https://git-scm.com/download/win & pause & exit /b 1
rem Eine Zeile: Das Skript aktualisiert beim Holen auch diese Datei
"%GITBASH%" "%~dp0portal-sichern.sh" %* & set "ENDE=!errorlevel!" & pause & exit /b !ENDE!
