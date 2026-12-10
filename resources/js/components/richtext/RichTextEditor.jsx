import { useEffect, useRef, useState } from 'react';
import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import TextAlign from '@tiptap/extension-text-align';
import { TableKit } from '@tiptap/extension-table';
import { Placeholder } from '@tiptap/extensions';
import RichTextToolbar from './RichTextToolbar';
import { toEditorHtml } from '../../lib/richText';
import { filesFromDrop, filesFromPaste } from '../../lib/editorFiles';

/*
 | Editor berformat (WYSIWYG) untuk Deskripsi Detail tiket dan pesan Forum
 | Diskusi. Nilainya HTML; editor yang kosong melapor '' — bukan "<p></p>" —
 | supaya pemeriksaan "sudah diisi?" di pemanggil tetap cukup `value.trim()`.
 |
 | Tempel (copy-paste) dari Word, Excel, atau halaman web ditangani editornya
 | sendiri: format yang dikenalnya dipertahankan, sisanya (gambar, warna, font)
 | dibuang. Penyaringan terakhir tetap di server.
 |
 | Berkas yang ditempel atau diseret ke sini diteruskan ke `onFiles` (slot
 | lampiran form pemanggil), bukan disisipkan ke teks. Tanpa `onFiles`,
 | perilakunya tetap seperti biasa: berkasnya diabaikan.
 */

const SAFE_LINK_PROTOCOL = /^(https?:|mailto:)/i;

function normalizeUrl(raw) {
    const url = raw.trim();
    if (url === '') return '';
    if (SAFE_LINK_PROTOCOL.test(url)) return url;
    if (url.includes('@') && !url.includes('/')) return `mailto:${url}`;

    return `https://${url.replace(/^\/+/, '')}`;
}

// Editor selalu menyisakan paragraf kosong setelah tabel supaya orang bisa
// lanjut mengetik di bawahnya; paragraf itu tidak ikut disimpan.
const TRAILING_EMPTY_PARAGRAPHS = /(<p><\/p>)+$/;

function currentHtml(editor) {
    return editor.isEmpty ? '' : editor.getHTML().replace(TRAILING_EMPTY_PARAGRAPHS, '');
}

function hasDraggedFiles(e) {
    return Array.from(e.dataTransfer?.types ?? []).includes('Files');
}

export default function RichTextEditor({ value, onChange, onFiles, placeholder = '', minHeight = 120, maxHeight = 360, ariaLabel, surfaceClassName = '' }) {
    const onChangeRef = useRef(onChange);
    onChangeRef.current = onChange;
    const onFilesRef = useRef(onFiles);
    onFilesRef.current = onFiles;
    const [fileDragOver, setFileDragOver] = useState(false);

    function forwardFiles(files) {
        if (!onFilesRef.current || files.length === 0) return false;
        onFilesRef.current(files);
        return true;
    }

    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: { levels: [1, 2, 3] },
                code: false,
                codeBlock: false,
                link: {
                    openOnClick: false,
                    autolink: true,
                    defaultProtocol: 'https',
                    protocols: ['http', 'https', 'mailto'],
                    HTMLAttributes: { target: '_blank', rel: 'noopener noreferrer nofollow' },
                },
            }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            TableKit.configure({ table: { resizable: false } }),
            Placeholder.configure({ placeholder }),
        ],
        content: toEditorHtml(value),
        editorProps: {
            attributes: {
                class: 'rich-text rich-text-editor px-3.5 py-3 outline-none',
                style: `min-height: ${minHeight}px`,
                role: 'textbox',
                'aria-multiline': 'true',
                ...(ariaLabel ? { 'aria-label': ariaLabel } : {}),
            },
            handlePaste: (_view, event) => forwardFiles(filesFromPaste(event.clipboardData)),
            handleDrop: (_view, event) => {
                setFileDragOver(false);
                return forwardFiles(filesFromDrop(event.dataTransfer));
            },
        },
        onUpdate: ({ editor: ed }) => onChangeRef.current(currentHtml(ed)),
    });

    /*
     | Nilai dipegang pemanggil. Yang datang dari luar — kolom dikosongkan
     | setelah Kirim, draf dimuat, tiket dibuka untuk diedit — dimuat ulang
     | ke editor; yang sama dengan isi editor diabaikan supaya kursor tidak
     | melompat setiap kali orang mengetik.
    */
    useEffect(() => {
        if (!editor || editor.isDestroyed) return;
        if ((value ?? '') === currentHtml(editor)) return;

        editor.commands.setContent(toEditorHtml(value), { emitUpdate: false });
    }, [editor, value]);

    const [linkOpen, setLinkOpen] = useState(false);
    const [linkUrl, setLinkUrl] = useState('');

    function openLink() {
        setLinkUrl(editor.getAttributes('link').href ?? '');
        setLinkOpen(true);
    }

    function applyLink(e) {
        e.preventDefault();
        const href = normalizeUrl(linkUrl);
        const chain = editor.chain().focus().extendMarkRange('link');

        if (href === '') {
            chain.unsetLink().run();
        } else if (editor.state.selection.empty && !editor.isActive('link')) {
            // Tanpa teks terpilih, alamatnya sendiri yang ditulis sebagai teks tautan.
            chain.insertContent({ type: 'text', text: linkUrl.trim(), marks: [{ type: 'link', attrs: { href } }] }).run();
        } else {
            chain.setLink({ href }).run();
        }
        setLinkOpen(false);
    }

    function removeLink() {
        editor.chain().focus().extendMarkRange('link').unsetLink().run();
        setLinkOpen(false);
    }

    if (!editor) return null;

    const dragHandlers = onFiles ? {
        onDragOver: (e) => { if (hasDraggedFiles(e)) setFileDragOver(true); },
        onDragLeave: (e) => { if (!e.currentTarget.contains(e.relatedTarget)) setFileDragOver(false); },
        onDrop: () => setFileDragOver(false),
    } : {};

    return (
        <div {...dragHandlers} className={`relative overflow-hidden rounded-xl focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100 dark:focus-within:ring-blue-500/20 ${surfaceClassName}`}>
            <RichTextToolbar editor={editor} onLinkClick={openLink} />
            {linkOpen && (
                <form onSubmit={applyLink} className="flex flex-wrap items-center gap-2 border-b border-gray-200 bg-white px-2.5 py-2 dark:border-edge-strong dark:bg-panel-3">
                    <input
                        autoFocus
                        value={linkUrl}
                        onChange={(e) => setLinkUrl(e.target.value)}
                        onKeyDown={(e) => e.key === 'Escape' && setLinkOpen(false)}
                        placeholder="https://contoh.co.id atau alamat email"
                        aria-label="Alamat tautan"
                        className="min-w-0 flex-1 rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-[12px] text-gray-900 outline-none focus:border-blue-500 dark:border-edge-strong dark:bg-panel-2 dark:text-ink-1"
                    />
                    <button type="submit" className="rounded-md bg-blue-600 px-3 py-1.5 text-[12px] font-semibold text-white hover:bg-blue-700 dark:bg-blue-500">Terapkan</button>
                    {editor.isActive('link') && (
                        <button type="button" onClick={removeLink} className="rounded-md px-2 py-1.5 text-[12px] font-semibold text-red-600 hover:bg-red-50 dark:text-bad-text dark:hover:bg-bad-soft">Hapus tautan</button>
                    )}
                    <button type="button" onClick={() => setLinkOpen(false)} className="rounded-md px-2 py-1.5 text-[12px] font-semibold text-gray-500 hover:bg-gray-100 dark:text-ink-3 dark:hover:bg-panel-hover">Batal</button>
                </form>
            )}
            <div className="overflow-y-auto" style={{ maxHeight }}>
                <EditorContent editor={editor} />
            </div>
            {fileDragOver && (
                <div className="pointer-events-none absolute inset-0 flex items-center justify-center rounded-xl border-2 border-dashed border-blue-500 bg-blue-50/90 text-[13px] font-semibold text-blue-700 dark:bg-accent-soft/90 dark:text-blue-300">
                    Lepaskan untuk melampirkan berkas
                </div>
            )}
        </div>
    );
}
