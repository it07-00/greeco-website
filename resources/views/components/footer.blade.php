<!-- footer begin -->
<footer class="greeco-footer">
    <div class="greeco-footer-watermark" aria-hidden="true">G</div>
    <div class="container position-relative z-2">
        <div class="row g-4 g-lg-5">
            <!-- Col 1: Contact Info -->
            <div class="col-lg-4 col-md-12">
                <div class="greeco-footer-col">
                    <h5 class="greeco-footer-heading">{{ __('Thông tin liên hệ') }}</h5>
                    <div class="greeco-footer-brand">
                        {{ __('Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO)') }}
                    </div>

                    <ul class="greeco-footer-contact-list">
                        <li>
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                            <span>{{ setting('address', __('150 Đường 38-CL, Phường Cát Lái, TP. HCM')) }}</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-clock" aria-hidden="true"></i>
                            <span>{{ setting('work_hours', __('Thứ 2 - Thứ 7: 08:00 - 17:00')) }}</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                            <a href="mailto:{{ setting('email', 'info@greeco.vn') }}">{{ setting('email', 'info@greeco.vn') }}</a>
                        </li>
                        <li>
                            <i class="fa-solid fa-phone" aria-hidden="true"></i>
                            <div class="d-flex flex-column gap-1">
                                @if(setting('phone_2'))
                                    <a href="tel:{{ str_replace(' ', '', setting('phone_2')) }}">
                                        {{ setting('phone_2') }}{{ setting('phone_2_name') ? ' - ' . setting('phone_2_name') : '' }}
                                    </a>
                                @endif
                                <a href="tel:{{ str_replace(' ', '', setting('phone', '0936996390')) }}">
                                    {{ setting('phone', '09369 96390') }}{{ setting('phone_name') ? ' - ' . setting('phone_name') : '' }}
                                </a>
                            </div>
                        </li>
                    </ul>

                    <a
                        href="https://maps.google.com/?q={{ urlencode(setting('address', __('150 Đường 38-CL, Phường Cát Lái, TP. HCM'))) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="greeco-footer-map-btn"
                    >
                        <i class="fa-solid fa-map-location-dot me-2" aria-hidden="true"></i>{{ __('Xem bản đồ') }}
                    </a>
                </div>
            </div>

            <!-- Col 2: Services & Quick Links -->
            <div class="col-lg-4 col-md-6">
                <div class="greeco-footer-col">
                    <h5 class="greeco-footer-heading">{{ __('Lĩnh vực & Liên kết') }}</h5>
                    <div class="row g-3">
                        <div class="col-6">
                            <ul class="greeco-footer-links">
                                <li><a href="{{ website_route('home') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Trang chủ') }}</a></li>
                                <li><a href="{{ website_route('about') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Giới thiệu') }}</a></li>
                                <li><a href="{{ website_route('capability-profile') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Hồ sơ năng lực') }}</a></li>
                                <li><a href="{{ website_route('projects.index') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Dự án nghiên cứu') }}</a></li>
                                <li><a href="{{ website_route('posts.index') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Tin tức') }}</a></li>
                                <li><a href="{{ website_route('recruitment.index') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Tuyển dụng') }}</a></li>
                                <li><a href="{{ website_route('qa.index') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Hỏi đáp') }}</a></li>
                                <li><a href="{{ website_route('contact') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Liên hệ') }}</a></li>
                            </ul>
                        </div>
                        <div class="col-6">
                            <ul class="greeco-footer-links">
                                <li><a href="{{ website_route('services.dao-tao') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Đào tạo & Bồi dưỡng') }}</a></li>
                                <li><a href="{{ website_route('services.tu-van') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Dịch vụ Tư vấn') }}</a></li>
                                <li><a href="{{ website_route('services.du-an') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Phát triển Dự án') }}</a></li>
                                <li><a href="{{ website_route('services.nghien-cuu') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Nghiên cứu khoa học') }}</a></li>
                                <li><a href="{{ website_route('services.hoi-thao') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Hội thảo & Truyền thông') }}</a></li>
                                <li><a href="{{ website_route('library') }}"><i class="fa-solid fa-chevron-right"></i>{{ __('Văn bản pháp luật') }}</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Col 3: Quick Consultation Input & Socials -->
            <div class="col-lg-4 col-md-6">
                <div class="greeco-footer-col">
                    <h5 class="greeco-footer-heading">{{ __('Đăng ký tư vấn') }}</h5>
                    <p class="greeco-footer-desc">
                        {{ __('Để lại email hoặc nhu cầu tư vấn ESG, Kiểm kê KNK, Đào tạo — đội ngũ chuyên gia GREECO sẽ liên hệ hỗ trợ nhanh chóng.') }}
                    </p>

                    <form method="GET" action="{{ website_route('contact') }}" class="greeco-footer-subscribe">
                        @if (app()->getLocale() === 'en')
                            <input type="hidden" name="lang" value="en">
                        @endif
                        <input
                            type="text"
                            name="message"
                            class="greeco-footer-subscribe-input"
                            placeholder="{{ __('Nhập email hoặc nội dung cần tư vấn...') }}"
                            aria-label="{{ __('Nhập email hoặc nội dung cần tư vấn...') }}"
                        >
                        <button type="submit" class="greeco-footer-subscribe-btn" aria-label="{{ __('Gửi yêu cầu tư vấn') }}">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>
                    </form>

                    @php
                        $footerSocials = array_filter([
                            ['url' => setting('facebook_url', 'https://www.facebook.com/greecoofficial?locale=vi_VN'), 'icon' => 'fa-brands fa-facebook-f', 'label' => __('GREECO trên Facebook')],
                            ['url' => setting('twitter_url'), 'icon' => 'fa-brands fa-x-twitter', 'label' => __('GREECO trên X (Twitter)')],
                            ['url' => setting('instagram_url'), 'icon' => 'fa-brands fa-instagram', 'label' => __('GREECO trên Instagram')],
                            ['url' => setting('youtube_url'), 'icon' => 'fa-brands fa-youtube', 'label' => __('GREECO trên YouTube')],
                            ['url' => setting('whatsapp_url'), 'icon' => 'fa-brands fa-whatsapp', 'label' => __('Liên hệ GREECO qua WhatsApp')],
                        ], fn (array $item) => filled($item['url']) && trim((string) $item['url']) !== '#');
                    @endphp
                    @if ($footerSocials !== [])
                        <div class="mt-4">
                            <div class="greeco-footer-social-label">{{ __('Theo dõi chúng tôi') }}</div>
                            <div class="greeco-footer-socials">
                                @foreach ($footerSocials as $social)
                                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}">
                                        <i class="{{ $social['icon'] }}" aria-hidden="true"></i>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="greeco-subfooter">
        <div class="container">
            <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-2">
                <div>&copy; {{ date('Y') }} - {{ __('Viện Nghiên cứu và Phát triển Kinh tế Xanh - GREECO') }}</div>
                <div class="greeco-subfooter-links">
                    <a href="{{ website_route('about') }}">{{ __('Điều khoản sử dụng') }}</a>
                    <span class="mx-2 opacity-50">•</span>
                    <a href="{{ website_route('about') }}">{{ __('Chính sách bảo mật') }}</a>
                </div>
            </div>
        </div>
    </div>
</footer>
<!-- footer end -->
