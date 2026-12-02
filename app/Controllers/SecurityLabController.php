<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Services\ForensicsService;
use App\Services\SecurityLabService;

final class SecurityLabController extends Controller
{
    public function index(): Response
    {
        $user = $this->currentUser();
        $lab = $this->makeLabService();
        $exercises = $lab->listExercisesWithProgress($user->id);

        return $this->view('security-lab/index', [
            'title' => 'MarketX Security Lab — Authorized Training Hub',
            'exercises' => $exercises,
        ], 'lab');
    }

    public function sqli(): Response
    {
        $user = $this->currentUser();
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('sqli', $user->id);

        $result = null;
        if ($this->request->isPost()) {
            $mode = (string) $this->request->post('mode', 'vulnerable');
            $scenario = (string) $this->request->post('scenario', 'login');
            $result = $lab->runSqliDemo($mode, $scenario, $this->request->post(), $user->id, $this->request);
        }

        return $this->view('security-lab/sqli', [
            'title' => 'SQL Injection Lab — MarketX Security Lab',
            'exercise' => $ex,
            'result' => $result,
            'lastScenario' => (string) $this->request->post('scenario', 'login'),
            'lastMode' => (string) $this->request->post('mode', 'vulnerable'),
        ], 'lab');
    }

    public function xss(): Response
    {
        $user = $this->currentUser();
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('xss', $user->id);

        $mode = (string) $this->request->input('mode', 'vulnerable');
        $reflectedInput = (string) $this->request->query('q', '');

        if ($this->request->isPost()) {
            $action = (string) $this->request->post('action', 'comment');
            if ($action === 'reset') {
                $lab->resetLabComments();
                Session::flash('success', 'Synthetic lab comments reset to baseline.');
                return $this->redirect('/lab/xss');
            }
            $lab->addLabComment(
                (string) $this->request->post('author', 'lab_learner'),
                (string) $this->request->post('comment_body', ''),
                $mode,
                $user->id,
                $this->request
            );
            Session::flash('success', 'Synthetic comment saved to marketx_lab.lab_comments.');
            return $this->redirect('/lab/xss?mode=' . urlencode($mode));
        }

        return $this->view('security-lab/xss', [
            'title' => 'XSS Lab (Reflected, Stored & DOM) — MarketX Security Lab',
            'exercise' => $ex,
            'mode' => $mode === 'secure' ? 'secure' : 'vulnerable',
            'reflectedInput' => $reflectedInput,
            'comments' => $lab->getLabComments(),
        ], 'lab');
    }

    public function csrf(): Response
    {
        $user = $this->currentUser();
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('csrf', $user->id);

        if ($this->request->isPost() && $this->request->post('action') === 'reset') {
            $lab->resetSyntheticAccount();
            Session::flash('success', 'Synthetic lab account reset to alex@lab.local.');
            return $this->redirect('/lab/csrf');
        }

        return $this->view('security-lab/csrf', [
            'title' => 'CSRF Lab — MarketX Security Lab',
            'exercise' => $ex,
            'labAccount' => $lab->getSyntheticLabAccount(1),
            'csrfResult' => Session::getFlash('csrf_result'),
        ], 'lab');
    }

    public function csrfVulnerableSubmit(): Response
    {
        $user = $this->currentUser();
        $res = $this->makeLabService()->updateLabAccountEmailCsrf(
            'vulnerable',
            (string) $this->request->post('new_email', ''),
            null,
            $user->id,
            $this->request
        );
        Session::flash('csrf_result', $res);
        return $this->redirect('/lab/csrf');
    }

    public function csrfSecureSubmit(): Response
    {
        $user = $this->currentUser();
        $res = $this->makeLabService()->updateLabAccountEmailCsrf(
            'secure',
            (string) $this->request->post('new_email', ''),
            (string) $this->request->post('_csrf_token', ''),
            $user->id,
            $this->request
        );
        Session::flash('csrf_result', $res);
        return $this->redirect('/lab/csrf');
    }

    public function idor(): Response
    {
        $user = $this->currentUser();
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('idor', $user->id);

        $mode = (string) $this->request->input('mode', 'vulnerable');
        $scenario = (string) $this->request->input('scenario', 'order');
        $result = null;

        if ($this->request->isPost() || $this->request->query('order_id') !== null) {
            $result = $lab->runIdorDemo(
                $mode === 'secure' ? 'secure' : 'vulnerable',
                $scenario,
                $this->request->all(),
                $user->id,
                $this->request
            );
        }

        return $this->view('security-lab/idor', [
            'title' => 'Broken Access Control & IDOR — MarketX Security Lab',
            'exercise' => $ex,
            'mode' => $mode === 'secure' ? 'secure' : 'vulnerable',
            'scenario' => $scenario,
            'result' => $result,
        ], 'lab');
    }

    public function authSession(): Response
    {
        $user = $this->currentUser();
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('auth-session', $user->id);
        $result = null;

        if ($this->request->isPost()) {
            $result = $lab->runAuthSessionDemo(
                (string) $this->request->post('mode', 'vulnerable'),
                (string) $this->request->post('scenario', 'password_policy'),
                $this->request->post(),
                $user->id,
                $this->request
            );
        }

        return $this->view('security-lab/auth-session', [
            'title' => 'Auth & Session Weaknesses — MarketX Security Lab',
            'exercise' => $ex,
            'result' => $result,
            'labDemoSid' => Session::get('_lab_demo_sid', 'Not initialized yet'),
        ], 'lab');
    }

    public function fileUpload(): Response
    {
        $user = $this->currentUser();
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('file-upload', $user->id);
        $result = null;

        if ($this->request->isPost()) {
            $result = $lab->runFileUploadDemo(
                (string) $this->request->post('mode', 'vulnerable'),
                $this->request->file('lab_file'),
                $user->id,
                $this->request
            );
        }

        return $this->view('security-lab/file-upload', [
            'title' => 'File Upload Vulnerabilities — MarketX Security Lab',
            'exercise' => $ex,
            'result' => $result,
            'uploads' => $lab->recentLabUploads(),
        ], 'lab');
    }

    public function advanced(): Response
    {
        $user = $this->currentUser();
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('advanced', $user->id);
        $result = null;
        $topic = (string) $this->request->post('topic', 'mass_assignment');

        if ($this->request->isPost()) {
            if ($this->request->post('action') === 'reset_account') {
                $lab->resetSyntheticAccount();
                Session::flash('success', 'Synthetic lab account restored.');
                return $this->redirect('/lab/advanced');
            }
            $result = $lab->runAdvancedDemo(
                (string) $this->request->post('mode', 'vulnerable'),
                $topic,
                $this->request->post(),
                $user->id,
                $this->request
            );
        }

        return $this->view('security-lab/advanced', [
            'title' => 'Advanced Vulnerabilities Lab — MarketX Security Lab',
            'exercise' => $ex,
            'result' => $result,
            'activeTopic' => $topic,
            'labAccount' => $lab->getSyntheticLabAccount(1),
        ], 'lab');
    }

    public function markComplete(): Response
    {
        $user = $this->currentUser();
        $exId = (int) $this->request->post('exercise_id', 0);
        $slug = (string) $this->request->post('slug', '');
        $mode = (string) $this->request->post('mode_tested', 'secure');
        $status = (string) $this->request->post('status', 'completed');
        $notes = (string) $this->request->post('learner_notes', '');

        if ($exId > 0) {
            $this->makeLabService()->saveProgress($user->id, $exId, $mode, $status, $notes);
            Session::flash('success', 'Laboratory exercise progress saved!');
        }
        return $this->redirect($slug !== '' ? '/lab/' . urlencode($slug) : '/lab');
    }

    private function makeLabService(): SecurityLabService
    {
        return new SecurityLabService(
            Database::lab(),
            new ForensicsService(Database::marketplace()),
            dirname(__DIR__, 2) . '/storage'
        );
    }
}

