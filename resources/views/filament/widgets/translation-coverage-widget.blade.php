<x-filament-widgets::widget>
    @php $coverage = $this->getCoverage(); @endphp

    <x-filament::section>
        <x-slot name="heading">
            Tiến độ Song ngữ Việt / Anh (AI Gemini)
        </x-slot>

        <x-slot name="description">
            Tổng hoàn thiện: {{ $coverage['translated_records'] }}/{{ $coverage['total_records'] }} bản ghi ({{ $coverage['overall_percent'] }}%) • Gemini AI: {{ $coverage['api_keys_count'] }} API key • Model chính: {{ $coverage['active_model'] }}
        </x-slot>

        <style>
            .gr-i18n-grid {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 0.85rem;
            }

            @media (max-width: 1200px) {
                .gr-i18n-grid {
                    grid-template-columns: repeat(3, minmax(0, 1fr));
                }
            }

            @media (max-width: 768px) {
                .gr-i18n-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }

            @media (max-width: 480px) {
                .gr-i18n-grid {
                    grid-template-columns: 1fr;
                }
            }

            .gr-i18n-card {
                display: block;
                padding: 0.8rem 0.95rem;
                border-radius: 0.65rem;
                border: 1px solid rgba(148, 163, 184, 0.22);
                text-decoration: none;
                transition: border-color 150ms ease, background-color 150ms ease;
            }

            .gr-i18n-card:hover {
                border-color: rgba(16, 185, 129, 0.45);
                background-color: rgba(16, 185, 129, 0.05);
            }

            .gr-i18n-top {
                display: flex;
                justify-content: space-between;
                align-items: baseline;
                gap: 0.5rem;
                margin-bottom: 0.45rem;
            }

            .gr-i18n-label {
                font-size: 0.8125rem;
                font-weight: 600;
                color: #0f172a;
            }

            .dark .gr-i18n-label {
                color: #f8fafc;
            }

            .gr-i18n-pct {
                font-size: 0.75rem;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
                color: #059669;
            }

            .dark .gr-i18n-pct {
                color: #34d399;
            }

            .gr-i18n-bar {
                height: 6px;
                border-radius: 9999px;
                background-color: rgba(148, 163, 184, 0.22);
                overflow: hidden;
                margin-bottom: 0.4rem;
            }

            .gr-i18n-bar-fill {
                height: 100%;
                border-radius: 9999px;
                background-color: #10b981;
                transition: width 300ms ease;
            }

            .gr-i18n-bar-fill--warn {
                background-color: #f59e0b;
            }

            .gr-i18n-count {
                font-size: 0.75rem;
                color: #64748b;
            }

            .dark .gr-i18n-count {
                color: #94a3b8;
            }
        </style>

        <div class="gr-i18n-grid">
            @foreach ($coverage['modules'] as $mod)
                <a href="{{ $mod['url'] }}" class="gr-i18n-card">
                    <div class="gr-i18n-top">
                        <span class="gr-i18n-label">{{ $mod['label'] }}</span>
                        <span class="gr-i18n-pct">{{ $mod['percent'] }}%</span>
                    </div>
                    <div class="gr-i18n-bar">
                        <div
                            class="gr-i18n-bar-fill {{ $mod['percent'] < 100 && $mod['total'] > 0 ? 'gr-i18n-bar-fill--warn' : '' }}"
                            style="width: {{ $mod['percent'] }}%;"
                        ></div>
                    </div>
                    <div class="gr-i18n-count">
                        Đủ EN: {{ $mod['translated'] }}/{{ $mod['total'] }}
                        @if ($mod['partial'] > 0)
                            • Thiếu 1 phần: {{ $mod['partial'] }}
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
