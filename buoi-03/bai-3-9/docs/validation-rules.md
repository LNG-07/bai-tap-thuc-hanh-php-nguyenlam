# Quy tắc validation và quy tắc nghiệp vụ - Hệ thống quản lý thư viện mini (Nhóm 6)

Các quy tắc dưới đây được thống nhất giữa bài thực hành Buổi 3 và hệ thống quản lý thư viện mini của Nhóm 6 (`LibraryRules`, `MemberCsvImport`, `Auth`).

## 1. Form liên hệ và hỗ trợ (`lien-he.php` - Mục 3.8)

| Trường | Bắt buộc | Chuẩn hóa đầu vào | Quy tắc kiểm tra phía server |
| --- | --- | --- | --- |
| `name` (Họ tên) | Có | `trim()` | Không rỗng, độ dài UTF-8 từ 2 đến 100 ký tự |
| `email` (Email) | Có | `trim()`, `strtolower()` | Không rỗng, hợp lệ theo `FILTER_VALIDATE_EMAIL` |
| `subject` (Chủ đề) | Có | `trim()` | Thuộc danh sách chủ đề hợp lệ của hệ thống |
| `message` (Nội dung) | Có | `trim()` | Không rỗng, độ dài UTF-8 từ 10 đến 500 ký tự |
| `avatar` (Ảnh đại diện) | Có | Đổi tên mới an toàn | `UPLOAD_ERR_OK`, kích thước 1 byte - 2MB, đuôi `jpg/jpeg/png/webp`, MIME thực tế (`finfo`) thuộc `image/jpeg`, `image/png`, `image/webp` và `getimagesize()` hợp lệ |

## 2. Form thêm / cập nhật đầu sách (`book-form` / `them-sach.php`)

| Trường | Bắt buộc | Chuẩn hóa đầu vào | Quy tắc kiểm tra phía server |
| --- | --- | --- | --- |
| `category_id` / `category` | Có | Ép kiểu int / `trim()` | Phải chọn thể loại hợp lệ đang tồn tại |
| `isbn` (Mã ISBN) | Có | `trim()`, bỏ `-` và khoảng trắng khi kiểm tra | Khớp `/^[0-9Xx]{10,13}$/`, độ dài chuỗi <= 20 ký tự, không trùng ISBN đã có |
| `title` (Tên sách) | Có | `trim()` | Không rỗng, độ dài 2 đến 200 ký tự |
| `author` (Tác giả) | Có | `trim()` | Không rỗng, độ dài 2 đến 150 ký tự |
| `publisher` (NXB) | Không | `trim()` | Tối đa 150 ký tự |
| `publish_year` (Năm XB) | Không | `trim()` | Nếu nhập: số nguyên trong khoảng `1900` đến `năm hiện tại + 1` |
| `total_copies` (Tổng bản) | Có | Số nguyên | Từ `max(1, số bản đang cho mượn)` đến `1000` |
| `shelf_location` (Vị trí kệ) | Không | `trim()` | Tối đa 50 ký tự |
| `description` (Mô tả) | Không | `trim()` | Tối đa 10.000 ký tự |
| `cover` (Ảnh bìa) | Không | Đổi tên ngẫu nhiên | Nếu có tải lên: kích thước 1 byte - 2MB, kiểm tra MIME thực tế (`image/jpeg`, `image/png`, `image/webp`) |

## 3. Form quản lý thể loại (`categories` / `category-save`)

| Trường | Bắt buộc | Chuẩn hóa đầu vào | Quy tắc kiểm tra phía server |
| --- | --- | --- | --- |
| `name` (Tên thể loại) | Có | `trim()`, tự sinh `slug` | Độ dài 2 đến 100 ký tự, không trùng tên/slug |
| `description` (Mô tả) | Không | `trim()` | Tối đa 255 ký tự |

## 4. Form đăng ký / cập nhật độc giả và nhập CSV (`member-form`, `member-import`)

| Trường | Bắt buộc | Chuẩn hóa đầu vào | Quy tắc kiểm tra phía server |
| --- | --- | --- | --- |
| `member_code` (Mã thẻ / MSSV) | Có | `trim()` | Khớp `/^[A-Za-z0-9_-]{4,20}$/`, không trùng |
| `full_name` (Họ tên) | Có | `trim()` | Độ dài 2 đến 120 ký tự |
| `email` (Email) | Có | `trim()`, `strtolower()` | Không rỗng, <= 150 ký tự, hợp lệ theo `FILTER_VALIDATE_EMAIL`, không trùng |
| `phone` (Số điện thoại) | Có | `trim()`, tách chữ số khi kiểm tra | Chuỗi <= 20 ký tự, chứa 9 đến 15 chữ số |
| `status` (Trạng thái thẻ) | Có | Mặc định `active` | Chỉ nhận `active` hoặc `locked` |
| `csv_file` (File nhập CSV) | Có | Bỏ UTF-8 BOM, tự nhận `,` hoặc `;` | Đuôi `.csv`, mã hóa UTF-8 hợp lệ, dung lượng <= 1MB, tối đa 1.000 dòng dữ liệu, bắt lỗi trùng trong file và trùng hệ thống |

## 5. Form lập phiếu mượn và gia hạn (`loan-create` / `muon-sach.php`)

| Trường | Bắt buộc | Chuẩn hóa đầu vào | Quy tắc kiểm tra phía server |
| --- | --- | --- | --- |
| `member_id` / `member_code` | Có | Ép kiểu / `trim()` | Độc giả tồn tại, thẻ đang `active`, số sách đang mượn < 5 cuốn |
| `book_id` / `book_isbn` | Có | Ép kiểu / `trim()` | Đầu sách tồn tại, `available_copies >= 1`, độc giả chưa giữ bản chưa trả của cùng đầu sách |
| `loan_date` (Ngày mượn) | Có | `trim()` | Đúng định dạng `YYYY-MM-DD` và là ngày lịch hợp lệ |
| `due_date` (Ngày hẹn trả) | Có | `trim()` | Đúng định dạng `YYYY-MM-DD`, `due_date >= loan_date`, thời hạn tối đa 60 ngày (mặc định 14 ngày) |
| `note` (Ghi chú) | Không | `trim()` | Tối đa 255 ký tự |
| `days` (Số ngày gia hạn) | Có | Số nguyên | Từ 1 đến 30 ngày, phiếu chưa quá hạn, tổng thời hạn sau gia hạn <= 60 ngày |

## 6. Form xác thực tài khoản thủ thư (`login`, `register`, `change-password`)

| Trường | Bắt buộc | Quy tắc kiểm tra phía server |
| --- | --- | --- |
| `username` | Có | Khớp `/^[a-zA-Z0-9_.-]{3,50}$/`, không trùng khi đăng ký |
| `full_name` | Có (đăng ký) | Độ dài UTF-8 từ 2 đến 120 ký tự |
| `password` / `new_password` | Có | Đăng ký >= 4 ký tự; đổi mật khẩu >= 6 ký tự, khác mật khẩu cũ; tối đa 72 byte (giới hạn bcrypt) |
| `confirm_password` | Có | Phải khớp chính xác với mật khẩu mới |

## 7. Quy tắc nghiệp vụ và bảo mật chung

1. Mỗi độc giả chỉ được giữ tối đa 5 cuốn sách cùng lúc và không được mượn trùng cùng 1 đầu sách khi chưa trả.
2. Thẻ độc giả ở trạng thái `locked` không được lập phiếu mượn mới và không được gia hạn phiếu đang mượn.
3. Tiền phạt trễ hạn tính theo công thức `số_ngày_quá_hạn * 5.000 đ/ngày`.
4. Không cho phép xóa thể loại đang còn sách hoặc xóa sách/độc giả đang có phiếu mượn chưa trả.
5. Khi cập nhật `total_copies`, không được giảm thấp hơn số bản đang cho mượn hiện tại.
6. Mọi dữ liệu hiển thị lại ra HTML đều encode qua `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` để phòng XSS; mọi yêu cầu ghi trên bản nhóm đều xác thực CSRF token; file xuất CSV trung hòa tiền tố `=`, `+`, `-`, `@` để chống CSV Formula Injection.
