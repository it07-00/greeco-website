<aside

    aria-label="Mục lục bài viết"
    x-data="{
        items: [],
        observer: null,
        init() {
            const workspace = this.$el.closest('[role=tabpanel]')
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
    <x-filament::section heading="Mục lục" compact>
        <x-slot name="afterHeader">
            <x-filament::badge><span x-text="items.length"></span></x-filament::badge>
        </x-slot>
        <p x-show="items.length < 2">Cần ít nhất 2 tiêu đề H2–H4 để hiển thị mục lục trên website.</p>
        <ol>
            <template x-for="(heading, index) in items" :key="index">
                <li>
                    <x-filament::link tag="button" x-on:click="heading.node.scrollIntoView({ block: 'center' })">
                        <span x-text="heading.tag + ' · ' + heading.title"></span>
                    </x-filament::link>
                </li>
            </template>
        </ol>
    </x-filament::section>
</aside>
