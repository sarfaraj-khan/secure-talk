# 🔐 Secure Talk by Sarfaraj Khan — Private PHP Chat & Calling Web App

**Secure Talk** is a private real-time messaging and calling web app built by **Sarfaraj Khan** (Balasore, Odisha) — chat, voice/video calls, file sharing, admin panel, PIN privacy curtain, and iPhone **Siri Shortcuts to delete or hide messages by voice**, in one lightweight PHP + MySQL + Pusher + WebRTC app that runs on ordinary shared/free hosting (InfinityFree).

🌐 Live app: https://secure-talk.42web.io · 👨‍💻 Portfolio: https://sarfaraj-portfolio.page.gd · 💻 GitHub: https://github.com/sarfaraj-khan/secure-talk

📱💻 **Works on iPhone, Android and Laptop** — one web app, every device, no install needed.

![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat&logo=javascript&logoColor=black)
![Pusher](https://img.shields.io/badge/Pusher-300D4F?style=flat&logo=pusher&logoColor=white)
![WebRTC](https://img.shields.io/badge/WebRTC-333333?style=flat&logo=webrtc&logoColor=white)
![Cloudinary](https://img.shields.io/badge/Cloudinary-3448C5?style=flat&logo=cloudinary&logoColor=white)

## 📸 Preview (original screenshots, names blurred)

| Login | Chat |
|---|---|
| ![Secure Talk login](docs/login.jpg) | ![Secure Talk chat](docs/chat-original.jpg) |

| Admin Panel | Attach Menu |
|---|---|
| ![Secure Talk admin panel](docs/admin-panel.jpg) | ![Secure Talk attach menu](docs/attach-menu.jpg) |

| Admin Login | Inbox Preview |
|---|---|
| ![Secure Talk admin login](docs/admin-login.jpg) | ![Secure Talk inbox preview](docs/inbox-ui.png) |

## ✨ Highlights

### 💬 Real-time chat
- **Pusher + polling hybrid** — instant delivery, automatic fallback if the realtime server is slow
- **Live online presence** (Pusher Presence) and **typing / recording-audio indicators**
- **Instant seen ticks** over Pusher, message **search with highlight**, **edit**, **copy**, reactions and swipe-to-reply
- Scroll-up **older-history loading** (latest 100, then 50 at a time)
- Glassmorphism UI that looks premium on **iPhone, Android and laptop**

### 📞 Voice & video calls
- **Select-user call picker** popup when multiple people are online
- P2P **PeerJS/WebRTC** calls with premium glass call UI and live timer
- **Voice → video switch** mid-call, camera flip (front/back), mute, speaker/earpiece
- **Call history in chat** — voice/video/missed entries with duration, protected from deletion

### 📎 Media & files
- Gallery, camera, **file (PDF/ZIP/DOC…), audio and video** uploads via **Cloudinary**
- Music compression to MP3 in the browser, smooth playback on iPhone/Android/laptop
- Voice notes, image thumbnails with full-size view

### 🛡️ Security & privacy
- **Location-gated login** — browser GPS permission is required to sign in
- Login radar/activity log with device, IP and GPS status
- **SMTP email alert on every login** — who logged in, with device/IP/location details, straight to the admin's inbox (PHPMailer + Gmail SMTP, set your own email/app password in `auth.php`)
- **Windows `.bat` quick-check** — one double-click on your laptop opens the admin radar to check everyone's login details and live location
- PIN-locked privacy blur, encrypted text messages, admin panel with guarded danger zone
- Persistent 30-day login, HTTPS forcing, sensitive-file blocking

### 📱 App-like experience
- **PWA** installable, **OneSignal push notifications**
- Fast on free/shared hosting: throttled background jobs, lazy-loaded modules, gzip + static caching

## 🧰 Tech stack
PHP · MySQL · JavaScript/jQuery · Pusher Channels · PeerJS (WebRTC) · Cloudinary · OneSignal

## 🚀 Setup
1. Import `schema.sql` into a MySQL database (structure only, no data).
2. Fill your own values in `db.php`, `api.php`, `admin.php`, `auth.php` and `send_push.php`.
   Database, Pusher, Cloudinary and OneSignal credentials are **placeholders** in this repo.
3. Serve the folder with PHP over **HTTPS** (camera, mic and location need HTTPS).
4. Create users from `admin.php`, then log in from `login.php`.

> 🔒 No real passwords, emails, addresses or API secrets are included in this repository.

## 🍎 iPhone Siri Shortcuts — Voice Delete
Delete all Secure Talk messages hands-free with **Siri**, without opening the chat:

1. In `admin.php`, set your own secret in the secret-wipe check:
   `$_GET['secret_wipe'] === 'YOUR_SECRET_WIPE_KEY'` — replace `YOUR_SECRET_WIPE_KEY`
   with a long private key only you know.
2. On iPhone, open the **Shortcuts** app and create a new shortcut.
3. Add the **Get Contents of URL** action with this URL:
   `https://your-domain/admin.php?secret_wipe=YOUR_SECRET_WIPE_KEY`
4. Name the shortcut (for example "Delete Secure Talk") — then just say
   *"Hey Siri, Delete Secure Talk"* and all messages (including Cloudinary
   image/audio/video/file media) are wiped instantly.

> ⚠️ Anyone who knows this URL can delete all messages. Never share it,
> never commit your real secret key to GitHub, and use a long random key.

### Siri Hide / Privacy Curtain
The same Siri setup can also **hide messages instantly** (privacy blur curtain):

1. In `admin.php`, set your own key: `$secret_key = "YOUR_PRIVACY_SECRET_KEY";`
2. Create another iPhone Shortcut with **Get Contents of URL**:
   `https://your-domain/admin.php?webhook_privacy=1&key=YOUR_PRIVACY_SECRET_KEY`
3. Say *"Hey Siri, Hide Secure Talk"* — the chat screen blurs/locks instantly
   on all open devices (Pusher push). Say it again to toggle it back off,
   or add `&status=on` / `&status=off` to force one state.

> ⚠️ Keep this key private too — anyone with the URL can toggle your privacy curtain.

## 🖥️ Laptop `.bat` File — Login Details & Live Location Check
The admin can check **who logged in, from which device/IP, and their live location** from a Windows laptop with one double-click. Create a file named `secure-talk-check.bat` on your Desktop:

```bat
@echo off
start https://YOUR-SITE.example/admin.php
```
Double-click it, enter your admin password, and the **Secure Radar Terminal** shows login activity with device, IP and GPS location. Login alerts also arrive by **email (SMTP)** at the same time, so you know instantly when someone signs in — even without opening the laptop.

## ⚡ Optimised for InfinityFree (free hosting)
Built and tuned to run safely on **InfinityFree free hosting** without account suspension:
- Pusher Presence for instant online status — **no heavy polling**
- Polling only as a slow fallback; background cleanups throttled to once every few minutes
- Lazy-loaded emoji picker and music compressor, thumbnail images, gzip + static caching
- Cloudinary offloads file/audio storage, so the free server stays light

## ✅ Pros
- **All-in-one**: chat, voice/video calls, file sharing, admin panel and push in one PHP app
- **Runs on free/shared hosting** (InfinityFree) — no VPS or paid server needed
- **Premium glass UI** on iPhone, Android and laptop; installable PWA
- **Location-gated login** and login radar for extra security
- Hybrid **Pusher + polling** keeps chat fast even if realtime drops
- Voice → video switch, camera flip and call history built in

## ⚠️ Cons
- Needs **HTTPS** for camera, mic and location (browser requirement)
- iPhone Safari has strict audio rules — earpiece/speaker routing follows the system
- Free hosting limits apply: large files go to Cloudinary, not the server
- Pusher/Cloudinary/OneSignal free tiers have usage limits
- GPS login gate means location permission is compulsory to sign in

## Latest Updates
- Single-user message deletion from admin panel (with Cloudinary media cleanup)
- Delete animation for cleared chats (on-screen messages only, light on 2GB RAM phones)
- Cloudinary all-type media delete (image, audio, video, file)
- Admin Cloudinary data card (linked files, storage, credits)
- Security hardening: CSRF origin guard, login rate limit, 15 failed attempts = IP block
- Call picker popup even for a single online user
- 30-day persistent login session
