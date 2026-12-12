import { useEffect, useRef } from 'react';
import { createPortal } from 'react-dom';

/**
 * Dialog konfirmasi di dalam aplikasi, pengganti window.confirm().
 *
 * confirm() menampilkan kotak bawaan browser bertuliskan nama domain, tidak
 * ikut tema gelap, dan tidak bisa diberi tombol bertuliskan aksinya. Fokus
 * awal jatuh ke "Batal" supaya Enter yang tak sengaja tidak menghapus apa pun.
 * Dirender lewat portal di atas modal yang sedang terbuka (z-[80]).
 */
export default function ConfirmDialog({ title, body, confirmLabel = 'Hapus', cancelLabel = 'Batal', busy = false, onConfirm, onCancel }) {
    const cancelRef = useRef(null);

    useEffect(() => {
        cancelRef.current?.focus();
        function onKey(e) {
            if (e.key === 'Escape') {
                e.stopPropagation();
                onCancel();
            }
        }
        document.addEventListener('keydown', onKey, true);
        return () => document.removeEventListener('keydown', onKey, true);
    }, [onCancel]);

    return createPortal(
        <div className="enter-fade fixed inset-0 z-[80] flex items-center justify-center bg-gray-900/45 p-4" onMouseDown={onCancel}>
            <div
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="confirm-title"
                className="enter-pop w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-5 shadow-lg dark:border-edge-strong dark:bg-panel-2"
                onMouseDown={(e) => e.stopPropagation()}
            >
                <h2 id="confirm-title" className="text-base font-semibold text-gray-900 dark:text-ink-1">{title}</h2>
                {body && <p className="mt-1.5 text-sm text-gray-500 dark:text-ink-2">{body}</p>}
                <div className="mt-5 flex justify-end gap-2">
                    <button
                        ref={cancelRef}
                        type="button"
                        onClick={onCancel}
                        className="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition-transform duration-150 ease-out hover:bg-gray-50 active:scale-[0.97] dark:border-edge-strong dark:text-ink-2 dark:hover:bg-panel-hover"
                    >
                        {cancelLabel}
                    </button>
                    <button
                        type="button"
                        disabled={busy}
                        onClick={onConfirm}
                        className="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition-transform duration-150 ease-out hover:bg-red-700 active:scale-[0.97] dark:bg-bad-text dark:text-panel-0"
                    >
                        {confirmLabel}
                    </button>
                </div>
            </div>
        </div>,
        document.body,
    );
}
