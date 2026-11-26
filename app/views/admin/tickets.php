<?php use App\Helpers\View; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h5 class="card-title mb-3">Support Tickets</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Subject</th>
                        <th>From</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td><?= $ticket['id'] ?></td>
                            <td><?= View::e($ticket['subject']) ?></td>
                            <td>
                                <?= View::e($ticket['name']) ?>
                                <br><small class="text-muted"><?= View::e($ticket['email']) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?= $ticket['status'] === 'open' ? 'warning' : ($ticket['status'] === 'closed' ? 'secondary' : 'info') ?>">
                                    <?= ucfirst($ticket['status']) ?>
                                </span>
                            </td>
                            <td class="text-muted small"><?= date('M d, Y H:i', strtotime($ticket['created_at'])) ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#ticket<?= $ticket['id'] ?>">View</button>
                            </td>
                        </tr>

                        <div class="modal fade" id="ticket<?= $ticket['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><?= View::e($ticket['subject']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p><strong>From:</strong> <?= View::e($ticket['name']) ?> (<?= View::e($ticket['email']) ?>)</p>
                                        <p><strong>Date:</strong> <?= date('M d, Y H:i', strtotime($ticket['created_at'])) ?></p>
                                        <hr>
                                        <!-- BUG-08: Raw HTML from contact form rendered unescaped in admin context -->
                                        <div class="ticket-message"><?= $ticket['message'] ?></div>
                                    </div>
                                    <div class="modal-footer">
                                        <form method="POST" action="/admin/tickets/<?= $ticket['id'] ?>/status">
                                            <input type="hidden" name="status" value="<?= $ticket['status'] === 'open' ? 'closed' : 'open' ?>">
                                            <button type="submit" class="btn btn-sm btn-<?= $ticket['status'] === 'open' ? 'success' : 'warning' ?>">
                                                Mark as <?= $ticket['status'] === 'open' ? 'Closed' : 'Open' ?>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
