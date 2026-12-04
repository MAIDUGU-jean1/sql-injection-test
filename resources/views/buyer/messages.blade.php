@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $inbox @var array|null $activeThread @var \App\Models\User $currentUser */
?>
<h4 class="fw-bold mb-3">Messages</h4>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="mx-card overflow-hidden">
      <div class="p-3 border-bottom fw-semibold small bg-light">Conversations</div>
      <?php if ($inbox === []): ?>
        <div class="p-4 small text-muted">No conversations yet. Message a seller from any product page!</div>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($inbox as $conv): ?>
            <?php $isAct = $activeThread && (int) $activeThread['conversation']['id'] === (int) $conv['id']; ?>
            <a href="/messages?c=<?= (int) $conv['id'] ?>" class="list-group-item list-group-item-action <?= $isAct ? 'active' : '' ?>">
              <div class="d-flex justify-content-between align-items-center">
                <strong class="small"><?= e($conv['peer_name'] ?? 'User') ?></strong>
                <?php if ((int) $conv['unread_count'] > 0): ?>
                  <span class="badge bg-warning text-dark"><?= (int) $conv['unread_count'] ?></span>
                <?php endif; ?>
              </div>
              <div class="small text-truncate"><?= e($conv['subject']) ?></div>
              <div class="text-truncate opacity-75" style="font-size:0.75rem;"><?= e($conv['last_message'] ?? '') ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="mx-card p-4">
      <?php if ($activeThread === null): ?>
        <p class="text-muted small mb-0">Select a conversation to view message history.</p>
      <?php else: ?>
        <div class="border-bottom pb-2 mb-3">
          <h6 class="fw-bold mb-0"><?= e($activeThread['conversation']['subject']) ?></h6>
          <?php if (!empty($activeThread['conversation']['product_name'])): ?>
            <div class="small text-muted">Product: <a href="/products/<?= e($activeThread['conversation']['product_slug']) ?>"><?= e($activeThread['conversation']['product_name']) ?></a></div>
          <?php endif; ?>
        </div>
        <div class="d-grid gap-2 mb-3" style="max-height:360px;overflow-y:auto;">
          <?php foreach ($activeThread['messages'] as $msg): ?>
            <?php $mine = (int) $msg['sender_id'] === $currentUser->id; ?>
            <div class="p-2 rounded <?= $mine ? 'bg-dark text-white ms-auto' : 'bg-light border me-auto' ?>" style="max-width:78%;">
              <div class="small fw-semibold opacity-75" style="font-size:0.72rem;"><?= e($msg['sender_name']) ?> • <?= format_date($msg['created_at']) ?></div>
              <div class="small"><?= nl2br(e($msg['body'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <form action="/messages/send" method="post" class="d-flex gap-2">
          @csrf
          <input type="hidden" name="conversation_id" value="<?= (int) $activeThread['conversation']['id'] ?>">
          <input type="text" name="body" class="form-control" placeholder="Write a reply..." required>
          <button type="submit" class="btn mx-btn-primary">Send</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>


@endsection
