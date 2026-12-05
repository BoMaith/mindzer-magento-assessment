# Mindzer Developer Assessment – Report

## Time log
| Date | Part | Time spent | Notes |
|---|---|---|---|
| 2026-12-05 | Part 1 | 2:20 PM | WSL, Docker Desktop, Magento install |
| 2026-12-05 | Part 1 | ~1h 45m | Setup, install, modules |

## Part 1: Set up the project

### What I did
- Installed WSL 2 (Ubuntu) and Docker Desktop on Windows.
- Installed Magento Open Source 2.4.9 with markshust/docker-magento (PHP 8.5, MariaDB 12.3, OpenSearch, Valkey, RabbitMQ), plus sample data.
- Added the Mindzer modules to app/code/Mindzer, committed them unchanged, then enabled them. setup:upgrade and setup:di:compile both passed.
- Still to do: Hyvä theme and child theme.

### Problems I hit and how I solved them
1. Docker installer: "This app can't run on your PC". Ran `uname -m` (x86_64), so I installed the AMD64 build.
2. `docker: command not found` in Ubuntu. Fixed by turning on Docker Desktop → Settings → Resources → WSL Integration → Ubuntu, then opening a new terminal.
3. The setup tool's README now defaults to Mage-OS. I chose Magento Open Source (community), as the brief asks.
4. Composer HTTP 401 "authentication keys are invalid". `curl -u PUBLIC:PRIVATE https://repo.magento.com/packages.json` returned 200, so the keys were valid. `cat -A ~/.composer/auth.json` showed the saved username started with terminal escape codes (`\u001b[A`, `[B`, `[C`) from arrow keys I'd pressed during the download. Fixed the username in auth.json and reran.
5. Composer "could not be resolved … affected by security advisories". Magento 2.4.8 and 2.4.8-p3 require web-token/jwt-framework ^3.4, and every 3.4.x release has security advisories. Instead of disabling Composer's security blocking, I installed 2.4.9, which uses jwt-framework 4.3.1 ("No security vulnerability advisories found").
6. Windows browser couldn't open magento.test. Added `127.0.0.1 magento.test` to C:\Windows\System32\drivers\etc\hosts.
7. Browser certificate warning: the local CA was installed only inside WSL. Accepted it for local development.
8. Git: the setup tool's .gitignore ignored all of src/. I replaced it so only src/app/code, src/app/design and composer.json/lock are tracked.
9. Git push 403: the fine-grained token only had public-repo access. Gave it Contents read/write on this repository.

## Part 2: Gift Message Plus
(to do)

## Part 3: Slow category pages
(to do)

## Part 4: Frequently Bought Together
(to do)

## Part 5: Supplier API
(to do)
