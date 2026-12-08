// Alpine ships with Livewire. Trix is the formatted-text editor behind <x-editor>.
import 'trix';
import 'trix/dist/trix.css';

// Editors are for text only: no file or image attachments.
document.addEventListener('trix-file-accept', (event) => event.preventDefault());

/*
 * "Are you sure?" questions (wire:confirm) are asked in the CRM's own popup instead of the
 * browser's grey one. Livewire sets a browser confirm on each such button; this replaces it.
 */
const DANGER = /\b(delete|remove|void|cancel|reject|deactivate|discard|archive|revoke|reset|clear|sign out|log out|permanently)\b/i;

function askToConfirm(message, onYes, onNo) {
    document.getElementById('crm-confirm')?.remove();
    const previous = document.activeElement;
    const danger = DANGER.test(message);

    const overlay = document.createElement('div');
    overlay.id = 'crm-confirm';
    overlay.className = 'fixed inset-0 z-[80] flex items-start justify-center overflow-y-auto bg-ink-900/50 p-4 pt-24 sm:pt-32';
    overlay.setAttribute('role', 'alertdialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'crm-confirm-title');
    overlay.setAttribute('aria-describedby', 'crm-confirm-message');
    overlay.innerHTML = `
        <div class="card w-full max-w-md shadow-xl">
            <div class="card-header"><h2 id="crm-confirm-title" class="card-title text-base">Please confirm</h2></div>
            <div class="p-4 sm:p-5">
                <p id="crm-confirm-message" class="text-sm whitespace-pre-line break-words text-stone-700"></p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" data-answer="no">No, go back</button>
                    <button type="button" class="${danger ? 'btn-danger' : 'btn-primary'}" data-answer="yes">Yes, continue</button>
                </div>
            </div>
        </div>`;
    // The question is put in as plain text, never as HTML.
    overlay.querySelector('#crm-confirm-message').textContent = message;

    const [no, yes] = overlay.querySelectorAll('button');
    const close = (answer) => {
        document.removeEventListener('keydown', onKey, true);
        overlay.remove();
        if (previous instanceof HTMLElement && document.contains(previous)) previous.focus();
        answer ? onYes() : onNo();
    };
    const onKey = (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            close(false);
        } else if (event.key === 'Tab') {
            // Keep the keyboard inside the popup.
            event.preventDefault();
            (document.activeElement === yes ? no : yes).focus();
        }
    };
    yes.addEventListener('click', () => close(true));
    no.addEventListener('click', () => close(false));
    overlay.addEventListener('mousedown', (event) => event.target === overlay && close(false));
    document.addEventListener('keydown', onKey, true);

    document.body.appendChild(overlay);
    yes.focus();
}

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('directive.init', ({ el, directive }) => {
        if (directive.value !== 'confirm' || directive.modifiers.includes('prompt')) return;
        const message = (directive.expression || '').replaceAll('\\n', '\n') || 'Are you sure?';
        el.__livewire_confirm = (action, instead) => askToConfirm(message, action, instead);
    });
});
