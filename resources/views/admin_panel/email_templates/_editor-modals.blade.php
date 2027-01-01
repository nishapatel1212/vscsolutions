<div class="modal fade" id="templatePreviewModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-eye me-2"></i> Preview</h5>
                <div class="btn-group ms-auto me-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary active" id="previewDesktopBtn">Desktop</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="previewMobileBtn">Mobile</button>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light text-center">
                <div class="mb-2 fw-bold" id="previewSubjectLine"></div>
                <div id="previewFrameWrap" style="margin:0 auto; width:650px; transition: width .15s;">
                    <iframe id="previewFrame" style="width:100%; height:600px; border:1px solid #e5e7eb; background:#fff;"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sendTestModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-paper-plane me-2"></i> Send test email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Send to</label>
                <input type="email" class="form-control" id="sendTestEmail" placeholder="you@example.com">
                <div class="form-text" id="sendTestStatus"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-gold" id="sendTestConfirmBtn">Send test</button>
            </div>
        </div>
    </div>
</div>
