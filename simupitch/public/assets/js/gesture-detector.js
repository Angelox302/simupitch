/**
 * GestureDetector - Hand Gesture Recognition
 * 
 * Detects hand movements, gesture types, and nervous gestures
 */

class GestureDetector {
    constructor(landmarks, previousHandPositions = null) {
        this.landmarks = landmarks;
        this.previousPositions = previousHandPositions || { left: [], right: [] };

        // Hand keypoint indices (from Pose)
        this.leftWrist = 15;
        this.rightWrist = 16;
        this.leftElbow = 13;
        this.rightElbow = 14;
        this.leftShoulder = 11;
        this.rightShoulder = 12;

        // Thresholds
        this.movementThreshold = 0.05;
        this.minGestureDistance = 0.08;
    }

    /**
     * Analyze hand gestures
     */
    analyze() {
        const leftGesture = this.analyzeHand('left');
        const rightGesture = this.analyzeHand('right');

        // Combine analysis
        let detected = false;
        let type = 'none';
        let amplitude = 0;
        let confidence = 0;

        if (leftGesture.detected || rightGesture.detected) {
            detected = true;
            
            if (leftGesture.detected && rightGesture.detected) {
                // Both hands: illustrator
                type = 'illustrator';
                amplitude = Math.max(leftGesture.amplitude, rightGesture.amplitude);
                confidence = (leftGesture.confidence + rightGesture.confidence) / 2;
            } else if (leftGesture.detected) {
                type = leftGesture.type;
                amplitude = leftGesture.amplitude;
                confidence = leftGesture.confidence;
            } else {
                type = rightGesture.type;
                amplitude = rightGesture.amplitude;
                confidence = rightGesture.confidence;
            }
        }

        return {
            detected,
            type,
            amplitude,
            confidence,
            left: leftGesture,
            right: rightGesture
        };
    }

    /**
     * Analyze individual hand
     */
    analyzeHand(side) {
        const wristIdx = side === 'left' ? this.leftWrist : this.rightWrist;
        const elbowIdx = side === 'left' ? this.leftElbow : this.rightElbow;
        const shoulderIdx = side === 'left' ? this.leftShoulder : this.rightShoulder;

        const wrist = this.landmarks[wristIdx];
        const elbow = this.landmarks[elbowIdx];
        const shoulder = this.landmarks[shoulderIdx];

        if (!wrist || !elbow || !shoulder) {
            return { detected: false, type: 'none', amplitude: 0, confidence: 0 };
        }

        // Calculate hand movement
        const movement = this.calculateHandMovement(side, wrist);
        
        // Detect if hand is moving above shoulder (gesture)
        const isAboveShoulder = wrist.y < shoulder.y;
        
        // Calculate arm angle (straightness)
        const armAngle = this.calculateArmAngle(shoulder, elbow, wrist);
        
        // Determine gesture type
        let gestureType = 'none';
        let confidence = 0;

        if (movement > this.minGestureDistance && isAboveShoulder) {
            // Moving hand above shoulder = illustrator gesture
            if (armAngle < 45) {
                gestureType = 'illustrator'; // Pointing/directional
                confidence = 0.9;
            } else {
                gestureType = 'illustrator';
                confidence = 0.7;
            }
        } else if (movement > this.movementThreshold * 2) {
            // Subtle movement = adaptator (nervous gesture)
            gestureType = 'adaptator';
            confidence = 0.6;
        }

        return {
            detected: gestureType !== 'none' && movement > this.movementThreshold,
            type: gestureType,
            amplitude: movement * 100, // Convert to 0-100 scale
            confidence,
            movement,
            armAngle
        };
    }

    /**
     * Calculate hand movement from previous position
     */
    calculateHandMovement(side, currentWrist) {
        if (this.previousPositions[side].length === 0) {
            this.previousPositions[side].push(currentWrist);
            return 0;
        }

        const lastPosition = this.previousPositions[side][this.previousPositions[side].length - 1];
        const movement = Math.hypot(
            currentWrist.x - lastPosition.x,
            currentWrist.y - lastPosition.y
        );

        // Keep last 30 positions for smoothing
        this.previousPositions[side].push(currentWrist);
        if (this.previousPositions[side].length > 30) {
            this.previousPositions[side].shift();
        }

        return movement;
    }

    /**
     * Calculate arm angle (0-180 degrees)
     * 0° = fully extended, 180° = bent backward
     */
    calculateArmAngle(shoulder, elbow, wrist) {
        // Vector from shoulder to elbow
        const v1 = {
            x: elbow.x - shoulder.x,
            y: elbow.y - shoulder.y
        };

        // Vector from elbow to wrist
        const v2 = {
            x: wrist.x - elbow.x,
            y: wrist.y - elbow.y
        };

        // Dot product
        const dotProduct = v1.x * v2.x + v1.y * v2.y;

        // Magnitudes
        const mag1 = Math.hypot(v1.x, v1.y);
        const mag2 = Math.hypot(v2.x, v2.y);

        if (mag1 === 0 || mag2 === 0) return 90;

        // Angle in radians
        const angle = Math.acos(dotProduct / (mag1 * mag2));

        // Convert to degrees
        return angle * 180 / Math.PI;
    }

    /**
     * Classify gesture type based on characteristics
     */
    classifyGesture(handData) {
        // Illustrator: emphasizing speech with arm above shoulder
        if (handData.amplitude > 15 && handData.armAngle < 60) {
            return 'illustrator';
        }

        // Emblematic: conventional signs, quick movements
        if (handData.amplitude > 10 && handData.amplitude < 30) {
            return 'emblematic';
        }

        // Adaptator: self-directed movements, nervous
        if (handData.amplitude < 10 && handData.movement > 0.01) {
            return 'adaptator';
        }

        return 'none';
    }

    /**
     * Detect self-touch (nervous behavior)
     */
    detectSelfTouch() {
        const leftWrist = this.landmarks[this.leftWrist];
        const rightWrist = this.landmarks[this.rightWrist];
        const leftShoulder = this.landmarks[this.leftShoulder];
        const rightShoulder = this.landmarks[this.rightShoulder];

        if (!leftWrist || !rightWrist || !leftShoulder || !rightShoulder) {
            return false;
        }

        // Check if hands are close to face/neck area
        const faceArea = 0.15;
        
        // Left hand near face
        const leftNearFace = leftWrist.x > 0.3 && leftWrist.x < 0.7 && leftWrist.y < 0.4;
        
        // Right hand near face
        const rightNearFace = rightWrist.x > 0.3 && rightWrist.x < 0.7 && rightWrist.y < 0.4;

        // Hands near body (nervous indicator)
        const leftNearBody = Math.hypot(
            leftWrist.x - leftShoulder.x,
            leftWrist.y - leftShoulder.y
        ) < 0.15;

        const rightNearBody = Math.hypot(
            rightWrist.x - rightShoulder.x,
            rightWrist.y - rightShoulder.y
        ) < 0.15;

        return (leftNearFace || rightNearFace || leftNearBody || rightNearBody);
    }

    /**
     * Detect hand crossing (crossing arms = defensive)
     */
    detectArmsStaticCrossed() {
        const leftWrist = this.landmarks[this.leftWrist];
        const rightWrist = this.landmarks[this.rightWrist];

        if (!leftWrist || !rightWrist) return false;

        // Arms are crossed if wrists are close together
        const distanceBetweenWrists = Math.hypot(
            rightWrist.x - leftWrist.x,
            rightWrist.y - leftWrist.y
        );

        return distanceBetweenWrists < 0.15;
    }

    /**
     * Detect reading position (hands looking at paper)
     */
    detectReadingPosition() {
        const leftWrist = this.landmarks[this.leftWrist];
        const rightWrist = this.landmarks[this.rightWrist];

        if (!leftWrist || !rightWrist) return false;

        // Both hands in front of face, below eye level = reading
        const leftReading = leftWrist.x > 0.2 && leftWrist.x < 0.8 && leftWrist.y > 0.3;
        const rightReading = rightWrist.x > 0.2 && rightWrist.x < 0.8 && rightWrist.y > 0.3;

        return leftReading && rightReading;
    }

    /**
     * Get hand height relative to shoulder
     */
    getHandHeight(side) {
        const wristIdx = side === 'left' ? this.leftWrist : this.rightWrist;
        const shoulderIdx = side === 'left' ? this.leftShoulder : this.rightShoulder;

        const wrist = this.landmarks[wristIdx];
        const shoulder = this.landmarks[shoulderIdx];

        if (!wrist || !shoulder) return 0;

        // Positive = above shoulder, negative = below
        return (shoulder.y - wrist.y) * 100; // Scale for readability
    }

    /**
     * Calculate gesture frequency (gestures per second)
     * Requires tracking over time
     */
    calculateGestureFrequency() {
        // This would be calculated at a higher level by VisualAnalyzer
        // Returns placeholder for interface compatibility
        return 0;
    }
}

// Export for use
if (typeof window !== 'undefined') {
    window.GestureDetector = GestureDetector;
}
