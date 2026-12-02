<?php
declare(strict_types=1);
/** @var array $incident @var array $candidateEvents */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <span class="badge bg-dark font-mono mb-1"><?= e($incident['incident_code']) ?></span>
    <h4 class="fw-bold mb-1"><?= e($incident['title']) ?></h4>
    <div class="small text-muted">Opened by <?= e($incident['opened_by_name'] ?? 'Admin') ?> on <?= format_date($incident['opened_at']) ?></div>
  </div>
  <form action="/forensics/export" method="post" class="d-flex gap-2">
    <?= csrf_field() ?>
    <input type="hidden" name="incident_id" value="<?= (int) $incident['id'] ?>">
    <input type="hidden" name="format" value="json">
    <input type="hidden" name="download_now" value="1">
    <button type="submit" class="btn btn-sm mx-btn-accent">Export Evidence Bundle (JSON + SHA-256)</button>
  </form>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <!-- Chronological Incident Timeline -->
    <div class="mx-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Chronological Incident Timeline (<?= count($incident['evidence']) ?> Linked Events)</h6>
      <?php if ($incident['evidence'] === []): ?>
        <p class="text-muted small mb-0">No events attached yet. Link security events on the right to reconstruct the attack timeline.</p>
      <?php else: ?>
        <div class="mx-timeline">
          <?php foreach ($incident['evidence'] as $ev): ?>
            <div class="mx-timeline-item small">
              <div class="d-flex justify-content-between">
                <strong class="font-mono">#<?= (int) $ev['security_event_id'] ?> <?= e($ev['event_type']) ?></strong>
                <span class="text-muted"><?= format_date($ev['event_time']) ?> UTC</span>
              </div>
              <div class="text-secondary"><?= e($ev['event_description']) ?></div>
              <div class="text-muted" style="font-size:0.75rem;">
                IP: <code><?= e($ev['source_ip']) ?></code> • Endpoint: <code><?= e(($ev['request_method'] ?? '') . ' ' . ($ev['request_path'] ?? '')) ?></code>
              </div>
              <?php if (!empty($ev['payload_excerpt'])): ?>
                <div class="bg-light border rounded p-1 mt-1 font-mono" style="font-size:0.75rem;"><?= e($ev['payload_excerpt']) ?></div>
              <?php endif; ?>
              <div class="text-primary mt-1" style="font-size:0.75rem;">Analyst Note: <?= e($ev['evidence_summary'] ?? '') ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Investigation Notes -->
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Investigator Notes</h6>
      <div class="d-grid gap-2 mb-3">
        <?php foreach ($incident['notes'] as $n): ?>
          <div class="bg-light border rounded p-2 small">
            <div class="fw-semibold"><?= e($n['author_name'] ?? 'Analyst') ?> <span class="text-muted fw-normal">• <?= format_date($n['created_at']) ?></span></div>
            <div><?= nl2br(e($n['note_body'])) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
      <form action="/forensics/incidents/<?= (int) $incident['id'] ?>/note" method="post" class="d-flex gap-2">
        <?= csrf_field() ?>
        <input type="text" name="note_body" class="form-control form-control-sm" placeholder="Record observation, IOC, or correlation finding..." required>
        <button type="submit" class="btn btn-sm mx-btn-primary">Add Note</button>
      </form>
    </div>
  </div>

  <div class="col-lg-5">
    <!-- Findings & Closure (Answers What/When/Who/Impact/Remediation) -->
    <div class="mx-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Forensic Findings &amp; Remediation</h6>
      <form action="/forensics/incidents/<?= (int) $incident['id'] ?>/findings" method="post" class="d-grid gap-3">
        <?= csrf_field() ?>
        <div>
          <label class="form-label small fw-medium">Case Status</label>
          <select name="status" class="form-select form-select-sm">
            <?php foreach (['open', 'investigating', 'contained', 'closed'] as $st): ?>
              <option value="<?= $st ?>" <?= $incident['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div><label class="form-label small fw-medium">Root Cause (What &amp; Why)</label><textarea name="root_cause" rows="2" class="form-control form-control-sm"><?= e($incident['root_cause'] ?? '') ?></textarea></div>
        <div><label class="form-label small fw-medium">Impact Assessment</label><textarea name="impact_assessment" rows="2" class="form-control form-control-sm"><?= e($incident['impact_assessment'] ?? '') ?></textarea></div>
        <div><label class="form-label small fw-medium">Required Remediation</label><textarea name="remediation" rows="2" class="form-control form-control-sm"><?= e($incident['remediation'] ?? '') ?></textarea></div>
        <button type="submit" class="btn btn-sm mx-btn-primary">Save Findings</button>
      </form>
    </div>

    <!-- Attach Event -->
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Associate Security Event</h6>
      <form action="/forensics/incidents/<?= (int) $incident['id'] ?>/attach" method="post" class="d-grid gap-2">
        <?= csrf_field() ?>
        <select name="security_event_id" class="form-select form-select-sm">
          <?php foreach ($candidateEvents as $ce): ?>
            <option value="<?= (int) $ce['id'] ?>">#<?= (int) $ce['id'] ?> — <?= e($ce['event_type']) ?> (<?= e($ce['source_ip']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <input type="text" name="evidence_summary" class="form-control form-control-sm" placeholder="Relevance to timeline...">
        <button type="submit" class="btn btn-sm btn-outline-dark">Attach Event to Timeline</button>
      </form>
    </div>
  </div>
</div>

