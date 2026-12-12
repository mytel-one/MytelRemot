{{-- The one confirmation of the console. Actions that ask "are you sure?"
     (wire:confirm) open this dialog instead of the box of the browser; the
     script of the shell (shell.js) puts the question into it. --}}
<div class="modal fade" id="rd-confirm" tabindex="-1" aria-labelledby="rd-confirm-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="rd-confirm-title">{{ __('mytel_ui.confirm_title') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="rd-confirm-text mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rd-confirm-no" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                <button type="button" class="btn btn-primary rd-confirm-yes">{{ __('mytel_ui.confirm_yes') }}</button>
            </div>
        </div>
    </div>
</div>
