<section class="post-seo-preview" aria-label="Xem trước kết quả tìm kiếm">
    <div>
        <strong>Xem trước kết quả tìm kiếm</strong>
        <p class="post-seo-url">{{ $url ?: 'Đường dẫn sẽ được tạo từ tiêu đề' }}</p>
        <p class="post-seo-title">{{ $title ?: 'Nhập tiêu đề bài viết' }}</p>
        <p>{{ $description ?: 'Thêm trích dẫn hoặc nội dung để tạo mô tả.' }}</p>
    </div>
    <div>
        <strong>{{ $indexable ? 'Cho phép lập chỉ mục' : 'Đang chặn lập chỉ mục' }}</strong>
        <p>Để trống các trường SEO để tự cập nhật khi lưu. Nội dung nhập riêng được giữ lại.</p>
        <p>{{ $hasImage ? 'Đã có ảnh chia sẻ.' : 'Đang dùng ảnh mặc định của website.' }}</p>
    </div>
</section>
