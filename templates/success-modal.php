<dialog class="app-modal" id="success-modal" aria-labelledby="success-modal-title" aria-describedby="success-modal-description">
    <div class="modal-content shadow">
        <div class="modal-header">
            <h2 class="modal-title fs-5" id="success-modal-title"><i class="fa-solid fa-circle-check text-success me-2" aria-hidden="true"></i><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
        </div>
        <div class="modal-body" id="success-modal-description">
            <p class="mb-0"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        </div>
        <form method="dialog" class="modal-footer">
            <button class="btn btn-primary" type="submit" autofocus>OK</button>
        </form>
    </div>
</dialog>
<script src="/js/success-modal.js" defer></script>
