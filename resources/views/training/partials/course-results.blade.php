<div id="course-results" aria-live="polite">
    @if($programs->isNotEmpty())
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4" id="courses-catalog-grid">
            @foreach ($programs as $program)
                @php
                    $displayTitle = format_course_heading($program['title'] ?? '');
                    $rawCardDesc = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($program['description'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    $rawCardDesc = format_course_heading($rawCardDesc);

                    if (preg_match_all('/(?:^|\s)(?:Giai đoạn|Ngày|Phần|Module)?\s*\d+\s*[-–—\.\)]\s+([^\n\r]+?)(?=(?:\s+(?:Giai đoạn|Ngày|Phần|Module)?\s*\d+\s*[-–—\.\)]\s+)|$)/iu', $rawCardDesc, $cardMatches) && count($cardMatches[1]) >= 2) {
                        $displayDescription = collect($cardMatches[1])
                            ->map(fn ($item) => format_course_heading(trim($item, " \t\n\r\0\x0B;.,-")))
                            ->filter()
                            ->implode(' · ');
                    } else {
                        $displayDescription = $rawCardDesc;
                    }

                    $authorLabel = !empty($program['instructor_name'])
                        ? $program['instructor_name']
                        : __('Viện GREECO');
                    $topicLabel = $program['category_name'] ?: ($program['tag'] ?? __('Đào tạo chuyên môn'));
                    $chaptersCount = (int) ($program['chapters_count'] ?? 0);
                    $lessonsCount = (int) ($program['lessons_count'] ?? 0);
                @endphp
                <div class="col course-catalog-item">
                    <article class="course-catalog-card h-100 d-flex flex-column">
                        <div class="course-card-img-wrapper">
                            <a href="{{ website_route('slug.show', $program['slug']) }}">
                                <img src="{{ $program['image'] }}" width="1024" height="576" alt="{{ $program['title'] }}" loading="lazy" decoding="async">
                            </a>
                            @if(!empty($program['discount']))
                                <span class="course-card-discount-badge">{{ $program['discount'] }}</span>
                            @endif
                        </div>

                        <div class="course-card-body">
                            <h3 class="course-card-title">
                                <a href="{{ website_route('slug.show', $program['slug']) }}">
                                    {{ $displayTitle }}
                                </a>
                            </h3>

                            <div class="course-card-author">
                                <span>{{ $authorLabel }}</span>
                                @if($topicLabel)
                                    <span class="course-author-dot" aria-hidden="true">·</span>
                                    <span class="course-card-topic-inline">{{ \Illuminate\Support\Str::limit($topicLabel, 38) }}</span>
                                @endif
                            </div>

                            <div class="course-card-meta-row">
                                @if($chaptersCount > 0)
                                    <span class="course-meta-chip">
                                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                        {{ $chaptersCount }} {{ __('học phần') }}{{ $lessonsCount > 0 ? ' · ' . $lessonsCount . ' ' . __('chuyên đề') : '' }}
                                    </span>
                                @else
                                    <span class="course-meta-chip">
                                        <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                                        {{ __('Chứng nhận Viện GREECO') }}
                                    </span>
                                @endif
                            </div>

                            @if($displayDescription !== '')
                                <p class="course-description flex-grow-1">
                                    <span class="course-outcome-prefix">{{ __('Nội dung:') }}</span>
                                    {{ $displayDescription }}
                                </p>
                            @else
                                <div class="flex-grow-1"></div>
                            @endif

                            <div class="course-card-footer">
                                <div class="course-price-group">
                                    <strong class="course-card-price">{{ $program['price'] }}</strong>
                                    @if(!empty($program['original_price']))
                                        <del class="course-card-original-price">{{ $program['original_price'] }}</del>
                                    @endif
                                </div>
                                <a href="{{ website_route('slug.show', $program['slug']) }}"
                                    class="btn btn-sm btn-register-now"
                                    aria-label="{{ __('Xem chi tiết') }} {{ $program['title'] }}">
                                    <span>{{ __('Xem chi tiết') }}</span>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        @if($programs->hasPages())
            <div class="mt-5 d-flex justify-content-center course-pagination">
                {{ $programs->fragment('chuong-trinh-dao-tao')->links('pagination::bootstrap-5', ['ariaLabel' => __('Phân trang khóa học')]) }}
            </div>
        @endif
    @else
        <div class="course-empty-state text-center">
            <i class="fa-solid fa-magnifying-glass mb-3" aria-hidden="true"></i>
            <h3 class="academy-heading fs-5 fw-bold">{{ __('Chưa tìm thấy khóa học phù hợp') }}</h3>
            <p class="text-secondary mb-0">{{ __('Hãy thử từ khóa khác hoặc chọn lại danh mục.') }}</p>
        </div>
    @endif
</div>
