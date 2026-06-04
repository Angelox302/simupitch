document.addEventListener('DOMContentLoaded', () => {
    const btnInitCamera = document.getElementById('btnInitCamera');
    const btnStartRecording = document.getElementById('btnStartRecording');
    const btnStopRecording = document.getElementById('btnStopRecording');
    
    const previewVideo = document.getElementById('previewVideo');
    const cameraPlaceholder = document.getElementById('cameraPlaceholder');
    const controlsContainer = document.getElementById('controlsContainer');
    const teleprompterOverlay = document.getElementById('teleprompterOverlay');
    const recBadge = document.getElementById('recBadge');
    const timeDisplay = document.getElementById('timeDisplay');
    const uploadingOverlay = document.getElementById('uploadingOverlay');

    let stream = null;
    let mediaRecorder = null;
    let recordedChunks = [];
    
    let startTime = null;
    let timerInterval = null;
    let durationSeconds = 0;

    // 1. Initialize Camera
    if (btnInitCamera) {
        btnInitCamera.addEventListener('click', async () => {
            try {
                // Request both video and audio
                stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { width: { ideal: 1280 }, height: { ideal: 720 } }, 
                    audio: true 
                });
                
                previewVideo.srcObject = stream;
                previewVideo.style.display = 'block';
                cameraPlaceholder.style.display = 'none';
                
                // Show controls
                controlsContainer.style.setProperty('display', 'flex', 'important');
                
                // Show teleprompter if exists
                if (teleprompterOverlay) {
                    teleprompterOverlay.style.display = 'block';
                }
            } catch (err) {
                console.error("Error accessing media devices.", err);
                alert("No se pudo acceder a la cámara o micrófono. Por favor, revisa los permisos del navegador.");
            }
        });
    }

    // 2. Start Recording
    if (btnStartRecording) {
        btnStartRecording.addEventListener('click', () => {
            recordedChunks = [];
            
            // Check supported mime types
            let options = { mimeType: 'video/webm;codecs=vp8,opus' };
            if (!MediaRecorder.isTypeSupported(options.mimeType)) {
                options = { mimeType: 'video/webm' };
            }
            
            mediaRecorder = new MediaRecorder(stream, options);
            
            mediaRecorder.ondataavailable = function(e) {
                if (e.data.size > 0) {
                    recordedChunks.push(e.data);
                }
            };
            
            mediaRecorder.onstop = uploadRecording;
            
            // Start recording, collecting 1000ms chunks
            mediaRecorder.start(1000);
            
            // Update UI
            btnStartRecording.classList.add('d-none');
            btnStopRecording.classList.remove('d-none');
            recBadge.style.display = 'block';
            
            // Start Timer
            startTime = Date.now();
            durationSeconds = 0;
            timerInterval = setInterval(() => {
                durationSeconds = Math.floor((Date.now() - startTime) / 1000);
                const minutes = Math.floor(durationSeconds / 60).toString().padStart(2, '0');
                const seconds = (durationSeconds % 60).toString().padStart(2, '0');
                timeDisplay.textContent = `${minutes}:${seconds}`;
            }, 1000);
        });
    }

    // 3. Stop Recording
    if (btnStopRecording) {
        btnStopRecording.addEventListener('click', () => {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
            }
            
            clearInterval(timerInterval);
            recBadge.style.display = 'none';
            btnStopRecording.classList.add('d-none');
            
            // Show uploading overlay
            uploadingOverlay.classList.remove('d-none');
        });
    }

    // 4. Upload Recording
    function uploadRecording() {
        const blob = new Blob(recordedChunks, {
            type: 'video/webm'
        });
        
        const formData = new FormData();
        formData.append('video', blob, 'recording.webm');
        formData.append('duration', durationSeconds);
        formData.append('_csrf_token', window.CSRF_TOKEN); // Required for PHP CSRF protection
        
        fetch(`/practices/${window.SESSION_ID}/recording`, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Stop all tracks to turn off camera light
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                }
                
                // Redirect to results or reload
                window.location.reload();
            } else {
                alert('Error al guardar el video: ' + data.error);
                uploadingOverlay.classList.add('d-none');
            }
        })
        .catch(error => {
            console.error('Upload Error:', error);
            alert('Hubo un error al subir el video al servidor.');
            uploadingOverlay.classList.add('d-none');
            btnStartRecording.classList.remove('d-none'); // Allow retry
        });
    }
});
