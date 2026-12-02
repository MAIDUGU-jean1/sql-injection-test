<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Services\ForensicsService;

final class ForensicsController extends Controller
{
    public function index(): Response
    {
        $user = $this->currentUser();
        $forensics = new ForensicsService(Database::marketplace());
        $forensics->logForensicAccess($user->id, 'view_dashboard', '/forensics', $this->request);

        return $this->view('forensics/index', [
            'title' => 'MarketX Forensics Center',
            'breadcrumbs' => [['label' => 'Forensics Center']],
            'stats' => $forensics->dashboardStats(),
            'incidents' => $forensics->listIncidents(),
            'recentEvents' => $forensics->searchEvents([], 1, 10)['items'],
        ], 'dashboard');
    }

    public function events(): Response
    {
        $user = $this->currentUser();
        $forensics = new ForensicsService(Database::marketplace());
        $forensics->logForensicAccess($user->id, 'search_events', '/forensics/events', $this->request);

        $page = max(1, (int) $this->request->query('page', 1));
        $filters = [
            'q' => $this->request->query('q', ''),
            'event_type' => $this->request->query('event_type', ''),
            'severity' => $this->request->query('severity', ''),
            'status' => $this->request->query('status', ''),
            'date_from' => $this->request->query('date_from', ''),
            'date_to' => $this->request->query('date_to', ''),
        ];

        return $this->view('forensics/events', [
            'title' => 'Security Event Logs — Forensics Center',
            'breadcrumbs' => [['label' => 'Forensics Center', 'url' => '/forensics'], ['label' => 'Security Events']],
            'results' => $forensics->searchEvents($filters, $page, 20),
            'filters' => $filters,
            'incidents' => $forensics->listIncidents(),
        ], 'dashboard');
    }

    public function eventDetail(string $id): Response
    {
        $user = $this->currentUser();
        $forensics = new ForensicsService(Database::marketplace());
        $forensics->logForensicAccess($user->id, 'view_event', '/forensics/events/' . (int) $id, $this->request);

        $event = $forensics->getEvent((int) $id);
        if ($event === null) {
            return $this->abort(404, 'Security event not found.');
        }

        return $this->view('forensics/event-detail', [
            'title' => 'Security Event #' . $event['id'] . ' — Forensics Center',
            'breadcrumbs' => [
                ['label' => 'Forensics Center', 'url' => '/forensics'],
                ['label' => 'Security Events', 'url' => '/forensics/events'],
                ['label' => 'Event #' . $event['id']],
            ],
            'event' => $event,
            'incidents' => $forensics->listIncidents(),
        ], 'dashboard');
    }

    public function updateEventStatus(string $id): Response
    {
        $status = (string) $this->request->post('investigation_status', 'investigating');
        (new ForensicsService(Database::marketplace()))->updateEventStatus((int) $id, $status);
        Session::flash('success', 'Event triage status updated.');
        return $this->redirect('/forensics/events/' . (int) $id);
    }

    public function incidents(): Response
    {
        $user = $this->currentUser();
        $forensics = new ForensicsService(Database::marketplace());
        $forensics->logForensicAccess($user->id, 'list_incidents', '/forensics/incidents', $this->request);

        return $this->view('forensics/incidents', [
            'title' => 'Security Incidents — Forensics Center',
            'breadcrumbs' => [['label' => 'Forensics Center', 'url' => '/forensics'], ['label' => 'Incidents']],
            'incidents' => $forensics->listIncidents(),
        ], 'dashboard');
    }

    public function createIncident(): Response
    {
        $user = $this->currentUser();
        $title = trim((string) $this->request->post('title', ''));
        $summary = trim((string) $this->request->post('summary', ''));
        if ($title === '' || $summary === '') {
            Session::flash('error', 'Incident title and initial summary are required.');
            return $this->redirect('/forensics/incidents');
        }

        $id = (new ForensicsService(Database::marketplace()))->createIncident($this->request->post(), $user->id);
        Session::flash('success', 'Security incident opened.');
        return $this->redirect('/forensics/incidents/' . $id);
    }

    public function incidentDetail(string $id): Response
    {
        $user = $this->currentUser();
        $forensics = new ForensicsService(Database::marketplace());
        $forensics->logForensicAccess($user->id, 'view_incident', '/forensics/incidents/' . (int) $id, $this->request);

        $incident = $forensics->getIncidentDetail((int) $id);
        if ($incident === null) {
            return $this->abort(404, 'Security incident not found.');
        }

        $unlinkedEvents = $forensics->searchEvents([], 1, 25)['items'];

        return $this->view('forensics/incident-detail', [
            'title' => $incident['incident_code'] . ' — Incident Timeline',
            'breadcrumbs' => [
                ['label' => 'Forensics Center', 'url' => '/forensics'],
                ['label' => 'Incidents', 'url' => '/forensics/incidents'],
                ['label' => $incident['incident_code']],
            ],
            'incident' => $incident,
            'candidateEvents' => $unlinkedEvents,
        ], 'dashboard');
    }

    public function attachEvidence(string $id): Response
    {
        $user = $this->currentUser();
        $eventId = (int) $this->request->post('security_event_id', 0);
        $summary = (string) $this->request->post('evidence_summary', '');
        if ($eventId > 0) {
            (new ForensicsService(Database::marketplace()))->attachEvidence((int) $id, $eventId, $summary, $user->id);
            Session::flash('success', "Event #{$eventId} linked to incident timeline.");
        }
        return $this->redirect('/forensics/incidents/' . (int) $id);
    }

    public function addNote(string $id): Response
    {
        $user = $this->currentUser();
        $note = (string) $this->request->post('note_body', '');
        if (trim($note) !== '') {
            (new ForensicsService(Database::marketplace()))->addInvestigationNote((int) $id, $user->id, $note);
            Session::flash('success', 'Investigation note added.');
        }
        return $this->redirect('/forensics/incidents/' . (int) $id);
    }

    public function updateFindings(string $id): Response
    {
        (new ForensicsService(Database::marketplace()))->updateIncidentFindings((int) $id, $this->request->post());
        Session::flash('success', 'Incident findings and status updated.');
        return $this->redirect('/forensics/incidents/' . (int) $id);
    }

    public function exports(): Response
    {
        $user = $this->currentUser();
        $forensics = new ForensicsService(Database::marketplace());
        $forensics->logForensicAccess($user->id, 'view_exports', '/forensics/exports', $this->request);

        return $this->view('forensics/exports', [
            'title' => 'Evidence Exports & SHA-256 Verification — Forensics Center',
            'breadcrumbs' => [['label' => 'Forensics Center', 'url' => '/forensics'], ['label' => 'Evidence Exports']],
            'exports' => $forensics->listExports(),
            'incidents' => $forensics->listIncidents(),
            'verification' => Session::getFlash('export_verification'),
        ], 'dashboard');
    }

    public function createExport(): Response
    {
        $user = $this->currentUser();
        $incidentId = $this->request->post('incident_id') ? (int) $this->request->post('incident_id') : null;
        $format = (string) $this->request->post('format', 'json');

        $forensics = new ForensicsService(Database::marketplace());
        $forensics->logForensicAccess($user->id, 'export_evidence', '/forensics/export', $this->request);

        $bundle = $forensics->exportEvidence($incidentId, $format, $user->id, dirname(__DIR__, 2) . '/storage');
        if ($this->request->post('download_now') === '1') {
            return Response::download($bundle['content'], $bundle['file_name'], $bundle['content_type']);
        }

        Session::flash('success', "Evidence exported ({$bundle['file_name']}) — SHA-256: {$bundle['sha256']}");
        return $this->redirect('/forensics/exports');
    }

    public function verifyExport(string $id): Response
    {
        $res = (new ForensicsService(Database::marketplace()))->verifyExportIntegrity((int) $id, dirname(__DIR__, 2));
        Session::flash('export_verification', $res);
        return $this->redirect('/forensics/exports');
    }
}

