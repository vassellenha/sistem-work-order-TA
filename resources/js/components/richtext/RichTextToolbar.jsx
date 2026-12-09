import { useEditorState } from '@tiptap/react';

/*
 | Toolbar editor berformat. Tombolnya sengaja SAMA PERSIS dengan daftar putih
 | App\Support\RichText di server — tombol untuk format yang kemudian dibuang
 | server hanya akan membuat orang bingung ke mana formatnya pergi.
 */

const ICONS = {
    bold: 'M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z',
    italic: 'M19 4h-9M14 20H5M15 4 9 20',
    underline: 'M6 4v6a6 6 0 0 0 12 0V4M4 20h16',
    alignLeft: 'M21 6H3M15 12H3M17 18H3',
    alignCenter: 'M21 6H3M17 12H7M19 18H5',
    alignRight: 'M21 6H3M21 12H9M21 18H7',
    alignJustify: 'M21 6H3M21 12H3M21 18H3',
    bullet: 'M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01',
    ordered: 'M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M6 18H4c0-1 2-2 2-3s-1-1.5-2-1',
    link: 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7',
    table: 'M3 5h18v14H3zM3 10h18M3 15h18M9 5v14M15 5v14',
    undo: 'M9 14 4 9l5-5M4 9h10.5a5.5 5.5 0 0 1 0 11H11',
    redo: 'm15 14 5-5-5-5M20 9H9.5a5.5 5.5 0 0 0 0 11H13',
};

function Icon({ name }) {
    return (
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d={ICONS[name]} />
        </svg>
    );
}

function ToolButton({ label, active = false, disabled = false, onClick, children }) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            aria-pressed={active}
            disabled={disabled}
            // mousedown, bukan click: fokus tidak pindah dari editor, jadi
            // seleksi teks yang mau diberi format tidak hilang lebih dulu.
            onMouseDown={(e) => e.preventDefault()}
            onClick={onClick}
            className={`flex h-7 min-w-7 items-center justify-center rounded-md px-1 text-[12px] font-semibold disabled:cursor-not-allowed disabled:opacity-40 ${
                active
                    ? 'bg-blue-100 text-blue-700 dark:bg-accent-soft dark:text-accent-text'
                    : 'text-gray-600 hover:bg-gray-200/70 dark:text-ink-2 dark:hover:bg-panel-hover'
            }`}
        >
            {children}
        </button>
    );
}

function Divider() {
    return <span className="mx-0.5 h-5 w-px bg-gray-200 dark:bg-edge-strong" aria-hidden="true" />;
}

const HEADING_OPTIONS = [
    { value: '0', label: 'Paragraf' },
    { value: '1', label: 'Judul 1' },
    { value: '2', label: 'Judul 2' },
    { value: '3', label: 'Judul 3' },
];

const ALIGNMENTS = [
    { value: 'left', icon: 'alignLeft', label: 'Rata kiri' },
    { value: 'center', icon: 'alignCenter', label: 'Rata tengah' },
    { value: 'right', icon: 'alignRight', label: 'Rata kanan' },
    { value: 'justify', icon: 'alignJustify', label: 'Rata kiri-kanan' },
];

function readState({ editor }) {
    const level = [1, 2, 3].find((l) => editor.isActive('heading', { level: l })) ?? 0;

    return {
        heading: String(level),
        bold: editor.isActive('bold'),
        italic: editor.isActive('italic'),
        underline: editor.isActive('underline'),
        bullet: editor.isActive('bulletList'),
        ordered: editor.isActive('orderedList'),
        link: editor.isActive('link'),
        inTable: editor.isActive('table'),
        align: ALIGNMENTS.find((a) => editor.isActive({ textAlign: a.value }))?.value ?? 'left',
        canUndo: editor.can().undo(),
        canRedo: editor.can().redo(),
    };
}

export default function RichTextToolbar({ editor, onLinkClick }) {
    const s = useEditorState({ editor, selector: readState });
    const chain = () => editor.chain().focus();

    function setHeading(value) {
        const level = Number(value);
        if (level === 0) chain().setParagraph().run();
        else chain().setHeading({ level }).run();
    }

    return (
        <div className="flex flex-wrap items-center gap-0.5 border-b border-gray-200 bg-gray-50 px-1.5 py-1 dark:border-edge-strong dark:bg-panel-2" role="toolbar" aria-label="Format teks">
            <select
                value={s.heading}
                onChange={(e) => setHeading(e.target.value)}
                aria-label="Gaya paragraf"
                className="h-7 rounded-md border border-gray-200 bg-white px-1.5 text-[12px] font-semibold text-gray-700 outline-none focus:border-blue-400 dark:border-edge-strong dark:bg-panel-3 dark:text-ink-2"
            >
                {HEADING_OPTIONS.map((o) => (
                    <option key={o.value} value={o.value}>{o.label}</option>
                ))}
            </select>
            <Divider />
            <ToolButton label="Tebal (Ctrl+B)" active={s.bold} onClick={() => chain().toggleBold().run()}><Icon name="bold" /></ToolButton>
            <ToolButton label="Miring (Ctrl+I)" active={s.italic} onClick={() => chain().toggleItalic().run()}><Icon name="italic" /></ToolButton>
            <ToolButton label="Garis bawah (Ctrl+U)" active={s.underline} onClick={() => chain().toggleUnderline().run()}><Icon name="underline" /></ToolButton>
            <Divider />
            {ALIGNMENTS.map((a) => (
                <ToolButton key={a.value} label={a.label} active={s.align === a.value} onClick={() => chain().setTextAlign(a.value).run()}>
                    <Icon name={a.icon} />
                </ToolButton>
            ))}
            <Divider />
            <ToolButton label="Daftar berpoin" active={s.bullet} onClick={() => chain().toggleBulletList().run()}><Icon name="bullet" /></ToolButton>
            <ToolButton label="Daftar bernomor" active={s.ordered} onClick={() => chain().toggleOrderedList().run()}><Icon name="ordered" /></ToolButton>
            <Divider />
            <ToolButton label="Tautan" active={s.link} onClick={onLinkClick}><Icon name="link" /></ToolButton>
            <ToolButton label="Sisipkan tabel" active={s.inTable} onClick={() => chain().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()}><Icon name="table" /></ToolButton>
            <Divider />
            <ToolButton label="Urungkan (Ctrl+Z)" disabled={!s.canUndo} onClick={() => chain().undo().run()}><Icon name="undo" /></ToolButton>
            <ToolButton label="Ulangi (Ctrl+Shift+Z)" disabled={!s.canRedo} onClick={() => chain().redo().run()}><Icon name="redo" /></ToolButton>

            {s.inTable && <TableTools chain={chain} />}
        </div>
    );
}

/** Muncul hanya saat kursor berada di dalam tabel. */
function TableTools({ chain }) {
    const tools = [
        { label: '+ Baris', title: 'Tambah baris di bawah', run: () => chain().addRowAfter().run() },
        { label: '+ Kolom', title: 'Tambah kolom di kanan', run: () => chain().addColumnAfter().run() },
        { label: '− Baris', title: 'Hapus baris ini', run: () => chain().deleteRow().run() },
        { label: '− Kolom', title: 'Hapus kolom ini', run: () => chain().deleteColumn().run() },
        { label: 'Hapus tabel', title: 'Hapus seluruh tabel', run: () => chain().deleteTable().run() },
    ];

    return (
        <div className="flex w-full flex-wrap items-center gap-0.5 border-t border-gray-200 pt-1 dark:border-edge-strong">
            <span className="px-1 text-[11px] font-bold uppercase tracking-wide text-gray-400 dark:text-ink-3">Tabel</span>
            {tools.map((t) => (
                <ToolButton key={t.label} label={t.title} onClick={t.run}>{t.label}</ToolButton>
            ))}
        </div>
    );
}
