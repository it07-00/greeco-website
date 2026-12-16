<aside
    class="post-outline"
    aria-label="Mục lục bài viết"
    x-data="{
        items: [],
        observer: null,
        init() {
            const workspace = this.$el.closest('.post-workspace')
            const update = () => {
                const headings = workspace.querySelectorAll('.ProseMirror :is(h2,h3,h4)')
                this.items = Array.from(headings, node => ({
                    node, tag: node.tagName, title: node.textContent.trim(),
                })).filter(item => item.title)
            }
            this.observer = new MutationObserver(changes => {
                if (changes.some(change => !this.$el.contains(change.target))) update()
            })
            this.observer.observe(workspace, { childList: true, characterData: true, subtree: true })
            update()
        },
        destroy() { this.observer?.disconnect() },
    }"
>
    <h3>Mục lục <span x-text="items.length"></span></h3>
    <p x-show="items.length < 2">Cần ít nhất 2 tiêu đề H2–H4 để hiển thị mục lục trên website.</p>
    <template x-for="(heading, index) in items" :key="index">
        <button type="button"
            :style="{ paddingLeft: ((Number(heading.tag[1]) - 2) * 12 + 8) + 'px' }"
            @click="heading.node.scrollIntoView({ block: 'center' })"
        >
            <small x-text="heading.tag"></small>
            <span x-text="heading.title"></span>
        </button>
    </template>
</aside>

<style>
    .post-workspace .fi-fo-rich-editor-toolbar {
        position: sticky;
        top: 4rem;
        z-index: 15;
        background: white;
        border-radius: .5rem .5rem 0 0;
    }
    .dark .post-workspace .fi-fo-rich-editor-toolbar { background: var(--gray-900); }
    .post-workspace .fi-fo-rich-editor-floating-toolbar {
        max-width: min(100%, calc(100vw - 2rem));
        column-gap: .25rem;
    }
    .post-workspace .ProseMirror > * { scroll-margin-top: 11rem; }
    .post-workspace .ProseMirror { min-height: 24rem; line-height: 1.75; }
    .post-outline {
        position: sticky;
        top: 5rem;
        max-height: 65vh;
        overflow: auto;
        padding: .75rem;
        border: 1px solid color-mix(in srgb, currentColor 15%, transparent);
        border-radius: .75rem;
        font-size: .875rem;
    }
    .post-outline h3 { display: flex; justify-content: space-between; font-weight: 600; padding: .25rem .5rem .5rem; }
    .post-outline p { padding: .5rem; line-height: 1.6; }
    .post-outline button {
        display: flex;
        align-items: baseline;
        gap: .5rem;
        width: 100%;
        min-height: 44px;
        padding: .65rem .5rem;
        border-radius: .5rem;
        text-align: left;
        overflow-wrap: anywhere;
        cursor: pointer;
    }
    .post-outline button span { min-width: 0; }
    .post-outline small { font-weight: 600; font-size: .75rem; }
    .post-outline button:hover, .post-outline button:focus-visible {
        background: color-mix(in srgb, currentColor 8%, transparent);
    }
</style>
