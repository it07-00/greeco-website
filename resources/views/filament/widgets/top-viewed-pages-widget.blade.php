<x-filament-widgets::widget>
    @php
        $data = $this->getAnalytics();
        $periods = [
            'today' => 'Hôm nay',
            'week' => '7 ngày',
            'month' => '30 ngày',
            'all' => 'Tất cả',
        ];
    @endphp

    <x-filament::section>
        <x-slot name="heading">
            Top trang nhiều lượt xem nhất
        </x-slot>

        <x-slot name="description">
            Tổng: {{ number_format($data['total_views']) }} lượt xem • {{ number_format($data['unique_visitors']) }} khách duy nhất • Desktop {{ $data['desktop_percent'] }}% / Mobile {{ $data['mobile_percent'] }}% • Tiếng Anh: {{ number_format($data['en_views']) }} lượt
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
            .gr-pages-table-wrap {
                overflow-x: auto;
                border-radius: 0.75rem;
                border: 1px solid rgba(148, 163, 184, 0.2);
            }

            .gr-pages-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.875rem;
            }

            .gr-pages-table thead tr {
                background-color: rgba(148, 163, 184, 0.1);
                border-bottom: 1px solid rgba(148, 163, 184, 0.22);
            }

            .gr-pages-table th {
                padding: 0.7rem 0.9rem;
                font-size: 0.75rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: #64748b;
                white-space: nowrap;
            }

            .dark .gr-pages-table th {
                color: #94a3b8;
            }

            .gr-pages-table td {
                padding: 0.75rem 0.9rem;
                border-bottom: 1px solid rgba(148, 163, 184, 0.14);
                vertical-align: middle;
            }

            .gr-pages-table tbody tr:last-child td {
                border-bottom: none;
            }

            .gr-pages-table tbody tr:hover {
                background-color: rgba(16, 185, 129, 0.05);
            }

            .gr-pages-link {
                font-weight: 600;
                color: #0f172a;
                text-decoration: none;
            }

            .gr-pages-link:hover {
                color: #059669;
            }

            .dark .gr-pages-link {
                color: #f8fafc;
            }

            .dark .gr-pages-link:hover {
                color: #34d399;
            }

            .gr-pages-path {
                font-size: 0.75rem;
                color: #64748b;
                margin-top: 0.1rem;
                font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            }

            .gr-pages-bar {
                width: 110px;
                height: 6px;
                border-radius: 9999px;
                background-color: rgba(148, 163, 184, 0.22);
                overflow: hidden;
                display: inline-block;
                vertical-align: middle;
                margin-right: 0.45rem;
            }

            .gr-pages-bar-fill {
                height: 100%;
                border-radius: 9999px;
                background-color: #10b981;
            }
        </style>

        @if ($data['pages'] === [])
            <div style="padding: 1.75rem; text-align: center; font-size: 0.875rem; color: #64748b;">
                Chưa có dữ liệu lượt xem trong khoảng thời gian này. Khi khách truy cập website, hệ thống sẽ tự động ghi nhận theo thời gian thực.
            </div>
        @else
            <div class="gr-pages-table-wrap">
                <table class="gr-pages-table">
                    <thead>
                        <tr>
                            <th style="width: 48px; text-align: center;">#</th>
                            <th style="text-align: left;">Trang / Đường dẫn</th>
                            <th style="text-align: right;">Lượt xem</th>
                            <th style="text-align: right;">Khách duy nhất</th>
                            <th style="text-align: right;">Bản EN</th>
                            <th style="text-align: left; width: 175px;">Tỷ trọng</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['pages'] as $idx => $page)
                            <tr>
                                <td style="text-align: center; font-weight: 700; color: #059669;">{{ $idx + 1 }}</td>
                                <td>
                                    <a href="{{ $page['url'] }}" target="_blank" rel="noopener noreferrer" class="gr-pages-link">
                                        {{ $page['title'] }}
                                    </a>
                                    <div class="gr-pages-path">{{ $page['path'] }}</div>
                                </td>
                                <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">
                                    {{ number_format($page['views']) }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; color: #64748b;">
                                    {{ number_format($page['visitors']) }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; color: #0284c7;">
                                    {{ number_format($page['en_views']) }}
                                </td>
                                <td style="white-space: nowrap;">
                                    <span class="gr-pages-bar">
                                        <span class="gr-pages-bar-fill" style="width: {{ max(4, $page['percent']) }}%;"></span>
                                    </span>
                                    <span style="font-size: 0.75rem; font-weight: 600;">{{ $page['percent'] }}%</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
