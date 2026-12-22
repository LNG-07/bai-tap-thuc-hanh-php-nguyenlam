# Hệ thống quản lý thư viện mini (Nhóm 6)

Bài thực hành và thiết kế Buổi 3 môn Lập trình Web: Form, validation phía server, output encoding chống XSS, PRG và upload file an toàn.

- Phần thực hành cá nhân (mục 3.8 và 3.9): chạy trực tiếp bằng PHP thuần không cần CSDL tại thư mục này (`lien-he.php`, `them-sach.php`, `muon-sach.php`).
- Phần tích hợp dự án nhóm: đồng bộ thiết kế form, wireframe, quy tắc validation và danh sách route với hệ thống MVC của Nhóm 6 (`studenthub`).

## 1. Thành viên và phân công Buổi 3 (Nhóm 6)

| Thành viên | MSSV | Vai trò chính trong BTL | Phân công Buổi 3 |
| --- | --- | --- | --- |
| Nguyễn Trung Kiên | `225002005` | Nhóm trưởng, Kiến trúc MVC & Quản lý sách | Rà soát form quản lý sách, quy tắc ISBN, tồn kho và ảnh bìa |
| Nguyễn Hữu Lâm | `225002007` | Thiết kế CSDL MySQL, PDO & Bảo mật | Form liên hệ upload ảnh an toàn (3.8), output encoding XSS, CSRF và kiểm thử |
| Trần Tấn Sang | `225002032` | Nghiệp vụ Mượn / Trả & Tính phí trễ hạn | Quy tắc validation lập phiếu mượn, gia hạn, giới hạn 5 cuốn và phạt trễ hạn |
| Nguyễn Quốc Vượng | `225002059` | Quản lý Độc giả & Thống kê tổng quan | Quy tắc validation hồ sơ độc giả, nhập độc giả từ CSV và báo cáo |
| Nguyễn Minh Hải | `225001989` | Quản lý Thể loại & Tìm kiếm / Phân trang | Quy tắc validation thể loại, bộ lọc tìm kiếm và danh sách route |
| Nguyễn Huyền Diệu | `225001980` | Giao diện HTML/CSS/JS & Kiểm thử tích hợp | Hoàn thiện wireframe các màn hình/form, hiển thị lỗi và kiểm thử nhập liệu |

## 2. Cách chạy bản thực hành Buổi 3 (XAMPP)

1. Mở XAMPP Control Panel và khởi động Apache.
2. Truy cập trình duyệt tại `http://localhost/bai-tap-thuc-hanh-php-nguyenlam/buoi-03/bai-3-9/index.php`.

```text
bai-3-9/
|-- index.php                  Trang chủ và danh mục sách mẫu
|-- them-sach.php              Form thêm đầu sách (đồng bộ quy tắc Nhóm 6)
|-- muon-sach.php              Form đăng ký mượn sách (đồng bộ quy tắc Nhóm 6)
|-- includes/
|   |-- helpers.php            Hàm escape HTML, chuẩn hóa chuỗi, kiểm tra upload ảnh
|   |-- books_data.php         Danh sách sách và thể loại mẫu (chưa nối CSDL)
|   |-- header.php             Phần đầu trang và menu
|   `-- footer.php             Phần chân trang
|-- assets/
|   `-- style.css              Giao diện cơ bản cho các form
|-- uploads/
|   |-- .htaccess              Chặn chạy file kịch bản trong thư mục upload
|   `-- covers/                Lưu ảnh bìa sách upload từ form thêm sách
`-- docs/
    |-- wireframe.md           Wireframe các màn hình và form quan trọng
    |-- validation-rules.md    Bảng quy tắc validation từng trường và nghiệp vụ
    `-- test-cases.md          Kịch bản kiểm thử đúng, thiếu, sai định dạng và XSS
```

## 3. Thống nhất các form chính của hệ thống

| STT | Tên form | Bản thực hành Buổi 3 | Tích hợp trên hệ thống Nhóm 6 | Mục đích chính |
| --- | --- | --- | --- | --- |
| 1 | Form liên hệ và hỗ trợ | `lien-he.php` | Dự kiến `route=contact` | Tiếp nhận phản hồi kèm upload ảnh đại diện an toàn |
| 2 | Form thêm / sửa đầu sách | `them-sach.php` | `route=book-form` / `book-save` | Quản lý thông tin đầu sách, số bản in và ảnh bìa |
| 3 | Form thêm / sửa thể loại | Tài liệu thiết kế | `route=categories` / `category-save` | Tạo và cập nhật danh mục thể loại sách |
| 4 | Form đăng ký / sửa độc giả | Tài liệu thiết kế | `route=member-form` / `member-save` | Đăng ký thẻ thư viện, cập nhật hồ sơ và trạng thái thẻ |
| 5 | Form nhập độc giả từ CSV | Tài liệu thiết kế | `route=member-import` / `member-import-store` | Nhập hàng loạt độc giả từ file CSV UTF-8 có chế độ kiểm tra trước |
| 6 | Form lập phiếu mượn sách | `muon-sach.php` | `route=loan-create` / `loan-store` | Lập phiếu mượn đơn hoặc theo danh sách chọn mượn |
| 7 | Form đăng nhập / đăng ký / đổi mật khẩu | Tài liệu thiết kế | `route=login`, `register`, `change-password` | Xác thực phiên làm việc của thủ thư |

## 4. Tóm tắt validation và xử lý dữ liệu an toàn

- **Chuẩn hóa đầu vào (Sanitization):** Dùng `trim()` loại bỏ khoảng trắng thừa; chuyển email sang chữ thường, chuẩn hóa mã ISBN / mã thẻ khi so sánh, không xóa bừa ký tự đặc biệt làm mất dữ liệu hợp lệ.
- **Kiểm tra phía server (Validation):** Kiểm tra đủ trường bắt buộc, định dạng (ISBN 10-13 ký tự, email `FILTER_VALIDATE_EMAIL`, mã thẻ 4-20 ký tự, SĐT 9-15 chữ số, ngày `YYYY-MM-DD`), độ dài UTF-8 (`mb_strlen`) và khoảng giá trị (năm xuất bản `1900` đến năm hiện tại + 1, tổng số bản `1-1000`, thời hạn mượn tối đa 60 ngày, tối đa 5 cuốn đang mượn/độc giả).
- **Giữ dữ liệu và hiển thị lỗi:** Khi có lỗi, hiển thị thông báo ngay dưới từng ô nhập tương ứng và giữ lại toàn bộ dữ liệu hợp lệ đã nhập.
- **Output encoding chống XSS:** Toàn bộ dữ liệu hiển thị lại ra HTML và thuộc tính `value` đều đi qua `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **PRG (POST-Redirect-GET):** Sau khi xử lý POST hợp lệ, lưu thông báo tạm vào session và redirect bằng `header('Location: ...')` để tránh gửi trùng khi F5.
- **Upload ảnh an toàn:** Kiểm tra lỗi upload, giới hạn <= 2MB, đối chiếu đuôi file (`jpg`, `jpeg`, `png`, `webp`) với MIME thực tế bằng `finfo` và `getimagesize()`, đổi tên file mới khi lưu và chặn chạy mã kịch bản trong thư mục upload.

Tài liệu chi tiết:
- Wireframe các màn hình và form: [docs/wireframe.md](docs/wireframe.md) (ngoài ra nhóm có bản giao diện mẫu tại `studenthub/public/prototype.php`).
- Bảng quy tắc validation và quy tắc nghiệp vụ: [docs/validation-rules.md](docs/validation-rules.md).
- Kịch bản kiểm thử form: [docs/test-cases.md](docs/test-cases.md).

## 5. Danh sách route của hệ thống

Hệ thống Nhóm 6 sử dụng Front Controller tại `public/index.php?route=<tên_route>`.

| Nhóm chức năng | Method | Route | Chức năng | Quyền truy cập |
| --- | --- | --- | --- | --- |
| Tổng quan | GET | `dashboard` | Trang tổng quan, KPI và phiếu quá hạn | Công khai / Thủ thư |
| Sách | GET | `books` | Danh sách sách, tìm kiếm, lọc và phân trang | Công khai |
| Sách | GET | `book-detail` | Xem chi tiết đầu sách và lịch sử mượn | Công khai |
| Sách | GET | `book-scan` | Quét hoặc tra cứu nhanh theo mã ISBN | Công khai |
| Sách | GET / POST | `book-form`, `book-save` | Hiển thị form và lưu thêm/cập nhật đầu sách | Thủ thư |
| Sách | POST | `book-delete` | Xóa đầu sách không còn phiếu đang mượn | Thủ thư |
| Sách | GET | `cover` | Trả ảnh bìa an toàn từ `storage/uploads/` | Công khai |
| Thể loại | GET / POST | `categories`, `category-save`, `category-delete` | Xem, thêm/sửa và xóa thể loại | Xem công khai / Ghi thủ thư |
| Độc giả | GET | `members` | Danh sách độc giả và tìm kiếm | Thủ thư |
| Độc giả | GET / POST | `member-form`, `member-save`, `member-delete`, `member-toggle` | Thêm/sửa/xóa độc giả và khóa/mở thẻ | Thủ thư |
| Độc giả | GET / POST | `member-card`, `member-import`, `member-import-store`, `member-import-template` | In thẻ thư viện, tải file mẫu và nhập CSV | Thủ thư |
| Mượn / Trả | GET / POST | `loans`, `loan-create`, `loan-store` | Danh sách phiếu mượn và lập phiếu mượn mới | Thủ thư |
| Mượn / Trả | POST | `basket-add`, `basket-remove`, `basket-clear` | Quản lý danh sách sách chọn mượn nhiều cuốn | Thủ thư |
| Mượn / Trả | POST | `loan-return`, `loan-renew` | Ghi nhận trả sách (tính phạt) và gia hạn phiếu | Thủ thư |
| Mượn / Trả | GET | `loans-export` | Xuất danh sách phiếu mượn ra file CSV | Thủ thư |
| Báo cáo | GET | `reports` | Thống kê lượt mượn, tỷ lệ đúng hạn, tiền phạt | Thủ thư |
| Xác thực | GET / POST | `login`, `register`, `logout`, `change-password` | Đăng nhập, đăng ký, đăng xuất, đổi mật khẩu | Công khai / Thủ thư |
| Liên hệ (3.8) | GET / POST | `contact` (dự kiến / `lien-he.php`) | Gửi yêu cầu liên hệ, hỗ trợ kèm ảnh đại diện | Công khai |
