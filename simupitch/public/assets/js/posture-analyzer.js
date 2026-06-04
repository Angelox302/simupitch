/**
 * PostureAnalyzer - Body Posture & Alignment Analysis
 * 
 * Analyzes spine curvature, shoulder alignment, head position
 */

class PostureAnalyzer {
    constructor(landmarks) {
        this.landmarks = landmarks;
        
        // Key pose points
        this.nose = 0;
        this.leftShoulder = 11;
        this.rightShoulder = 12;
        this.leftHip = 23;
        this.rightHip = 24;
        this.leftEar = 9;
        this.rightEar = 10;
    }

    /**
     * Analyze posture metrics
     */
    analyze() {
        return {
            spineAngle: this.calculateSpineAngle(),
            shoulderAlignment: this.calculateShoulderAlignment(),
            headPosition: this.calculateHeadPosition(),
            bodySymmetry: this.calculateBodySymmetry(),
            slouching: this.detectSlouchung()
        };
    }

    /**
     * Calculate spine angle (deviation from vertical)
     * 0° = perfectly straight, >30° = encorvado
     */
    calculateSpineAngle() {
        const nose = this.landmarks[this.nose];
        const leftHip = this.landmarks[this.leftHip];
        const rightHip = this.landmarks[this.rightHip];

        if (!nose || !leftHip || !rightHip) return 0;

        // Spine vector from hip center to nose
        const hipCenterX = (leftHip.x + rightHip.x) / 2;
        const hipCenterY = (leftHip.y + rightHip.y) / 2;

        const spineX = nose.x - hipCenterX;
        const spineY = nose.y - hipCenterY;

        // Calculate angle from vertical (0° = straight)
        const angleRad = Math.atan2(spineX, -spineY);
        const angleDeg = Math.abs(angleRad * 180 / Math.PI);

        return Math.min(angleDeg, 90);
    }

    /**
     * Calculate shoulder alignment (0-1, 1 = perfectly aligned)
     */
    calculateShoulderAlignment() {
        const leftShoulder = this.landmarks[this.leftShoulder];
        const rightShoulder = this.landmarks[this.rightShoulder];

        if (!leftShoulder || !rightShoulder) return 0.5;

        // Check if shoulders are at similar height
        const heightDiff = Math.abs(leftShoulder.y - rightShoulder.y);
        const shoulderWidth = Math.hypot(
            rightShoulder.x - leftShoulder.x,
            rightShoulder.y - leftShoulder.y
        );

        // Alignment score: 1 = perfectly level, 0 = severely tilted
        const alignment = 1 - Math.min(1, (heightDiff / shoulderWidth) * 2);
        return Math.max(0, alignment);
    }

    /**
     * Calculate head position relative to body (0-1, 1 = perfectly centered)
     */
    calculateHeadPosition() {
        const nose = this.landmarks[this.nose];
        const leftShoulder = this.landmarks[this.leftShoulder];
        const rightShoulder = this.landmarks[this.rightShoulder];

        if (!nose || !leftShoulder || !rightShoulder) return 0.5;

        // Head center X relative to shoulder center X
        const shoulderCenterX = (leftShoulder.x + rightShoulder.x) / 2;
        const headForwardness = Math.abs(nose.x - shoulderCenterX);
        const shoulderWidth = Math.abs(rightShoulder.x - leftShoulder.x);

        // 0 = perfectly centered, 1 = very forward
        const forwardness = Math.min(1, headForwardness / shoulderWidth);

        return {
            forward_angle: forwardness * 30, // Convert to degrees
            centering: 1 - forwardness,
            head_x_deviation: nose.x - shoulderCenterX
        };
    }

    /**
     * Calculate body symmetry (0-1, 1 = perfectly symmetric)
     */
    calculateBodySymmetry() {
        const leftShoulder = this.landmarks[this.leftShoulder];
        const rightShoulder = this.landmarks[this.rightShoulder];
        const leftHip = this.landmarks[this.leftHip];
        const rightHip = this.landmarks[this.rightHip];

        if (!leftShoulder || !rightShoulder || !leftHip || !rightHip) {
            return 0.5;
        }

        // Calculate shoulder width and position
        const shoulderWidth = Math.hypot(
            rightShoulder.x - leftShoulder.x,
            rightShoulder.y - leftShoulder.y
        );

        // Calculate hip width
        const hipWidth = Math.hypot(
            rightHip.x - leftHip.x,
            rightHip.y - leftHip.y
        );

        // Width ratio should be close to 1
        const widthRatio = Math.min(shoulderWidth, hipWidth) / Math.max(shoulderWidth, hipWidth);

        // Check rotation (shoulders and hips should be aligned)
        const shoulderRotation = Math.atan2(
            rightShoulder.y - leftShoulder.y,
            rightShoulder.x - leftShoulder.x
        );

        const hipRotation = Math.atan2(
            rightHip.y - leftHip.y,
            rightHip.x - leftHip.x
        );

        const rotationDiff = Math.abs(shoulderRotation - hipRotation);
        const rotationScore = Math.max(0, 1 - rotationDiff * 2);

        return (widthRatio * 0.5) + (rotationScore * 0.5);
    }

    /**
     * Detect slouching (0-1, 1 = severe slouching)
     */
    detectSlouchung() {
        const spineAngle = this.calculateSpineAngle();
        
        // Slouching score based on spine angle
        if (spineAngle < 10) {
            return { detected: false, severity: 0 };
        }

        if (spineAngle < 15) {
            return { detected: false, severity: 0.3 };
        }

        if (spineAngle < 25) {
            return { detected: true, severity: 0.6 };
        }

        return { detected: true, severity: Math.min(1, spineAngle / 40) };
    }

    /**
     * Calculate distance to camera (rough estimate in normalized units)
     */
    calculateCameraDistance() {
        const nose = this.landmarks[this.nose];
        const leftShoulder = this.landmarks[this.leftShoulder];
        const rightShoulder = this.landmarks[this.rightShoulder];

        if (!nose || !leftShoulder || !rightShoulder) return 1;

        // Shoulder width is proxy for distance
        // Smaller width = farther away
        const shoulderWidth = Math.hypot(
            rightShoulder.x - leftShoulder.x,
            rightShoulder.y - leftShoulder.y
        );

        // Normalize: typical shoulder width is ~0.3 at ideal distance
        return 0.3 / Math.max(0.1, shoulderWidth);
    }
}

// Export for use
if (typeof window !== 'undefined') {
    window.PostureAnalyzer = PostureAnalyzer;
}
