<!-- footer begin -->
<footer class="footer-light">
    <div class="container relative z-2">
        <div class="row gx-5">
            <div class="col-lg-4 col-sm-12">
                <div class="footer-logo-container">
                    <img src="{{ setting('logo_dark') ? asset('storage/' . setting('logo_dark')) : asset('assets/images/logo-text-cropped.png') }}"
                        width="678" height="222" class="footer-logo-text" alt="GREECO Logo">
                </div>
                <div class="spacer-20"></div>
                <p style="font-weight: 400; color: #475569; line-height: 1.75;">{{ __('Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO) là đơn vị khoa học công nghệ hàng đầu, chuyên nghiên cứu, tư vấn và chuyển giao các giải pháp phát triển bền vững, kinh tế tuần hoàn và ứng phó biến đổi khí hậu.') }}</p>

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
                    <div class="social-icons mb-sm-30">
                        @foreach ($footerSocials as $social)
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}">
                                <i class="{{ $social['icon'] }}" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-lg-4 col-sm-12">
                <div class="row">
                    <div class="col-6">
                        <div class="widget">
                            <h5>{{ __('Giới thiệu') }}</h5>
                            <ul>
                                <li><a href="{{ website_route('home') }}">{{ __('Trang chủ') }}</a></li>
                                <li><a href="{{ website_route('about') }}">{{ __('Giới thiệu') }}</a></li>
                                <li><a href="{{ website_route('capability-profile') }}">{{ __('Hồ sơ năng lực') }}</a></li>
                                <li><a href="{{ website_route('services.index') }}">{{ __('Lĩnh vực hoạt động') }}</a></li>
                                <li><a href="{{ website_route('projects.index') }}">{{ __('Dự án nghiên cứu') }}</a></li>
                                <li><a href="{{ website_route('posts.index') }}">{{ __('Tin tức') }}</a></li>
                                <li><a href="{{ website_route('qa.index') }}">{{ __('Hỏi đáp') }}</a></li>
                                <li><a href="{{ website_route('contact') }}">{{ __('Liên hệ') }}</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="widget">
                            <h5>{{ __('Lĩnh vực') }}</h5>
                            <ul>
                                <li><a href="{{ website_route('services.dao-tao') }}">{{ __('Đào tạo & Bồi dưỡng') }}</a></li>
                                <li><a href="{{ website_route('services.nghien-cuu') }}">{{ __('Nghiên cứu khoa học') }}</a></li>
                                <li><a href="{{ website_route('services.tu-van') }}">{{ __('Tư vấn môi trường') }}</a></li>
                                <li><a href="{{ website_route('services.du-an') }}">{{ __('Dự án tăng trưởng xanh') }}</a></li>
                                <li><a href="{{ website_route('services.hoi-thao') }}">{{ __('Hội thảo & Truyền thông') }}</a></li>
                                <li><a href="{{ website_route('library') }}">{{ __('Văn bản pháp luật') }}</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-sm-12">
                <div class="row">
                    <div class="col-12">
                        <div class="widget">
                            <h5>{{ __('Liên hệ') }}</h5>
                            <div class="fw-bold text-dark"><i class="icofont-clock-time me-2 id-color-2"></i>{{ __('Thời gian làm việc') }}</div>
                            {{ setting('work_hours', __('Thứ 2 - Thứ 7: 08:00 - 17:00')) }}

                            <div class="spacer-20"></div>

                            <div class="fw-bold text-dark"><i class="icofont-location-pin me-2 id-color-2"></i>{{ __('Địa chỉ văn phòng') }}</div>
                            {{ setting('address', __('150 Đường 38-CL, Phường Cát Lái, TP. HCM')) }}

                            <div class="spacer-20"></div>

                            <div class="fw-bold text-dark"><i class="icofont-envelope me-2 id-color-2"></i>{{ __('Liên hệ qua Email') }}</div>
                            <a href="mailto:{{ setting('email', 'info@greeco.vn') }}"
                                class="text-dark text-decoration-none hover-underline d-block">{{ setting('email',
                                'info@greeco.vn') }}</a>

                            <div class="spacer-20"></div>

                            <div class="fw-bold text-dark"><i class="icofont-phone me-2 id-color-2"></i>Hotline</div>
                            @if(setting('phone_2'))
                                <a href="tel:{{ str_replace(' ', '', setting('phone_2')) }}"
                                    class="text-dark text-decoration-none hover-underline d-block hotline-link">
                                    <span>{{ setting('phone_2') }}</span>
                                    @if(setting('phone_2_name'))
                                        <span class="hotline-person"> - {{ setting('phone_2_name') }}</span>
                                    @endif
                                </a>
                            @endif
                            <a href="tel:{{ str_replace(' ', '', setting('phone', '0936996390')) }}"
                                class="text-dark text-decoration-none hover-underline d-block {{ setting('phone_2') ? 'mt-1' : '' }} hotline-link">
                                <span>{{ setting('phone', '09369 96390') }}</span>
                                @if(setting('phone_name'))
                                    <span class="hotline-person"> - {{ setting('phone_name') }}</span>
                                @endif
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="widget footer-map-widget">
                    <h5>{{ __('Bản đồ đường đi') }}</h5>
                    <div class="footer-map-container">
                        <iframe
                            title="{{ __('Bản đồ vị trí Viện GREECO') }}"
                            src="https://maps.google.com/maps?q={{ urlencode(setting('address', __('150 Đường 38-CL, Phường Cát Lái, TP. HCM'))) }}&t=&z=15&ie=UTF8&iwloc=&output=embed"
                            allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="subfooter">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="de-flex">
                        <div class="de-flex-col">
                            {{ __('© 2026 Viện Nghiên cứu và Phát triển Kinh tế Xanh - GREECO. Bảo lưu mọi quyền.') }}
                        </div>
                        <ul class="menu-simple">
                            <li><a href="#">{{ __('Điều khoản sử dụng') }}</a></li>
                            <li><a href="#">{{ __('Chính sách bảo mật') }}</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
<!-- footer end -->
