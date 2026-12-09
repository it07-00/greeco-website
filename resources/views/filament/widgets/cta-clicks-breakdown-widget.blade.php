<x-filament-widgets::widget>
    @php
        $stats = $this->getCtaStats();
        $periods = [
            'today' => 'Hôm nay',
            'week' => '7 ngày',
            'month' => '30 ngày',
            'all' => 'Tất cả',
        ];
    @endphp

    <x-filament::section>
        <x-slot name="heading">
            Thống kê lượt nhấn nút Call-to-Action (CTA)
        </x-slot>

        <x-slot name="description">
            Theo dõi lượt bấm Gọi Hotline, Chat Zalo, Chat Messenger, Đăng ký khóa học, Liên hệ tư vấn & Tải PDF • Tổng: {{ number_format($stats['total_clicks']) }} lượt nhấn
        </x-slot>

        <x-slot name="afterHeader">
            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                @foreach ($periods as $key => $label)
                    <x-filament::button
                        size="xs"
                        :color="$this->period === $key ? 'primary' : 'gray'"
                        wire:click="setPeriod('{{ $key }}')"
                    >
                        {{ $label }}
                    </x-filament::button>
                @endforeach
            </div>
        </x-slot>

        <style>
            .gr-cta-layout {
                display: grid;
                grid-template-columns: 1.2fr 1fr;
                gap: 1.25rem;
            }

            @media (max-width: 1024px) {
                .gr-cta-layout {
                    grid-template-columns: 1fr;
                }
            }

            .gr-cta-box {
                padding: 1rem;
                border-radius: 0.75rem;
                border: 1px solid rgba(148, 163, 184, 0.2);
            }

            .gr-cta-box-title {
                font-size: 0.8125rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: #64748b;
                margin-bottom: 0.85rem;
            }

            .dark .gr-cta-box-title {
                color: #94a3b8;
            }

            .gr-cta-row {
                margin-bottom: 0.7rem;
            }

            .gr-cta-row:last-child {
                margin-bottom: 0;
            }

            .gr-cta-row-head {
                display: flex;
                justify-content: space-between;
                font-size: 0.85rem;
                margin-bottom: 0.25rem;
            }

            .gr-cta-bar {
                height: 7px;
                border-radius: 9999px;
                background-color: rgba(148, 163, 184, 0.2);
                overflow: hidden;
            }

            .gr-cta-bar-fill {
                height: 100%;
                border-radius: 9999px;
                background-color: #f59e0b;
            }

            .gr-cta-recent-item {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 0.5rem;
                padding: 0.5rem 0;
                border-bottom: 1px solid rgba(148, 163, 184, 0.14);
                font-size: 0.8125rem;
            }

            .gr-cta-recent-item:last-child {
                border-bottom: none;
            }
        </style>

        <div class="gr-cta-layout">
            <div class="gr-cta-box">
                <div class="gr-cta-box-title">Phân bổ theo loại nút CTA</div>
                @foreach ($stats['by_type'] as $item)
                    <div class="gr-cta-row">
                        <div class="gr-cta-row-head">
                            <span style="font-weight: 600;">{{ $item['label'] }}</span>
                            <span style="font-variant-numeric: tabular-nums; font-weight: 700; color: {{ $item['count'] > 0 ? '#d97706' : '#94a3b8' }};">
                                {{ number_format($item['count']) }} ({{ $item['percent'] }}%)
                            </span>
                        </div>
                        <div class="gr-cta-bar">
                            <div class="gr-cta-bar-fill" style="width: {{ $item['count'] > 0 ? max(4, $item['percent']) : 0 }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="gr-cta-box">
                <div class="gr-cta-box-title">Lượt nhấn CTA gần nhất & Nguồn trang</div>
                @if ($stats['recent'] === [])
                    <div style="padding: 1.5rem 0; text-align: center; font-size: 0.85rem; color: #64748b;">
                        Chưa có lượt nhấn CTA nào trong khoảng thời gian này.
                    </div>
                @else
                    @foreach ($stats['recent'] as $click)
                        <div class="gr-cta-recent-item">
                            <div style="min-width: 0;">
                                <div style="font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    {{ $click['type_label'] }} — {{ $click['label'] }}
                                </div>
                                <div style="font-size: 0.75rem; color: #64748b;">
                                    Từ trang: <code>{{ $click['source_path'] }}</code> • {{ $click['device'] }}
                                </div>
                            </div>
                            <span style="flex-shrink: 0; font-size: 0.75rem; color: #64748b; font-variant-numeric: tabular-nums;">
                                {{ $click['time'] }}
                            </span>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
