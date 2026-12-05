# Mindzer Developer Assessment – Report

## Time log
| Date | Part | Time spent | Notes |
|---|---|---|---|
| 2026-12-05 | Part 1 | 2:20 PM | WSL, Docker Desktop, Magento install |

## Part 1: Set up the project

### What I did
- Installed WSL 2 with Ubuntu on Windows.
- Installed Docker Desktop (WSL 2 backend).
- Installing Magento Open Source 2.4.8 with markshust/docker-magento.

### Problems I hit and how I solved them
1. **Docker Desktop installer: "This app can't run on your PC"**
   - Cause: I downloaded the wrong installer for my processor.
   - How I found it: ran `uname -m` in Ubuntu, which showed `x86_64`.
   - Fix: downloaded the AMD64 version of Docker Desktop.
2. **`docker: command not found` in Ubuntu**
   - Cause: Docker Desktop was not connected to my Ubuntu WSL distro yet, and the terminal had been opened before Docker was installed.
   - Fix: restarted the PC, turned on Settings → Resources → WSL Integration → Ubuntu in Docker Desktop, then opened a new Ubuntu terminal.
3. **The setup tool's default command installs Mage-OS, not Magento**
   - The markshust/docker-magento README now uses `mageos 4.0.0` by default.
   - Decision: I used `community 2.4.8` instead, because the brief asks for Magento Open Source.

## Part 2: Gift Message Plus
(to do)

## Part 3: Slow category pages
(to do)

## Part 4: Frequently Bought Together
(to do)

## Part 5: Supplier API
(to do)
