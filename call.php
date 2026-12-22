<?php
// call.php — Muse style: saaf, premium, iPhone/Android/laptop teeno par ek jaisa
ini_set('session.gc_maxlifetime', 2592000);
session_set_cookie_params(['lifetime' => 2592000, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
if (!isset($_SESSION['user_id']) || !isset($_GET['room'])) { header("Location: index.php"); exit(); }
$room_id = htmlspecialchars($_GET['room'], ENT_QUOTES);
$call_type = isset($_GET['type']) ? htmlspecialchars($_GET['type'], ENT_QUOTES) : 'video';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
<title>Secure Call</title>
<script src="https://unpkg.com/your-email@example.com/dist/peerjs.min.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    * { box-sizing: border-box; -webkit-tap-highlight-color: transparent;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
    body { margin: 0; background: #08141c; overflow: hidden; height: 100dvh; width: 100vw; color: #fff; touch-action: none; }
    #videoGrid { position: absolute; inset: 0; background: #0a141c; z-index: 1; }
    .other-media { width: 100%; height: 100%; object-fit: cover; pointer-events: none; }
    video::-webkit-media-controls, video::-webkit-media-controls-overlay-play-button,
    video::-webkit-media-controls-start-playback-button { display: none !important; -webkit-appearance: none; }
    .audio-overlay { display: none; position: absolute; inset: 0; z-index: 5;
        background: radial-gradient(120% 90% at 50% 0%, #1d3a4a 0%, #10222e 45%, #08141c 100%);
        flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 24px; }
    .audio-overlay.active { display: flex; }
    .avatar { width: 132px; height: 132px; border-radius: 50%; font-size: 56px;
        display: flex; justify-content: center; align-items: center;
        background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.14);
        box-shadow: 0 0 44px rgba(0,198,255,0.18), inset 0 1px 0 rgba(255,255,255,0.18); margin-bottom: 22px; }
    .audio-overlay h2 { margin: 0 0 8px; font-size: 27px; font-weight: 600; }
    #callTimer { margin: 0; color: #b9d6e6; font-size: 16px; letter-spacing: 0.6px; }
    #routeText { margin-top: 10px; font-size: 13px; color: #7fd4ff; }
    .pip { position: absolute; top: calc(18px + env(safe-area-inset-top)); right: 16px;
        width: 112px; height: 168px; border-radius: 18px; overflow: hidden; z-index: 10;
        border: 1.5px solid rgba(255,255,255,0.18); background: #16222c;
        box-shadow: 0 10px 28px rgba(0,0,0,0.55); cursor: grab; }
    .pip video { width: 100%; height: 100%; object-fit: cover; pointer-events: none; }
    .mirror { transform: scaleX(-1); }
    .pip .mic-off { position: absolute; bottom: 8px; left: 50%; transform: translateX(-50%);
        width: 28px; height: 28px; border-radius: 50%; background: rgba(0,0,0,0.7); color: #ff5252;
        display: none; align-items: center; justify-content: center; font-size: 13px; }
    .controls { position: absolute; left: 50%; transform: translateX(-50%);
        bottom: calc(24px + env(safe-area-inset-bottom)); width: min(94vw, 420px); z-index: 20;
        display: flex; justify-content: space-between; align-items: center; gap: 6px; padding: 14px 16px;
        background: rgba(18,30,40,0.55); backdrop-filter: blur(18px) saturate(160%);
        -webkit-backdrop-filter: blur(18px) saturate(160%);
        border: 1px solid rgba(255,255,255,0.12); border-radius: 40px;
        box-shadow: 0 12px 36px rgba(0,0,0,0.55); transition: opacity 0.35s, transform 0.35s; }
    .controls.hidden { opacity: 0; pointer-events: none; transform: translate(-50%, 18px); }
    .btn { width: 48px; height: 48px; flex: 0 0 auto; border-radius: 50%; border: none; outline: none;
        display: flex; align-items: center; justify-content: center; cursor: pointer;
        font-size: 18px; color: #fff; background: rgba(255,255,255,0.14); transition: transform 0.15s, background 0.2s; }
    .btn:active { transform: scale(0.88); }
    .btn.on { background: #fff; color: #10222e; }
    .btn.end { background: #ff3b30; color: #fff; box-shadow: 0 4px 16px rgba(255,59,48,0.45); }
    .btn.dim { opacity: 0.35; pointer-events: none; }
</style>
</head>
<body>
<div id="audioUI" class="audio-overlay">
    <div class="avatar"><i class="fas fa-user"></i></div>
    <h2 id="callTitle">Voice Call</h2>
    <p id="callTimer">Connecting…</p>
    <p id="routeText">Earpiece</p>
</div>
<div id="videoGrid"><video id="remoteVideo" class="other-media" playsinline webkit-playsinline autoplay muted disablepictureinpicture disableremoteplayback x-webkit-airplay="deny"></video><audio id="remoteAudio" autoplay></audio></div>
<div class="pip" id="pip">
    <video id="myVideo" muted playsinline autoplay disablepictureinpicture disableremoteplayback x-webkit-airplay="deny" class="mirror"></video>
    <div class="mic-off" id="micOff"><i class="fas fa-microphone-slash"></i></div>
</div>
<div class="controls" id="controls">
    <button class="btn" id="videoBtn" onclick="toggleVideo()" title="Video On/Off"><i class="fas fa-video"></i></button>
    <button class="btn" id="speakerBtn" onclick="toggleSpeaker()" title="Speaker/Earpiece"><i class="fas fa-volume-down"></i></button>
    <button class="btn" id="flipBtn" onclick="flipCamera()" title="Flip Camera"><i class="fas fa-sync-alt"></i></button>
    <button class="btn on" id="micBtn" onclick="toggleMic()" title="Mute/Unmute"><i class="fas fa-microphone"></i></button>
    <button class="btn end" onclick="endCall()" title="End Call"><i class="fas fa-phone-hangup"></i></button>
</div>
<script>
const ROOM_ID = "<?php echo $room_id; ?>";
const CALL_TYPE = "<?php echo $call_type; ?>";
const USER_ID = "user_" + Math.floor(Math.random() * 100000);
if (sessionStorage.getItem('st_call_done_' + ROOM_ID)) location.replace('index.php');
addEventListener('pageshow', e => {
    if (e.persisted && sessionStorage.getItem('st_call_done_' + ROOM_ID)) location.replace('index.php');
});
let myStream = null, cameraTrack = null;
let videoOn = CALL_TYPE !== 'audio';
let frontCamera = true, speakerOn = videoOn;
let peers = {}, remoteEl = document.getElementById('remoteVideo'), remoteAudio = document.getElementById('remoteAudio'), connectedAt = 0, statusMiss = 0, ended = false;
let remoteVideoOn = false, dataConns = {};
const myVideo = document.getElementById('myVideo');
const pip = document.getElementById('pip');
const audioUI = document.getElementById('audioUI');
const peer = new Peer(USER_ID, { host: '0.peerjs.com', port: 443, path: '/' });

let dummyTrack = null;
function dummyVideoTrack() {
    if (dummyTrack) return dummyTrack;
    const c = document.createElement('canvas'); c.width = 360; c.height = 640;
    const x = c.getContext('2d');
    (function draw() {
        x.fillStyle = '#14222d'; x.fillRect(0, 0, 360, 640);
        x.beginPath(); x.arc(180, 280, 55, 0, 2 * Math.PI); x.fillStyle = '#1e3342'; x.fill();
        x.fillStyle = '#9fc3d8'; x.font = '500 22px -apple-system, sans-serif'; x.textAlign = 'center';
        x.fillText('Camera Off', 180, 390);
        setTimeout(() => requestAnimationFrame(draw), 250);
    })();
    dummyTrack = c.captureStream(5).getVideoTracks()[0];
    return dummyTrack;
}
function paintUI() {
    document.getElementById('callTitle').textContent = videoOn ? 'Video Call' : 'Voice Call';
    audioUI.classList.toggle('active', !videoOn && !remoteVideoOn);
    pip.style.display = videoOn ? 'block' : 'none';
    const vb = document.getElementById('videoBtn');
    vb.classList.toggle('on', videoOn);
    vb.innerHTML = '<i class="fas fa-video' + (videoOn ? '' : '-slash') + '"></i>';
    document.getElementById('flipBtn').classList.toggle('dim', !videoOn);
    const sb = document.getElementById('speakerBtn');
    sb.classList.toggle('on', speakerOn);
    sb.innerHTML = '<i class="fas fa-volume-' + (speakerOn ? 'up' : 'down') + '"></i>';
    document.getElementById('routeText').textContent = speakerOn ? 'Speaker' : 'Earpiece';
}
let hideTimer;
function pokeControls() {
    document.getElementById('controls').classList.remove('hidden');
    clearTimeout(hideTimer);
    hideTimer = setTimeout(() => document.getElementById('controls').classList.add('hidden'), 3500);
}
['touchstart', 'click', 'mousemove'].forEach(ev => document.addEventListener(ev, pokeControls));
document.addEventListener('touchstart', () => { if (remoteEl && remoteEl.paused) remoteEl.play().catch(() => {}); if (remoteAudio && remoteAudio.paused) remoteAudio.play().catch(() => {}); }, { passive: true });
pokeControls(); paintUI();

(async function start() {
    try {
        const audio = await navigator.mediaDevices.getUserMedia({
            audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true }, video: false
        });
        myStream = new MediaStream(audio.getAudioTracks());
        if (videoOn) {
            try {
                const cam = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 }, frameRate: { ideal: 24, max: 30 } }, audio: false });
                cameraTrack = cam.getVideoTracks()[0];
            } catch (e) { videoOn = false; }
        }
        myStream.addTrack(cameraTrack || dummyVideoTrack());
        if (cameraTrack) { myVideo.srcObject = new MediaStream([cameraTrack]); myVideo.play().catch(() => {}); }
        paintUI();
        peer.on('call', call => { call.answer(myStream); handleCall(call); });
        peer.on('connection', conn => bindData(conn));
        setInterval(signal, 3000); signal();
        setInterval(checkStatus, 6000);
    } catch (err) { alert('Microphone Access Needed: ' + err.message); }
})();

function bindData(conn) {
    dataConns[conn.peer] = conn;
    conn.on('open', () => conn.send({ video: videoOn }));
    conn.on('data', d => { if (d && typeof d.video === 'boolean') { remoteVideoOn = d.video; paintUI(); } });
}
function tellVideo() { Object.values(dataConns).forEach(c => { try { c.send({ video: videoOn }); } catch (e) {} }); }
function signal() {
    if (ended) return;
    $.post('api.php', { signal_room: ROOM_ID, peer_id: USER_ID });
    $.get('api.php?get_peers=' + ROOM_ID, res => {
        if (res && res.peers) res.peers.forEach(pid => {
            if (pid !== USER_ID && !peers[pid]) { handleCall(peer.call(pid, myStream)); if (!dataConns[pid]) bindData(peer.connect(pid)); }
        });
    }, 'json');
}
function handleCall(call) {
    if (!call) return;
    peers[call.peer] = call;
    call.on('stream', stream => {
        remoteEl.controls = false;
        // Awaz alag audio element se, video hamesha muted — iPhone play button nahi dikhayega
        remoteEl.muted = true;
        remoteEl.srcObject = new MediaStream(stream.getVideoTracks());
        remoteAudio.srcObject = new MediaStream(stream.getAudioTracks());
        remoteEl.play().catch(() => {});
        remoteAudio.play().catch(() => {});
        if (!connectedAt) {
            connectedAt = Date.now();
            setInterval(() => {
                const s = Math.floor((Date.now() - connectedAt) / 1000);
                document.getElementById('callTimer').textContent =
                    String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
            }, 1000);
        }
    });
    try {
        call.peerConnection.getSenders().forEach(sender => {
            const params = sender.getParameters();
            if (!params.encodings || !params.encodings.length) params.encodings = [{}];
            params.encodings[0].maxBitrate = sender.track && sender.track.kind === 'video' ? 700000 : 32000;
            sender.setParameters(params).catch(() => {});
        });
    } catch (e) {}
    call.on('close', () => { delete peers[call.peer]; });
}
function replaceVideo(track) {
    Object.values(peers).forEach(call => {
        const sender = call.peerConnection.getSenders().find(s => s.track && s.track.kind === 'video');
        if (sender) sender.replaceTrack(track);
    });
    const old = myStream.getVideoTracks()[0];
    if (old) myStream.removeTrack(old);
    myStream.addTrack(track);
}
async function cameraOn() {
    const cam = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: frontCamera ? 'user' : 'environment', width: { ideal: 640 }, height: { ideal: 480 }, frameRate: { ideal: 24, max: 30 } }, audio: false
    });
    cameraTrack = cam.getVideoTracks()[0];
    replaceVideo(cameraTrack);
    myVideo.srcObject = new MediaStream([cameraTrack]);
    myVideo.classList.toggle('mirror', frontCamera);
    myVideo.play().catch(() => {});
}
async function toggleVideo() {
    if (!videoOn) {
        try { await cameraOn(); videoOn = true; speakerOn = true; }
        catch (e) { alert('Camera Access Needed: ' + e.message); return; }
    } else {
        videoOn = false;
        replaceVideo(dummyVideoTrack());
        if (cameraTrack) { cameraTrack.stop(); cameraTrack = null; }
    }
    paintUI(); tellVideo();
}
async function flipCamera() {
    if (!videoOn) return;
    frontCamera = !frontCamera;
    if (cameraTrack) { cameraTrack.stop(); cameraTrack = null; }
    try {
        const cam = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { exact: frontCamera ? 'user' : 'environment' }, width: { ideal: 640 }, height: { ideal: 480 }, frameRate: { ideal: 24, max: 30 } }, audio: false
        }).catch(() => navigator.mediaDevices.getUserMedia({
            video: { facingMode: frontCamera ? 'user' : 'environment', width: { ideal: 640 }, height: { ideal: 480 }, frameRate: { ideal: 24, max: 30 } }, audio: false
        }));
        cameraTrack = cam.getVideoTracks()[0];
        replaceVideo(cameraTrack);
        myVideo.srcObject = new MediaStream([cameraTrack]);
        myVideo.classList.toggle('mirror', frontCamera);
        myVideo.play().catch(() => {});
    } catch (e) {
        frontCamera = !frontCamera;
        try { await cameraOn(); } catch (e2) {}
    }
}
function toggleMic() {
    const t = myStream && myStream.getAudioTracks()[0];
    if (!t) return;
    t.enabled = !t.enabled;
    const btn = document.getElementById('micBtn');
    btn.classList.toggle('on', t.enabled);
    btn.innerHTML = '<i class="fas fa-microphone' + (t.enabled ? '' : '-slash') + '"></i>';
    document.getElementById('micOff').style.display = t.enabled ? 'none' : 'flex';
}
async function toggleSpeaker() {
    speakerOn = !speakerOn;
    paintUI();
    if (remoteAudio && 'setSinkId' in remoteAudio) {
        try {
            const outs = (await navigator.mediaDevices.enumerateDevices()).filter(d => d.kind === 'audiooutput');
            const ear = outs.find(d => /earpiece|handset|phone/i.test(d.label));
            await remoteAudio.setSinkId(!speakerOn && ear ? ear.deviceId : '');
        } catch (e) {}
    }
}
function checkStatus() {
    if (ended) return;
    $.get('api.php?check_status=' + ROOM_ID, res => {
        if (res.status !== 'active') { if (++statusMiss >= 2) endCall(); }
        else statusMiss = 0;
    }, 'json');
}
function endCall() {
    if (ended) return;
    ended = true;
    sessionStorage.setItem('st_call_done_' + ROOM_ID, '1');
    if (myStream) myStream.getTracks().forEach(t => t.stop());
    if (cameraTrack) cameraTrack.stop();
    const dur = connectedAt ? Math.round((Date.now() - connectedAt) / 1000) : 0;
    $.post('api.php', { end_call: ROOM_ID, duration: dur }, () => location.replace('index.php'));
    setTimeout(() => location.replace('index.php'), 1500);
}
let drag = null;
pip.addEventListener('touchstart', e => {
    const t = e.touches[0];
    drag = { dx: t.clientX - pip.offsetLeft, dy: t.clientY - pip.offsetTop };
}, { passive: true });
document.addEventListener('touchmove', e => {
    if (!drag) return;
    const t = e.touches[0];
    pip.style.left = Math.max(0, Math.min(innerWidth - pip.offsetWidth, t.clientX - drag.dx)) + 'px';
    pip.style.top = Math.max(0, Math.min(innerHeight - pip.offsetHeight, t.clientY - drag.dy)) + 'px';
    pip.style.right = 'auto';
}, { passive: true });
document.addEventListener('touchend', () => drag = null);
</script>
</body>
</html>
