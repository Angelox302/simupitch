/**
 * GazeDetector - Eye Contact & Gaze Direction Analysis
 * 
 * Analyzes iris position, eye openness, and gaze direction
 */

class GazeDetector {
    constructor(landmarks) {
        this.landmarks = landmarks;
        
        // Eye point indices
        this.leftIris = 473;
        this.rightIris = 468;
        this.leftEye = [33, 133];
        this.rightEye = [263, 362];
        this.leftPupil = 468;
        this.rightPupil = 473;
    }

    /**
     * Analyze gaze direction and eye contact
     */
    analyze() {
        const leftEyeContact = this.estimateEyeContact('left');
        const rightEyeContact = this.estimateEyeContact('right');
        const avgEyeContact = (leftEyeContact + rightEyeContact) / 2;

        const gazeDir = this.estimateGazeDirection();
        const irises = this.getIrisPositions();

        return {
            left_eye_contact: leftEyeContact,
            right_eye_contact: rightEyeContact,
            avg_eye_contact: avgEyeContact,
            gazeDirection: gazeDir,
            iris_left: irises.left,
            iris_right: irises.right,
            gaze_distance: this.estimateGazeDistance(),
            pupil_dilation: this.estimatePupilDilation()
        };
    }

    /**
     * Estimate eye contact percentage (0-100)
     * Based on iris position relative to eye bounds
     */
    estimateEyeContact(side) {
        const [p1Idx, p2Idx] = side === 'left' ? this.leftEye : this.rightEye;
        const irisIdx = side === 'left' ? this.leftIris : this.rightIris;

        const p1 = this.landmarks[p1Idx];
        const p2 = this.landmarks[p2Idx];
        const iris = this.landmarks[irisIdx];

        if (!p1 || !p2 || !iris) return 0;

        // Calculate iris position relative to eye
        const eyeX = (p1.x + p2.x) / 2;
        const eyeY = (p1.y + p2.y) / 2;
        const eyeSize = Math.hypot(p1.x - p2.x, p1.y - p2.y);

        const irisX = iris.x - eyeX;
        const irisY = iris.y - eyeY;
        const dist = Math.hypot(irisX, irisY);

        // Iris toward center = more eye contact
        const centeredness = 1 - Math.min(1, dist / (eyeSize * 0.3));
        return Math.max(0, centeredness * 100);
    }

    /**
     * Estimate gaze direction: front, up, down, left, right
     */
    estimateGazeDirection() {
        const leftIris = this.landmarks[this.leftIris];
        const rightIris = this.landmarks[this.rightIris];
        const nose = this.landmarks[0];

        if (!leftIris || !rightIris || !nose) return 'unknown';

        const irisX = (leftIris.x + rightIris.x) / 2;
        const irisY = (leftIris.y + rightIris.y) / 2;

        // Threshold for direction (in normalized coordinates)
        const horizontalThreshold = 0.05;
        const verticalThreshold = 0.08;

        const xDiff = irisX - nose.x;
        const yDiff = irisY - nose.y;

        // Detect direction
        if (Math.abs(xDiff) < horizontalThreshold && Math.abs(yDiff) < verticalThreshold) {
            return 'front';
        }

        if (yDiff > verticalThreshold) {
            return 'down';
        }

        if (yDiff < -verticalThreshold) {
            return 'up';
        }

        if (xDiff < -horizontalThreshold) {
            return 'left';
        }

        if (xDiff > horizontalThreshold) {
            return 'right';
        }

        return 'front';
    }

    /**
     * Get iris positions in normalized coordinates
     */
    getIrisPositions() {
        const leftIris = this.landmarks[this.leftIris];
        const rightIris = this.landmarks[this.rightIris];

        return {
            left: leftIris ? { x: leftIris.x, y: leftIris.y } : null,
            right: rightIris ? { x: rightIris.x, y: rightIris.y } : null
        };
    }

    /**
     * Estimate gaze distance (0-1, 1 = looking away)
     */
    estimateGazeDistance() {
        const iris = this.landmarks[this.leftIris];
        const nose = this.landmarks[0];

        if (!iris || !nose) return 0;

        const dist = Math.hypot(iris.x - nose.x, iris.y - nose.y);
        return Math.min(1, dist / 0.1); // Normalize to 0-1 range
    }

    /**
     * Estimate pupil dilation (0-1, 1 = highly dilated)
     */
    estimatePupilDilation() {
        const leftPupil = this.landmarks[this.leftPupil];
        const rightPupil = this.landmarks[this.rightPupil];

        if (!leftPupil || !rightPupil) return 0.5;

        // Dilation is harder to measure precisely, use size proxy
        const leftSize = leftPupil.z || 0.5;
        const rightSize = rightPupil.z || 0.5;

        return (leftSize + rightSize) / 2;
    }

    /**
     * Detect downward gaze pattern (note reading)
     */
    detectDownwardPattern() {
        const gazeDir = this.estimateGazeDirection();
        return gazeDir === 'down';
    }

    /**
     * Detect fixation (steady gaze in one direction)
     */
    detectFixation() {
        // Requires tracking over multiple frames
        // To be called from VisualAnalyzer with frame history
        return {
            isFixating: false,
            fixationDuration: 0,
            fixationPoint: null
        };
    }
}

// Export for use
if (typeof window !== 'undefined') {
    window.GazeDetector = GazeDetector;
}
