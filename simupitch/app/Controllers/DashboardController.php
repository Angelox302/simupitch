<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\PracticeService;
use App\Services\AnalysisService;

class DashboardController extends Controller {
    private PracticeService $practiceService;
    private AnalysisService $analysisService;

    public function __construct() {
        parent::__construct();
        $this->practiceService = new PracticeService();
        $this->analysisService = new AnalysisService();
    }

    public function index() {
        $user = auth_user();
        $stats = $this->practiceService->getStats((int)$user['id']);
        $recentSessions = $this->practiceService->getUserSessions((int)$user['id'], 1, 5)['sessions'];
        $progressChart = $this->analysisService->getUserProgress((int)$user['id'], 30);
        $topScores = $this->analysisService->getTopScores((int)$user['id']);

        return $this->render('dashboard/index', [
            'user' => $user,
            'stats' => $stats,
            'recentSessions' => $recentSessions,
            'progressChart' => $progressChart,
            'topScores' => $topScores
        ]);
    }
}
