<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ForensicsService;
use App\Services\SecurityLabService;
use App\Support\SqlDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

final class SecurityLabController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->currentUser($request);
        $exercises = $this->makeLabService()->listExercisesWithProgress($user->id);

        return response()->view('security-lab.index', [
            'title' => 'MarketX Security Lab — Authorized Training Hub',
            'exercises' => $exercises,
        ]);
    }

    public function sqli(Request $request): Response
    {
        $user = $this->currentUser($request);
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('sqli', $user->id);

        $result = null;
        if ($request->isMethod('post')) {
            $mode = (string) $request->input('mode', 'vulnerable');
            $scenario = (string) $request->input('scenario', 'login');
            $result = $lab->runSqliDemo($mode, $scenario, $request->all(), $user->id, $request);
        }

        return response()->view('security-lab.sqli', [
            'title' => 'SQL Injection Lab — MarketX Security Lab',
            'exercise' => $ex,
            'result' => $result,
            'lastScenario' => (string) $request->input('scenario', 'login'),
            'lastMode' => (string) $request->input('mode', 'vulnerable'),
        ]);
    }

    public function xss(Request $request): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('xss', $user->id);

        $mode = (string) $request->input('mode', 'vulnerable');
        $reflectedInput = (string) $request->query('q', '');

        if ($request->isMethod('post')) {
            $action = (string) $request->input('action', 'comment');
            if ($action === 'reset') {
                $lab->resetLabComments();
                Session::flash('success', 'Synthetic lab comments reset to baseline.');
                return redirect('/lab/xss');
            }
            $lab->addLabComment(
                (string) $request->input('author', 'lab_learner'),
                (string) $request->input('comment_body', ''),
                $mode,
                $user->id,
                $request
            );
            Session::flash('success', 'Synthetic comment saved to marketx_lab.lab_comments.');
            return redirect('/lab/xss?mode=' . urlencode($mode));
        }

        return response()->view('security-lab.xss', [
            'title' => 'XSS Lab (Reflected, Stored & DOM) — MarketX Security Lab',
            'exercise' => $ex,
            'mode' => $mode === 'secure' ? 'secure' : 'vulnerable',
            'reflectedInput' => $reflectedInput,
            'comments' => $lab->getLabComments(),
        ]);
    }

    public function csrf(Request $request): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('csrf', $user->id);

        if ($request->isMethod('post') && $request->input('action') === 'reset') {
            $lab->resetSyntheticAccount();
            Session::flash('success', 'Synthetic lab account reset to alex@lab.local.');
            return redirect('/lab/csrf');
        }

        return response()->view('security-lab.csrf', [
            'title' => 'CSRF Lab — MarketX Security Lab',
            'exercise' => $ex,
            'labAccount' => $lab->getSyntheticLabAccount(1),
            'csrfResult' => Session::get('csrf_result'),
        ]);
    }

    public function csrfVulnerableSubmit(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $res = $this->makeLabService()->updateLabAccountEmailCsrf(
            'vulnerable',
            (string) $request->input('new_email', ''),
            null,
            $user->id,
            $request
        );
        Session::flash('csrf_result', $res);
        return redirect('/lab/csrf');
    }

    public function csrfSecureSubmit(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $res = $this->makeLabService()->updateLabAccountEmailCsrf(
            'secure',
            (string) $request->input('new_email', ''),
            (string) $request->input('_token', ''),
            $user->id,
            $request
        );
        Session::flash('csrf_result', $res);
        return redirect('/lab/csrf');
    }

    public function idor(Request $request): Response
    {
        $user = $this->currentUser($request);
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('idor', $user->id);

        $mode = (string) $request->input('mode', 'vulnerable');
        $scenario = (string) $request->input('scenario', 'order');
        $result = null;

        if ($request->isMethod('post') || $request->query('order_id') !== null) {
            $result = $lab->runIdorDemo(
                $mode === 'secure' ? 'secure' : 'vulnerable',
                $scenario,
                $request->all(),
                $user->id,
                $request
            );
        }

        return response()->view('security-lab.idor', [
            'title' => 'Broken Access Control & IDOR — MarketX Security Lab',
            'exercise' => $ex,
            'mode' => $mode === 'secure' ? 'secure' : 'vulnerable',
            'scenario' => $scenario,
            'result' => $result,
        ]);
    }

    public function authSession(Request $request): Response
    {
        $user = $this->currentUser($request);
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('auth-session', $user->id);
        $result = null;

        if ($request->isMethod('post')) {
            $result = $lab->runAuthSessionDemo(
                (string) $request->input('mode', 'vulnerable'),
                (string) $request->input('scenario', 'password_policy'),
                $request->all(),
                $user->id,
                $request
            );
        }

        return response()->view('security-lab.auth-session', [
            'title' => 'Auth & Session Weaknesses — MarketX Security Lab',
            'exercise' => $ex,
            'result' => $result,
            'labDemoSid' => (string) Session::get('_lab_demo_sid', 'Not initialized yet'),
        ]);
    }

    public function fileUpload(Request $request): Response
    {
        $user = $this->currentUser($request);
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('file-upload', $user->id);
        $result = null;

        if ($request->isMethod('post')) {
            $result = $lab->runFileUploadDemo(
                (string) $request->input('mode', 'vulnerable'),
                $request->file('lab_file'),
                $user->id,
                $request
            );
        }

        return response()->view('security-lab.file-upload', [
            'title' => 'File Upload Vulnerabilities — MarketX Security Lab',
            'exercise' => $ex,
            'result' => $result,
            'uploads' => $lab->recentLabUploads(),
        ]);
    }

    public function advanced(Request $request): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        $lab = $this->makeLabService();
        $ex = $lab->getExerciseBySlug('advanced', $user->id);
        $result = null;
        $topic = (string) $request->input('topic', 'mass_assignment');

        if ($request->isMethod('post')) {
            if ($request->input('action') === 'reset_account') {
                $lab->resetSyntheticAccount();
                Session::flash('success', 'Synthetic lab account restored.');
                return redirect('/lab/advanced');
            }
            $result = $lab->runAdvancedDemo(
                (string) $request->input('mode', 'vulnerable'),
                $topic,
                $request->all(),
                $user->id,
                $request
            );
        }

        return response()->view('security-lab.advanced', [
            'title' => 'Advanced Vulnerabilities Lab — MarketX Security Lab',
            'exercise' => $ex,
            'result' => $result,
            'activeTopic' => $topic,
            'labAccount' => $lab->getSyntheticLabAccount(1),
        ]);
    }

    public function markComplete(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $exId = (int) $request->input('exercise_id', 0);
        $slug = (string) $request->input('slug', '');
        $mode = (string) $request->input('mode_tested', 'secure');
        $status = (string) $request->input('status', 'completed');
        $notes = (string) $request->input('learner_notes', '');

        if ($exId > 0) {
            $this->makeLabService()->saveProgress($user->id, $exId, $mode, $status, $notes);
            Session::flash('success', 'Laboratory exercise progress saved!');
        }
        return redirect($slug !== '' ? '/lab/' . urlencode($slug) : '/lab');
    }

    private function makeLabService(): SecurityLabService
    {
        return new SecurityLabService(
            SqlDatabase::lab(),
            new ForensicsService(SqlDatabase::marketplace()),
            storage_path()
        );
    }
}

