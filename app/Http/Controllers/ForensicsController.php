<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ForensicsService;
use App\Support\SqlDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ForensicsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->currentUser($request);
        $forensics = new ForensicsService(SqlDatabase::marketplace());
        $forensics->logForensicAccess($user->id, 'view_dashboard', '/forensics', $request);

        return response()->view('forensics.index', [
            'title' => 'MarketX Forensics Center',
            'breadcrumbs' => [['label' => 'Forensics Center']],
            'stats' => $forensics->dashboardStats(),
            'incidents' => $forensics->listIncidents(),
            'recentEvents' => $forensics->searchEvents([], 1, 10)['items'],
        ]);
    }

    public function events(Request $request): Response
    {
        $user = $this->currentUser($request);
        $forensics = new ForensicsService(SqlDatabase::marketplace());
        $forensics->logForensicAccess($user->id, 'search_events', '/forensics/events', $request);

        $page = max(1, (int) $request->query('page', 1));
        $filters = [
            'q' => $request->query('q', ''),
            'event_type' => $request->query('event_type', ''),
            'severity' => $request->query('severity', ''),
            'status' => $request->query('status', ''),
            'date_from' => $request->query('date_from', ''),
            'date_to' => $request->query('date_to', ''),
        ];

        return response()->view('forensics.events', [
            'title' => 'Security Event Logs — Forensics Center',
            'breadcrumbs' => [['label' => 'Forensics Center', 'url' => '/forensics'], ['label' => 'Security Events']],
            'results' => $forensics->searchEvents($filters, $page, 20),
            'filters' => $filters,
            'incidents' => $forensics->listIncidents(),
        ]);
    }

    public function eventDetail(Request $request, string $id): Response
    {
        $user = $this->currentUser($request);
        $forensics = new ForensicsService(SqlDatabase::marketplace());
        $forensics->logForensicAccess($user->id, 'view_event', '/forensics/events/' . (int) $id, $request);

        $event = $forensics->getEvent((int) $id);
        if ($event === null) {
            return $this->abortPage($request, 404, 'Security event not found.');
        }

        return response()->view('forensics.event-detail', [
            'title' => 'Security Event #' . $event['id'] . ' — Forensics Center',
            'breadcrumbs' => [
                ['label' => 'Forensics Center', 'url' => '/forensics'],
                ['label' => 'Security Events', 'url' => '/forensics/events'],
                ['label' => 'Event #' . $event['id']],
            ],
            'event' => $event,
            'incidents' => $forensics->listIncidents(),
        ]);
    }

    public function updateEventStatus(Request $request, string $id): RedirectResponse
    {
        $status = (string) $request->input('investigation_status', 'investigating');
        (new ForensicsService(SqlDatabase::marketplace()))->updateEventStatus((int) $id, $status);
        Session::flash('success', 'Event triage status updated.');
        return redirect('/forensics/events/' . (int) $id);
    }

    public function incidents(Request $request): Response
    {
        $user = $this->currentUser($request);
        $forensics = new ForensicsService(SqlDatabase::marketplace());
        $forensics->logForensicAccess($user->id, 'list_incidents', '/forensics/incidents', $request);

        return response()->view('forensics.incidents', [
            'title' => 'Security Incidents — Forensics Center',
            'breadcrumbs' => [['label' => 'Forensics Center', 'url' => '/forensics'], ['label' => 'Incidents']],
            'incidents' => $forensics->listIncidents(),
        ]);
    }

    public function createIncident(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $title = trim((string) $request->input('title', ''));
        $summary = trim((string) $request->input('summary', ''));
        if ($title === '' || $summary === '') {
            Session::flash('error', 'Incident title and initial summary are required.');
            return redirect('/forensics/incidents');
        }

        $id = (new ForensicsService(SqlDatabase::marketplace()))->createIncident($request->all(), $user->id);
        Session::flash('success', 'Security incident opened.');
        return redirect('/forensics/incidents/' . $id);
    }

    public function incidentDetail(Request $request, string $id): Response
    {
        $user = $this->currentUser($request);
        $forensics = new ForensicsService(SqlDatabase::marketplace());
        $forensics->logForensicAccess($user->id, 'view_incident', '/forensics/incidents/' . (int) $id, $request);

        $incident = $forensics->getIncidentDetail((int) $id);
        if ($incident === null) {
            return $this->abortPage($request, 404, 'Security incident not found.');
        }

        $unlinkedEvents = $forensics->searchEvents([], 1, 25)['items'];

        return response()->view('forensics.incident-detail', [
            'title' => $incident['incident_code'] . ' — Incident Timeline',
            'breadcrumbs' => [
                ['label' => 'Forensics Center', 'url' => '/forensics'],
                ['label' => 'Incidents', 'url' => '/forensics/incidents'],
                ['label' => $incident['incident_code']],
            ],
            'incident' => $incident,
            'candidateEvents' => $unlinkedEvents,
        ]);
    }

    public function attachEvidence(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $eventId = (int) $request->input('security_event_id', 0);
        $summary = (string) $request->input('evidence_summary', '');
        if ($eventId > 0) {
            (new ForensicsService(SqlDatabase::marketplace()))->attachEvidence((int) $id, $eventId, $summary, $user->id);
            Session::flash('success', "Event #{$eventId} linked to incident timeline.");
        }
        return redirect('/forensics/incidents/' . (int) $id);
    }

    public function addNote(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $note = (string) $request->input('note_body', '');
        if (trim($note) !== '') {
            (new ForensicsService(SqlDatabase::marketplace()))->addInvestigationNote((int) $id, $user->id, $note);
            Session::flash('success', 'Investigation note added.');
        }
        return redirect('/forensics/incidents/' . (int) $id);
    }

    public function updateFindings(Request $request, string $id): RedirectResponse
    {
        (new ForensicsService(SqlDatabase::marketplace()))->updateIncidentFindings((int) $id, $request->all());
        Session::flash('success', 'Incident findings and status updated.');
        return redirect('/forensics/incidents/' . (int) $id);
    }

    public function exports(Request $request): Response
    {
        $user = $this->currentUser($request);
        $forensics = new ForensicsService(SqlDatabase::marketplace());
        $forensics->logForensicAccess($user->id, 'view_exports', '/forensics/exports', $request);

        return response()->view('forensics.exports', [
            'title' => 'Evidence Exports & SHA-256 Verification — Forensics Center',
            'breadcrumbs' => [['label' => 'Forensics Center', 'url' => '/forensics'], ['label' => 'Evidence Exports']],
            'exports' => $forensics->listExports(),
            'incidents' => $forensics->listIncidents(),
            'verification' => Session::get('export_verification'),
        ]);
    }

    public function createExport(Request $request): RedirectResponse|StreamedResponse
    {
        $user = $this->currentUser($request);
        $incidentId = $request->input('incident_id') ? (int) $request->input('incident_id') : null;
        $format = (string) $request->input('format', 'json');

        $forensics = new ForensicsService(SqlDatabase::marketplace());
        $forensics->logForensicAccess($user->id, 'export_evidence', '/forensics/export', $request);

        $bundle = $forensics->exportEvidence($incidentId, $format, $user->id, storage_path());
        if ($request->input('download_now') === '1') {
            return response()->streamDownload(static function () use ($bundle): void {
                echo $bundle['content'];
            }, $bundle['file_name'], ['Content-Type' => $bundle['content_type']]);
        }

        Session::flash('success', "Evidence exported ({$bundle['file_name']}) — SHA-256: {$bundle['sha256']}");
        return redirect('/forensics/exports');
    }

    public function verifyExport(string $id): RedirectResponse
    {
        $res = (new ForensicsService(SqlDatabase::marketplace()))->verifyExportIntegrity((int) $id, base_path());
        Session::flash('export_verification', $res);
        return redirect('/forensics/exports');
    }
}

