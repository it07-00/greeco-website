<x-filament-widgets::widget>
    <style>
        .gr-perf-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
        }

        @media (max-width: 1024px) {
            .gr-perf-grid {
                grid-template-columns: 1fr;
            }
        }

        .gr-perf-list {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }

        .gr-perf-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.65rem 0.85rem;
            border-radius: 0.625rem;
            border: 1px solid rgba(148, 163, 184, 0.2);
            text-decoration: none;
            transition: background-color 150ms ease, border-color 150ms ease;
        }

        .gr-perf-item:hover {
            background-color: rgba(16, 185, 129, 0.06);
            border-color: rgba(16, 185, 129, 0.35);
        }

        .gr-perf-rank {
            flex-shrink: 0;
            width: 1.6rem;
            height: 1.6rem;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            background-color: rgba(16, 185, 129, 0.14);
            color: #047857;
        }

        .dark .gr-perf-rank {
            color: #34d399;
        }

        .gr-perf-meta {
            min-width: 0;
            flex: 1;
        }

        .gr-perf-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dark .gr-perf-title {
            color: #f8fafc;
        }

        .gr-perf-sub {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 0.1rem;
        }

        .dark .gr-perf-sub {
            color: #94a3b8;
        }

        .gr-perf-metric {
            flex-shrink: 0;
            text-align: right;
            font-size: 0.8125rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #059669;
        }

        .dark .gr-perf-metric {
            color: #34d399;
        }

        .gr-perf-empty {
            padding: 1.5rem;
            text-align: center;
            font-size: 0.875rem;
            color: #64748b;
        }
    </style>

    <div class="gr-perf-grid">
        <x-filament::section>
            <x-slot name="heading">
                Top 5 Bài viết xem nhiều nhất
            </x-slot>
            <x-slot name="description">
                Xếp hạng theo lượt xem tích lũy trên website.
            </x-slot>

            @php $topPosts = $this->getTopPosts(); @endphp

            @if ($topPosts === [])
                <div class="gr-perf-empty">Chưa có bài viết nào.</div>
            @else
                <div class="gr-perf-list">
                    @foreach ($topPosts as $index => $post)
                        <a href="{{ $post['url'] }}" class="gr-perf-item">
                            <span class="gr-perf-rank">{{ $index + 1 }}</span>
                            <div class="gr-perf-meta">
                                <div class="gr-perf-title" title="{{ $post['title'] }}">{{ $post['title'] }}</div>
                                <div class="gr-perf-sub">
                                    {{ $post['category'] }} • {{ $post['en_done'] ? 'Đủ EN' : 'Chưa đủ EN' }}
                                </div>
                            </div>
                            <div class="gr-perf-metric">
                                {{ number_format($post['views']) }} xem
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                Top 5 Khóa học đăng ký nhiều nhất
            </x-slot>
            <x-slot name="description">
                Xếp hạng theo số lượt đăng ký và tổng học viên.
            </x-slot>

            @php $topCourses = $this->getTopCourses(); @endphp

            @if ($topCourses === [])
                <div class="gr-perf-empty">Chưa có khóa học nào.</div>
            @else
                <div class="gr-perf-list">
                    @foreach ($topCourses as $index => $course)
                        <a href="{{ $course['url'] }}" class="gr-perf-item">
                            <span class="gr-perf-rank">{{ $index + 1 }}</span>
                            <div class="gr-perf-meta">
                                <div class="gr-perf-title" title="{{ $course['title'] }}">{{ $course['title'] }}</div>
                                <div class="gr-perf-sub">
                                    {{ number_format($course['attendees']) }} học viên • {{ $course['en_done'] ? 'Đủ EN' : 'Chưa đủ EN' }}
                                </div>
                            </div>
                            <div class="gr-perf-metric">
                                {{ number_format($course['registrations']) }} đơn
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
