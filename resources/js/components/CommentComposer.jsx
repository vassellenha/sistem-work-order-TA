import { useEffect, useState } from 'react';
import { isImage, isVideo } from './AttachmentViewer';
import useLockBodyScroll from '../lib/useLockBodyScroll';
import RichTextEditor from './richtext/RichTextEditor';
import { CloseIcon } from './Icons';

/*
 | Batas ukuran disamakan dengan TicketDiscussion::MAX_ATTACHMENT_KB di server.
 | Ini jalan pintas UX — menolak pilihan yang jelas kelewat besar sebelum
 | menempuh perjalanan ke server — bukan sumber kebenaran; server memeriksa
 | ulang semuanya.
 |
 | Daftar ekstensi DICABUT: forum diskusi menerima berkas apa pun. Yang menjaga
 | tetap ada di server — batas ukuran, jumlah lampiran, gerbang hak akses, dan
 | penyimpanan di disk privat.
*/
export const COMMENT_ATTACHMENT_ACCEPT = '';
export const MAX_COMMENT_ATTACHMENT_MB = 30;
export const MAX_COMMENT_ATTACHMENT_BYTES = MAX_COMMENT_ATTACHMENT_MB * 1024 * 1024;

const PAPERCLIP_PATH = 'M21.4 11.1 12.7 19.8a4.5 4.5 0 0 1-6.4-6.4l8.7-8.7a3 3 0 0 1 4.2 4.2l-8.6 8.6a1.5 1.5 0 0 1-2.1-2.1l7.9-7.9';

// Tinggi ruang ketik, dalam px. Batas bawah menjaga kotak kosong tidak kempis
// jadi satu baris sempit; batas atas mencegah balasan panjang mendorong tombol
// Kirim keluar layar — lewat dari itu editornya bergulir sendiri.
const MIN_EDITOR_HEIGHT = 60;
const MAX_EDITOR_HEIGHT = 220;

/**
 * The "write a reply" row shared by every role's discussion thread
 * (Requester/Verificator/Approver/Support IT). Message text stays controlled by the parent
 * (each already had `reply`/`setReply` state); the picked file is owned
 * locally here and only handed to the parent, as the raw File, when Send is
 * pressed — so callers don't each need their own file/attachError state.
 */
export default function CommentComposer({ value, onChange, onSend, sending, placeholder, sendingLabel, sendLabel }) {
    const [file, setFile] = useState(null);
    const [error, setError] = useState('');
    const [previewUrl, setPreviewUrl] = useState(null);
    const [previewOpen, setPreviewOpen] = useState(false);
    useLockBodyScroll(previewOpen);

    // A picked file has no server URL yet — a local blob: URL is the only way
    // to preview it before Send. Revoked on every change/unmount so a stream
    // of picked-then-cleared files doesn't leak memory for the session.
    useEffect(() => {
        if (!file) {
            setPreviewUrl(null);
            return;
        }
        const url = URL.createObjectURL(file);
        setPreviewUrl(url);
        return () => URL.revokeObjectURL(url);
    }, [file]);

    function openPreview() {
        if (!file || !previewUrl) return;
        if (isImage(file.name) || isVideo(file.name)) {
            setPreviewOpen(true);
        } else {
            window.open(previewUrl, '_blank', 'noopener');
        }
    }

    function pickFile(e) {
        const picked = e.target.files?.[0];
        e.target.value = '';
        acceptFile(picked);
    }

    // Tempel/seret ke kolom pesan. Satu pesan hanya membawa satu lampiran, jadi
    // yang pertama diambil dan orang diberi tahu sisanya tidak ikut.
    function attachFromEditor(files) {
        const accepted = acceptFile(files[0]);
        if (accepted && files.length > 1) {
            setError(`Satu pesan hanya bisa membawa satu lampiran: yang dipakai: ${files[0].name}.`);
        }
    }

    function acceptFile(picked) {
        if (!picked) return false;

        if (picked.size > MAX_COMMENT_ATTACHMENT_BYTES) {
            // Ukuran berkasnya ikut disebut: "maksimal 30MB" saja membuat orang
            // menebak-nebak berkas mana yang kebesaran saat mencoba beberapa.
            const mb = (picked.size / 1024 / 1024).toFixed(1);
            setError(`Lampiran maksimal ${MAX_COMMENT_ATTACHMENT_MB}MB. Berkas ini ${mb}MB.`);
            return false;
        }

        setError('');
        setFile(picked);
        return true;
    }

    function send() {
        onSend(file);
        setFile(null);
        setError('');
    }

    return (
        <>
            <div className="mt-4 border-t border-gray-100 dark:border-edge pt-4">
                {file && (
                    <div className="mb-2 flex items-center gap-2 rounded-lg bg-gray-50 dark:bg-panel-3 px-3 py-1.5 text-[12px] font-medium text-gray-600 dark:text-ink-2">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="shrink-0"><path d={PAPERCLIP_PATH} /></svg>
                        <button type="button" onClick={openPreview} className="truncate text-left hover:underline" title="Lihat pratinjau">
                            {file.name}
                        </button>
                        <button type="button" onClick={() => setFile(null)} className="ml-auto shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-ink-1" aria-label="Tutup"><CloseIcon /></button>
                    </div>
                )}
                {error && <p className="mb-2 text-[12px] text-red-600 dark:text-bad-text">{error}</p>}
                <RichTextEditor
                    value={value}
                    onChange={onChange}
                    onFiles={attachFromEditor}
                    placeholder={placeholder}
                    ariaLabel={placeholder}
                    minHeight={MIN_EDITOR_HEIGHT}
                    maxHeight={MAX_EDITOR_HEIGHT}
                    surfaceClassName="border border-gray-200 dark:border-edge-strong bg-white dark:bg-panel-3"
                />
                <div className="mt-2 flex items-center justify-end gap-2">
                    <label
                        title="Lampirkan berkas (maks. 5MB)"
                        className="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 dark:hover:bg-panel-hover dark:hover:text-ink-2"
                    >
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d={PAPERCLIP_PATH} /></svg>
                        <input
                            type="file"
                            {...(COMMENT_ATTACHMENT_ACCEPT ? { accept: COMMENT_ATTACHMENT_ACCEPT } : {})}
                            className="hidden"
                            onChange={pickFile}
                        />
                    </label>
                    <button
                        onClick={send}
                        disabled={sending || (!value.trim() && !file)}
                        className="rounded-full bg-blue-600 dark:bg-blue-500 px-5 py-2 text-[13px] font-semibold text-white hover:bg-blue-700 dark:hover:bg-blue-400 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {sending ? sendingLabel : sendLabel}
                    </button>
                </div>
            </div>

            {previewOpen && file && previewUrl && (
                <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/60 p-4" onClick={() => setPreviewOpen(false)}>
                    <div className="liquid-glass-dense flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-lg shadow-md" onClick={(e) => e.stopPropagation()}>
                        <div className="flex items-center justify-between gap-3 border-b border-gray-100 dark:border-edge px-4 py-3">
                            <button onClick={() => setPreviewOpen(false)} className="flex items-center gap-1.5 rounded-lg px-2 py-1 text-[13px] font-semibold text-gray-600 dark:text-ink-2 hover:bg-gray-100 dark:hover:bg-panel-hover hover:text-gray-900 dark:hover:text-ink-1">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round"><path d="m15 18-6-6 6-6" /></svg>
                                Kembali
                            </button>
                            <p className="min-w-0 flex-1 truncate text-center text-[13px] font-semibold text-gray-800 dark:text-ink-1">{file.name}</p>
                            <a href={previewUrl} target="_blank" rel="noreferrer" className="shrink-0 text-[12px] font-semibold text-blue-600 dark:text-accent-text hover:underline">Buka penuh</a>
                        </div>
                        <div className="flex flex-1 items-center justify-center overflow-auto bg-gray-50 dark:bg-panel-3 p-4">
                            {isVideo(file.name) ? (
                                <video src={previewUrl} controls className="max-h-[70vh] w-full rounded-lg" />
                            ) : (
                                <img src={previewUrl} alt={file.name} className="max-h-[70vh] max-w-full rounded-lg object-contain" />
                            )}
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
