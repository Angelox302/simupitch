/**
 * Visual Analyzer - Main MediaPipe Analysis Engine
 * 
 * Orchestrates face mesh and pose detection
 * Calculates visual metrics in real-time
 */

class VisualAnalyzer {
    constructor(options = {}) {
        this.videoElement = options.videoElement;
        this.canvasElement = options.canvasElement;
        this.onFrameCallback = options.onFrame || (() => {});
        this.recordingId = options.recordingId;

        // MediaPipe instances
        this.faceMesh = null;
        this.pose = null;
        this.camera = null;

        // Analysis state
        this.isRunning = false;
        this.frameCount = 0;
        this.analysisData = {
            gaze_timeline: [],
            head_movement_timeline: [],
            gesture_timeline: [],
            posture_timeline: [],
            eye_contact_percentage: 0,
            gaze_shifts_per_second: 0,
            downward_gaze_count: 0,
            downward_gaze_duration: 0,
            downward_gaze_percentage: 0,
            lateral_gaze_count: 0,
            left_gaze_count: 0,
            right_gaze_count: 0,
            head_movements_total: 0,
            head_movements_per_second: 0,
            excessive_movement_episodes: 0,
            head_stability_score: 0,
            spine_angle: 0,
            shoulder_alignment: 0,
            head_position_forward: 0,
            slouching_time: 0,
            gesture_count: 0,
            gestures_per_minute: 0,
            illustrator_count: 0,
            emblematic_count: 0,
            adaptator_count: 0,
            nervous_gestures_count: 0,
            note_reading_probability: 0,
            note_check_count: 0,
            notes_detected: false
        };

        // Per-second aggregation
        this.secondBuffer = {
            eyeContactFrame: 0,
            gazeFront: 0,
            gazeDown: 0,
            gazeLeft: 0,
            gazeRight: 0,
            frameCount: 0
        };

        // Gesture tracking
        this.handPositions = { left: [], right: [] };
        this.gestureBuffer = [];

        // Posture tracking
        this.previousSpineAngle = 0;
    }

    /**
     * Initialize MediaPipe models
     */
    async initialize() {
        try {
            console.log('Initializing MediaPipe Face Mesh...');
            this.faceMesh = new FaceMesh({
                locateFile: (file) => 
                    `https://cdn.jsdelivr.net/npm/@mediapipe/face_mesh/${file}`
            });

            this.faceMesh.setOptions({
                maxNumFaces: 1,
                refineLandmarks: true,
                minDetectionConfidence: 0.5,
                minTrackingConfidence: 0.5
            });

            this.faceMesh.onResults(results => this.onFaceMeshResults(results));

            console.log('Initializing MediaPipe Pose...');
            this.pose = new Pose({
                locateFile: (file) => 
                    `https://cdn.jsdelivr.net/npm/@mediapipe/pose/${file}`
            });

            this.pose.setOptions({
                modelComplexity: 1,
                smoothLandmarks: true,
                minDetectionConfidence: 0.5,
                minTrackingConfidence: 0.5
            });

            this.pose.onResults(results => this.onPoseResults(results));

            console.log('Initializing camera...');
            this.camera = new Camera(this.videoElement, {
                onFrame: async () => await this.processFrame(),
                width: 1280,
                height: 720
            });

            await this.camera.initialize();
            console.log('MediaPipe initialization complete');
            return true;
        } catch (error) {
            console.error('Error initializing MediaPipe:', error);
            return false;
        }
    }

    /**
     * Start analysis
     */
    async start() {
        if (!this.faceMesh || !this.pose) {
            await this.initialize();
        }

        this.isRunning = true;
        this.frameCount = 0;
        this.analysisStartTime = Date.now();

        await this.camera.start();
        console.log('Visual analysis started');
    }

    /**
     * Stop analysis and return collected data
     */
    stop() {
        this.isRunning = false;
        if (this.camera) {
            this.camera.stop();
        }

        // Calculate final aggregations
        this.aggregateAnalysis();

        console.log('Visual analysis stopped. Data collected:', this.analysisData);
        return this.analysisData;
    }

    /**
     * Process each frame from camera
     */
    async processFrame() {
        if (!this.isRunning) return;

        const canvasCtx = this.canvasElement.getContext('2d');

        // Send to Face Mesh
        await this.faceMesh.send({ image: this.videoElement });

        // Send to Pose
        await this.pose.send({ image: this.videoElement });

        this.frameCount++;
    }

    /**
     * Handle Face Mesh results
     */
    onFaceMeshResults(results) {
        if (!this.isRunning) return;

        const canvasCtx = this.canvasElement.getContext('2d');
        
        // Draw video frame
        canvasCtx.clearRect(0, 0, this.canvasElement.width, this.canvasElement.height);
        canvasCtx.drawImage(results.image, 0, 0, this.canvasElement.width, this.canvasElement.height);

        if (results.multiFaceLandmarks && results.multiFaceLandmarks.length > 0) {
            const landmarks = results.multiFaceLandmarks[0];

            // Analyze gaze
            const gazeData = new GazeDetector(landmarks).analyze();
            this.updateGazeMetrics(gazeData);

            // Analyze head rotation
            const headData = this.analyzeHeadRotation(landmarks);
            this.updateHeadMetrics(headData);

            // Draw landmarks
            this.drawFaceMesh(canvasCtx, landmarks);
        }

        // Aggregate per second
        if (this.frameCount % 30 === 0) {
            this.aggregateSecondMetrics();
        }
    }

    /**
     * Handle Pose results
     */
    onPoseResults(results) {
        if (!this.isRunning) return;

        if (results.landmarks && results.landmarks.length > 0) {
            const landmarks = results.landmarks;

            // Analyze posture
            const postureData = new PostureAnalyzer(landmarks).analyze();
            this.updatePostureMetrics(postureData);

            // Analyze gestures
            const gestureData = new GestureDetector(landmarks, this.handPositions).analyze();
            this.updateGestureMetrics(gestureData);

            // Draw pose
            const canvasCtx = this.canvasElement.getContext('2d');
            this.drawPose(canvasCtx, landmarks);
        }
    }

    /**
     * Analyze head rotation from face landmarks
     */
    analyzeHeadRotation(landmarks) {
        // Key points for head rotation
        const nose = landmarks[0];
        const leftEye = landmarks[33];
        const rightEye = landmarks[263];
        const leftEar = landmarks[454];
        const rightEar = landmarks[234];

        // Calculate yaw (left-right rotation)
        const eyeDistance = Math.hypot(
            rightEye.x - leftEye.x,
            rightEye.y - leftEye.y
        );
        const earDistance = Math.hypot(
            rightEar.x - leftEar.x,
            rightEar.y - leftEar.y
        );
        const yaw = Math.atan2(earDistance, eyeDistance) * 180 / Math.PI;

        // Calculate pitch (up-down rotation)
        const topHead = landmarks[10];
        const bottomHead = landmarks[152];
        const headHeight = Math.abs(bottomHead.y - topHead.y);
        const noseToTop = Math.abs(nose.y - topHead.y);
        const pitch = (noseToTop / headHeight - 0.5) * 90;

        // Calculate roll (tilt)
        const eyeDiff = rightEye.y - leftEye.y;
        const roll = Math.atan2(eyeDiff, eyeDistance) * 180 / Math.PI;

        return { yaw, pitch, roll };
    }

    /**
     * Update gaze metrics
     */
    updateGazeMetrics(gazeData) {
        this.secondBuffer.frameCount++;

        // Track gaze direction
        if (gazeData.gazeDirection === 'front') {
            this.secondBuffer.eyeContactFrame++;
            this.secondBuffer.gazeFront++;
        } else if (gazeData.gazeDirection === 'down') {
            this.secondBuffer.gazeDown++;
            this.analysisData.downward_gaze_count++;
            this.analysisData.downward_gaze_duration += 1/30; // ~33ms per frame
        } else if (gazeData.gazeDirection === 'left') {
            this.secondBuffer.gazeLeft++;
            this.analysisData.left_gaze_count++;
        } else if (gazeData.gazeDirection === 'right') {
            this.secondBuffer.gazeRight++;
            this.analysisData.right_gaze_count++;
        }

        // Update timeline
        if (this.frameCount % 30 === 0) { // Every second
            this.analysisData.gaze_timeline.push({
                timestamp: this.frameCount / 30,
                ...gazeData
            });
        }
    }

    /**
     * Update head movement metrics
     */
    updateHeadMetrics(headData) {
        // Detect significant head movements
        const angleDelta = Math.abs(headData.pitch - this.previousSpineAngle);
        if (angleDelta > 5) {
            this.analysisData.head_movements_total++;
        }
        this.previousSpineAngle = headData.pitch;

        if (this.frameCount % 30 === 0) { // Every second
            this.analysisData.head_movement_timeline.push({
                timestamp: this.frameCount / 30,
                yaw: headData.yaw,
                pitch: headData.pitch,
                roll: headData.roll
            });
        }
    }

    /**
     * Update posture metrics
     */
    updatePostureMetrics(postureData) {
        if (this.frameCount % 30 === 0) { // Every second
            this.analysisData.spine_angle = postureData.spineAngle;
            this.analysisData.shoulder_alignment = postureData.shoulderAlignment;
            this.analysisData.posture_timeline.push({
                timestamp: this.frameCount / 30,
                spine_angle: postureData.spineAngle,
                shoulder_alignment: postureData.shoulderAlignment
            });
        }
    }

    /**
     * Update gesture metrics
     */
    updateGestureMetrics(gestureData) {
        if (gestureData.detected) {
            this.analysisData.gesture_count++;
            this.gestureBuffer.push({
                timestamp: this.frameCount / 30,
                type: gestureData.type,
                amplitude: gestureData.amplitude,
                confidence: gestureData.confidence
            });

            // Classify gesture type
            if (gestureData.type === 'illustrator') {
                this.analysisData.illustrator_count++;
            } else if (gestureData.type === 'emblematic') {
                this.analysisData.emblematic_count++;
            } else if (gestureData.type === 'adaptator') {
                this.analysisData.adaptator_count++;
                this.analysisData.nervous_gestures_count++;
            }
        }
    }

    /**
     * Aggregate metrics every second
     */
    aggregateSecondMetrics() {
        const secondIndex = Math.floor(this.frameCount / 30);
        
        if (this.secondBuffer.frameCount > 0) {
            const eyeContactPct = (this.secondBuffer.eyeContactFrame / this.secondBuffer.frameCount) * 100;
            
            // Track gaze direction per second
            const totalGazes = this.secondBuffer.gazeLeft + this.secondBuffer.gazeRight;
            if (totalGazes > 0) {
                this.analysisData.lateral_gaze_count++;
            }
        }

        // Reset second buffer
        this.secondBuffer = {
            eyeContactFrame: 0,
            gazeFront: 0,
            gazeDown: 0,
            gazeLeft: 0,
            gazeRight: 0,
            frameCount: 0
        };
    }

    /**
     * Aggregate final analysis
     */
    aggregateAnalysis() {
        const durationSeconds = this.frameCount / 30;

        // Calculate percentages and averages
        if (durationSeconds > 0) {
            this.analysisData.eye_contact_percentage = 
                (this.analysisData.gaze_timeline.filter(g => g.gazeDirection === 'front').length / 
                 this.analysisData.gaze_timeline.length) * 100;

            this.analysisData.downward_gaze_percentage = 
                (this.analysisData.downward_gaze_count / durationSeconds) * 100;

            this.analysisData.head_movements_per_second = 
                this.analysisData.head_movements_total / durationSeconds;

            this.analysisData.gestures_per_minute = 
                (this.analysisData.gesture_count / durationSeconds) * 60;

            // Detect note reading pattern
            if (this.analysisData.downward_gaze_count > 8 && 
                this.analysisData.downward_gaze_duration > 15) {
                this.analysisData.note_reading_probability = Math.min(0.95, 
                    0.5 + (this.analysisData.downward_gaze_count * 0.05));
                this.analysisData.note_check_count = this.analysisData.downward_gaze_count;
            }

            // Head stability score (1 = perfect stability, 0 = very unstable)
            this.analysisData.head_stability_score = Math.max(0, 
                1 - (this.analysisData.head_movements_per_second / 10));
        }

        console.log('Final analysis aggregated:', this.analysisData);
    }

    /**
     * Draw face mesh on canvas
     */
    drawFaceMesh(canvasCtx, landmarks) {
        canvasCtx.strokeStyle = 'rgba(200, 100, 255, 0.5)';
        canvasCtx.fillStyle = 'rgba(200, 100, 255, 0.2)';
        canvasCtx.lineWidth = 1;

        // Draw connections
        const connections = [
            [10, 338], [338, 297], [297, 332], [332, 284],
            [284, 251], [251, 389], [389, 356], [356, 454],
            [454, 323], [323, 361], [361, 288], [288, 10]
        ];

        connections.forEach(([start, end]) => {
            const p1 = landmarks[start];
            const p2 = landmarks[end];
            canvasCtx.beginPath();
            canvasCtx.moveTo(p1.x * this.canvasElement.width, p1.y * this.canvasElement.height);
            canvasCtx.lineTo(p2.x * this.canvasElement.width, p2.y * this.canvasElement.height);
            canvasCtx.stroke();
        });

        // Draw eye region
        const eyes = [33, 133, 263, 362];
        eyes.forEach(idx => {
            const p = landmarks[idx];
            canvasCtx.beginPath();
            canvasCtx.arc(p.x * this.canvasElement.width, p.y * this.canvasElement.height, 5, 0, 2 * Math.PI);
            canvasCtx.fill();
        });
    }

    /**
     * Draw pose skeleton on canvas
     */
    drawPose(canvasCtx, landmarks) {
        canvasCtx.strokeStyle = 'rgba(100, 200, 100, 0.5)';
        canvasCtx.fillStyle = 'rgba(100, 200, 100, 0.2)';
        canvasCtx.lineWidth = 2;

        // Draw pose connections
        const poses = [
            [11, 12], [12, 24], [24, 26], [26, 28],
            [11, 13], [13, 15], [15, 17],
            [12, 14], [14, 16], [16, 18],
            [11, 23], [12, 24]
        ];

        poses.forEach(([start, end]) => {
            if (landmarks[start] && landmarks[end]) {
                const p1 = landmarks[start];
                const p2 = landmarks[end];
                canvasCtx.beginPath();
                canvasCtx.moveTo(p1.x * this.canvasElement.width, p1.y * this.canvasElement.height);
                canvasCtx.lineTo(p2.x * this.canvasElement.width, p2.y * this.canvasElement.height);
                canvasCtx.stroke();
            }
        });

        // Draw key points
        [11, 12, 23, 24, 15, 16, 17, 18].forEach(idx => {
            if (landmarks[idx]) {
                const p = landmarks[idx];
                canvasCtx.beginPath();
                canvasCtx.arc(p.x * this.canvasElement.width, p.y * this.canvasElement.height, 6, 0, 2 * Math.PI);
                canvasCtx.fill();
            }
        });
    }

    /**
     * Get final analysis data
     */
    getAnalysis() {
        return this.analysisData;
    }

    /**
     * Get current frame count
     */
    getFrameCount() {
        return this.frameCount;
    }

    /**
     * Get recording duration
     */
    getDuration() {
        return this.frameCount / 30; // Assuming 30 FPS
    }
}

// Export for use in HTML
if (typeof window !== 'undefined') {
    window.VisualAnalyzer = VisualAnalyzer;
}
